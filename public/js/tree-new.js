/**
 * Formularz drzewka: zmniejsza wybrane zdjęcie przed wysłaniem, żeby zmieściło się w limicie 2 MB, i wpisuje
 * stanowisko z lokalizacji urządzenia (zaokrąglone do 3 miejsc, ok. 100 m, żeby nie zapisywać dokładnego adresu).
 * Bez JS formularz działa tak samo: duże zdjęcie odrzuci serwer, a współrzędne wpisuje się ręcznie.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const input = document.querySelector('[data-tree-photo]');
    input?.addEventListener('change', async () => {
        const file = input.files?.[0];
        if (!file || !file.type.startsWith('image/')) {
            return;
        }

        const blob = await K.resizeImage(file);
        const transfer = new DataTransfer();
        transfer.items.add(new File([blob], 'photo.jpg', { type: blob.type || 'image/jpeg' }));
        input.files = transfer.files;
    });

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
    if (!locate || !button || !status || !('geolocation' in navigator)) {
        return;
    }

    const ERRORS = {
        1: K.t('collection.geoDenied'),
        2: K.t('collection.geoUnavailable'),
        3: K.t('collection.geoTimeout'),
    };
    const round = (value) => String(Number(value.toFixed(3)));

    locate.hidden = false;
    button.addEventListener('click', () => {
        button.disabled = true;
        status.textContent = K.t('collection.locating');

        navigator.geolocation.getCurrentPosition(
            (position) => {
                latitude.value = round(position.coords.latitude);
                longitude.value = round(position.coords.longitude);
                [latitude, longitude].forEach((field) => K.validation?.validateField(field));
                const decimal = K.t('collection.decimal');
                status.textContent = K.t('collection.located', { lat: latitude.value.replace('.', decimal), lng: longitude.value.replace('.', decimal) });
                button.disabled = false;
            },
            (error) => {
                status.textContent = ERRORS[error.code] ?? ERRORS[2];
                button.disabled = false;
            },
            { enableHighAccuracy: false, timeout: 15000, maximumAge: 600000 },
        );
    });
})();
