/**
 * Panel administratora: zmiana roli, blokada i usunięcie konta bez przeładowania strony.
 * Bez JS te same formularze wysyłają zwykły POST (komunikat flash i powrót na listę). Wymaga app.js (`window.Komorebi`).
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const doc = document;
    const STATUS_BADGES = { active: 'badge--green', unverified: 'badge--neutral', blocked: 'badge--terra' };

    /** Wpisuje nowy stan konta z odpowiedzi serwera w wiersz i odwraca akcje formularzy. */
    function applyUser(row, user) {
        row.querySelector('[data-admin-role]').textContent = user.roleLabel;

        const status = row.querySelector('[data-admin-status]');
        status.textContent = user.statusLabel;
        status.classList.remove(...Object.values(STATUS_BADGES));
        status.classList.add(STATUS_BADGES[user.status] ?? 'badge--neutral');

        const roleForm = row.querySelector('[data-admin-form="role"]');
        roleForm.querySelector('[data-admin-next-role]').value = user.role === 'admin' ? 'user' : 'admin';
        roleForm.querySelector('[data-admin-label]').textContent = user.role === 'admin' ? 'Odbierz rolę administratora' : 'Nadaj rolę administratora';

        const blockForm = row.querySelector('[data-admin-form="block"]');
        blockForm.querySelector('[data-admin-next-blocked]').value = user.blocked ? '0' : '1';
        blockForm.querySelector('[data-admin-label]').textContent = user.blocked ? 'Odblokuj' : 'Zablokuj';
    }

    /**
     * Liczniki, lista (np. konto wypadło z filtra roli) i dziennik liczy serwer, więc po zmianie podmieniamy całą sekcję
     * i dziennik z aktualnej strony, a fokus wraca na ten sam przycisk albo, gdy wiersza już nie ma, na nagłówek listy.
     */
    async function refreshList(rowId, formName) {
        try {
            const next = await K.fetchDocument(window.location.href);
            K.swap(next, ['[data-admin-accounts]', '[data-admin-log]']);
        } catch {
            /* odświeżenie jest opcjonalne: zmiana już jest zapisana, a wiersz pokazuje nowy stan */
        }

        const target = doc.querySelector(`[data-admin-row="${rowId}"] [data-admin-form="${formName}"] button[type="submit"]`)
            ?? doc.getElementById('admin-accounts-title');
        target?.focus();
    }

    doc.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-admin-form]');
        if (!form) {
            return;
        }

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (button.getAttribute('aria-busy') === 'true') {
            return;
        }

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const { ok, data } = await K.post(form);
        button.disabled = false;
        button.removeAttribute('aria-busy');

        if (!ok) {
            if (data.message) {
                K.toast(data.message, 'error');
            }
            return;
        }

        const row = form.closest('[data-admin-row]');
        const formName = form.dataset.adminForm;
        if (formName === 'delete') {
            row.remove();
        } else if (data.user) {
            applyUser(row, data.user);
        }

        K.toast(data.message);
        await refreshList(row.dataset.adminRow, formName);
    });
})();
