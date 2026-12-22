/**
 * Klinika: skaner zdjęcia (ocena modelu wizyjnego, awaryjnie analiza barwy), zapis skanu, czat z bazą wiedzy, protokół, filtr gatunków.
 * Wymaga app.js (`window.Komorebi`); bez JS formularze i filtr działają przez zwykły POST/GET.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    if (!K) {
        return;
    }

    const doc = document;
    const t = (key, params) => K.t(`clinic.${key}`, params);
    const LEVELS = Object.fromEntries(['good', 'watch', 'warning', 'critical'].map((level) => [level, {
        label: t(`levels.${level}.label`),
        title: t(`levels.${level}.title`),
    }]));

    /** Zapasowa analiza barwy (zieleń / żółć / brąz-susz) na pomniejszonej kopii, używana tylko gdy model wizyjny jest niedostępny. */
    function analyze(img) {
        const size = 72;
        const canvas = doc.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(img, 0, 0, size, size);
        const { data } = ctx.getImageData(0, 0, size, size);

        let green = 0;
        let yellow = 0;
        let dry = 0;
        for (let i = 0; i < data.length; i += 4) {
            const [r, g, b] = [data[i], data[i + 1], data[i + 2]];
            const max = Math.max(r, g, b);
            const min = Math.min(r, g, b);
            if (max < 40 || max - min < 22) {
                continue; // cień lub szarość (tło, donica)
            }
            if (g >= r * 1.05 && g >= b * 1.15) {
                green++;
            } else if (r > 140 && g > 130 && b < Math.min(r, g) * 0.65) {
                yellow++;
            } else if (r > g * 1.1 && g >= b && r < 190) {
                dry++;
            }
        }

        const plant = green + yellow + dry;
        if (plant < size * size * 0.04) {
            return { vitality: 0, level: 'watch', title: t('noPlant'), noPlant: true };
        }

        const vitality = Math.round(((green + yellow * 0.35 + dry * 0.5) / plant) * 100);
        const level = vitality >= 80 ? 'good' : vitality >= 60 ? 'watch' : vitality >= 40 ? 'warning' : 'critical';

        return { vitality, level, title: LEVELS[level].title, noPlant: false };
    }

    function loadImage(blob) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = () => resolve({ img, url });
            img.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('image'));
            };
            img.src = url;
        });
    }

    // Wybór zdjęcia: podgląd, ocena modelu wizyjnego (albo analiza barwy, gdy model jest niedostępny)
    const form = doc.querySelector('[data-scan-form]');
    const fileInput = doc.querySelector('[data-scan-input]');
    const resultPanel = doc.querySelector('[data-scan-result]');
    // JS sprawdza wybór zdjęcia sam (także upuszczonego), więc natywne `required` blokowałoby wysyłkę.
    if (fileInput) {
        fileInput.required = false;
    }
    let current = null; // { blob, analysis } po zakończonej ocenie
    let lastFile = null;
    let attempt = 0; // numer ostatniego żądania: spóźniona odpowiedź dla starszego zdjęcia jest pomijana

    /** Wynik gaśnie, a dopiero potem zwalnia miejsce; `showResult` w trakcie odwołuje ukrycie. */
    async function hideResult() {
        if (resultPanel.hidden) {
            return;
        }
        resultPanel.classList.add('is-leaving');
        await K.sleep(140);
        if (resultPanel.classList.contains('is-leaving')) {
            resultPanel.classList.remove('is-leaving');
            resultPanel.hidden = true;
        }
    }

    /** Przycisk „do harmonogramu”: ikona i napis zależnie od tego, czy kroki już tam są. */
    function setScheduled(button, done) {
        const icon = button.querySelector('.ms');
        button.classList.toggle('is-done', done);
        icon.textContent = done ? 'check' : 'event_available';
        icon.classList.remove('clinic-tick');
        button.querySelector('[data-result-schedule-label]').textContent = t(done ? 'scheduled' : 'schedule');
        if (done) {
            K.play(icon, 'clinic-tick');
        }
    }

    function fillList(selector, items) {
        const list = resultPanel.querySelector(selector);
        list.replaceChildren(...items.map((text) => {
            const item = doc.createElement('li');
            item.textContent = text;
            return item;
        }));
    }

    function showResult(analysis) {
        resultPanel.dataset.level = analysis.condition;
        resultPanel.querySelector('[data-result-confidence]').textContent = t('confidence', { label: analysis.confidenceLabel });
        resultPanel.querySelector('[data-result-cause]').textContent = analysis.causeLabel;
        resultPanel.querySelector('[data-result-summary]').textContent = analysis.summary;
        fillList('[data-result-observations]', analysis.observations);
        fillList('[data-result-actions]', analysis.actions);
        resultPanel.querySelector('[data-result-verify]').textContent = analysis.verify;
        resultPanel.querySelector('[data-result-verify-row]').hidden = analysis.verify === '';
        const hints = analysis.noteHints ?? [];
        resultPanel.querySelector('[data-result-note-row]').hidden = hints.length === 0;
        fillList('[data-result-note-hints]', hints);

        const schedule = resultPanel.querySelector('[data-result-schedule]');
        schedule.disabled = false;
        setScheduled(schedule, false);
        resultPanel.classList.remove('is-leaving');
        resultPanel.hidden = false;
        K.play(resultPanel, 'is-fresh');
    }

    async function handleFile(file) {
        if (!file || !form) {
            return;
        }
        if (!file.type.startsWith('image/')) {
            K.toast(t('badType'), 'error');
            return;
        }
        const preview = form.querySelector('[data-scan-preview]');
        const summary = form.querySelector('[data-scan-summary]');
        const button = form.querySelector('.clinic-upload__save');

        let loaded;
        try {
            const blob = await K.resizeImage(file);
            loaded = await loadImage(blob);
            loaded.blob = blob;
        } catch {
            K.toast(t('unreadable'), 'error');
            return;
        }

        const samePhoto = file === lastFile;
        lastFile = file;
        const run = ++attempt;
        const colour = analyze(loaded.img);
        current = null;
        button.disabled = true;
        form.querySelector('[data-scan-analysis]').value = '';
        // To samo zdjęcie z innym opisem: poprzedni wynik czeka przygaszony na miejscu, więc układ nie skacze.
        resultPanel.inert = true;
        if (!samePhoto) {
            hideResult();
        }

        const img = preview.querySelector('[data-scan-preview-img]');
        if (img.dataset.url) {
            URL.revokeObjectURL(img.dataset.url);
        }
        img.src = loaded.url;
        img.dataset.url = loaded.url;
        if (!samePhoto && !preview.hidden) {
            K.play(img, 'is-swapped');
        }
        preview.hidden = false;
        delete preview.dataset.level;
        preview.classList.add('is-scanning');
        summary.textContent = t('scanning');

        const body = new FormData();
        body.set('photo', loaded.blob, 'scan.jpg');
        body.set('part', form.querySelector('input[name="part"]:checked')?.value ?? 'leaves');
        body.set('note', form.querySelector('[data-scan-note]')?.value ?? '');
        const [response] = await Promise.all([K.request('/clinic/analyze', { method: 'POST', body }), K.sleep(K.reduceMotion ? 0 : 600)]);
        if (run !== attempt) {
            return;
        }
        preview.classList.remove('is-scanning');
        resultPanel.inert = false;
        if (!response.ok || !response.data.analysis?.plantVisible) {
            hideResult();
        }

        if (response.ok && response.data.analysis) {
            const analysis = response.data.analysis;
            preview.dataset.level = analysis.plantVisible ? analysis.condition : 'none';
            summary.textContent = analysis.plantVisible
                ? t('vitality', { vitality: analysis.vitality, level: LEVELS[analysis.condition].label })
                : `${analysis.summary} ${analysis.actions[0] ?? ''}`.trim();
            if (analysis.plantVisible) {
                showResult(analysis);
            }
            form.querySelector('[data-scan-analysis]').value = JSON.stringify(analysis);
            current = { blob: loaded.blob, analysis: analysis.plantVisible ? analysis : null };
            button.disabled = false;
            return;
        }

        if (response.status === 422) {
            K.toast(response.data.message ?? t('readFailed'), 'error');
            summary.textContent = response.data.message ?? t('readFailed');
            return;
        }

        // Model wizyjny niedostępny: zostaje prosta analiza barwy policzona w przeglądarce.
        preview.dataset.level = colour.noPlant ? 'none' : colour.level;
        const unavailable = response.data.message ?? t('unavailable');
        summary.textContent = colour.noPlant
            ? `${unavailable} ${colour.title}. ${t('closer')}`
            : `${unavailable} ${t('colourOnly', { vitality: colour.vitality, level: LEVELS[colour.level].label })}`;
        form.querySelector('[data-scan-level]').value = colour.level;
        form.querySelector('[data-scan-vitality]').value = String(colour.vitality);
        form.querySelector('[data-scan-title]').value = colour.title;
        current = { blob: loaded.blob, analysis: null };
        button.disabled = false;
    }

    async function refreshScans() {
        try {
            const next = await K.fetchDocument('/clinic');
            const fresh = next.querySelector('[data-scans-list]');
            const list = doc.querySelector('[data-scans-list]');
            if (fresh && list) {
                const link = (row) => row.querySelector('.clinic-scans__item').getAttribute('href');
                const known = new Set(Array.from(list.querySelectorAll('li'), link));
                list.replaceWith(fresh);
                // Nowy skan pojawia się na górze, a starsze zjeżdżają o jego wysokość.
                const added = [...fresh.querySelectorAll('li')].filter((row) => !known.has(link(row)));
                if (added.length > 0) {
                    fresh.style.setProperty('--clinic-row', `${added[0].offsetHeight}px`);
                    added.forEach((row) => K.play(row, 'fx-in'));
                    K.play(fresh, 'is-shifted');
                }
            }
            const count = next.querySelector('[data-scans-count]');
            const own = doc.querySelector('[data-scans-count]');
            if (count && own) {
                own.textContent = count.textContent;
            }
        } catch {
            K.toast(t('refreshFailed'), 'info');
        }
    }

    doc.addEventListener('change', (event) => {
        if (event.target === fileInput) {
            handleFile(fileInput.files?.[0]);
        } else if (event.target.matches?.('.clinic-part__input, [data-scan-note]') && lastFile) {
            handleFile(lastFile);
        }
    });

    // Kroki z oceny trafiają do harmonogramu na dziś tym samym endpointem co protokół ratunkowy.
    doc.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-result-schedule]');
        if (!button || !current?.analysis) {
            return;
        }

        button.disabled = true;
        const body = new FormData();
        current.analysis.actions.forEach((step) => body.append('steps[]', step));
        const treeSelect = form.querySelector('[data-scan-tree]');
        if (treeSelect?.value) {
            body.set('tree', treeSelect.value);
            body.set('label', treeSelect.selectedOptions[0].dataset.name ?? '');
        }
        const result = await K.request('/clinic/protocol', { method: 'POST', body });

        if (!result.ok) {
            button.disabled = false;
            K.toast(result.data.message ?? t('stepsFailed'), 'error');
            return;
        }
        K.toast(result.data.message, 'success');
        setScheduled(button, true);
    });

    doc.addEventListener('dragover', (event) => {
        const zone = event.target.closest?.('[data-dropzone]');
        if (zone) {
            event.preventDefault();
            zone.classList.add('is-drag');
        }
    });
    doc.addEventListener('dragleave', (event) => {
        // Przejście nad ikonę lub tekst wewnątrz strefy to nadal ta sama strefa.
        const zone = event.target.closest?.('[data-dropzone]');
        if (zone && !zone.contains(event.relatedTarget)) {
            zone.classList.remove('is-drag');
        }
    });
    doc.addEventListener('drop', (event) => {
        const zone = event.target.closest?.('[data-dropzone]');
        if (!zone) {
            return;
        }
        event.preventDefault();
        zone.classList.remove('is-drag');
        handleFile(event.dataTransfer?.files?.[0]);
    });

    doc.addEventListener('submit', async (event) => {
        if (event.target !== form) {
            return;
        }
        event.preventDefault();

        if (!current) {
            K.toast(t('pickFirst'), 'error');
            return;
        }
        const button = form.querySelector('.clinic-upload__save');
        const body = new FormData(form);
        body.set('photo', current.blob, 'scan.jpg');

        button.disabled = true;
        const result = await K.request('/clinic/scans', { method: 'POST', body });
        button.disabled = false;

        if (!result.ok) {
            K.toast(result.data.message ?? t('saveFailed'), 'error');
            return;
        }
        K.toast(result.data.message, 'success');
        current = null;
        lastFile = null;
        fileInput.value = '';
        form.querySelector('[data-scan-note]').value = '';
        form.querySelector('[data-scan-analysis]').value = '';
        hideResult();
        await refreshScans();
    });

    // Czat z bazą wiedzy
    const thread = doc.querySelector('[data-chat-thread]');
    // Zapisana rozmowa otwiera się na ostatnich wiadomościach.
    thread?.scrollTo({ top: thread.scrollHeight });

    /** Przewija rozmowę do wiersza: krótki ląduje na dole, a dłuższy od okna pokazuje swój początek. */
    function scrollToRow(row) {
        thread.scrollTo({ top: row.offsetTop - 16, behavior: K.reduceMotion ? 'auto' : 'smooth' });
    }

    function addMessage({ text, meta, user = false, pending = false }) {
        const row = doc.createElement('div');
        row.className = 'clinic-chat__row fx-in' + (user ? ' clinic-chat__row--user' : '') + (pending ? ' is-pending' : '');
        row.innerHTML = '<div class="clinic-chat__message"><p class="clinic-chat__meta"></p><p class="clinic-chat__bubble"></p></div>';
        row.querySelector('.clinic-chat__meta').textContent = meta;
        row.querySelector('.clinic-chat__bubble').textContent = text;
        thread.append(row);
        scrollToRow(row);

        return row;
    }

    /** Odpowiedź zajmuje miejsce dymka „pisze…”: ten sam dymek rośnie do nowego rozmiaru. */
    function answerPending(row, { text, meta }) {
        const bubble = row.querySelector('.clinic-chat__bubble');
        const { offsetWidth: width, offsetHeight: height } = bubble;
        row.classList.remove('is-pending');
        row.querySelector('.clinic-chat__meta').textContent = meta;
        bubble.textContent = text;
        bubble.style.setProperty('--clip-x', `${Math.max(0, bubble.offsetWidth - width)}px`);
        bubble.style.setProperty('--clip-y', `${Math.max(0, bubble.offsetHeight - height)}px`);
        K.play(bubble, 'is-answer');
    }

    doc.addEventListener('submit', async (event) => {
        const chatForm = event.target.closest('[data-chat-form]');
        if (!chatForm || !thread) {
            return;
        }
        event.preventDefault();

        const input = chatForm.querySelector('input[name="q"]');
        const submitter = event.submitter;
        const faq = submitter?.name === 'faq' ? submitter.value : '';
        const question = (faq || input.value).trim();
        if (question.length < 3) {
            K.toast(t('questionShort'), 'error');
            input.focus();
            return;
        }

        const time = new Date().toLocaleTimeString(doc.documentElement.lang || 'pl', { hour: '2-digit', minute: '2-digit' });
        addMessage({ text: question, meta: t('you', { time }), user: true });
        if (!faq) {
            input.value = '';
        }

        const reply = addMessage({ text: t('typing'), meta: t('consultant'), pending: true });

        const body = new FormData();
        body.set('_csrf', chatForm.querySelector('input[name="_csrf"]').value);
        body.set(faq ? 'faq' : 'q', question);

        const result = await K.request('/clinic/ask', { method: 'POST', body });

        if (!result.ok) {
            reply.remove();
            K.toast(result.data.message ?? t('answerFailed'), 'error');
            return;
        }

        const label = result.data.source === 'knowledge' ? t('fromKnowledge') : t('consultant');
        answerPending(reply, { text: result.data.answer, meta: `${label}, ${result.data.time}` });
        if (!result.data.matched && result.data.topics?.length) {
            const topics = doc.createElement('div');
            topics.className = 'clinic-chat__topics fx-in';
            result.data.topics.forEach((topic) => {
                const chip = doc.createElement('button');
                chip.type = 'button';
                chip.className = 'clinic-chat__topic';
                chip.textContent = topic;
                chip.addEventListener('click', () => {
                    input.value = topic;
                    chatForm.requestSubmit();
                });
                topics.append(chip);
            });
            reply.querySelector('.clinic-chat__message').append(topics);
        }
        scrollToRow(reply);
    });

    // Protokół ratunkowy do harmonogramu
    doc.addEventListener('submit', async (event) => {
        const protocolForm = event.target.closest('[data-protocol-form]');
        if (!protocolForm) {
            return;
        }
        event.preventDefault();

        const button = protocolForm.querySelector('button[type="submit"]');
        button.disabled = true;
        const result = await K.post(protocolForm);

        if (!result.ok) {
            button.disabled = false;
            K.toast(result.data.message ?? t('stepsFailed'), 'error');
            return;
        }
        K.toast(result.data.message, 'success');
        // Kroki są już w harmonogramie; przycisk zamienia się w link, żeby nie dodać ich drugi raz.
        const link = doc.createElement('a');
        link.className = 'btn clinic-protocol__button is-done';
        link.href = result.data.href ?? '/schedule';
        link.innerHTML = '<span class="ms" aria-hidden="true">check</span><span></span>';
        link.lastChild.textContent = t('protocolDone');
        button.replaceWith(link);
        K.play(link.firstChild, 'clinic-tick');
        link.focus();
    });

    // Filtr gatunków
    doc.addEventListener('click', (event) => {
        const filter = event.target.closest('[data-archive-filter]');
        if (!filter) {
            return;
        }
        event.preventDefault();

        const value = filter.dataset.archiveFilter;
        doc.querySelectorAll('[data-archive-filter]').forEach((item) => {
            const on = item === filter;
            item.classList.toggle('is-active', on);
            on ? item.setAttribute('aria-current', 'true') : item.removeAttribute('aria-current');
        });
        // Wchodzą tylko karty odsłonięte lub przestawione w siatce; ta, która zostaje na miejscu, stoi.
        const cards = [...doc.querySelectorAll('.clinic-case')];
        const place = (card) => (card.hidden ? '' : `${card.offsetLeft},${card.offsetTop}`);
        const before = cards.map(place);
        // Krótsza lista nie skraca strony, bo przewijanie cofnęłoby się i filtr uciekłby spod kursora.
        const list = doc.querySelector('.clinic-guide__list');
        list.style.minHeight = value === 'all' ? '' : `${list.offsetHeight}px`;
        cards.forEach((card) => {
            card.hidden = value !== 'all' && card.dataset.category !== value;
        });
        const moved = cards.filter((card, index) => !card.hidden && place(card) !== before[index]);
        moved.forEach((card) => K.play(card, 'fx-in'));
        history.replaceState(null, '', value === 'all' ? '/clinic' : `/clinic?species=${value}`);
    });
})();
