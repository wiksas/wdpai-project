/**
 * Wyszukiwarka okazów w górnym pasku: podpowiedzi z `GET /api/collection` bez przeładowania (wymaga app.js).
 *
 * Pole działa jako combobox ARIA 1.2 z listą `role="listbox"`: strzałki przesuwają `aria-activedescendant`,
 * Enter otwiera wybraną pozycję (bez wyboru wysyła formularz), Escape i Tab zamykają panel. Bez JS formularz
 * prowadzi do `/collection?q=`, tak samo jak pozycja „Pokaż wszystkie wyniki”. Na samej `/collection` panelu
 * nie ma: tam collection.js filtruje listę okazów na żywo tym samym polem.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    const form = document.querySelector('[data-live-search]');
    if (!K || !form || location.pathname === form.getAttribute('action')) {
        return;
    }

    const input = form.querySelector('input[name="q"]');
    const panel = form.querySelector('.search-panel');
    const list = panel.querySelector('[role="listbox"]');
    const status = panel.querySelector('[data-search-status]');
    const total = panel.querySelector('[data-search-total]');
    const live = form.querySelector('[data-search-live]');

    const MIN_LENGTH = 2;
    const LIMIT = 6;
    const DELAY = 250;
    const ALERT_STATUSES = ['attention', 'critical'];

    let timer = 0;
    let controller = null;
    let shownQuery = null; // fraza, której wynik jest w panelu (ponowne otwarcie bez nowego żądania)
    let active = -1;

    const plural = (n, one, few, many) => {
        if (n === 1) {
            return one;
        }
        const tens = n % 100;
        return n % 10 >= 2 && n % 10 <= 4 && (tens < 12 || tens > 14) ? few : many;
    };
    const queryOf = () => input.value.trim();
    const allResultsUrl = (query) => `${form.getAttribute('action')}?${new URLSearchParams({ q: query })}`;
    const options = () => [...list.querySelectorAll('[role="option"]')];

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function icon(name, className = 'ms') {
        const node = el('span', className, name);
        node.setAttribute('aria-hidden', 'true');
        return node;
    }

    function open() {
        if (panel.hidden) {
            panel.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
    }

    function close() {
        clearTimeout(timer);
        controller?.abort();
        list.removeAttribute('aria-busy');
        setActive(-1);
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }

    function setActive(index) {
        const items = options();
        active = items.length === 0 ? -1 : index;
        items.forEach((option, i) => option.setAttribute('aria-selected', String(i === active)));
        if (active < 0) {
            input.removeAttribute('aria-activedescendant');
            return;
        }
        input.setAttribute('aria-activedescendant', items[active].id);
        items[active].scrollIntoView({ block: 'nearest' });
    }

    function setStatus(text, kind) {
        status.hidden = text === '';
        status.dataset.kind = kind ?? '';
        status.replaceChildren();
        if (text === '') {
            return;
        }
        if (kind === 'error') {
            status.append(icon('error'));
        }
        status.append(el('span', '', text));
    }

    function setOptions(nodes) {
        nodes.forEach((node, index) => {
            node.id = `${list.id}-option-${index}`;
            node.setAttribute('role', 'option');
            node.setAttribute('aria-selected', 'false');
            node.tabIndex = -1;
        });
        list.replaceChildren(...nodes);
        active = -1;
        input.removeAttribute('aria-activedescendant');
    }

    function setTotal(text) {
        total.hidden = text === '';
        total.textContent = text;
    }

    function announce(text) {
        // Ten sam tekst nie zostałby odczytany ponownie: czyścimy region przed wpisaniem.
        live.textContent = '';
        setTimeout(() => {
            live.textContent = text;
        }, 50);
    }

    function allResultsOption(query, label) {
        const link = el('a', 'search-option search-option--all');
        link.href = allResultsUrl(query);
        link.append(icon('list'), el('span', 'search-option__name', label));
        return link;
    }

    function treeOption(item) {
        const link = el('a', 'search-option');
        link.href = item.url;

        const thumb = el('span', 'search-option__thumb');
        if (item.photo) {
            const img = el('img');
            img.src = item.photo;
            img.alt = '';
            img.width = 40;
            img.height = 40;
            img.decoding = 'async';
            thumb.append(img);
        } else {
            thumb.append(icon('park'));
        }

        const text = el('span', 'search-option__text');
        text.append(
            el('span', 'search-option__name', item.name),
            el('span', 'search-option__meta', [item.commonName, item.style].filter(Boolean).join(' · ')),
        );

        const state = el('span', `search-option__status${ALERT_STATUSES.includes(item.status) ? ' is-alert' : ''}`);
        state.append(el('span', `dot ${ALERT_STATUSES.includes(item.status) ? 'dot--terra' : 'dot--green'}`), el('span', '', item.statusLabel));
        state.firstChild.setAttribute('aria-hidden', 'true');

        link.append(thumb, text, state);
        return link;
    }

    function renderLoading() {
        list.setAttribute('aria-busy', 'true');
        panel.dataset.state = 'loading';
        setStatus('Szukam w kolekcji…', 'loading');
        setOptions([]);
        setTotal('');
        open();
    }

    function renderResults(query, data) {
        const items = Array.isArray(data.items) ? data.items : [];
        const count = Number.isInteger(data.total) ? data.total : items.length;
        panel.dataset.state = items.length > 0 ? 'results' : 'empty';

        if (items.length === 0) {
            const message = `Brak okazów pasujących do „${query}”.`;
            setStatus(message, 'empty');
            setOptions([allResultsOption(query, 'Pokaż wszystkie wyniki')]);
            setTotal('');
            announce(message);
            return;
        }

        const nodes = items.map(treeOption);
        if (count > items.length) {
            nodes.push(allResultsOption(query, 'Pokaż wszystkie wyniki'));
        }
        setStatus('', null);
        setOptions(nodes);
        const summary = count > items.length
            ? `${items.length} z ${count} ${plural(count, 'okazu', 'okazów', 'okazów')}`
            : `${count} ${plural(count, 'okaz', 'okazy', 'okazów')}`;
        setTotal(summary);
        announce(`Znaleziono ${count} ${plural(count, 'okaz', 'okazy', 'okazów')}. Strzałka w dół wybiera wynik.`);
    }

    function errorMessage(result) {
        if (typeof result.data.message === 'string' && result.data.message !== '') {
            return result.data.message;
        }
        if (result.status === 0) {
            return 'Brak połączenia z serwerem.';
        }
        if (result.status === 429) {
            return 'Za dużo wyszukiwań w krótkim czasie. Odczekaj chwilę.';
        }

        return 'Serwer nie odpowiedział poprawnie. Spróbuj za chwilę.';
    }

    function renderError(query, result) {
        const message = errorMessage(result);
        panel.dataset.state = 'error';
        setStatus(message, 'error');

        const retry = el('button', 'search-option search-option--retry');
        retry.type = 'button';
        retry.dataset.retry = '';
        retry.append(icon('refresh'), el('span', 'search-option__name', 'Spróbuj ponownie'));
        // Strona /collection filtruje po stronie serwera, więc działa także, gdy zawiodło API.
        setOptions([retry, allResultsOption(query, 'Pokaż wszystkie wyniki')]);
        setTotal('');
        announce(`${message} Możesz spróbować ponownie.`);
    }

    async function search(query) {
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();
        const { signal } = controller;

        shownQuery = null;
        renderLoading();
        // Błąd pokazuje panel, więc bez globalnego toastu przy każdym wpisanym znaku.
        const result = await K.request(`/api/collection?${new URLSearchParams({ q: query, limit: String(LIMIT) })}`, { signal, quiet: true });
        if (result.aborted || signal.aborted) {
            return;
        }

        list.removeAttribute('aria-busy');
        // 401 z adresem przekierowania: app.js już przenosi na stronę logowania.
        if (result.status === 401 && result.data.redirect) {
            return;
        }

        if (result.ok) {
            shownQuery = query;
            renderResults(query, result.data);
        } else {
            renderError(query, result);
        }
    }

    function schedule() {
        const query = queryOf();
        clearTimeout(timer);
        if ([...query].length < MIN_LENGTH) {
            shownQuery = null;
            close();
            return;
        }

        timer = setTimeout(() => search(query), DELAY);
    }

    function reopen() {
        const query = queryOf();
        if ([...query].length < MIN_LENGTH || !panel.hidden) {
            return;
        }
        query === shownQuery ? open() : search(query);
    }

    input.addEventListener('input', schedule);
    input.addEventListener('focus', () => {
        // Wartość z adresu (/collection?q=) nie otwiera panelu przy wejściu na stronę, dopiero po zmianie.
        if (shownQuery !== null) {
            reopen();
        }
    });
    input.addEventListener('click', reopen);

    input.addEventListener('keydown', (event) => {
        const items = options();
        switch (event.key) {
            case 'ArrowDown':
            case 'ArrowUp': {
                event.preventDefault();
                if (panel.hidden) {
                    reopen();
                    return;
                }
                if (items.length === 0) {
                    return;
                }
                const step = event.key === 'ArrowDown' ? 1 : -1;
                const start = active < 0 ? (step === 1 ? -1 : items.length) : active;
                setActive((start + step + items.length) % items.length);
                return;
            }
            case 'Home':
            case 'End':
                if (!panel.hidden && active >= 0 && items.length > 0) {
                    event.preventDefault();
                    setActive(event.key === 'Home' ? 0 : items.length - 1);
                }
                return;
            case 'Enter':
                if (!panel.hidden && active >= 0) {
                    event.preventDefault();
                    items[active].click();
                }
                // Bez wybranej pozycji Enter wysyła formularz: pełna lista na /collection?q=.
                return;
            case 'Escape':
                if (!panel.hidden) {
                    // Zamyka panel, a wpisana fraza zostaje (type="search" wyczyściłby ją domyślnie).
                    event.preventDefault();
                    close();
                }
                return;
            case 'Tab':
                close();
                return;
            default:
        }
    });

    list.addEventListener('click', (event) => {
        const retry = event.target.closest('[data-retry]');
        if (retry) {
            search(queryOf());
            input.focus();
        }
    });

    // Kliknięcie w pozycję nie zabiera fokusu z pola (aria-activedescendant zostaje spójny).
    list.addEventListener('mousedown', (event) => event.preventDefault());

    document.addEventListener('pointerdown', (event) => {
        if (!panel.hidden && !form.contains(event.target)) {
            close();
        }
    });

    form.addEventListener('focusout', (event) => {
        if (!panel.hidden && event.relatedTarget && !form.contains(event.relatedTarget)) {
            close();
        }
    });

    // Pełne wysłanie formularza (Enter bez wyboru): panel nie zostaje otwarty nad przechodzącą stroną.
    form.addEventListener('submit', close);

    // Powrót przyciskiem „wstecz” (bfcache): panel ze starej wizyty nie wisi otwarty.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            close();
        }
    });
})();
