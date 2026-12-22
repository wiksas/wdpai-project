/**
 * Formularz drzewka i edycja profilu: podgląd wybranego lub upuszczonego zdjęcia i zmniejszenie go przed wysłaniem (limit 2 MB),
 * stan wysyłania oraz stanowisko z lokalizacji urządzenia (zaokrąglone do 3 miejsc, ok. 100 m, żeby nie zapisywać
 * dokładnego adresu).
 * Bez JS formularz działa tak samo: duże zdjęcie odrzuci serwer, a współrzędne wpisuje się ręcznie.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const input = document.querySelector('[data-tree-photo]');
    const photo = document.querySelector('[data-photo]');
    const frame = photo?.querySelector('[data-photo-frame]');
    let attempt = 0; // numer ostatniego wyboru: spóźnione zmniejszenie starszego zdjęcia jest pomijane

    const previews = () => [...frame.querySelectorAll('[data-photo-preview]')];
    const discard = (img) => {
        URL.revokeObjectURL(img.src);
        img.remove();
    };

    function hidePreview() {
        const old = previews();
        old.forEach((img) => img.classList.add('is-leaving'));
        setTimeout(() => old.forEach(discard), 200);
    }

    /** Nowe zdjęcie pojawia się nad poprzednim, a stare znika dopiero, gdy jest zasłonięte. */
    async function showPreview(blob, run) {
        const img = new Image();
        img.className = 'treeform-photo__preview';
        img.dataset.photoPreview = '';
        img.alt = frame.dataset.previewAlt;
        img.src = URL.createObjectURL(blob);
        const readable = await img.decode().then(() => true, () => false);

        if (run !== attempt || !readable) {
            URL.revokeObjectURL(img.src);
            if (run === attempt) {
                hidePreview();
            }
            return;
        }

        const old = previews();
        frame.append(img);
        setTimeout(() => old.forEach(discard), 300);
    }

    async function photoChanged() {
        const run = ++attempt;
        const file = input.files?.[0];
        photo.classList.toggle('has-file', Boolean(file));
        if (!file || !file.type.startsWith('image/')) {
            hidePreview();
            return;
        }

        const blob = await K.resizeImage(file, Number(input.dataset.maxSide) || undefined);
        if (run !== attempt) {
            return;
        }
        if (blob !== file) {
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], `${file.name.replace(/\.[^.]*$/, '')}.jpg`, { type: blob.type }));
            input.files = transfer.files;
        }
        showPreview(blob, run);
    }

    if (input && photo && frame) {
        const pick = (files) => {
            input.files = files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };
        input.addEventListener('change', photoChanged);

        photo.querySelector('[data-photo-remove]').addEventListener('click', () => {
            input.focus();
            pick(new DataTransfer().files);
        });

        const hasFile = (event) => event.dataTransfer?.types.includes('Files');
        photo.addEventListener('dragover', (event) => {
            if (hasFile(event)) {
                event.preventDefault();
                photo.classList.add('is-drag');
            }
        });
        photo.addEventListener('dragleave', (event) => {
            if (!photo.contains(event.relatedTarget)) {
                photo.classList.remove('is-drag');
            }
        });
        photo.addEventListener('drop', (event) => {
            photo.classList.remove('is-drag');
            if (!hasFile(event)) {
                return;
            }
            event.preventDefault();
            const file = event.dataTransfer.files[0];
            if (file) {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                pick(transfer.files);
            }
        });
    }

    // Wysyłanie: błędny formularz zatrzymuje wcześniej form-validation.js, więc tu trafia tylko poprawny.
    const form = input?.form;
    const submit = form?.querySelector('[type="submit"]');
    const setSending = (on) => {
        submit?.classList.toggle('is-busy', on);
        submit?.setAttribute('aria-busy', String(on));
    };
    let unlock = 0;
    form?.addEventListener('submit', (event) => {
        if (submit?.classList.contains('is-busy')) {
            event.preventDefault();
            return;
        }
        setSending(true);
        // Przerwane wysyłanie (przycisk Stop) nie daje zdarzenia, więc blokada sama puszcza.
        clearTimeout(unlock);
        unlock = setTimeout(() => setSending(false), 60000);
    });
    // Powrót przyciskiem Wstecz przywraca stronę z pamięci razem ze stanem przycisku.
    window.addEventListener('pageshow', () => setSending(false));

    const latitude = document.getElementById('tree-lat');
    const longitude = document.getElementById('tree-lng');
    if (!latitude || !longitude) {
        return;
    }

    // Jak na serwerze: obie współrzędne albo żadna; komunikat dostaje puste pole.
    K.validation?.addRule('[data-coordinate]', (field) => {
        const other = field === latitude ? longitude : latitude;
        if (field.value.trim() !== '' || other.value.trim() === '') {
            return '';
        }

        return field === latitude
            ? K.t('collection.latitudeMissing')
            : K.t('collection.longitudeMissing');
    });

    const locate = document.querySelector('[data-locate]');
    const button = locate?.querySelector('[data-locate-button]');
    const status = locate?.querySelector('[data-locate-status]');
    if (!locate || !button || !status) {
        return;
    }
    if (!('geolocation' in navigator)) {
        locate.hidden = true;
        return;
    }

    const ERRORS = {
        1: K.t('collection.geoDenied'),
        2: K.t('collection.geoUnavailable'),
        3: K.t('collection.geoTimeout'),
    };
    const round = (value) => String(Number(value.toFixed(3)));

    const announce = (text) => {
        status.textContent = text;
        K.play(status, 'fx-in');
    };
    const setLocating = (on) => {
        button.disabled = on;
        button.classList.toggle('is-busy', on);
    };

    button.addEventListener('click', () => {
        setLocating(true);
        announce(K.t('collection.locating'));

        navigator.geolocation.getCurrentPosition(
            (position) => {
                latitude.value = round(position.coords.latitude);
                longitude.value = round(position.coords.longitude);
                [latitude, longitude].forEach((field) => {
                    K.validation?.validateField(field);
                    K.play(field, 'is-filled');
                });
                const decimal = K.t('collection.decimal');
                announce(K.t('collection.located', { lat: latitude.value.replace('.', decimal), lng: longitude.value.replace('.', decimal) }));
                setLocating(false);
            },
            (error) => {
                announce(ERRORS[error.code] ?? ERRORS[2]);
                setLocating(false);
            },
            { enableHighAccuracy: false, timeout: 15000, maximumAge: 600000 },
        );
    });
})();
