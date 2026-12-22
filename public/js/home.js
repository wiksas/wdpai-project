/**
 * Strona główna: ocena ryzyka liczona na żywo po zmianie parametrów (model orientacyjny, edukacyjny).
 * Bez JS widok pokazuje wynik dla ustawień domyślnych. Wymaga app.js (`window.Komorebi`).
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    const form = document.querySelector('[data-risk-form]');
    if (!K || !form) {
        return;
    }

    const result = document.querySelector('.home-result');
    // Teksty w języku strony: widok podaje je w `data-risk-texts` (gałąź home.risk.script katalogu tłumaczeń).
    const texts = JSON.parse(result.dataset.riskTexts);
    const fill = (template, params) => template.replace(/\{(\w+)\}/g, (match, name) => (name in params ? String(params[name]) : match));

    const scores = {
        species: { 'pinus-thunbergii': 12, 'ulmus-parvifolia': 16, 'ficus-retusa': 8 },
        substrate: { akadama: 14, 'akadama-kiryu': 8, universal: 28 },
        watering: { weekly: 14, 'dry-top': 2, daily: 20 },
        light: { south: 10, east: 4, terrace: 8 },
    };

    const els = {
        badge: document.querySelector('[data-risk-badge]'),
        value: document.querySelector('[data-risk-value]'),
        bar: document.querySelector('[data-risk-bar]'),
        progress: document.querySelector('[data-risk-progress]'),
        text: document.querySelector('[data-risk-text]'),
        alert: document.querySelector('.home-result__alert'),
        actionTitle: document.querySelector('[data-risk-action-title]'),
        action: document.querySelector('[data-risk-action]'),
        parts: document.querySelectorAll('[data-risk-part]'),
        result,
    };
    let frame = 0;

    /** Liczba idzie razem z paskiem (500 ms, ta sama krzywa); kolejna zmiana rusza z wartości widocznej na ekranie. */
    function tween(to) {
        cancelAnimationFrame(frame);
        const from = Number(els.value.textContent) || 0;
        if (K.reduceMotion || from === to) {
            els.value.textContent = String(to);
            return;
        }
        const start = performance.now();
        const step = (now) => {
            const t = Math.min(1, Math.max(0, (now - start) / 500));
            els.value.textContent = String(Math.round(from + (to - from) * (1 - (1 - t) ** 5)));
            if (t < 1) {
                frame = requestAnimationFrame(step);
            }
        };
        frame = requestAnimationFrame(step);
    }

    /** Wstawia tylko zmieniony tekst; trwające wejście biegnie dalej, więc szybkie zmiany nie zaczynają go od nowa. */
    function setText(element, text, block = element) {
        if (element.textContent === text) {
            return;
        }
        element.textContent = text;
        if (!block.getAnimations().some((animation) => ['home-swap', 'fx-fade'].includes(animation.animationName) && animation.playState === 'running')) {
            K.play(block, 'is-swapped');
        }
    }

    function update() {
        const data = new FormData(form);
        const picked = Object.keys(scores).map((key) => ({ key, score: scores[key][data.get(key)], note: texts.notes[key][data.get(key)] }));
        const score = Math.max(0, Math.min(100, picked.reduce((sum, item) => sum + (item.score ?? 0), 0)));
        const level = score < 30 ? 'low' : score < 60 ? 'mid' : 'high';

        els.badge.textContent = texts.levels[level];
        els.result.dataset.level = level;
        els.bar.style.setProperty('--value', `${score}%`);
        els.progress.setAttribute('aria-valuenow', String(score));
        tween(score);

        els.parts.forEach((part) => {
            const item = picked.find((entry) => entry.key === part.dataset.riskPart);
            part.textContent = fill(texts.points, { score: item?.score ?? 0 });
        });

        // Czynniki wyraźnie zwiększające ryzyko, od najsilniejszego
        const stress = picked.filter((item) => item.score >= 14).sort((a, b) => b.score - a.score);
        setText(els.text, stress.length > 0
            ? fill(texts.stressLead, { notes: stress.map((item) => item.note).join(' ') })
            : texts.noStress);

        const wateringKey = data.get('watering');
        const key = data.get('substrate') === 'universal' ? 'universal' : wateringKey === 'daily' || wateringKey === 'weekly' ? wateringKey : 'ok';
        setText(els.actionTitle, fill(texts.actionLead, { action: texts.actions[key].title }), els.alert);
        setText(els.action, texts.actions[key].text, els.alert);
    }

    form.addEventListener('change', update);
    // Enter w formularzu tylko przelicza wynik; do Kliniki prowadzi wyłącznie przycisk pod wynikiem.
    form.addEventListener('submit', (event) => {
        if (event.submitter?.hasAttribute('data-risk-submit')) {
            return;
        }
        event.preventDefault();
        update();
    });
    update();
})();
