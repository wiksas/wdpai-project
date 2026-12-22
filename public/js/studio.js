/**
 * Studio formowania, część z wiedzą: zmiana stylu i gatunku bez przeładowania, kalkulator drutu
 * i wzorzec kąta owijania. Wymaga app.js (`window.Komorebi`). Warsztat z modelem jest w studio-workshop.js.
 * Bez JS linki stylów/gatunków działają jako zwykłe `?style=…&species=…`.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const doc = document;
    const $ = (selector, root = doc) => root.querySelector(selector);
    const $$ = (selector, root = doc) => [...root.querySelectorAll(selector)];

    // Style i gatunki: ramka panelu zostaje, a jego treść przechodzi przez klasę `is-leaving`.
    // To przejście CSS, więc kolejny wybór w trakcie ruchu zawraca z bieżącego miejsca. Liczy się ostatnie kliknięcie.
    const LINKS = '[data-style], [data-species]';
    const LEAVE_MS = 120; // tyle trwa wyjście treści w studio.css
    const PANELS = {
        style: { root: '.studio-detail', parts: ['.studio-detail__diagram', '.studio-detail__caption', '.studio-detail__info'] },
        species: { root: '.studio-calendar', parts: ['.studio-calendar__head > div', '.studio-season', '.studio-gantt__inner'] },
    };
    const changed = new Set();
    let latest = 0;

    /** Zaznacza wybór od razu, przed odpowiedzią serwera; odnośnik zostaje ten sam, więc nie gubi fokusu. */
    function select(link, kind) {
        $$(`[data-${kind}]`).forEach((item) => {
            const active = item === link;
            item.classList.toggle('is-active', active);
            if (active) {
                item.setAttribute('aria-current', 'true');
            } else {
                item.removeAttribute('aria-current');
            }
        });
    }

    /** `animate`: false dla wyboru z klawiatury, który pokazuje nową treść od razu. */
    async function navigate(url, animate) {
        latest += 1;
        const ticket = latest;
        // Wybór zmieniony w trakcie wyjścia: dotychczasowa treść wraca, zamiast zostawić pusty panel do odpowiedzi serwera.
        Object.values(PANELS).forEach(({ root }) => $(root).classList.remove('is-leaving'));
        try {
            const next = await K.fetchDocument(url);
            if (ticket !== latest) {
                return;
            }
            const panels = [...changed].map((kind) => ({ ...PANELS[kind], element: $(PANELS[kind].root) }));
            if (panels.some(({ root }) => !$(root, next))) {
                throw new Error('missing-panel');
            }

            if (animate) {
                panels.forEach(({ element }) => element.classList.add('is-leaving'));
                await K.sleep(LEAVE_MS);
                if (ticket !== latest) {
                    return;
                }
            }

            panels.forEach(({ parts }) => K.swap(next, parts));
            const links = $$(LINKS, next);
            $$(LINKS).forEach((link, index) => link.setAttribute('href', links[index].getAttribute('href')));
            history.replaceState(null, '', url);
            changed.clear();
            panels.forEach(({ element }) => {
                void element.offsetWidth; // nowa treść musi dostać stan początkowy przejścia
                element.classList.remove('is-leaving');
            });
        } catch {
            if (ticket === latest) {
                window.location.href = url;
            }
        }
    }

    doc.addEventListener('click', (event) => {
        const link = event.target.closest(LINKS);
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey) {
            return;
        }
        event.preventDefault();
        if (link.getAttribute('aria-current') === 'true') {
            return;
        }

        const kind = link.matches('[data-style]') ? 'style' : 'species';
        select(link, kind);
        changed.add(kind);
        const query = new URLSearchParams(window.location.search);
        query.set('style', $('[data-style][aria-current]').dataset.style);
        query.set('species', $('[data-species][aria-current]').dataset.species);
        navigate(`/studio?${query}`, event.detail > 0);
    });

    doc.addEventListener('click', (event) => {
        if (event.target.closest('[data-print]')) {
            window.print();
        }
    });

    // Kalkulator grubości drutu
    const WIRE = {
        aluminium: { label: 'studio.wire.aluminium', sizes: [1, 1.5, 2, 2.5, 3, 3.5, 4, 5, 6], factor: 1 / 3 },
        copper: { label: 'studio.wire.copper', sizes: [0.8, 1, 1.3, 1.6, 2, 2.5, 3, 3.5, 4, 5], factor: 1 / 4 },
    };

    function updateWire(form) {
        const diameter = Number($('[data-wire-diameter]', form).value);
        const alloy = WIRE[new FormData(form).get('alloy')] ?? WIRE.aluminium;
        const ideal = diameter * alloy.factor;
        const size = alloy.sizes.reduce((best, item) => (Math.abs(item - ideal) < Math.abs(best - ideal) ? item : best), alloy.sizes[0]);

        const band = diameter < 6 ? 0 : diameter < 15 ? 1 : diameter < 25 ? 2 : 3;
        const time = K.t(`studio.wire.${['time_short', 'time_medium', 'time_long', 'time_longest'][band]}`);
        const anchor = K.t(`studio.wire.${['anchor_branch', 'anchor_trunk', 'anchor_double', 'anchor_guy'][band]}`);

        $('[data-wire-output]', form).textContent = `${diameter.toFixed(1)} mm`;
        $('[data-wire-size]', form).textContent = `${size.toFixed(1)} mm`;
        $('[data-wire-alloy]', form).textContent = K.t(alloy.label);
        $('[data-wire-time]', form).textContent = time;
        $('[data-wire-anchor]', form).textContent = anchor;
    }

    doc.addEventListener('input', (event) => {
        const form = event.target.closest('[data-wire-calc]');
        if (form) {
            updateWire(form);
        }
    });
    doc.addEventListener('submit', (event) => {
        if (event.target.closest('[data-wire-calc]')) {
            event.preventDefault();
        }
    });

    // Wzorzec kąta owijania
    function updateAngle(input) {
        const angle = Number(input.value);
        const dx = 48 * Math.tan((angle * Math.PI) / 180);
        const pitch = Math.max(16, (75 * dx) / 48);
        const NS = 'http://www.w3.org/2000/svg';
        const wires = [];

        for (let x = 71 - pitch; x < 460; x += pitch) {
            wires.push(x);
        }

        const draw = (group, build) => {
            group.replaceChildren(
                ...wires.map((x) => {
                    const line = doc.createElementNS(NS, 'line');
                    build(line, x);
                    return line;
                }),
            );
        };
        draw($('[data-angle-wire]'), (line, x) => {
            line.setAttribute('x1', x.toFixed(1));
            line.setAttribute('y1', '136');
            line.setAttribute('x2', (x + dx).toFixed(1));
            line.setAttribute('y2', '88');
        });
        draw($('[data-angle-under]'), (line, x) => {
            line.setAttribute('x1', (x + dx + pitch / 2 - dx / 2).toFixed(1));
            line.setAttribute('y1', '88');
            line.setAttribute('x2', (x + dx + pitch / 2 + dx * 0.04).toFixed(1));
            line.setAttribute('y2', '136');
        });

        // Znacznik kąta przy zwoju najbliższym środka rysunku
        const tops = wires.map((x) => x + dx);
        const near = tops.reduce((best, x) => (Math.abs(x - 219) < Math.abs(best - 219) ? x : best), tops[0]);
        const measure = $('[data-angle-measure]');
        const x1 = Math.max(60, Math.min(near, 380));
        measure.setAttribute('x1', x1.toFixed(1));
        measure.setAttribute('x2', (x1 + Math.min(dx, 90)).toFixed(1));
        const label = $('[data-angle-label]');
        label.setAttribute('x', (x1 + Math.min(dx, 90) / 2).toFixed(1));
        label.textContent = `${angle}°`;

        $('[data-angle-output]').textContent = `${angle}°`;

        const tight = angle < 30;
        const loose = angle > 55;
        const badge = $('[data-angle-badge]');
        const verdict = tight ? 'tight' : loose ? 'loose' : 'good';
        badge.textContent = K.t(`studio.angle.${verdict}`, { angle });
        badge.classList.toggle('is-warn', tight || loose);

        const note = $('[data-angle-note]');
        note.classList.toggle('is-warn', tight || loose);
        $('.ms', note).textContent = tight || loose ? 'warning' : 'check_circle';
        const title = doc.createElement('strong');
        title.textContent = K.t(`studio.angle.${verdict}_title`);
        $('span:last-child', note).replaceChildren(title, ` ${K.t(`studio.angle.${verdict}_text`)}`);
    }

    doc.addEventListener('input', (event) => {
        const input = event.target.closest('[data-angle-input]');
        if (input) {
            updateAngle(input);
        }
    });
})();