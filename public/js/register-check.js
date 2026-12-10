/**
 * Rejestracja: dostępność loginu i adresu e-mail z `GET /api/register/check` przed wysłaniem formularza
 * (wymaga app.js i form-validation.js, ładowany po nich).
 *
 * Reguła asynchroniczna `Komorebi.validation.addRule` startuje dopiero, gdy pole przejdzie reguły z atrybutów HTML.
 * Format i zajętość ocenia serwer (`valid`, `available`, `message`), więc skrypt nie powtarza jego warunków.
 * Wynik dla danej wartości jest zapamiętywany; błąd sieci lub limit zapytań (429) nie blokuje formularza:
 * rozstrzygnie serwer przy wysłaniu.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K?.validation) {
        return;
    }

    const DELAY = 400;
    const UNKNOWN = { message: '', free: false, retry: true };

    // Teksty z katalogu tłumaczeń (Komorebi.t, gałąź js.registerCheck); `taken` tylko gdy serwer nie podał komunikatu.
    const FIELDS = ['login', 'email'].map((param) => ({
        selector: `#register-${param}`,
        param,
        free: K.t(`registerCheck.${param}.free`),
        checking: K.t(`registerCheck.${param}.checking`),
        taken: K.t(`registerCheck.${param}.taken`),
    }));

    /** Komunikat obok podpowiedzi pola (region polite): „Sprawdzam…” albo potwierdzenie z ikoną. */
    function createStatus(field) {
        const status = document.createElement('p');
        status.className = 'auth-available';
        status.id = `${field.id}-available`;
        status.setAttribute('aria-live', 'polite');
        // Błąd pola trafia przed dodatki (data-validation-extra), więc komunikat nie miesza się z błędem.
        status.dataset.validationExtra = '';

        const anchor = document.getElementById(`${field.id}-hint`) ?? field.closest('.input-group') ?? field;
        anchor.after(status);
        return status;
    }

    function setup({ selector, param, free, checking, taken }) {
        const field = document.querySelector(selector);
        if (!field) {
            return;
        }

        const status = createStatus(field);
        const results = new Map(); // wartość -> Promise<{ message, free, retry? }>
        let timer = 0;
        let controller = null;
        let settle = null;
        let statusValue = null;

        function showStatus(value, kind) {
            statusValue = kind ? value : null;
            status.dataset.state = kind ?? '';
            if (!kind) {
                status.replaceChildren();
                return;
            }

            const icon = document.createElement('span');
            icon.className = 'ms';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = kind === 'free' ? 'check_circle' : 'hourglass_top';
            status.replaceChildren(icon, document.createTextNode(kind === 'free' ? free : checking));
        }

        /** Przerywa sprawdzanie poprzedniej wartości; jej wynik nie ma już znaczenia (form-validation go odrzuci). */
        function cancel() {
            clearTimeout(timer);
            controller?.abort();
            settle?.(UNKNOWN);
            settle = null;
        }

        function outcomeOf(result) {
            const info = result.ok ? result.data[param] : null;
            if (!info) {
                return UNKNOWN;
            }
            if (info.valid === false || info.available === false) {
                return { message: info.message || taken, free: false };
            }

            return { message: '', free: info.available === true };
        }

        function lookup(value) {
            cancel();
            const promise = new Promise((resolve) => {
                settle = resolve;
                timer = setTimeout(async () => {
                    // Wartość zmieniła się, a nowa przyszła z pamięci (bez cancel): ten wynik jest już zbędny.
                    if (field.value.trim() !== value) {
                        settle = null;
                        resolve(UNKNOWN);
                        return;
                    }
                    controller = new AbortController();
                    showStatus(value, 'checking');
                    const result = await K.request(`/api/register/check?${new URLSearchParams({ [param]: value })}`, { signal: controller.signal, quiet: true });
                    if (!result.aborted) {
                        if (settle === resolve) {
                            settle = null;
                        }
                        resolve(outcomeOf(result));
                    }
                }, DELAY);
            });

            results.set(value, promise);
            // Wynik nieznany (anulowanie, 429, brak sieci) nie trafia do pamięci: następna próba zapyta ponownie.
            promise.then((outcome) => {
                if (outcome.retry && results.get(value) === promise) {
                    results.delete(value);
                }
            });

            return promise;
        }

        K.validation.addRule(selector, (input) => {
            const value = input.value.trim();
            const promise = results.get(value) ?? lookup(value);

            return promise.then((outcome) => {
                // Pole zmieniło się w trakcie: nie pokazujemy wyniku dla starej wartości.
                if (input.value.trim() === value) {
                    showStatus(value, outcome.free ? 'free' : null);
                }
                return outcome.message;
            });
        });

        // Każda zmiana wartości unieważnia „Login wolny”, zanim reguła sprawdzi nową wartość.
        field.addEventListener('input', () => {
            if (statusValue !== null && field.value.trim() !== statusValue) {
                showStatus(null, null);
            }
        });
    }

    FIELDS.forEach(setup);
})();
