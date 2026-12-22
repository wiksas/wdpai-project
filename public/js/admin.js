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
        roleForm.querySelector('[data-admin-label]').textContent = K.t(user.role === 'admin' ? 'admin.revokeAdmin' : 'admin.grantAdmin');

        const blockForm = row.querySelector('[data-admin-form="block"]');
        blockForm.querySelector('[data-admin-next-blocked]').value = user.blocked ? '0' : '1';
        blockForm.querySelector('[data-admin-label]').textContent = K.t(user.blocked ? 'admin.unblock' : 'admin.block');
    }

    /** Podświetla wiersz i zmienioną wartość (`role` albo `block`, style w admin.css); druga zmiana zaczyna sygnał od nowa. */
    function markChanged(row, formName) {
        delete row.dataset.changed;
        void row.offsetWidth;
        row.dataset.changed = formName;
    }

    /** Wiersz gaśnie (admin.css) i od razu zwalnia miejsce; fokus przechodzi na nagłówek listy. */
    async function removeRow(row) {
        row.classList.add('is-leaving');
        row.inert = true;
        doc.getElementById('admin-accounts-title')?.focus();
        await K.sleep(160);

        const rowsBelow = [];
        for (let below = row.nextElementSibling; below; below = below.nextElementSibling) {
            rowsBelow.push(below);
        }
        await closeGap(rowsBelow, () => row.remove());
    }

    const logTop = () => doc.querySelector('[data-admin-log]').offsetTop;

    /** Wykonuje `update` (usunięcie wiersza), po czym `elements` i dziennik dojeżdżają w górę zamiast przeskoczyć. */
    async function closeGap(elements, update) {
        const before = logTop();
        update();
        const shift = before - logTop();
        if (K.reduceMotion || shift <= 0) {
            return;
        }

        const easing = getComputedStyle(doc.documentElement).getPropertyValue('--ease-in-out').trim();
        await Promise.allSettled([...elements, doc.querySelector('[data-admin-log]')].map((element) => element
            .animate([{ transform: `translateY(${shift}px)` }, { transform: 'none' }], { duration: 240, easing }).finished));
    }

    /**
     * Liczniki i dziennik liczy serwer, więc po zmianie bierzemy je z aktualnej strony. Wiersz zostaje na miejscu, chyba że
     * konto usunięto albo wypadło z filtra roli; fokus wraca na użyty przycisk, a gdy wiersza już nie ma, na nagłówek listy.
     */
    async function refreshList(row, formName) {
        let gone = formName === 'delete';
        // Odświeżenie jest opcjonalne: zmiana już jest zapisana, a wiersz pokazuje nowy stan.
        const fetched = K.fetchDocument(window.location.href).catch(() => null);
        if (gone) {
            await removeRow(row);
        }

        const next = await fetched;
        if (!gone && next && !next.querySelector(`[data-admin-row="${row.dataset.adminRow}"]`)) {
            gone = true;
            await removeRow(row);
        }

        const focusLost = [null, doc.body, doc.getElementById('admin-accounts-title')].includes(doc.activeElement);
        if (next) {
            const empty = !next.querySelector('[data-admin-row]');
            K.swap(next, [empty ? '[data-admin-accounts]' : '#admin-accounts-title', '[data-admin-log]']);
        }

        // Podmieniony nagłówek gubi fokus; gdy w tym czasie wybrano inny element, zostaje tam.
        if (focusLost) {
            (gone
                ? doc.getElementById('admin-accounts-title')
                : row.querySelector(`[data-admin-form="${formName}"] button[type="submit"]`))?.focus();
        }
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
        if (formName !== 'delete' && data.user) {
            applyUser(row, data.user);
            markChanged(row, formName);
        }

        K.toast(data.message);
        await refreshList(row, formName);
    });
})();
