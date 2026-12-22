/**
 * Harmonogram: przesuwanie tygodnia, wybór dnia, odhaczanie zadań, własne zabiegi.
 * Wymaga app.js (`window.Komorebi`). Bez JS wszystko działa na zwykłych linkach i formularzach.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    const root = document.querySelector('[data-week]');
    if (!K || !root) {
        return;
    }

    const doc = document;
    // Druga zmiana dnia lub tygodnia w tym czasie pokazuje się od razu, bez ruchu.
    const RAPID_MS = 400;
    let lastMove = -Infinity;
    // Adres w drodze (`{ url, push }`); odpowiedź na starszy adres jest pomijana.
    let pending = null;

    // Strony pobrane na zapas: data => { at, page }. Każda zmiana zadań je unieważnia.
    const FRESH_MS = 30000;
    const ahead = new Map();

    // Zapisy odhaczenia dla każdego pola: numer najnowszego i ostatniego udanego, liczba zapisów w toku, błąd najnowszego.
    // Stan zapisany na serwerze trzyma `defaultChecked`.
    const saves = new WeakMap();

    const isoDate = (date) => date.toLocaleDateString('sv-SE');
    const dateOf = (url) => new URL(url, location.href).searchParams.get('date') ?? isoDate(new Date());
    const currentDate = () => doc.querySelector('[data-add-form] input[name="date"]')?.value ?? '';

    const isFresh = (entry) => entry !== undefined && performance.now() - entry.at < FRESH_MS;

    /** Pobiera dzień, zanim użytkownik go otworzy. */
    function prepare(url) {
        const date = dateOf(url);
        if (navigator.connection?.saveData || date === currentDate()) {
            return undefined;
        }
        if (!isFresh(ahead.get(date))) {
            const page = K.fetchDocument(url, { ahead: true }).catch(() => null);
            ahead.set(date, { at: performance.now(), page });
        }

        return ahead.get(date).page;
    }

    /** Strona z zapasu albo z serwera. Zapas jest jednorazowy: `show()` przenosi z niego elementy. */
    async function load(url) {
        const date = dateOf(url);
        const entry = ahead.get(date);
        ahead.delete(date);

        return (isFresh(entry) ? await entry.page : null) ?? K.fetchDocument(url);
    }

    /** Sąsiednie tygodnie na zapas, po kolei i dopiero, gdy strona nie ma nic do roboty. */
    function prepareWeeks() {
        const later = window.requestIdleCallback ?? ((callback) => setTimeout(callback, 200));
        later(async () => {
            for (const nav of ['next', 'prev']) {
                if (pending) {
                    return;
                }
                await prepare(doc.querySelector(`[data-week-nav="${nav}"]`).href);
            }
        });
    }

    /** Zapis zmienia zadania, więc strony pobrane przed nim i w jego trakcie są nieaktualne. */
    async function save(form) {
        ahead.clear();
        const result = await K.post(form);
        ahead.clear();

        return result;
    }

    /** Ustawia licznik dnia (liczba, `done_all` albo nic); niezmieniony zostaje, żeby ikona nie wchodziła drugi raz. */
    function setCount(link, text) {
        const count = link.querySelector('[data-day-count]');
        if (count.textContent.trim() === text) {
            return;
        }

        count.textContent = '';
        if (text === 'done_all') {
            const icon = doc.createElement('span');
            icon.className = 'ms';
            icon.dataset.enter = 'fade';
            icon.textContent = text;
            count.append(icon);
        } else {
            count.textContent = text;
        }
    }

    /** Odświeża liczniki „do zrobienia” w pasku tygodnia na podstawie odpowiedzi serwera. */
    function updateWeek(days) {
        (days ?? []).forEach((day) => {
            const link = doc.querySelector(`[data-day="${CSS.escape(day.date)}"]`);
            if (!link) {
                return;
            }

            setCount(link, day.open > 0 ? String(day.open) : day.total > 0 ? 'done_all' : '');

            const tasks = day.total === 0
                ? K.t('schedule.day.none')
                : K.t('schedule.day.tasks', { count: day.total, open: day.open });
            link.querySelector('[data-day-name]').textContent = K.t('schedule.day.label', {
                name: day.name,
                day: day.day,
                today: day.isToday ? K.t('schedule.day.today') : '',
                tasks,
            });
        });
    }

    /** Pasek i licznik „zrobione z wszystkich” nad listą zadań. */
    function setProgress(done, total) {
        const box = doc.querySelector('[data-day-progress]');
        const meter = box.querySelector('[role="progressbar"]');
        box.hidden = total === 0;
        meter.setAttribute('aria-valuemax', total);
        meter.setAttribute('aria-valuenow', done);
        meter.firstElementChild.style.setProperty('--value', `${total === 0 ? 0 : done / total * 100}%`);
        box.querySelector('.schedule-progress__text').textContent = K.t('schedule.progress', { done, total });
    }

    function markDay(date) {
        doc.querySelectorAll('[data-day]').forEach((day) => {
            const active = day.dataset.day === date;
            day.classList.toggle('is-active', active);
            active ? day.setAttribute('aria-current', 'date') : day.removeAttribute('aria-current');
        });
    }

    // Rozłączne bloki całej strony: gdy przeglądarka koryguje przewinięcie (krótsza strona), jadą razem.
    const BLOCKS = '.schedule-head, [data-week], [data-day-panel] > .schedule-section-head, [data-task], [data-add], .schedule-side';

    /** Zmienia listę zadań tak, że bloki dojeżdżają do nowego miejsca z tego, w którym właśnie są na ekranie. */
    function withShift(mutate) {
        if (K.reduceMotion) {
            mutate();
            return;
        }

        const moving = [...doc.querySelectorAll(BLOCKS)];
        const before = moving.map((element) => element.getBoundingClientRect().top);
        mutate();
        moving.forEach((element) => element.getAnimations().forEach((animation) => animation.id === 'shift' && animation.cancel()));

        const after = moving.map((element) => element.getBoundingClientRect().top);
        const easing = getComputedStyle(doc.documentElement).getPropertyValue('--ease-out').trim();
        moving.forEach((element, index) => {
            const delta = before[index] - after[index];
            if (element.isConnected && Math.abs(delta) >= 1) {
                element.animate({ transform: [`translateY(${delta}px)`, 'none'] }, { id: 'shift', duration: 220, easing });
            }
        });
    }

    // Droga słońca po łuku pór roku: te same wzory co w partials/season-arc.html.php.
    const SUN = '.season-arc__sun';
    const EDGE = 0.075; // tyle za brzegiem rysunku słońce jest już całe schowane
    let sunFrame = 0;
    let sunAt = null; // położenie w trakcie ruchu
    const arcPoint = (progress) => [20 + progress * 440, 84 + 48 * Math.cos(2 * Math.PI * (progress - 21 / 24))];

    /** `direction`: 1 w przód, -1 wstecz. Przez granicę roku słońce wychodzi jednym brzegiem i wraca drugim. */
    function travelSun(from, direction) {
        const sun = doc.querySelector(SUN);
        const to = Number(sun?.dataset.progress);
        if (!sun || !Number.isFinite(from) || !Number.isFinite(to)) {
            return;
        }

        const wraps = (to - from) * direction < -0.001;
        const [exit, entry] = direction > 0 ? [1 + EDGE, -EDGE] : [-EDGE, 1 + EDGE];
        const first = wraps ? Math.abs(exit - from) : Math.abs(to - from);
        const length = wraps ? first + Math.abs(to - entry) : first;
        const duration = Math.min(1100, 480 + length * 1800);
        const at = (distance) => (distance <= first ? from + direction * distance : entry + direction * (distance - first));
        const start = performance.now();
        const step = (time) => {
            const k = Math.min(1, Math.max(0, (time - start) / duration));
            // Rusza od razu po kliknięciu i zwalnia przy celu.
            const eased = 1 - (1 - k) ** 3;
            sunAt = k < 1 ? at(length * eased) : null;
            const [x, y] = arcPoint(sunAt ?? to);
            sun.setAttribute('transform', `translate(${x.toFixed(2)} ${y.toFixed(2)})`);
            if (k < 1) {
                sunFrame = requestAnimationFrame(step);
            }
        };
        step(start);

        // Jeden dzień to ok. 1 px drogi, dlatego każdej zmianie towarzyszy rozbłysk.
        sun.querySelector('.season-arc__glow').animate(
            [{ transform: 'scale(1)', opacity: 0.55 }, { transform: 'scale(2.3)', opacity: 0 }],
            { duration: 700, delay: duration * 0.35, easing: 'ease-out' },
        );

        const season = (progress) => Math.floor(progress * 24 + 0.001);
        if (season(from) !== season(to)) {
            const ring = doc.querySelector('.season-arc__ring');
            const [x, y] = arcPoint(season(to) / 24);
            ring.setAttribute('cx', x.toFixed(1));
            ring.setAttribute('cy', y.toFixed(1));
            ring.animate(
                [{ opacity: 0, strokeWidth: 3, r: '3px' }, { opacity: 0.9, offset: 0.25 }, { opacity: 0, strokeWidth: 0.5, r: '26px' }],
                { duration: 900, delay: duration * 0.7, easing: 'ease-out' },
            );
        }
    }

    function setDone(task, done) {
        task.querySelector('.schedule-task__check').checked = done;
        task.classList.toggle('is-done', done);
    }

    /** Uzgadnia listę tego samego dnia z serwerem: zadania obecne w obu zostają, dochodzą i znikają tylko różnice. */
    function syncTasks(nextPanel) {
        const panel = doc.querySelector('[data-day-panel]');
        const list = panel.querySelector('[data-tasks]');
        const idOf = (task) => task.querySelector('input[name="id"]').value;

        withShift(() => {
            const known = new Map([...list.children].map((task) => [idOf(task), task]));
            [...nextPanel.querySelectorAll('[data-task]')].forEach((nextTask, index) => {
                const id = idOf(nextTask);
                const task = known.get(id) ?? nextTask;
                known.delete(id);
                const checkbox = task.querySelector('.schedule-task__check');
                if (task === nextTask) {
                    task.dataset.enter = 'fade';
                } else if (!saves.get(checkbox)?.open) {
                    // Zadanie mogło zostać odhaczone w innej karcie; zapis w toku ma pierwszeństwo.
                    checkbox.defaultChecked = nextTask.querySelector('.schedule-task__check').defaultChecked;
                    setDone(task, checkbox.defaultChecked);
                }
                if (list.children[index] !== task) {
                    list.insertBefore(task, list.children[index] ?? null);
                }
            });
            known.forEach((task) => task.remove());

            const empty = panel.querySelector('.schedule-empty');
            const nextEmpty = nextPanel.querySelector('.schedule-empty');
            if (empty && !nextEmpty) {
                empty.remove();
            } else if (!empty && nextEmpty) {
                nextEmpty.dataset.enter = 'fade';
                list.before(nextEmpty);
            }
        });

        ['[data-day-summary]', '[data-urgent]'].forEach((selector) => {
            const text = panel.querySelector(selector);
            const nextText = nextPanel.querySelector(selector);
            text.textContent = nextText.textContent;
            text.hidden = nextText.hidden;
        });
        const meter = nextPanel.querySelector('[data-day-progress] [role="progressbar"]');
        setProgress(Number(meter.getAttribute('aria-valuenow')), Number(meter.getAttribute('aria-valuemax')));
    }

    /**
     * Pokazuje pobraną stronę. Strzałki tygodnia i dni tego samego tygodnia zostają w miejscu (nie gubią fokusu
     * ani kliknięcia w trakcie podmiany), nowy tydzień wjeżdża od strony, w którą przechodzimy.
     */
    function show(next, animate, moveSun) {
        const from = currentDate();
        const newForm = next.querySelector('[data-add-form]');
        const date = newForm.querySelector('input[name="date"]').value;

        const days = next.querySelector('[data-week-days]');
        if (doc.querySelector(`[data-day="${CSS.escape(date)}"]`)) {
            markDay(date);
            days.querySelectorAll('[data-day]').forEach((nextDay) => {
                const day = doc.querySelector(`[data-day="${CSS.escape(nextDay.dataset.day)}"]`);
                setCount(day, nextDay.querySelector('[data-day-count]').textContent.trim());
                day.querySelector('[data-day-name]').textContent = nextDay.querySelector('[data-day-name]').textContent;
                // Własny zabieg mógł dodać albo zabrać dniowi rodzaj.
                day.querySelector('[data-day-types]').replaceWith(nextDay.querySelector('[data-day-types]'));
            });
        } else {
            if (animate) {
                days.dataset.enter = date > from ? 'next' : 'prev';
            }
            doc.querySelector('[data-week-days]').replaceWith(days);
            doc.querySelector('.schedule-week__title').replaceWith(next.querySelector('.schedule-week__title'));
        }

        next.querySelectorAll('[data-week-nav]').forEach((nextLink) => {
            const link = doc.querySelector(`[data-week-nav="${nextLink.dataset.weekNav}"]`);
            link.href = nextLink.getAttribute('href');
            link.hidden = nextLink.hidden;
        });

        const panel = next.querySelector('[data-day-panel]');
        if (date === from) {
            syncTasks(panel);
        } else {
            if (animate) {
                panel.dataset.enter = 'fade';
            }
            doc.querySelector('[data-day-panel]').replaceWith(panel);
        }

        const sunFrom = sunAt ?? Number(doc.querySelector(SUN)?.dataset.progress);
        cancelAnimationFrame(sunFrame);
        sunAt = null;
        K.swap(next, ['.schedule-season', '.schedule-rule', '.schedule-upcoming']
            .filter((selector) => !doc.querySelector(selector)?.isEqualNode(next.querySelector(selector))));
        if (date !== from && moveSun) {
            travelSun(sunFrom, date > from ? 1 : -1);
        }

        // Formularz dodawania zostaje (nie tracimy wpisanego tekstu), aktualizujemy tylko datę.
        const form = doc.querySelector('[data-add-form]');
        form.querySelector('input[name="date"]').value = date;
        form.querySelector('input[name="_back"]').value = newForm.querySelector('input[name="_back"]').value;
        form.querySelector('.schedule-add__hint').innerHTML = newForm.querySelector('.schedule-add__hint').innerHTML;
    }

    /** Przechodzi na wskazany adres harmonogramu, podmieniając fragmenty strony. */
    async function navigate(url, { push = true, animate = true } = {}) {
        const mine = { url, push };
        pending = mine;

        const target = dateOf(url);
        const rapid = performance.now() - lastMove < RAPID_MS;
        lastMove = performance.now();

        // Natychmiastowa informacja zwrotna: wybrany dzień jest podświetlony jeszcze przed odpowiedzią serwera,
        // a treść, która zaraz się zmieni, przygasa dopiero przy wolnej odpowiedzi (CSS).
        const sameWeek = doc.querySelector(`[data-day="${CSS.escape(target)}"]`) !== null;
        if (sameWeek) {
            markDay(target);
        }
        const days = doc.querySelector('[data-week-days]');
        const panel = doc.querySelector('[data-day-panel]');
        days.toggleAttribute('data-stale', !sameWeek);
        panel.toggleAttribute('data-stale', target !== currentDate());

        let next = null;
        let expired = false;
        try {
            next = await load(url);
        } catch (error) {
            expired = error.message === 'session-expired';
        }

        if (pending !== mine || expired) {
            return;
        }

        pending = null;
        days.removeAttribute('data-stale');
        panel.removeAttribute('data-stale');

        if (!next?.querySelector('[data-week]')) {
            markDay(currentDate());
            K.toast(K.t('network.offline'), 'error');
            return;
        }

        // Słońce rusza z miejsca, w którym właśnie jest, więc szybkie kliknięcia tylko wydłużają jego drogę.
        show(next, animate && !rapid, animate && !K.reduceMotion);
        if (push) {
            history.pushState({}, '', url);
        }
        prepareWeeks();
    }

    /** Tydzień dalej lub wcześniej, licząc od ostatnio wybranego: szybkie kliknięcia sumują się przed odpowiedzią. */
    function shiftWeek(step, animate) {
        const day = new Date(`${pending ? dateOf(pending.url) : currentDate()}T12:00:00`);
        day.setDate(day.getDate() - (day.getDay() + 6) % 7 + step * 7);
        navigate(`/schedule?date=${isoDate(day)}`, { animate });
    }

    /** Pobiera ten sam dzień po dodaniu lub usunięciu zabiegu; przejście w drodze zostaje celem. */
    const refresh = async () => {
        await navigate(pending?.url ?? location.href, { push: pending?.push ?? false });
        K.refreshNotifications();
    };

    // Nawigacja: strzałki, „Dziś”, dni, kafelki nadchodzących zabiegów
    doc.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-add]');
        if (opener) {
            event.preventDefault();
            const details = doc.querySelector('[data-add]');
            if (details) {
                // Bez rozwijania: przewinięcie musi znać pełną wysokość formularza.
                details.classList.add('is-instant');
                details.open = true;
                details.scrollIntoView({ block: 'nearest', behavior: K.reduceMotion ? 'auto' : 'smooth' });
                details.classList.remove('is-instant');
                doc.getElementById('add-title')?.focus({ preventScroll: true });
            }
            return;
        }

        const link = event.target.closest('[data-week-nav], [data-day], [data-jump-date]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }

        event.preventDefault();
        const nav = link.dataset.weekNav;
        // Enter na linku (`detail` 0) przełącza od razu, bez ruchu.
        const animate = event.detail > 0;
        if (nav === 'prev' || nav === 'next') {
            shiftWeek(nav === 'next' ? 1 : -1, animate);
        } else {
            navigate(link.href, { animate });
        }
    });

    window.addEventListener('popstate', () => navigate(location.href, { push: false, animate: false }));

    // Najechanie albo dotknięcie zapowiada kliknięcie, więc dzień zaczyna się pobierać wcześniej.
    doc.addEventListener('pointerover', (event) => {
        const link = event.target.closest('[data-week-nav], [data-day], [data-jump-date]');
        if (link) {
            prepare(link.href);
        }
    }, { passive: true });
    prepareWeeks();

    // Strzałki lewo/prawo między dniami tygodnia
    doc.addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key) || !event.target.matches?.('[data-day]')) {
            return;
        }

        const days = [...doc.querySelectorAll('[data-day]')];
        const index = days.indexOf(event.target) + (event.key === 'ArrowRight' ? 1 : -1);
        if (days[index]) {
            event.preventDefault();
            days[index].focus();
        }
    });

    // Gest przeciągnięcia na ekranie dotykowym: w lewo = następny tydzień
    let startX = 0;
    let startY = 0;
    doc.addEventListener('touchstart', (event) => {
        if (event.target.closest('[data-week]')) {
            startX = event.touches[0].clientX;
            startY = event.touches[0].clientY;
        } else {
            startX = 0;
        }
    }, { passive: true });

    doc.addEventListener('touchend', (event) => {
        if (!startX) {
            return;
        }

        const dx = event.changedTouches[0].clientX - startX;
        const dy = event.changedTouches[0].clientY - startY;
        startX = 0;
        if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) {
            shiftWeek(dx < 0 ? 1 : -1, true);
        }
    }, { passive: true });

    // Odhaczanie zadań
    doc.addEventListener('change', async (event) => {
        const checkbox = event.target.closest('.schedule-task__check');
        const form = checkbox?.closest('[data-task-form]');
        if (!form) {
            return;
        }

        const task = form.closest('[data-task]');
        const done = checkbox.checked;
        task.classList.toggle('is-done', done);

        const state = saves.get(checkbox) ?? { latest: 0, saved: 0, open: 0, failed: false };
        saves.set(checkbox, state);
        const number = ++state.latest;
        state.open += 1;
        state.failed = false;

        const result = await save(form);
        state.open -= 1;
        if (result.ok && number > state.saved) {
            state.saved = number;
            checkbox.defaultChecked = done;
        } else if (!result.ok && number === state.latest) {
            state.failed = true;
            K.toast(result.data.message ?? K.t('schedule.save_failed'), 'error');
        }

        // Także gdy starszy zapis udał się dopiero po błędzie najnowszego.
        if (state.failed) {
            setDone(task, checkbox.defaultChecked);
        }

        if (!result.ok) {
            return;
        }

        updateWeek(result.data.week);

        // Podsumowanie dotyczy dnia zadania; po przejściu na inny dzień zostaje to nowe.
        if (task.isConnected) {
            doc.querySelector('[data-day-summary]').textContent = result.data.summary;
            setProgress(result.data.total - result.data.open, result.data.total);
            const urgent = doc.querySelector('[data-urgent]');
            urgent.textContent = K.t('schedule.urgent', { count: result.data.urgent });
            urgent.hidden = result.data.urgent === 0;

            if (result.data.open === 0 && !doc.querySelector('.schedule-task__check:not(:checked)')) {
                const list = doc.querySelector('[data-tasks]');
                K.play(list, 'is-complete').then(() => list.classList.remove('is-complete'));
                K.toast(K.t('schedule.all_done'), 'success');
            }
        }

        K.applyUnread(result.data.unread ?? 0);
        K.refreshNotifications();
    });

    // Usuwanie własnego zabiegu
    doc.addEventListener('submit', async (event) => {
        const form = event.target;

        if (form.matches('[data-task-delete]')) {
            event.preventDefault();
            const task = form.closest('[data-task]');
            task.classList.add('is-removing');
            const [result] = await Promise.all([save(form), K.sleep(160)]);

            if (!result.ok) {
                task.classList.remove('is-removing');
                K.toast(result.data.message ?? K.t('schedule.delete_failed'), 'error');
                return;
            }

            K.toast(result.data.message, 'success');
            // Ostatnie zadanie znika razem z wejściem pustego dnia, żeby blok pod listą ruszył się raz.
            const last = task.parentElement?.children.length === 1;
            if (last) {
                await refresh();
            }
            if (task.isConnected) {
                withShift(() => task.remove());
            }
            if (!last) {
                refresh();
            }
        }

        // Dodawanie własnego zabiegu
        if (form.matches('[data-add-form]')) {
            event.preventDefault();
            if (!form.reportValidity()) {
                return;
            }

            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            const result = await save(form);
            button.disabled = false;

            if (!result.ok) {
                K.toast(result.data.message ?? K.t('schedule.add_failed'), 'error');
                return;
            }

            K.toast(result.data.message, 'success');
            form.querySelector('[name="title"]').value = '';
            form.querySelector('[name="note"]').value = '';
            form.querySelector('[name="time"]').value = '';
            doc.querySelector('[data-add]')?.removeAttribute('open');
            refresh();
        }
    });
})();
