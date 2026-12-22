/**
 * KOMOREBI: rdzeń JavaScriptu (bez bibliotek, progressive enhancement).
 * Wszystko działa też bez JS; skrypt dodaje fetch, toasty i odświeżanie fragmentów.
 */
(() => {
    'use strict';

    const doc = document;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const csrf = () => doc.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    // Teksty skryptów w języku strony: blok JSON `#komorebi-i18n` z components/head.html.php (gałąź `js` katalogu lang/).
    const i18n = (() => {
        try {
            return JSON.parse(doc.getElementById('komorebi-i18n')?.textContent ?? '{}');
        } catch {
            return {};
        }
    })();

    /** Kategoria liczby mnogiej jak Translator::pluralCategory(): pl one/few/many, en one/other. */
    function pluralCategory(count) {
        if (i18n.lang !== 'pl') {
            return count === 1 ? 'one' : 'other';
        }
        if (count === 1) {
            return 'one';
        }
        const tens = count % 100;
        return count % 10 >= 2 && count % 10 <= 4 && (tens < 12 || tens > 14) ? 'few' : 'many';
    }

    /** Tekst dla klucza (np. `validation.required`) z parametrami `{nazwa}`; `count` wybiera formę liczby mnogiej. */
    function t(key, params = {}) {
        let entry = key.split('.').reduce((node, part) => node?.[part], i18n.messages);
        if (entry && typeof entry === 'object' && 'count' in params) {
            entry = entry[pluralCategory(params.count)] ?? entry.other ?? entry.many;
        }
        if (typeof entry !== 'string') {
            return key;
        }
        return entry.replace(/\{(\w+)\}/g, (match, name) => (name in params ? String(params[name]) : match));
    }

    /**
     * Wysyła żądanie z nagłówkami aplikacji; zwraca `{ ok, status, data }`.
     * Wygasła sesja przekierowuje na logowanie, brak sieci pokazuje toast (`quiet: true` go pomija,
     * gdy wywołujący pokazuje błąd sam, np. w panelu podpowiedzi). Anulowanie (`signal`) zwraca `aborted: true`.
     */
    async function request(url, { method = 'GET', body = null, signal = null, quiet = false } = {}) {
        try {
            const response = await fetch(url, {
                method,
                body,
                signal,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf(), Accept: 'application/json' },
            });

            let data = {};
            try {
                data = await response.json();
            } catch {
                data = {};
            }

            // Anulowanie w trakcie czytania odpowiedzi: wynik jest nieaktualny jak przy anulowaniu żądania.
            if (signal?.aborted) {
                return { ok: false, status: 0, data: {}, aborted: true };
            }

            if (response.status === 401 && data.redirect) {
                window.location.href = data.redirect;
            }

            return { ok: response.ok && data.ok !== false, status: response.status, data };
        } catch (error) {
            // Żądanie anulowane przez wywołującego (AbortController): bez toastu, wynik i tak jest nieaktualny.
            if (error.name === 'AbortError') {
                return { ok: false, status: 0, data: {}, aborted: true };
            }
            if (!quiet) {
                toast(t('network.offline'), 'error');
            }
            return { ok: false, status: 0, data: {} };
        }
    }

    function post(form, extra = {}) {
        const body = new FormData(form);
        Object.entries(extra).forEach(([key, value]) => body.set(key, value));

        return request(form.getAttribute('action'), { method: 'POST', body });
    }

    async function fetchDocument(url) {
        const response = await fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });

        if (response.redirected && new URL(response.url).pathname === '/login') {
            window.location.href = '/login';
            throw new Error('session-expired');
        }
        // Strona błędu (np. 503) nie ma szukanych fragmentów: wywołujący pokazuje komunikat albo przeładowuje stronę.
        if (!response.ok) {
            throw new Error(`http-${response.status}`);
        }

        return new DOMParser().parseFromString(await response.text(), 'text/html');
    }

    /** Podmienia fragmenty strony z `nextDoc` (po selektorach); zwraca liczbę podmian. */
    function swap(nextDoc, selectors) {
        let count = 0;
        selectors.forEach((selector) => {
            const current = doc.querySelector(selector);
            const next = nextDoc.querySelector(selector);
            if (current && next) {
                current.replaceWith(next);
                count += 1;
            }
        });

        return count;
    }

    /** Uruchamia animację CSS przez klasę; przy ograniczonym ruchu nie czeka na jej koniec, a wariant bez przesunięć daje CSS. */
    function play(element, className) {
        if (!element) {
            return Promise.resolve();
        }

        element.classList.remove(className);
        void element.offsetWidth;
        element.classList.add(className);

        if (reduceMotion) {
            return Promise.resolve();
        }

        return new Promise((resolve) => {
            // `animationend` dzieci bąbelkuje do elementu, więc liczy się tylko jego własna animacja.
            const finish = (event) => {
                if (event && event.target !== element) {
                    return;
                }
                element.removeEventListener('animationend', finish);
                resolve();
            };
            element.addEventListener('animationend', finish);
            setTimeout(finish, 600);
        });
    }

    // Toasty
    const toasts = () => doc.querySelector('[data-toasts]');

    function toast(message, type = 'success') {
        const host = toasts();
        if (!host) {
            return;
        }

        while (host.children.length >= 4) {
            host.firstElementChild.remove();
        }

        const icon = type === 'error' ? 'error' : type === 'info' ? 'info' : 'check_circle';
        const element = doc.createElement('div');
        element.className = `toast toast--${type}`;
        element.setAttribute('role', 'status');
        element.innerHTML = `<span class="ms" aria-hidden="true">${icon}</span><span class="toast__text"></span>`;
        element.querySelector('.toast__text').textContent = message;
        host.append(element);

        dismissLater(element, 4600);
    }

    function dismissLater(element, delay) {
        setTimeout(() => {
            element.classList.add('is-leaving');
            setTimeout(() => element.remove(), 300);
        }, delay);
    }

    doc.querySelectorAll('[data-toasts] .toast').forEach((element) => dismissLater(element, 4600));

    // Powiadomienia
    const notif = () => doc.querySelector('[data-notif]');
    const UNREAD_KEY = 'komorebi-unread';

    /** Dzwonek dzwoni tylko, gdy przybyło powiadomień od ostatniego razu w tej karcie, a nie przy każdym wejściu na stronę. */
    function announceUnread(count) {
        let known = null;
        try {
            known = sessionStorage.getItem(UNREAD_KEY);
            sessionStorage.setItem(UNREAD_KEY, String(count));
        } catch {
            return;
        }

        if (known === null || count > Number(known)) {
            const trigger = doc.querySelector('.notif__trigger');
            trigger?.classList.remove('is-ringing');
            if (trigger && count > 0) {
                void trigger.offsetWidth;
                trigger.classList.add('is-ringing');
            }
        }
    }

    if (notif()) {
        const badge = doc.querySelector('[data-notif-count]');
        announceUnread(badge && !badge.hidden ? parseInt(badge.textContent, 10) || 0 : 0);
    }

    function applyUnread(count) {
        const badge = doc.querySelector('[data-notif-count]');
        const summary = doc.querySelector('.notif__trigger');
        if (!badge) {
            return;
        }

        badge.textContent = count > 9 ? '9+' : String(count);
        badge.hidden = count <= 0;
        // Plakietka kończy się na „9+”, więc po przeładowaniu strony znana liczba też jest najwyżej 9.
        announceUnread(Math.min(count, 9));
        summary?.setAttribute('aria-label', count > 0 ? t('app.notifications.labelUnread', { count }) : t('app.notifications.label'));
        doc.querySelector('[data-notif-read-all] button')?.toggleAttribute('disabled', count <= 0);
    }

    /** Pobiera aktualny panel powiadomień z serwera i podmienia go, nie zamykając otwartego dzwonka. */
    async function refreshNotifications() {
        const host = notif();
        if (!host) {
            return;
        }

        try {
            const response = await fetch('/notifications', { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
            if (!response.ok) {
                return;
            }

            const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('[data-notif]');
            const panel = host.querySelector('.notif__panel');
            const nextPanel = next?.querySelector('.notif__panel');
            // Podmiana samej zawartości: nowy element panelu odegrałby wejście drugi raz.
            if (panel && nextPanel) {
                panel.replaceChildren(...nextPanel.childNodes);
            }

            const nextBadge = next?.querySelector('[data-notif-count]');
            applyUnread(nextBadge && !nextBadge.hidden ? parseInt(nextBadge.textContent, 10) || 0 : 0);
        } catch {
            /* odświeżenie jest opcjonalne */
        }
    }

    // Zamknięcie dzwonka i menu konta: klik poza panelem lub Escape (z powrotem do przycisku).
    const openPanels = () => doc.querySelectorAll('[data-notif][open], .user-menu[open]');

    doc.addEventListener('click', (event) => {
        openPanels().forEach((open) => {
            if (!open.contains(event.target)) {
                open.removeAttribute('open');
            }
        });
    });

    doc.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        openPanels().forEach((open) => {
            open.removeAttribute('open');
            open.querySelector('summary')?.focus();
        });
    });

    // Otwarcie dzwonka zawsze pokazuje świeże dane.
    doc.addEventListener('toggle', (event) => {
        if (event.target.matches?.('[data-notif]') && event.target.open) {
            refreshNotifications();
        }
    }, true);

    doc.addEventListener('submit', async (event) => {
        const form = event.target;
        const single = form.matches('[data-notif-read]');
        const all = form.matches('[data-notif-read-all]');
        if (!single && !all) {
            return;
        }

        event.preventDefault();
        const result = await post(form);
        if (!result.ok) {
            toast(result.data.message ?? t('network.saveFailed'), 'error');
            return;
        }

        const items = all ? doc.querySelectorAll('.notif__item.is-unread') : [form.closest('.notif__item')];
        items.forEach(markItemRead);
        applyUnread(result.data.unread ?? 0);
    });

    function markItemRead(item) {
        item?.classList.remove('is-unread');
        item?.querySelector('.notif__dot')?.setAttribute('disabled', '');
    }

    // Klik w powiadomienie zapisuje odczyt w tle; keepalive pozwala żądaniu dokończyć się mimo przejścia na inną stronę.
    function markOnOpen(event) {
        const link = event.target.closest?.('.notif__body');
        const item = link?.closest('.notif__item.is-unread');
        const form = item?.querySelector('[data-notif-read]');
        if (!form || (event.type === 'auxclick' && event.button !== 1)) {
            return;
        }

        fetch(form.getAttribute('action'), {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            keepalive: true,
            headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf(), Accept: 'application/json' },
        }).catch(() => {});

        markItemRead(item);
        applyUnread(doc.querySelectorAll('.notif__item.is-unread').length);
    }

    doc.addEventListener('click', markOnOpen);
    doc.addEventListener('auxclick', markOnOpen);

    // Pokaż hasło
    doc.addEventListener('click', (event) => {
        const button = event.target.closest('.auth-input__action');
        if (!button) {
            return;
        }

        const input = button.closest('.input-group')?.querySelector('input');
        if (!input) {
            return;
        }

        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-label', visible ? t('password.hide') : t('password.show'));
        button.setAttribute('aria-pressed', String(visible));
        const icon = button.querySelector('.ms');
        if (icon) {
            icon.textContent = visible ? 'visibility_off' : 'visibility';
        }
        input.focus();
    });

    // Po nieudanym wysłaniu fokus trafia na listę błędów: czytnik ekranu ją odczyta, a widok przewinie się do niej.
    doc.querySelector('[data-error-summary]')?.focus();

    // Poprawione pole przestaje być oznaczone jako błędne, zanim formularz zostanie wysłany ponownie.
    const clearFieldError = (event) => {
        const field = event.target;
        if (!(field instanceof HTMLElement) || field.getAttribute('aria-invalid') !== 'true') {
            return;
        }
        if (field.type === 'checkbox' && !field.checked) {
            return;
        }

        field.removeAttribute('aria-invalid');
        (field.getAttribute('aria-describedby') ?? '').split(/\s+/).filter((id) => id.endsWith('-error')).forEach((id) => {
            doc.getElementById(id)?.setAttribute('hidden', '');
        });
        field.closest('[data-invalid-box]')?.classList.remove('is-invalid');
    };
    doc.addEventListener('input', clearFieldError);
    doc.addEventListener('change', clearFieldError);

    /**
     * Zmniejsza zdjęcie przed wysłaniem (maks. `maxSide` px, JPEG): serwer przyjmuje do 2 MB.
     * Przy błędzie dekodowania zwraca oryginalny plik.
     */
    async function resizeImage(file, maxSide = 1600, quality = 0.86) {
        if (!file.type.startsWith('image/')) {
            return file;
        }

        try {
            const bitmap = await createImageBitmap(file);
            const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
            const canvas = doc.createElement('canvas');
            canvas.width = Math.round(bitmap.width * scale);
            canvas.height = Math.round(bitmap.height * scale);
            canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            bitmap.close?.();

            return await new Promise((resolve) => canvas.toBlob((blob) => resolve(blob ?? file), 'image/jpeg', quality));
        } catch {
            return file;
        }
    }

    // Motyw
    const root = doc.documentElement;
    const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
    const effectiveTheme = () => (['light', 'dark'].includes(root.dataset.theme) ? root.dataset.theme : (systemDark.matches ? 'dark' : 'light'));

    /** Ustawia przyciski motywu zgodnie z motywem widocznym teraz (też systemowym, którego serwer nie zna). */
    function syncThemeToggles() {
        const dark = effectiveTheme() === 'dark';
        doc.querySelectorAll('[data-theme-form] button[name="theme"]').forEach((button) => {
            button.value = dark ? 'light' : 'dark';
            button.setAttribute('aria-pressed', String(dark));
        });
    }

    const THEME_KEY = 'komorebi-theme';

    /** Zapisuje wybór w localStorage (`system` usuwa klucz); prywatny tryb przeglądarki może rzucić wyjątek. */
    function storeTheme(theme) {
        try {
            if (['light', 'dark'].includes(theme)) {
                localStorage.setItem(THEME_KEY, theme);
            } else {
                localStorage.removeItem(THEME_KEY);
            }
        } catch {
            // Bez localStorage zostaje ciasteczko z serwera.
        }
    }

    function applyTheme(theme) {
        root.dataset.theme = theme;
        doc.querySelector('meta[name="color-scheme"]')?.setAttribute('content', ['light', 'dark'].includes(theme) ? theme : 'light dark');
        syncThemeToggles();
    }

    // Prześwity między liśćmi: położenie w ułamkach okna i końcowy promień w ułamkach jego przekątnej.
    const LIGHT_SPOTS = [
        [0.06, 0.14, 0.09], [0.17, 0.33, 0.13], [0.3, 0.12, 0.07], [0.37, 0.42, 0.1], [0.52, 0.24, 0.08],
        [0.09, 0.62, 0.08], [0.24, 0.7, 0.12], [0.44, 0.74, 0.07], [0.58, 0.55, 0.11], [0.7, 0.33, 0.07],
        [0.76, 0.72, 0.1], [0.9, 0.5, 0.08], [0.14, 0.93, 0.1], [0.35, 0.95, 0.08], [0.6, 0.92, 0.11],
        [0.92, 0.9, 0.12], [0.02, 0.4, 0.06], [0.83, 0.1, 0.06],
    ];

    /**
     * Klatki `clip-path` dla plam światła: jedna rośnie z przełącznika na całe okno, mniejsze zapalają się przed jej
     * brzegiem, tym później, im dalej leżą. Promienie rosną liniowo od swojego startu, więc klatki są potrzebne
     * tylko w chwilach startu; krzywą nadaje całej animacji `easing`.
     */
    function lightFrames(x, y) {
        const width = window.innerWidth;
        const height = window.innerHeight;
        const reach = Math.hypot(Math.max(x, width - x), Math.max(y, height - y)) + 2;
        const diagonal = Math.hypot(width, height);
        const spots = [{ x, y, radius: reach, start: 0 }, ...LIGHT_SPOTS.map(([left, top, size]) => {
            const spot = { x: left * width, y: top * height, radius: size * diagonal };
            return { ...spot, start: 0.5 * Math.min(1, Math.hypot(spot.x - x, spot.y - y) / reach) };
        })];

        return [...new Set([...spots.map((spot) => spot.start), 1])].sort((a, b) => a - b).map((offset) => ({
            offset,
            clipPath: `path("${spots.map((spot) => {
                const r = Math.max(0.01, spot.radius * Math.max(0, (offset - spot.start) / (1 - spot.start))).toFixed(2);
                return `M${(spot.x - r).toFixed(2)} ${spot.y.toFixed(2)}a${r} ${r} 0 1 0 ${2 * r} 0a${r} ${r} 0 1 0 ${-2 * r} 0Z`;
            }).join('')}")`,
        }));
    }

    let themeSwitch = null;

    /** Zmienia motyw plamami światła od przełącznika; bez View Transitions i przy ograniczonym ruchu od razu. */
    function switchTheme(theme, toggle) {
        const dusk = effectiveTheme() === 'light';
        root.dataset.themeSwitch = dusk ? 'dusk' : 'dawn';

        if (!doc.startViewTransition || reduceMotion) {
            applyTheme(theme);
            void root.offsetWidth;
            delete root.dataset.themeSwitch;
            return;
        }

        const box = toggle.getBoundingClientRect();
        const frames = lightFrames(box.left + box.width / 2, box.top + box.height / 2);
        toggle.style.viewTransitionName = 'theme-toggle';

        const transition = doc.startViewTransition(() => applyTheme(theme));
        themeSwitch = transition;
        transition.ready.then(() => {
            root.animate(frames, {
                duration: 800,
                easing: 'cubic-bezier(0.77, 0, 0.175, 1)',
                direction: dusk ? 'reverse' : 'normal',
                fill: 'both',
                pseudoElement: `::view-transition-${dusk ? 'old' : 'new'}(root)`,
            });
        }).catch(() => {
            // Pominięte przejście (np. ukryta karta albo szybkie drugie kliknięcie): motyw i tak jest już zmieniony.
        });
        transition.finished.finally(() => {
            // Drugie kliknięcie w trakcie zaczęło nową zmianę i ona sprząta po sobie.
            if (themeSwitch === transition) {
                delete root.dataset.themeSwitch;
                toggle.style.viewTransitionName = '';
            }
        });
    }

    // Skrypt w <head> już nałożył motyw z localStorage; tu tylko przyciski i druga karta.
    syncThemeToggles();
    window.addEventListener('storage', (event) => {
        if (event.key === THEME_KEY || event.key === null) {
            applyTheme(['light', 'dark'].includes(event.newValue) ? event.newValue : 'system');
        }
    });
    // Bez wymuszonego wyboru strona zmienia motyw razem z systemem (CSS robi to sam przez color-scheme).
    systemDark.addEventListener('change', syncThemeToggles);

    doc.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-theme-form]')) {
            return;
        }

        event.preventDefault();
        const previous = root.dataset.theme;
        const next = effectiveTheme() === 'dark' ? 'light' : 'dark';
        // Wybór zgodny z systemem nie jest zapisywany: strona wraca do śledzenia ustawień komputera.
        const choice = next === (systemDark.matches ? 'dark' : 'light') ? 'system' : next;

        switchTheme(choice, form);
        storeTheme(choice);
        // Ciasteczko na serwerze trzyma ten sam wybór dla renderowania bez JS.
        const result = await post(form, { theme: choice });
        if (!result.ok) {
            applyTheme(previous);
            storeTheme(previous);
            toast(result.data.message ?? t('network.themeFailed'), 'error');
        }
    });

    // Język: suwak przesuwa się pod wybrany przycisk (we wszystkich przełącznikach na stronie), a dopiero po ruchu
    // formularz idzie na serwer i strona wraca w nowym języku (przejście między stronami robi View Transitions).
    doc.addEventListener('submit', async (event) => {
        const form = event.target;
        const button = event.submitter;
        if (!form.matches('.lang-switch') || !button?.matches('.lang-switch__option')) {
            return;
        }

        event.preventDefault();
        if (button.getAttribute('aria-current') === 'true' || form.dataset.busy) {
            return;
        }

        form.dataset.busy = '1';
        doc.querySelectorAll('.lang-switch__option').forEach((option) => {
            if (option.value === button.value) {
                option.setAttribute('aria-current', 'true');
            } else {
                option.removeAttribute('aria-current');
            }
        });

        if (!reduceMotion) {
            await sleep(280);
        }

        // submit() pomija przycisk, którym wysłano formularz, więc wybór idzie w ukrytym polu.
        const choice = doc.createElement('input');
        choice.type = 'hidden';
        choice.name = 'lang';
        choice.value = button.value;
        form.append(choice);
        form.submit();
    });

    window.Komorebi = { request, post, fetchDocument, swap, play, toast, sleep, reduceMotion, applyUnread, refreshNotifications, resizeImage, t };
})();
