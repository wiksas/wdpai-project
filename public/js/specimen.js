/**
 * Karta okazu: zdjęcia (dodawanie ze zmniejszeniem, usuwanie), skan kondycji, harmonogram okazu (odhaczanie), udostępnianie.
 * Zabiegi (podlanie) obsługuje collection.js. Wymaga app.js (`window.Komorebi`).
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const doc = document;

    /** Położenie względem sekcji zdjęć, więc zmiana wysokości sekcji nad nią (np. nowy wynik skanu) nie liczy się jako ruch. */
    function offsetInPhotos(element) {
        const origin = doc.querySelector('[data-photos]').getBoundingClientRect();
        const box = element.getBoundingClientRect();

        return { x: box.left - origin.left, y: box.top - origin.top };
    }

    /** Wejście nowego elementu; klasa znika po animacji, bo jej ostatnia klatka blokuje późniejsze przejścia (np. usuwanie). */
    function enter(element) {
        element.classList.add('fx-in');
        element.addEventListener('animationend', () => element.classList.remove('fx-in'), { once: true });
    }

    /**
     * Wykonuje `change` (podmianę sekcji albo usunięcie miniatury): nowe zdjęcia i zadania wchodzą (`fx-in`), a pozostałe
     * miniatury i to, co pod nimi (`data-glide`), dojeżdżają na nowe miejsce. Znane miniatury zostają tymi samymi
     * elementami, więc obrazy nie wczytują się od nowa. Pole dodawania ma inny klucz, gdy zdjęć nie ma, bo inaczej wygląda.
     */
    function rearrange(change) {
        const known = new Map([...doc.querySelectorAll('[data-glide]')]
            .map((element) => [element.dataset.glide, { element, from: offsetInPhotos(element) }]));
        const tasks = new Set([...doc.querySelectorAll('[data-task-id]')].map((task) => task.dataset.taskId));
        const moreOpen = doc.querySelector('.passport-schedule__more')?.open;

        change();

        // Serwer zawsze zwraca dalsze dni zwinięte; rozwinięte przez użytkownika zostają rozwinięte.
        if (moreOpen) {
            doc.querySelector('.passport-schedule__more')?.setAttribute('open', '');
        }

        doc.querySelectorAll('[data-task-id]').forEach((task) => {
            if (!tasks.has(task.dataset.taskId)) {
                enter(task);
            }
        });

        const staying = [];
        doc.querySelectorAll('[data-glide]').forEach((element) => {
            const entry = known.get(element.dataset.glide);
            if (!entry) {
                enter(element);
                return;
            }
            if (entry.element !== element) {
                entry.element.classList.remove('fx-in');
                element.replaceWith(entry.element);
            }
            staying.push(entry);
        });

        if (K.reduceMotion) {
            return;
        }

        // Trwający dojazd do tego samego miejsca biegnie dalej; gdy cel się zmienił, nowy rusza stamtąd, gdzie element był widoczny.
        const moved = staying.filter(({ element, from }) => {
            const now = offsetInPhotos(element);
            return Math.abs(from.x - now.x) >= 1 || Math.abs(from.y - now.y) >= 1;
        });
        moved.forEach(({ element }) => element.getAnimations().forEach((animation) => animation.id === 'glide' && animation.cancel()));
        const easing = getComputedStyle(doc.documentElement).getPropertyValue('--ease-in-out');
        moved
            .map(({ element, from }) => ({ element, from, to: offsetInPhotos(element) }))
            .forEach(({ element, from, to }) => element.animate(
                { translate: [`${from.x - to.x}px ${from.y - to.y}px`, '0px 0px'] },
                { duration: 240, easing, id: 'glide' },
            ));
    }

    let photoTicket = 0;

    async function refreshPhotos() {
        const mine = ++photoTicket;
        try {
            const next = await K.fetchDocument(location.href);
            // Starsza odpowiedź mogłaby przywrócić zdjęcie usunięte w międzyczasie.
            if (mine === photoTicket) {
                rearrange(() => K.swap(next, ['[data-photos]']));
            }
        } catch {
            /* odświeżenie jest opcjonalne */
        }
    }

    // Dodawanie zdjęcia: wybór pliku od razu wysyła zmniejszoną wersję
    doc.addEventListener('change', async (event) => {
        const input = event.target.closest('[data-photo-input]');
        const form = input?.form;
        const file = input?.files?.[0];
        if (!form || !file) {
            return;
        }

        // Film idzie bez zmian; większy niż 20 MB odrzuci nginx (413) bez czytelnego komunikatu, więc sprawdzamy go tu.
        const video = file.type.startsWith('video/');
        if (video && file.size > 20 * 1024 * 1024) {
            K.toast(K.t('collection.videoTooBig'), 'error');
            input.value = '';
            return;
        }

        const label = form.querySelector('label');
        label?.classList.add('is-busy');

        // Zdjęcie jest zmniejszane do JPEG.
        const body = new FormData(form);
        body.set('photo', video ? file : await K.resizeImage(file), video ? file.name : 'photo.jpg');

        const result = await K.request(form.getAttribute('action'), { method: 'POST', body });
        label?.classList.remove('is-busy');
        input.value = '';

        if (!result.ok) {
            K.toast(result.data.message ?? K.t('collection.photoFailed'), 'error');
            return;
        }

        K.toast(result.data.message, 'success');
        await refreshPhotos();
    });

    // Przytrzymany kosz usuwa zdjęcie bez pytania; krótkie kliknięcie (i klawiatura) otwiera potwierdzenie z <details>.
    const HOLD_TIME = 2000; // tyle trwa wypełnienie kosza w passport.css
    let holdTimer = 0;
    let holding = null;
    let held = null; // kosz po pełnym przytrzymaniu: kliknięcie po puszczeniu nie otwiera już potwierdzenia

    function stopHold() {
        clearTimeout(holdTimer);
        holding?.classList.remove('is-holding');
        holding = null;
    }

    doc.addEventListener('pointerdown', (event) => {
        stopHold();
        held = null;
        const bin = event.target.closest('[data-photo-hold]');
        if (!bin || event.button !== 0 || !event.isPrimary || bin.parentElement.open) {
            return;
        }

        holding = bin;
        bin.classList.add('is-holding');
        holdTimer = setTimeout(() => {
            stopHold();
            held = bin;
            bin.parentElement.querySelector('form').requestSubmit();
        }, HOLD_TIME);
    });
    ['pointerup', 'pointercancel'].forEach((type) => doc.addEventListener(type, stopHold));
    doc.addEventListener('pointerover', (event) => {
        const bin = event.target.closest('[data-photo-hold]');
        if (bin !== holding) {
            stopHold();
        }
        if (bin && bin.title === '') {
            bin.title = K.t('collection.holdDelete');
        }
    });
    doc.addEventListener('contextmenu', (event) => {
        if (holding?.contains(event.target)) {
            event.preventDefault();
        }
    });
    doc.addEventListener('click', (event) => {
        if (held?.contains(event.target)) {
            event.preventDefault();
            held = null;
        }
    });

    // Usuwanie zdjęcia
    doc.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-photo-delete]');
        if (!form) {
            return;
        }

        event.preventDefault();
        const item = form.closest('.passport-photos__item');
        item?.classList.add('is-removing');
        const [result] = await Promise.all([K.post(form), K.sleep(200)]);

        if (!result.ok) {
            item?.classList.remove('is-removing');
            K.toast(result.data.message ?? K.t('collection.deleteFailed'), 'error');
            return;
        }

        K.toast(result.data.message, 'info');
        // Ostatnie zdjęcie znika razem z podmianą sekcji na komunikat o pustej galerii.
        if (item?.nextElementSibling || item?.previousElementSibling) {
            rearrange(() => item.remove());
        }
        await refreshPhotos();
    });

    // Harmonogram okazu: odhaczone zadanie zmienia wygląd od razu, a gdy najnowszy zapis się nie uda, wraca do stanu
    // zapisanego na serwerze (`defaultChecked`).
    const taskSaves = new WeakMap();
    doc.addEventListener('change', (event) => {
        if (event.target.matches?.('.passport-schedule__check')) {
            event.target.form.requestSubmit();
        }
    });

    doc.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-tree-task]');
        if (!form) {
            return;
        }
        event.preventDefault();

        const task = form.closest('[data-task-id]');
        const checkbox = form.querySelector('.passport-schedule__check');
        const done = checkbox.checked;
        task.classList.toggle('is-done', done);

        const saves = taskSaves.get(form) ?? { latest: 0, saved: 0, failed: false };
        taskSaves.set(form, saves);
        const number = ++saves.latest;
        saves.failed = false;

        const result = await K.post(form);
        if (result.ok && number > saves.saved) {
            saves.saved = number;
            checkbox.defaultChecked = done;
        } else if (!result.ok && number === saves.latest) {
            saves.failed = true;
            K.toast(result.data.message ?? K.t('collection.taskFailed'), 'error');
        }

        // Także gdy starszy zapis udał się dopiero po błędzie najnowszego.
        if (saves.failed) {
            checkbox.checked = checkbox.defaultChecked;
            task.classList.toggle('is-done', checkbox.checked);
        }
    });

    // Własny zabieg okazu: podmienia się tylko lista pod formularzem, a dodane zadanie wjeżdża na swoje miejsce.
    doc.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-add-form]');
        if (!form) {
            return;
        }
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        const result = await K.post(form);
        if (!result.ok) {
            button.disabled = false;
            K.toast(result.data.message ?? K.t('schedule.add_failed'), 'error');
            return;
        }

        K.toast(result.data.message, 'success');
        K.refreshNotifications();
        const next = await K.fetchDocument(location.pathname).catch(() => null);
        button.disabled = false;
        if (!next) {
            location.reload();
            return;
        }

        const details = form.closest('[data-add]');
        details.querySelector('summary').focus({ preventScroll: true });
        form.reset();
        // Od razu: przewinięcie do zadania musi znać końcowy układ.
        details.classList.add('is-instant');
        details.open = false;
        rearrange(() => K.swap(next, ['[data-tree-schedule]']));

        const added = doc.querySelector(`[data-task-id="${CSS.escape(result.data.task)}"]`);
        const more = added?.closest('details');
        more?.classList.add('is-instant');
        more?.setAttribute('open', '');
        added?.scrollIntoView({ block: 'nearest', behavior: K.reduceMotion ? 'auto' : 'smooth' });
        more?.classList.remove('is-instant');
        details.classList.remove('is-instant');
    });

    // Skan kondycji: nowe zdjęcie (wybór pliku od razu skanuje) albo zdjęcie już dodane do karty
    async function refreshScan() {
        try {
            const next = await K.fetchDocument(location.pathname);
            rearrange(() => K.swap(next, ['[data-passport-scan]', '[data-photos]', '[data-tree-schedule]']));
        } catch {
            location.reload();
        }
    }

    function setScanning(section, on) {
        section?.classList.toggle('is-scanning', on);
        section?.querySelectorAll('[data-scan-form] button, [data-scan-form] label').forEach((control) => {
            control.toggleAttribute('disabled', on);
            control.classList.toggle('is-busy', on);
        });
        const status = section?.querySelector('[data-scan-status]');
        if (status) {
            status.hidden = !on;
        }
    }

    doc.addEventListener('change', (event) => {
        const input = event.target.closest?.('[data-scan-input]');
        if (input?.files?.length) {
            input.form.requestSubmit();
        }
    });

    doc.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-scan-form]');
        if (!form) {
            return;
        }
        event.preventDefault();

        const body = new FormData(form);
        if (event.submitter?.name === 'photo_id') {
            body.set('photo_id', event.submitter.value);
        }
        const file = body.get('photo');
        if (body.get('photo_id')) {
            body.delete('photo');
        } else if (file instanceof File && file.size > 0) {
            body.set('photo', await K.resizeImage(file), 'photo.jpg');
        } else {
            K.toast(K.t('collection.pickPhoto'), 'error');
            return;
        }

        const section = doc.querySelector('[data-passport-scan]');
        setScanning(section, true);
        doc.querySelector('[data-scan-status]')?.scrollIntoView({ block: 'nearest', behavior: K.reduceMotion ? 'auto' : 'smooth' });
        const result = await K.request(form.getAttribute('action'), { method: 'POST', body });

        if (!result.ok) {
            setScanning(section, false);
            K.toast(result.data.message ?? K.t('collection.scanFailed'), 'error');
            if (body.get('photo')) {
                await refreshScan();
            }
            return;
        }

        K.toast(result.data.message, 'success');
        await refreshScan();
        const fresh = doc.querySelector('[data-passport-scan] .passport-scan__result');
        fresh?.classList.add('is-new');
        fresh?.scrollIntoView({ block: 'nearest', behavior: K.reduceMotion ? 'auto' : 'smooth' });
    });

    doc.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-scan-schedule]');
        if (!form) {
            return;
        }
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        const result = await K.post(form);

        if (!result.ok) {
            button.disabled = false;
            K.toast(result.data.message ?? K.t('collection.stepsFailed'), 'error');
            return;
        }
        K.toast(result.data.message, 'success');
        await refreshScan();
        const scheduled = doc.querySelector('[data-passport-scan] .passport-scan__schedule.is-done');
        if (scheduled) {
            enter(scheduled);
        }
    });

    // Udostępnianie
    doc.addEventListener('click', async (event) => {
        const share = event.target.closest('[data-share]');
        if (!share) {
            return;
        }

        const data = { title: share.dataset.shareTitle ?? doc.title, url: location.href };
        try {
            if (navigator.share) {
                await navigator.share(data);
                return;
            }

            await navigator.clipboard.writeText(data.url);
            K.toast(K.t('collection.linkCopied'), 'info');
        } catch (error) {
            if (error?.name !== 'AbortError') {
                K.toast(K.t('collection.shareFailed'), 'error');
            }
        }
    });
})();
