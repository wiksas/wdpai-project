/**
 * Kolekcja i karta okazu: filtry i szukanie bez przeładowania, zabiegi (podlanie / korekta) z animowanym paskiem,
 * dziennik obserwacji z autozapisem szkicu. Wymaga app.js (`window.Komorebi`).
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const doc = document;
    const isCollection = () => !!doc.querySelector('[data-collection]');
    // Fragmenty podmieniane w całości po zabiegu; listy kolekcji zmieniają się wiersz po wierszu (`patchList`).
    const refreshSelectors = () => (isCollection() ? ['[data-summary]', '.dash-calendar'] : ['.passport-layout']);

    const bars = () => [...doc.querySelectorAll('main .progress__bar, main .passport-meter__bar, .app-sidebar .progress__bar')];
    // Ten sam pasek przed i po podmianie poznajemy po drzewku i etykiecie, bo kolejność i liczba pasków się zmieniają.
    const barKey = (bar) => [
        bar.closest('[data-tree]')?.dataset.tree,
        bar.closest('[data-due]') ? 'due' : '',
        bar.parentElement.getAttribute('aria-label'),
    ].join('|');
    const barValues = () => new Map(bars().map((bar) => [barKey(bar), bar.style.getPropertyValue('--value')]));

    /** Po podmianie DOM startuje paski od starych wartości i płynnie dochodzi do nowych. */
    function animateBars(before) {
        if (K.reduceMotion) {
            return;
        }

        const changed = bars()
            .map((bar) => [bar, before.get(barKey(bar)), bar.style.getPropertyValue('--value')])
            .filter(([, from, to]) => from !== undefined && from !== to);
        changed.forEach(([bar, from]) => bar.style.setProperty('--value', from));
        void doc.body.offsetWidth;
        changed.forEach(([bar, , to]) => bar.style.setProperty('--value', to));
    }

    const moveTiming = () => ({
        duration: 240,
        easing: getComputedStyle(doc.documentElement).getPropertyValue('--ease-out').trim(),
    });

    /** Zmienia zawartość `box`, a elementy, które w nim zostały, dojeżdżają na nowe miejsce z poprzedniego. */
    function glide(box, change) {
        const tops = [...box.children].map((child) => [child, child.offsetTop]);
        change();
        if (K.reduceMotion) {
            return;
        }

        const timing = moveTiming();
        tops.map(([child, top]) => [child, child.isConnected ? top - child.offsetTop : 0]).forEach(([child, shift]) => {
            if (shift) {
                child.animate([{ transform: `translateY(${shift}px)` }, { transform: 'none' }], timing);
            }
        });
    }

    /**
     * Doprowadza listę drzewek do stanu `nextList`: pozycje bez zmian (i ich zdjęcia) zostają w DOM, w zmienionych
     * podmienia tylko zmienione części, a nowe przenikają (`is-new`).
     */
    function patchList(list, nextList) {
        const items = [...nextList.children];
        const wanted = new Set(items.map((item) => item.dataset.tree));
        [...list.children].forEach((item) => {
            item.classList.remove('is-new');
            if (!wanted.has(item.dataset.tree)) {
                item.remove();
            }
        });

        items.forEach((item, index) => {
            const current = list.children[index];
            if (current?.dataset.tree !== item.dataset.tree) {
                item.classList.add('is-new');
                list.insertBefore(item, current ?? null);
            } else if (current.className !== item.className || current.children.length !== item.children.length) {
                item.classList.add('is-new');
                current.replaceWith(item);
            } else {
                [...item.children].forEach((part, position) => {
                    if (!current.children[position].isEqualNode(part)) {
                        current.children[position].replaceWith(part);
                    }
                });
            }
        });

        while (list.children.length > items.length) {
            list.lastElementChild.remove();
        }
    }

    /** Zakładki filtrów zostają w DOM, więc kolor przechodzi płynnie, a fokus nie ginie. */
    function syncFilters(nav, nextNav) {
        [...nav.children].forEach((link, index) => {
            const next = nextNav.children[index];
            link.className = next.className;
            link.setAttribute('href', next.getAttribute('href'));
            link.toggleAttribute('aria-current', false);
            if (next.hasAttribute('aria-current')) {
                link.setAttribute('aria-current', next.getAttribute('aria-current'));
            }
            link.querySelector('.dash-filter__count').textContent = next.querySelector('.dash-filter__count').textContent;
        });
    }

    function renderCollection(next) {
        const region = doc.querySelector('[data-collection]');
        const nextRegion = next.querySelector('[data-collection]');
        const nav = region.querySelector('.dash-filters');
        const list = region.querySelector('[data-trees]');
        const nextList = nextRegion.querySelector('[data-trees]');
        const query = nextRegion.querySelector('.dash-query');

        syncFilters(nav, nextRegion.querySelector('.dash-filters'));
        region.querySelector('.dash-query')?.remove();
        if (query) {
            nav.after(query);
        }

        if (list && nextList) {
            patchList(list, nextList);
        } else {
            const box = nextRegion.lastElementChild;
            // Pusty stan zmieniający tylko treść (kolejne litery w szukaniu) nie przenika od nowa.
            box.classList.toggle('is-new', !!(list || nextList));
            region.lastElementChild.replaceWith(box);
        }
    }

    // „Wymaga zabiegu teraz” zmienia się dopiero, gdy skończą się wszystkie trwające zabiegi i ich potwierdzenia.
    let pending = 0;
    let freshDue = null;
    const LEAVE_TIME = 140;

    async function renderDue() {
        const due = doc.querySelector('[data-due]');
        if (pending > 0 || !freshDue || !due) {
            return;
        }

        const wanted = new Set([...freshDue.querySelectorAll('[data-tree]')].map((item) => item.dataset.tree));
        const leaving = [...due.querySelectorAll('.dash-due__item')].filter((item) => !wanted.has(item.dataset.tree));
        if (leaving.length > 0) {
            leaving.forEach((item) => item.classList.add('is-leaving'));
            await K.sleep(LEAVE_TIME);
            // Zabieg zaczęty w trakcie wyjścia: pozycje wracają i znikną razem po nim.
            if (pending > 0 || !freshDue) {
                leaving.forEach((item) => item.classList.remove('is-leaving'));
                return;
            }
        }

        const next = freshDue;
        freshDue = null;
        const box = due.lastElementChild;
        const nextBox = next.lastElementChild;
        const height = box.offsetHeight;

        if (box.matches('ol') && nextBox.matches('ol')) {
            glide(box, () => patchList(box, nextBox));
        } else if (!box.isEqualNode(nextBox)) {
            nextBox.classList.add('is-new');
            box.replaceWith(nextBox);
        }

        const current = due.lastElementChild;
        if (!K.reduceMotion && current.offsetHeight !== height) {
            current.animate([{ height: `${height}px` }, { height: `${current.offsetHeight}px` }], moveTiming());
        }
    }

    let refreshTicket = 0;

    /** Pobiera bieżącą stronę i podmienia wskazane fragmenty oraz pasek boczny. */
    async function refresh(url = location.href, selectors = refreshSelectors()) {
        const mine = ++refreshTicket;
        let next;
        try {
            next = await K.fetchDocument(url);
        } catch {
            return mine !== refreshTicket;
        }

        // Nowsze odświeżenie pokaże też tę zmianę.
        if (mine !== refreshTicket) {
            return true;
        }

        const before = barValues();
        K.swap(next, [...selectors, '.app-sidebar .status-card']);
        if (isCollection()) {
            renderCollection(next);
            freshDue = next.querySelector('[data-due]');
            renderDue();
        }
        animateBars(before);
        K.refreshNotifications();

        return true;
    }

    // Filtry i szukanie
    let ticket = 0;

    async function showCollection(url, push = true) {
        const mine = ++ticket;
        const region = doc.querySelector('[data-collection]');
        region.classList.add('is-loading');

        let next;
        try {
            next = await K.fetchDocument(url);
        } catch {
            if (mine === ticket) {
                region.classList.remove('is-loading');
                region.querySelectorAll('.dash-filter').forEach((link) => {
                    link.classList.toggle('is-active', link.hasAttribute('aria-current'));
                });
                K.toast(K.t('collection.loadFailed'), 'error');
            }
            return;
        }

        if (mine !== ticket) {
            return;
        }

        region.classList.remove('is-loading');
        renderCollection(next);
        if (push) {
            history.pushState({}, '', url);
        }
    }

    doc.addEventListener('click', (event) => {
        const link = event.target.closest('[data-filter-link]');
        if (!link || !isCollection() || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
            return;
        }

        event.preventDefault();
        const q = new URL(link.href).searchParams.get('q') ?? '';
        searches.forEach((input) => {
            input.value = q;
        });
        // Wybrana zakładka zapala się od razu; `aria-current` zmienia się dopiero z wynikiem.
        if (link.matches('.dash-filter')) {
            [...link.parentElement.children].forEach((other) => other.classList.toggle('is-active', other === link));
        }
        showCollection(link.href);
    });

    window.addEventListener('popstate', () => {
        if (isCollection()) {
            const q = new URLSearchParams(location.search).get('q') ?? '';
            searches.forEach((input) => {
                input.value = q;
            });
            showCollection(location.href, false);
        }
    });

    // Pole w górnym pasku (desktop) i w sekcji kolekcji (mobile) szukają tak samo i pokazują tę samą frazę.
    const searches = isCollection()
        ? [...doc.querySelectorAll('.app-topbar__search input[name="q"], input[data-search]')]
        : [];
    let timer = 0;
    const buildUrl = (value) => {
        const params = new URLSearchParams(location.search);
        value ? params.set('q', value) : params.delete('q');
        const query = params.toString();

        return `/collection${query ? `?${query}` : ''}`;
    };

    searches.forEach((input) => {
        input.addEventListener('input', () => {
            searches.forEach((other) => {
                if (other !== input) {
                    other.value = input.value;
                }
            });
            clearTimeout(timer);
            timer = setTimeout(() => showCollection(buildUrl(input.value.trim())), 240);
        });

        input.form.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(timer);
            showCollection(buildUrl(input.value.trim()));
        });
    });

    // Zabiegi: podlanie i korekta
    const CONFIRM_TIME = 700;

    /** Miernik zapisanego drzewka dochodzi do nowej wilgotności, zanim drzewko zniknie z listy pilnych. */
    function showMoisture(item, tree) {
        const bar = item.querySelector('.progress__bar');
        if (!bar || !tree) {
            return;
        }

        const alert = ['attention', 'critical'].includes(tree.status);
        bar.classList.toggle('progress__bar--terra', alert);
        bar.classList.toggle('progress__bar--green', !alert);
        bar.style.setProperty('--value', `${tree.moisture}%`);
        bar.parentElement.setAttribute('aria-valuenow', tree.moisture);
    }

    /** Kończy zabieg. Bez świeżych danych pozycje zostają na liście, więc ich przyciski wracają do użycia. */
    function finishCare(button) {
        pending -= 1;
        if (pending === 0 && !freshDue) {
            [button, ...doc.querySelectorAll('[data-due] .is-done')].forEach((done) => {
                done.classList.remove('is-done');
                done.disabled = false;
            });
        }
        renderDue();
    }

    doc.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-care-form]')) {
            return;
        }

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const item = form.closest('.dash-due__item');
        button.disabled = true;
        button.classList.remove('is-done');
        button.classList.add('is-busy');
        pending += 1;

        const result = await K.post(form);
        button.classList.remove('is-busy');
        if (!result.ok) {
            button.disabled = false;
            K.toast(result.data.message ?? K.t('collection.careFailed'), 'error');
            finishCare(button);
            return;
        }

        button.classList.add('is-done');
        K.toast(result.data.message, 'success');
        const confirmed = K.sleep(CONFIRM_TIME);
        if (item) {
            showMoisture(item, result.data.tree);
        }

        const refreshed = await refresh();
        if (!refreshed) {
            K.toast(K.t('collection.loadFailed'), 'error');
        } else if (!item) {
            // Karta okazu jest już podmieniona, więc potwierdzenie pokazuje nowy przycisk.
            const fresh = doc.querySelector('.passport-layout [data-care-form] button[type="submit"]');
            fresh?.classList.add('is-done');
            K.sleep(2 * CONFIRM_TIME).then(() => fresh?.classList.remove('is-done'));
        }

        await confirmed;
        finishCare(button);
    });

    // Dziennik obserwacji
    const journalForm = doc.querySelector('[data-journal-form]');
    if (journalForm) {
        const area = journalForm.querySelector('textarea');
        const counter = doc.querySelector('[data-journal-counter]');
        const draft = doc.querySelector('[data-autosave]');
        const key = 'komorebi:journal-draft';
        let saveTimer = 0;

        const updateCounter = () => {
            counter.textContent = `${area.value.length} / ${area.maxLength}`;
        };

        try {
            if (!area.value && localStorage.getItem(key)) {
                area.value = localStorage.getItem(key);
                draft.textContent = K.t('collection.draftRestored');
            }
        } catch {
            /* localStorage może być niedostępny (tryb prywatny) */
        }
        updateCounter();

        area.addEventListener('input', () => {
            updateCounter();
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => {
                try {
                    area.value ? localStorage.setItem(key, area.value) : localStorage.removeItem(key);
                    draft.textContent = area.value ? K.t('collection.draftSaved') : '';
                } catch {
                    draft.textContent = '';
                }
            }, 500);
        });

        journalForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!journalForm.reportValidity()) {
                return;
            }

            const button = journalForm.querySelector('button[type="submit"]');
            button.disabled = true;
            button.classList.add('is-busy');
            const result = await K.post(journalForm);
            button.disabled = false;
            button.classList.remove('is-busy');

            if (!result.ok) {
                K.toast(result.data.message ?? K.t('collection.journalFailed'), 'error');
                return;
            }

            const list = doc.querySelector('[data-journal-list]');
            const entry = doc.createElement('article');
            entry.className = 'dash-journal__entry fx-in';
            entry.innerHTML = '<p class="dash-journal__entry-time"></p><p class="dash-journal__entry-text"></p>';
            entry.children[0].textContent = result.data.entry.when;
            entry.children[1].textContent = result.data.entry.text;
            glide(list, () => {
                list.prepend(entry);
                list.querySelector('[data-journal-empty]')?.setAttribute('hidden', '');
                [...list.querySelectorAll('.dash-journal__entry')].slice(4).forEach((old) => old.remove());
            });

            area.value = '';
            updateCounter();
            draft.textContent = '';
            try {
                localStorage.removeItem(key);
            } catch {
                /* brak localStorage */
            }
            K.toast(result.data.message, 'success');
        });
    }

    window.KomorebiCollection = { refresh };
})();
