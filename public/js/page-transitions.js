/**
 * Przejścia między stronami (View Transitions MPA, wygląd: sekcje 20 i 22 style.css).
 * Ładowany w <head> bez `defer`: `pagereveal` przychodzi przed pierwszym renderem, a wtedy trzeba już słuchać.
 * Bez wsparcia przeglądarki i przy ograniczonym ruchu strony po prostu się zmieniają.
 */
(() => {
    'use strict';

    const doc = document;
    const root = doc.documentElement;
    const PHOTO_KEY = 'komorebi-vt-photo';
    const LANGUAGE_KEY = 'komorebi-vt-lang';

    const store = (key, value) => {
        try {
            sessionStorage.setItem(key, JSON.stringify(value));
        } catch {
            // Bez sessionStorage zostaje zwykłe przejście strony.
        }
    };

    /** Zwraca zapisaną wartość i ją usuwa: wskazówka dotyczy tylko najbliższej strony. */
    const take = (key) => {
        try {
            const value = sessionStorage.getItem(key);
            sessionStorage.removeItem(key);
            return JSON.parse(value);
        } catch {
            return null;
        }
    };

    // Wspólne zdjęcie: `data-vt` na miniaturze i na dużym zdjęciu ma ten sam klucz, np. `tree-3`.
    let clicked = null;
    doc.addEventListener('click', (event) => {
        clicked = event.target.closest?.('a')?.closest('[data-tree], a') ?? null;
    });

    const PROFILE = 'profile';

    function photoKey(path) {
        if (/^\/profile(?:\/edit)?$/.test(path)) {
            return PROFILE;
        }
        const [, tree, scan, keeper] = path.match(/^\/collection\/(\d+)(?:\/edit)?$|^\/clinic\/scans\/([0-9a-f]+)$|^\/keepers\/(\d+)$/) ?? [];
        if (keeper) {
            return `keeper-${keeper}`;
        }
        return tree ? `tree-${tree}` : (scan ? `scan-${scan}` : null);
    }

    /** Klucz zdjęcia, które jest na obu stronach: na karcie i na jej liście albo w formularzu. */
    function sharedPhoto(from, to) {
        const target = photoKey(to);
        if (target) {
            return target;
        }
        const source = photoKey(from);
        if (source === PROFILE) {
            return null;
        }
        const list = { tree: '/collection', scan: '/clinic', keeper: '/keepers' }[source?.split('-')[0]];
        return list && to === list ? source : null;
    }

    const onScreen = (element) => {
        const box = element.getBoundingClientRect();
        return box.width > 0 && box.bottom > 0 && box.top < window.innerHeight;
    };

    /** Widoczne zdjęcie o tym kluczu; gdy jest kilka, to z klikniętej pozycji. */
    function findPhoto(key) {
        const photos = [...doc.querySelectorAll(`[data-vt="${key}"]`)]
            .filter((element) => (element.matches('img') || element.querySelector('img')) && onScreen(element));
        return photos.find((element) => clicked?.contains(element)) ?? photos[0];
    }

    /** Zdjęcie na stronie, z której się wychodzi. Na profil wchodzi się z menu konta, więc rośnie jego awatar. */
    function leavingPhoto(key) {
        if (key === PROFILE && photoKey(location.pathname) !== PROFILE) {
            return doc.querySelector('.user-menu__trigger .avatar:has(img)');
        }
        // Nowe drzewko nie ma jeszcze numeru: jego zdjęcie to podgląd w formularzu.
        return findPhoto(location.pathname === '/collection/new' ? 'tree-new' : key);
    }

    function namePhoto(element, transition, key) {
        element.style.viewTransitionName = key === PROFILE || key.startsWith('keeper') ? 'vt-avatar' : 'vt-photo';
        transition.finished.finally(() => {
            element.style.viewTransitionName = '';
        });
    }

    // Kierunek: pozycja w menu (w dół lub w górę) albo głębokość w tej samej sekcji (w głąb lub z powrotem).
    function direction(from, to) {
        const links = doc.querySelectorAll(doc.querySelector('.app-nav__link') ? '.app-nav__link' : '.bottom-nav__link');
        const paths = [...links].map((link) => link.getAttribute('href'));
        const place = (path) => paths.findIndex((href) => path === href || (href !== '/' && path.startsWith(`${href}/`)));
        const [start, end] = [place(from), place(to)];
        if (start < 0 || end < 0) {
            return null;
        }
        if (start !== end) {
            return end > start ? 'next' : 'prev';
        }

        const change = to.split('/').length - from.split('/').length;
        return change === 0 ? null : (change > 0 ? 'in' : 'out');
    }

    // Zmiana języka: strona ma ten sam układ, więc wraca do bloku, który był u góry okna.
    const blocks = () => doc.querySelectorAll('main > *, main section, main article, main li');

    doc.addEventListener('submit', (event) => {
        const next = event.submitter;
        if (!event.target.matches('.lang-switch') || !next || next.getAttribute('aria-current') === 'true') {
            return;
        }

        const list = [...blocks()];
        const index = list.findLastIndex((block) => block.getBoundingClientRect().top <= 100);
        store(LANGUAGE_KEY, {
            from: root.lang,
            path: location.pathname,
            index: window.scrollY > 0 ? index : -1,
            top: list[index]?.getBoundingClientRect().top ?? 0,
        });
        // Paski i panel boczny też zmieniają język, więc całe okno jest jednym obrazem.
        root.dataset.langSwitch = '';
    });

    function restoreScroll({ index, top }) {
        const block = index < 0 ? null : blocks()[index];
        if (block) {
            window.scrollBy({ top: block.getBoundingClientRect().top - top, behavior: 'instant' });
        }
    }

    function languageChange() {
        const change = take(LANGUAGE_KEY);
        return change && change.from !== root.lang && change.path === location.pathname ? change : null;
    }

    window.addEventListener('pageswap', (event) => {
        const target = event.activation?.entry?.url;
        if (!event.viewTransition || !target || root.dataset.langSwitch !== undefined) {
            return;
        }

        const to = new URL(target).pathname;
        const key = sharedPhoto(location.pathname, to);
        const photo = key && leavingPhoto(key);
        if (photo) {
            namePhoto(photo, event.viewTransition, key);
            store(PHOTO_KEY, key);
        }
    });

    let revealed = false;

    window.addEventListener('pagereveal', (event) => {
        revealed = true;
        const transition = event.viewTransition;
        const key = take(PHOTO_KEY);
        const language = languageChange();

        if (language) {
            restoreScroll(language);
            if (doc.readyState === 'loading') {
                doc.addEventListener('DOMContentLoaded', () => restoreScroll(language), { once: true });
            }
        }
        if (!transition) {
            return;
        }

        if (language) {
            root.dataset.langSwitch = root.lang === 'en' ? 'forward' : 'back';
            transition.finished.finally(() => {
                delete root.dataset.langSwitch;
            });
            return;
        }

        const photo = key && findPhoto(key);
        if (photo) {
            namePhoto(photo, transition, key);
            transition.types?.add('photo');
            return;
        }

        const from = window.navigation?.activation?.from?.url;
        const type = from && direction(new URL(from).pathname, location.pathname);
        if (type) {
            transition.types?.add(type);
        }
    });

    // Przeglądarka bez `pagereveal`: zostaje samo miejsce przewinięcia po zmianie języka.
    doc.addEventListener('DOMContentLoaded', () => {
        const language = revealed || 'onpagereveal' in window ? null : languageChange();
        if (language) {
            restoreScroll(language);
        }
    });

    // Strona przywrócona z pamięci przeglądarki nie jest już w trakcie zmiany języka.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            delete root.dataset.langSwitch;
        }
    });
})();
