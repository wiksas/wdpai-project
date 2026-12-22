/**
 * Walidacja formularzy w przeglądarce dla `form[data-validate]` (wymaga app.js, ładowany po nim).
 *
 * Reguły pochodzą z atrybutów pól: required, minlength, maxlength, pattern, type="email", min/max (type="number")
 * oraz `data-match="#id"` (np. powtórzenie hasła). Komunikat: `data-msg-<reguła>` (required, minlength, maxlength,
 * pattern, email, number, min, max, match, bad), a gdy go brak, `data-msg` (jeden komunikat pola, taki jak na
 * serwerze). Grupa przycisków radio to element `[data-field-group]` z identyfikatorem (np. <fieldset>).
 *
 * Bez JS formularze działają jak wcześniej, a serwer i tak sprawdza wszystko. Natywne dymki przeglądarki są
 * wyłączone (`noValidate`), komunikaty pokazuje ten skrypt: pod polem (`<id>-error`) i w liście błędów
 * `[data-error-summary]` u góry formularza.
 *
 * `[data-send-state]` na formularzu dostaje wartość `sending` na czas wysyłania strony (także bez `data-validate`).
 *
 * API dla kolejnych skryptów: `Komorebi.validation.addRule(selector, fn)`, gdzie `fn(field)` zwraca '' albo
 * komunikat (może zwrócić Promise, np. sprawdzenie dostępności loginu), oraz `validateField`, `setError`, `clearError`.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const doc = document;
    const FORM = 'form[data-validate]';
    const SKIPPED_TYPES = ['hidden', 'submit', 'button', 'reset', 'image'];
    // Ten sam warunek co FILTER_VALIDATE_EMAIL w PHP dla typowych adresów: kropka w domenie, bez polskich znaków.
    const EMAIL = /^(?=[^@]{1,64}@)[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?$/;

    // Komunikaty z katalogu tłumaczeń (Komorebi.t, gałąź js.validation); pole może je nadpisać atrybutem data-msg.
    const t = K.t;
    const DEFAULT_MESSAGES = {
        required: () => t('validation.required'),
        minlength: (field) => t('validation.minlength', { count: field.minLength }),
        maxlength: (field) => t('validation.maxlength', { count: field.maxLength }),
        pattern: () => t('validation.pattern'),
        email: () => t('validation.email'),
        number: () => t('validation.number'),
        min: (field) => t('validation.min', { min: field.min }),
        max: (field) => t('validation.max', { max: field.max }),
        match: () => t('validation.match'),
        bad: () => t('validation.bad'),
    };

    const customRules = [];
    const live = new WeakSet();        // pole pokazało już błąd: sprawdzamy je przy każdym wpisanym znaku
    const touched = new WeakSet();     // użytkownik zmienił wartość
    const tickets = new WeakMap();     // numer ostatniego sprawdzenia (odrzuca spóźnione wyniki reguł async)
    const checkedValues = new WeakMap();
    const approved = new WeakSet();    // formularz sprawdzony asynchronicznie, wysyłany ponownie
    const pending = new WeakSet();     // formularz czeka na wynik reguły asynchronicznej
    const patterns = new Map();

    /** Element, który dostaje komunikat: samo pole albo grupa `[data-field-group]` dla przycisków radio. */
    function controlOf(field) {
        if (field.matches('[data-field-group]')) {
            return field;
        }

        return field.type === 'radio' ? field.closest('[data-field-group]') ?? field : field;
    }

    const isGroup = (control) => control.matches('[data-field-group]');
    const inputsOf = (control) => (isGroup(control) ? [...control.querySelectorAll('input[type="radio"]')] : [control]);
    const textOf = (field) => (field.type === 'password' ? field.value : field.value.trim());
    const length = (value) => [...value].length; // jak mb_strlen na serwerze: znaki, nie jednostki UTF-16

    function valueKey(control) {
        if (isGroup(control)) {
            return inputsOf(control).find((input) => input.checked)?.value ?? '';
        }
        if (control.type === 'checkbox' || control.type === 'radio') {
            return String(control.checked);
        }

        return control.type === 'file' ? [...control.files].map((file) => file.name).join('|') : control.value;
    }

    /** Wyrażenie z atrybutu pattern, kotwiczone jak w przeglądarce (flaga v, starsze przeglądarki: u). */
    function patternOf(field) {
        const source = field.pattern;
        if (!patterns.has(source)) {
            let regex = null;
            try {
                regex = new RegExp(`^(?:${source})$`, 'v');
            } catch {
                try {
                    regex = new RegExp(`^(?:${source})$`, 'u');
                } catch {
                    regex = null;
                }
            }
            patterns.set(source, regex);
        }

        return patterns.get(source);
    }

    /** Nazwa pierwszej niespełnionej reguły z atrybutów HTML albo ''. */
    function failedRule(control) {
        if (isGroup(control)) {
            const radios = inputsOf(control);
            return radios.some((radio) => radio.required) && !radios.some((radio) => radio.checked) ? 'required' : '';
        }

        const field = control;
        if (field.type === 'checkbox' || field.type === 'radio') {
            return field.required && !field.checked ? 'required' : '';
        }
        if (field.type === 'file') {
            return field.required && field.files.length === 0 ? 'required' : '';
        }
        if (field.dataset.match) {
            // Jak na serwerze: liczy się tylko zgodność z polem wzorcowym (puste oba = brak błędu tego pola).
            const source = doc.querySelector(field.dataset.match);
            return source && field.value !== source.value ? 'match' : '';
        }
        if (field.validity?.badInput) {
            return field.type === 'number' ? 'number' : 'bad';
        }

        const value = textOf(field);
        if (value === '') {
            return field.required ? 'required' : '';
        }

        const size = length(value);
        if (field.minLength > 0 && size < field.minLength) {
            return 'minlength';
        }
        if (field.maxLength > 0 && size > field.maxLength) {
            return 'maxlength';
        }
        if (field.type === 'email' && !EMAIL.test(value)) {
            return 'email';
        }
        if (field.type === 'number') {
            // Jak ctype_digit na serwerze: same cyfry (bez 1e2, 5.0), dopiero potem zakres.
            if (field.step !== 'any' && !/^-?\d+$/.test(value)) {
                return 'number';
            }
            const number = Number(value);
            if (!Number.isFinite(number)) {
                return 'number';
            }
            if (field.min !== '' && number < Number(field.min)) {
                return 'min';
            }
            if (field.max !== '' && number > Number(field.max)) {
                return 'max';
            }
        }
        if (field.pattern && patternOf(field) && !patternOf(field).test(value)) {
            return 'pattern';
        }

        return '';
    }

    function messageFor(control, rule) {
        const key = `msg${rule.charAt(0).toUpperCase()}${rule.slice(1)}`;
        return control.dataset[key] ?? control.dataset.msg ?? DEFAULT_MESSAGES[rule](control);
    }

    /** Komunikat błędu albo '' (string) lub Promise z nim, gdy pasuje reguła asynchroniczna. */
    function check(control) {
        const rule = failedRule(control);
        if (rule !== '') {
            return messageFor(control, rule);
        }

        const pending = [];
        for (const { selector, fn } of customRules) {
            if (!control.matches(selector)) {
                continue;
            }
            const result = fn(control);
            if (result && typeof result.then === 'function') {
                pending.push(result);
            } else if (result) {
                return String(result);
            }
        }

        if (pending.length === 0) {
            return '';
        }

        // Reguła, która się wysypie (np. brak sieci), nie blokuje formularza: rozstrzygnie serwer.
        return Promise.all(pending.map((promise) => Promise.resolve(promise).catch(() => '')))
            .then((results) => String(results.find(Boolean) ?? ''));
    }

    /** Sprawdza element i pokazuje wynik; zwraca komunikat albo Promise z komunikatem. */
    function run(control) {
        const ticket = (tickets.get(control) ?? 0) + 1;
        tickets.set(control, ticket);
        checkedValues.set(control, valueKey(control));

        const show = (message) => {
            if (tickets.get(control) === ticket) {
                message ? setError(control, message) : clearError(control);
            }
            return message;
        };

        const result = check(control);
        return typeof result === 'string' ? show(result) : result.then(show);
    }

    function describe(element, id, add) {
        const ids = (element.getAttribute('aria-describedby') ?? '').split(/\s+/).filter((token) => token !== '' && token !== id);
        if (add) {
            ids.push(id);
        }
        ids.length > 0 ? element.setAttribute('aria-describedby', ids.join(' ')) : element.removeAttribute('aria-describedby');
    }

    /** Miejsce komunikatu: ramka `[data-invalid-box]`, grupa albo `.field`; przed dodatkami (siła hasła itp.). */
    function placeError(control, error) {
        const container = control.closest('[data-invalid-box]') ?? (isGroup(control) ? control : control.closest('.field')) ?? control.parentElement;
        const extra = [...container.children].find((child) => child.matches('[data-validation-extra]'));
        extra ? extra.before(error) : container.append(error);
    }

    function setError(field, message) {
        const control = controlOf(field);
        const id = `${control.id}-error`;
        let error = doc.getElementById(id);
        if (!error) {
            error = doc.createElement('p');
            error.id = id;
            error.className = control.closest(FORM)?.dataset.errorClass ?? 'field-error';
            placeError(control, error);
        }

        const icon = doc.createElement('span');
        icon.className = 'ms';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = 'error';
        error.replaceChildren(icon, doc.createTextNode(String(message)));
        error.hidden = false;

        describe(control, id, true);
        inputsOf(control).forEach((input) => input.setAttribute('aria-invalid', 'true'));
        control.closest('[data-invalid-box]')?.classList.add('is-invalid');
        live.add(control);
    }

    function clearError(field) {
        const control = controlOf(field);
        const id = `${control.id}-error`;
        doc.getElementById(id)?.remove();
        describe(control, id, false);
        inputsOf(control).forEach((input) => input.removeAttribute('aria-invalid'));
        control.closest('[data-invalid-box]')?.classList.remove('is-invalid');
    }

    function validateField(field) {
        return Promise.resolve(run(controlOf(field)));
    }

    function addRule(selector, fn) {
        customRules.push({ selector, fn });
    }

    /** Pola formularza do sprawdzenia (po jednym elemencie na grupę radio); pola bez id są pomijane. */
    function controlsOf(form) {
        const controls = new Set();
        [...form.elements].forEach((element) => {
            if (!element.matches('input, select, textarea') || SKIPPED_TYPES.includes(element.type) || element.disabled) {
                return;
            }
            const control = controlOf(element);
            if (control.id) {
                controls.add(control);
            }
        });

        return [...controls];
    }

    function labelOf(control) {
        if (control.dataset.label) {
            return control.dataset.label;
        }
        const label = isGroup(control) ? control.querySelector('legend') : control.labels?.[0];

        return (label?.textContent ?? control.name).replace(/\s+/g, ' ').trim();
    }

    /** Buduje listę błędów u góry formularza (wzór z widoku: `[data-summary-title]`, `[data-summary-list]`). */
    function showSummary(form, failures) {
        const summary = form.querySelector('[data-error-summary]');
        const list = summary?.querySelector('[data-summary-list]');
        if (!summary || !list) {
            const first = failures[0].control;
            (isGroup(first) ? inputsOf(first)[0] : first)?.focus();
            return;
        }

        const title = summary.querySelector('[data-summary-title]');
        if (title) {
            title.textContent = `${summary.dataset.lead ?? t('validation.notSent')} ${t('validation.fix', { count: failures.length })}`;
        }

        list.replaceChildren(...failures.map(({ control, message }) => {
            const item = doc.createElement('li');
            const link = doc.createElement('a');
            link.href = `#${control.id}`;
            link.textContent = `${labelOf(control)}:`;
            item.append(link, doc.createTextNode(` ${message}`));
            return item;
        }));

        // Wcześniejszy komunikat serwera (np. „Nieprawidłowy login lub hasło.”) nie dotyczy już tej próby.
        form.querySelectorAll('[role="alert"]:not([data-error-summary])').forEach((alert) => {
            alert.hidden = true;
        });
        summary.hidden = false;
        summary.focus();
    }

    function hideSummary(form) {
        const summary = form.querySelector('[data-error-summary]');
        if (summary) {
            summary.hidden = true;
        }
    }

    let sendingTimer = 0;

    /**
     * Wskaźnik wysyłania dla formularzy z `[data-send-state]` (wygląd w CSS strony); nie wpływa na walidację.
     * Przerwane wysyłanie (przycisk Stop) nie daje zdarzenia, więc wskaźnik gaśnie sam po minucie.
     */
    function markSending(form, sending) {
        if (form.dataset.sendState === undefined) {
            return;
        }
        form.dataset.sendState = sending ? 'sending' : '';
        clearTimeout(sendingTimer);
        if (sending) {
            sendingTimer = setTimeout(() => markSending(form, false), 60000);
        }
    }

    function blockSubmit(event) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }

    function finish(form, results) {
        const failures = results.filter(({ message }) => message !== '');
        if (failures.length > 0) {
            showSummary(form, failures);
            return false;
        }

        hideSummary(form);
        return true;
    }

    // Wysłanie: faza przechwytywania na dokumencie, żeby błędny formularz nie trafił do skryptów stron (fetch).
    doc.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches(FORM)) {
            return;
        }
        if (approved.has(form)) {
            approved.delete(form);
            return;
        }
        // Trwa sprawdzanie asynchroniczne: kolejne kliknięcia nie startują drugiego sprawdzenia ani wysłania.
        if (pending.has(form)) {
            blockSubmit(event);
            return;
        }

        const controls = controlsOf(form);
        const results = controls.map((control) => ({ control, message: run(control) }));
        if (results.every(({ message }) => typeof message === 'string')) {
            if (!finish(form, results)) {
                blockSubmit(event);
            }
            return;
        }

        // Reguła asynchroniczna: wstrzymaj wysłanie, a po sprawdzeniu wyślij ponownie tym samym przyciskiem.
        // Wartość zmieniona w trakcie sprawdzania nie przechodzi bez kontroli: wtedy formularz czeka na ponowne wysłanie.
        blockSubmit(event);
        pending.add(form);
        markSending(form, true);
        const submitter = event.submitter;
        const snapshot = controls.map(valueKey);
        Promise.all(results.map(async ({ control, message }) => ({ control, message: await message }))).then((settled) => {
            pending.delete(form);
            const unchanged = controls.every((control, index) => valueKey(control) === snapshot[index]);
            if (finish(form, settled) && unchanged) {
                approved.add(form);
                submitter ? form.requestSubmit(submitter) : form.requestSubmit();
            } else {
                markSending(form, false);
            }
        });
    }, true);

    doc.addEventListener('submit', (event) => {
        if (!event.defaultPrevented && event.target instanceof HTMLFormElement) {
            markSending(event.target, true);
        }
    });

    // Powrót przyciskiem wstecz przywraca stronę z pamięci razem ze stanem wysyłania.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            doc.querySelectorAll('[data-send-state="sending"]').forEach((form) => markSending(form, false));
        }
    });

    const fieldFrom = (target) => (target instanceof HTMLElement && target.matches('input, select, textarea') && target.closest(FORM) ? target : null);
    const dependentsOf = (field) => (field.id
        ? [...field.closest(FORM).querySelectorAll('[data-match]')].filter((other) => other.dataset.match === `#${field.id}`)
        : []);

    // Listenery na dokumencie działają po app.js (ładowanym wcześniej), który przy wpisywaniu chowa błędy serwera.
    doc.addEventListener('input', (event) => {
        const field = fieldFrom(event.target);
        if (!field) {
            return;
        }

        touched.add(field);
        const control = controlOf(field);
        if (live.has(control)) {
            run(control);
        }
        dependentsOf(field).filter((dependent) => live.has(dependent)).forEach(run);
        updateCounter(field);
        updateStrength(field);
        updateLowercase(field);
    });

    doc.addEventListener('change', (event) => {
        const field = fieldFrom(event.target);
        if (field) {
            run(controlOf(field));
        }
    });

    doc.addEventListener('focusout', (event) => {
        const field = fieldFrom(event.target);
        if (!field || field.type === 'checkbox' || field.type === 'radio' || field.type === 'file') {
            return;
        }

        const control = controlOf(field);
        const pristineEmpty = !touched.has(field) && !live.has(control) && field.value === '';
        if (!pristineEmpty && checkedValues.get(control) !== valueKey(control)) {
            run(control);
        }
    });

    // Link z listy błędów przenosi fokus do pola (dla grupy: do zaznaczonej albo pierwszej opcji).
    doc.addEventListener('click', (event) => {
        const link = event.target.closest?.('[data-error-summary] a[href^="#"]');
        if (!link || !link.closest(FORM)) {
            return;
        }

        const target = doc.getElementById(decodeURIComponent(link.hash.slice(1)));
        const input = target?.matches('input, select, textarea')
            ? target
            : target?.querySelector('input:checked') ?? target?.querySelector('input, select, textarea');
        if (!input) {
            return;
        }

        event.preventDefault();
        (target.closest('[data-invalid-box], .field') ?? target).scrollIntoView({ block: 'center', behavior: K.reduceMotion ? 'auto' : 'smooth' });
        input.focus({ preventScroll: true });
    });

    // Licznik znaków pod polem tekstowym z maxlength: ogłaszany czytnikowi ekranu dopiero blisko limitu.
    function updateCounter(field) {
        const counter = field.id ? doc.getElementById(`${field.id}-counter`) : null;
        if (!counter) {
            return;
        }

        const max = field.maxLength;
        const used = field.value.length;
        const near = used >= Math.floor(max * 0.9);
        counter.querySelector('[data-counter-value]').textContent = `${used} / ${max}`;
        counter.classList.toggle('is-near', near);
        counter.classList.toggle('is-full', used >= max);
        near ? counter.setAttribute('aria-live', 'polite') : counter.removeAttribute('aria-live');
    }

    function addCounter(field) {
        if (!field.id || doc.getElementById(`${field.id}-counter`)) {
            return;
        }

        const counter = doc.createElement('p');
        counter.className = 'field-counter';
        counter.id = `${field.id}-counter`;
        const value = doc.createElement('span');
        value.dataset.counterValue = '';
        const unit = doc.createElement('span');
        unit.className = 'visually-hidden';
        unit.textContent = ` ${t('validation.counterUnit')}`;
        counter.append(value, unit);
        field.after(counter);
        describe(field, counter.id, true);
        updateCounter(field);
    }

    // Siła hasła: informacja, nie blokada (serwer wymaga tylko 8–128 znaków).
    const STRENGTH_CRITERIA = [
        ['length', (value) => length(value) >= 8],
        ['cases', (value) => /\p{Ll}/u.test(value) && /\p{Lu}/u.test(value)],
        ['digit', (value) => /\d/.test(value)],
        ['special', (value) => /[^\p{L}\p{N}\s]/u.test(value)],
    ];
    const STRENGTH_LEVELS = ['none', 'weak', 'medium', 'strong'];

    function addStrength(field) {
        const block = field.dataset.strength || 'strength';
        const meter = doc.createElement('div');
        meter.className = block;
        meter.id = `${field.id}-strength`;
        meter.dataset.validationExtra = '';
        meter.dataset.level = '0';

        const bar = doc.createElement('span');
        bar.className = `${block}__bar`;
        bar.setAttribute('aria-hidden', 'true');
        bar.append(...[1, 2, 3].map(() => doc.createElement('span')));

        const label = doc.createElement('p');
        label.className = `${block}__label`;
        label.setAttribute('aria-live', 'polite');

        const list = doc.createElement('ul');
        list.className = `${block}__list`;
        list.append(...STRENGTH_CRITERIA.map(([key]) => {
            const item = doc.createElement('li');
            const icon = doc.createElement('span');
            icon.className = 'ms';
            icon.setAttribute('aria-hidden', 'true');
            const state = doc.createElement('span');
            state.className = 'visually-hidden';
            item.append(icon, state, doc.createTextNode(t(`strength.criteria.${key}`)));
            return item;
        }));

        meter.append(bar, label, list);
        (field.closest('.field') ?? field.parentElement).append(meter);
        updateStrength(field);
    }

    function updateStrength(field) {
        const meter = field.id && field.dataset.strength !== undefined ? doc.getElementById(`${field.id}-strength`) : null;
        if (!meter) {
            return;
        }

        const value = field.value;
        const met = STRENGTH_CRITERIA.map(([, test]) => test(value));
        const score = met.filter(Boolean).length;
        let level = 0;
        if (value !== '') {
            level = !met[0] || score <= 1 ? 1 : score === 4 ? 3 : 2;
        }

        meter.dataset.level = String(level);
        const label = meter.querySelector('[aria-live]');
        const text = t('strength.label', { level: t(`strength.levels.${STRENGTH_LEVELS[level]}`) });
        if (label.textContent !== text) {
            label.textContent = text;
        }

        meter.querySelectorAll('li').forEach((item, index) => {
            item.dataset.met = String(met[index]);
            item.querySelector('.ms').textContent = met[index] ? 'check_circle' : 'radio_button_unchecked';
            item.querySelector('.visually-hidden').textContent = met[index] ? t('strength.met') : t('strength.missing');
        });
    }

    // Podgląd zapisu małymi literami (np. login): widoczny tylko, gdy wpisano wielkie litery.
    function addLowercase(field) {
        const hint = doc.createElement('p');
        hint.className = doc.getElementById(`${field.id}-hint`)?.className || 'field-hint';
        hint.id = `${field.id}-normalized`;
        hint.dataset.validationExtra = '';
        hint.hidden = true;
        hint.append(doc.createTextNode(`${field.dataset.lowercaseHint} `), doc.createElement('strong'));
        (field.closest('.field') ?? field.parentElement).append(hint);
        updateLowercase(field);
    }

    function updateLowercase(field) {
        const hint = field.id && field.dataset.lowercaseHint !== undefined ? doc.getElementById(`${field.id}-normalized`) : null;
        if (!hint) {
            return;
        }

        const value = field.value.trim();
        const lower = value.toLowerCase();
        const show = value !== lower;
        hint.querySelector('strong').textContent = lower;
        hint.hidden = !show;
        describe(field, hint.id, show);
    }

    function init(form) {
        form.noValidate = true;
        // Pola oznaczone przez serwer sprawdzamy na żywo od pierwszego znaku; samo wyjście z pola bez zmiany
        // wartości nie zdejmuje błędu serwera (np. zajęty login, którego reguły przeglądarki nie znają).
        form.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
            const control = controlOf(field);
            live.add(control);
            checkedValues.set(control, valueKey(control));
        });
        form.querySelectorAll('textarea[maxlength]').forEach(addCounter);
        form.querySelectorAll('input[data-strength]').forEach(addStrength);
        form.querySelectorAll('input[data-lowercase-hint]').forEach(addLowercase);
    }

    doc.querySelectorAll(FORM).forEach(init);

    // Wartości ustawione skryptem (np. wyczyszczony formularz po zapisie) nie wywołują `input`: odśwież przy otwarciu.
    doc.addEventListener('toggle', (event) => {
        if (event.target instanceof HTMLDetailsElement && event.target.open) {
            event.target.querySelectorAll(`${FORM} textarea[maxlength]`).forEach(updateCounter);
        }
    }, true);
    doc.addEventListener('reset', (event) => {
        if (event.target.matches?.(FORM)) {
            setTimeout(() => event.target.querySelectorAll('textarea[maxlength]').forEach(updateCounter));
        }
    });

    K.validation = { validateField, setError, clearError, addRule };
})();
