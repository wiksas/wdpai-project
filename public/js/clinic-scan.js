/**
 * Szczegóły skanu (/clinic/scans/{id}): lupa na zdjęciu i ponowna ocena bez przeładowania strony.
 * Wymaga app.js (`window.Komorebi`); bez JS zdjęcie otwiera się w nowej karcie, a formularze działają zwykłym POST.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const doc = document;
    const MAX_SCALE = 6;
    const CLICK_SCALE = 2.5;
    const STEP = 1.5;

    function initZoom(zoom) {
        const link = zoom.querySelector('[data-zoom-link]');
        const img = zoom.querySelector('[data-zoom-img]');
        const tools = zoom.querySelector('[data-zoom-tools]');
        const levelLabel = zoom.querySelector('[data-zoom-level]');
        const hint = doc.querySelector('[data-zoom-hint]');
        if (!link || !img) {
            return;
        }

        let scale = 1;
        let x = 0;
        let y = 0;
        let width = 0;
        let height = 0;
        let drag = null;
        let moved = false;

        tools.hidden = false;
        if (hint) {
            hint.textContent = K.t('clinic.zoomHint');
        }
        // Bez tego przeglądarka zaczyna przeciągać link i przerywa przesuwanie zdjęcia.
        img.draggable = false;
        link.draggable = false;

        // Klasa `is-live` wyłącza przejście: przy przeciąganiu i kółku zdjęcie idzie dokładnie za ręką.
        function move(animate) {
            x = Math.min(0, Math.max(width - width * scale, x));
            y = Math.min(0, Math.max(height - height * scale, y));
            zoom.classList.toggle('is-live', !animate);
            img.style.transform = `translate(${x}px, ${y}px) scale(${scale})`;
        }

        function apply(animate) {
            ({ width, height } = link.getBoundingClientRect());
            move(animate);
            levelLabel.textContent = `${Math.round(scale * 100)}%`;
            zoom.classList.toggle('is-zoomed', scale > 1);
        }

        // Skala zmienia się wokół punktu (cx, cy) we współrzędnych ramki, więc ten punkt zostaje pod kursorem.
        function zoomAt(next, cx, cy, animate = true) {
            const target = Math.min(MAX_SCALE, Math.max(1, next));
            x = cx - (cx - x) * (target / scale);
            y = cy - (cy - y) * (target / scale);
            scale = target;
            apply(animate);
        }

        function center() {
            const { width, height } = link.getBoundingClientRect();
            return [width / 2, height / 2];
        }

        link.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) {
                return;
            }
            event.preventDefault();
            if (moved) {
                moved = false;
                return;
            }
            const rect = link.getBoundingClientRect();
            const pointer = event.detail !== 0; // 0 = Enter: bez przejścia, jak pozostałe klawisze
            if (scale > 1) {
                zoomAt(1, 0, 0, pointer);
            } else {
                const [cx, cy] = pointer ? [event.clientX - rect.left, event.clientY - rect.top] : center();
                zoomAt(CLICK_SCALE, cx, cy, pointer);
            }
        });

        link.addEventListener('pointerdown', (event) => {
            if (drag || scale <= 1 || event.button !== 0) {
                return;
            }
            drag = { id: event.pointerId, startX: event.clientX, startY: event.clientY, originX: x, originY: y };
            moved = false;
            link.setPointerCapture(event.pointerId);
            zoom.classList.add('is-dragging');
        });
        link.addEventListener('pointermove', (event) => {
            if (!drag || event.pointerId !== drag.id) {
                return;
            }
            const dx = event.clientX - drag.startX;
            const dy = event.clientY - drag.startY;
            if (Math.abs(dx) + Math.abs(dy) > 4) {
                moved = true;
            }
            x = drag.originX + dx;
            y = drag.originY + dy;
            move(false);
        });
        const endDrag = (event) => {
            if (drag && event.pointerId === drag.id) {
                drag = null;
                zoom.classList.remove('is-dragging');
            }
        };
        link.addEventListener('pointerup', endDrag);
        link.addEventListener('pointercancel', endDrag);

        // Ctrl + kółko (także szczypanie na gładziku, drobnymi krokami) powiększa; zwykłe kółko nadal przewija stronę.
        link.addEventListener('wheel', (event) => {
            if (!event.ctrlKey) {
                return;
            }
            event.preventDefault();
            const rect = link.getBoundingClientRect();
            const factor = Math.min(1.2, Math.max(1 / 1.2, Math.exp(-event.deltaY * 0.01)));
            zoomAt(scale * factor, event.clientX - rect.left, event.clientY - rect.top, false);
        }, { passive: false });

        // Klawiatura działa bez przejścia: przytrzymany klawisz powtarza krok szybciej, niż trwałby ruch.
        link.addEventListener('keydown', (event) => {
            const pan = { ArrowLeft: [40, 0], ArrowRight: [-40, 0], ArrowUp: [0, 40], ArrowDown: [0, -40] }[event.key];
            if (pan && scale > 1) {
                event.preventDefault();
                x += pan[0];
                y += pan[1];
                apply(false);
            } else if (event.key === '+' || event.key === '=') {
                zoomAt(scale * STEP, ...center(), false);
            } else if (event.key === '-') {
                zoomAt(scale / STEP, ...center(), false);
            } else if (event.key === '0') {
                zoomAt(1, 0, 0, false);
            }
        });

        zoom.querySelector('[data-zoom-in]').addEventListener('click', (event) => zoomAt(scale * STEP, ...center(), event.detail !== 0));
        zoom.querySelector('[data-zoom-out]').addEventListener('click', (event) => zoomAt(scale / STEP, ...center(), event.detail !== 0));
        zoom.querySelector('[data-zoom-reset]').addEventListener('click', (event) => zoomAt(1, 0, 0, event.detail !== 0));
        window.addEventListener('resize', () => apply(false));
    }

    const zoom = doc.querySelector('[data-zoom]');
    if (zoom) {
        initZoom(zoom);
    }

    // Ponowna ocena tego samego zdjęcia: po odpowiedzi podmieniamy nagłówek i wynik, formularz zostaje.
    const form = doc.querySelector('[data-reassess-form]');
    form?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = form.querySelector('[data-reassess-button]');
        const status = form.querySelector('[data-reassess-status]');
        const previous = doc.querySelector('[data-scan-result-box] .clinic-result');
        button.disabled = true;
        status.hidden = false;
        previous.inert = true; // przygaszony wynik: zaraz zastąpi go nowa ocena
        zoom?.classList.add('is-scanning');

        try {
            const result = await K.request(form.action, { method: 'POST', body: new FormData(form) });
            if (!result.ok) {
                K.toast(result.data.message ?? K.t('clinic.reassessFailed'), 'error');
                return;
            }

            K.swap(await K.fetchDocument(location.href), ['[data-scan-head]', '[data-scan-result-box]']);
            K.play(doc.querySelector('[data-scan-result-box] .clinic-result'), 'is-fresh');
            K.toast(result.data.message, 'success');
        } finally {
            button.disabled = false;
            status.hidden = true;
            previous.inert = false;
            zoom?.classList.remove('is-scanning');
        }
    });
})();
