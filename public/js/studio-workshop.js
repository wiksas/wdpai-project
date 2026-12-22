/**
 * Studio formowania: warsztat. Buduje model z wybranego zdjęcia, pozwala poprawić rozpoznane punkty i formować drzewko
 * (przeciąganie gałęzi i pnia, nożyce, suwaki), pokazuje wskazówki, składa plan i zapisuje model na koncie.
 * Wymaga app.js, studio-vision.js, studio-scene.js, studio-bare.js, studio-skin.js i studio-tips.js.
 */
(() => {
    'use strict';

    const K = window.Komorebi;
    const doc = document;
    const workshop = doc.querySelector('[data-workshop]');
    if (!K || !workshop || !window.KomorebiStudio?.tips) {
        return;
    }

    const { vision, scene: scenes, bare, skin, tips: T } = window.KomorebiStudio;
    const { clamp } = vision;
    const $ = (selector, root = workshop) => root.querySelector(selector);
    const $$ = (selector, root = workshop) => [...root.querySelectorAll(selector)];
    const t = (key, params) => K.t(`studio.workshop.${key}`, params);
    const data = JSON.parse(workshop.dataset.workshop);
    const about = { style: data.style, category: data.category };
    const SAVE_DELAY = 1200;
    const NS = 'http://www.w3.org/2000/svg';

    const stage = $('[data-stage]');
    const canvas = $('[data-canvas]');
    const marks = $('[data-marks]');
    const status = $('[data-status]');
    const panel = $('[data-branch-panel]');

    let photo = data.photos[0];
    let image = null;
    let sketch = null;
    let base = null;
    let now = null;
    let history = [];
    let step = 0;
    let selected = 0; // numer gałęzi, -1 = pień, 0 = nic
    let tool = 'hand';
    let tween = 0;
    let saveTimer = 0;
    let lastMerge = { key: '', time: 0 };

    const scene = scenes.create(canvas);
    if (!scene) {
        workshop.classList.add('is-unsupported');
        return;
    }

    function make(tag, className, text) {
        const element = doc.createElement(tag);
        if (className) {
            element.className = className;
        }
        if (text !== undefined) {
            element.textContent = text;
        }
        return element;
    }

    function icon(name) {
        const element = make('span', 'ms', name);
        element.setAttribute('aria-hidden', 'true');
        return element;
    }

    const label = (branch) => (branch.apex ? t('apex') : t('branch', { n: branch.n }));
    const capital = (text) => text.charAt(0).toUpperCase() + text.slice(1);

    // ---------- Rysowanie modelu ----------
    function paint(model) {
        const steps = T.plan(base, model, t);
        const wired = new Set(steps.filter((item) => item.op === 'wire' && item.branch).map((item) => item.branch.n));
        scene.set(model, { wired, trunkWired: steps.some((item) => item.op === 'wire' && !item.branch) });
    }

    function animate(from, to, ms = 420) {
        cancelAnimationFrame(tween);
        if (K.reduceMotion || ms === 0) {
            paint(to);
            return;
        }
        const start = performance.now();
        const frame = (time) => {
            const k = clamp((time - start) / ms, 0, 1);
            paint(k < 1 ? T.between(from, to, 1 - (1 - k) ** 3) : to);
            if (k < 1) {
                tween = requestAnimationFrame(frame);
            }
        };
        tween = requestAnimationFrame(frame);
    }

    /** Numery gałęzi i punkty pnia nad płótnem: zwykłe przyciski, więc działają też z klawiatury i czytnikiem. */
    function buildMarks() {
        marks.replaceChildren(
            ...now.branches.map((branch) => {
                const button = make('button', 'workshop-mark');
                button.type = 'button';
                button.dataset.branch = String(branch.n);
                button.append(branch.apex ? icon('keyboard_arrow_up') : make('span', '', String(branch.n)));
                return button;
            }),
            ...now.trunk.slice(1).map((_, i) => {
                const button = make('button', 'workshop-mark workshop-mark--trunk');
                button.type = 'button';
                button.dataset.node = String(i + 1);
                button.setAttribute('aria-label', t('node', { n: i + 1 }));
                return button;
            }),
        );
        updateMarks();
    }

    /**
     * Drzewko bez liści ma kilkadziesiąt gałązek: numery dostają gałęzie z pnia, a odgałęzienia dopiero przy wybranej gałęzi.
     * Każdą gałązkę można też kliknąć wprost na modelu.
     */
    function isMinor(branch) {
        if (!branch.parent) {
            return false;
        }
        const chosen = selected > 0 ? T.find(now, selected) : null;
        return T.lost(now, branch) || !(branch.n === selected || branch.parent === selected || (chosen?.parent && (branch.parent === chosen.parent || branch.n === chosen.parent)));
    }

    /** Miejsce numeru: czubek gałęzi, także skróconej, a po usunięciu sęk, z którego można ją przywrócić. */
    function markSpot(branch) {
        if (branch.line) {
            return scenes.spline(branch.line, branch.cut ? 0.12 : branch.keep ?? 1);
        }
        const tip = [branch.x, branch.y, branch.z];
        return branch.cut ? T.pose(now, branch).root.map((value, i) => value + (tip[i] - value) * 0.18) : tip;
    }

    function updateMarks() {
        $$('[data-branch]', marks).forEach((button) => {
            const branch = T.find(now, Number(button.dataset.branch));
            button.hidden = isMinor(branch) && !button.classList.contains('is-hinted');
            button.classList.toggle('is-active', branch.n === selected);
            button.classList.toggle('is-gone', branch.cut);
            button.setAttribute('aria-pressed', String(branch.n === selected));
            button.setAttribute('aria-label', capital(label(branch)) + (branch.cut ? `, ${t('state_cut')}` : branch.jin ? `, ${t('state_jin')}` : ''));
        });
        $$('[data-node]', marks).forEach((button) => {
            button.hidden = selected !== -1;
        });
        $('[data-select-trunk]').setAttribute('aria-pressed', String(selected === -1));
        $$('button[data-tool]').forEach((button) => button.setAttribute('aria-pressed', String(selected !== -1 && button.dataset.tool === tool)));
    }

    scene.onDraw(() => {
        if (!now) {
            return;
        }
        $$('[data-branch]', marks).forEach((button) => {
            const branch = T.find(now, Number(button.dataset.branch));
            const p = scene.project(markSpot(branch));
            button.style.transform = `translate(${p.x.toFixed(1)}px, ${p.y.toFixed(1)}px)`;
            button.style.zIndex = String(Math.round(1000 - p.depth * 100));
        });
        $$('[data-node]', marks).forEach((button) => {
            const p = scene.project(now.trunk[Number(button.dataset.node)]);
            button.style.transform = `translate(${p.x.toFixed(1)}px, ${p.y.toFixed(1)}px)`;
        });
    });

    // ---------- Historia i zapis ----------
    /** `merge`: kolejne małe zmiany tej samej rzeczy (suwak, strzałki) to jeden krok do cofnięcia. */
    function commit(next, { animated = true, from = now, merge = '' } = {}) {
        const time = performance.now();
        const same = merge !== '' && merge === lastMerge.key && time - lastMerge.time < 1500 && step === history.length - 1 && step > 0;
        lastMerge = { key: merge, time };
        history = [...history.slice(0, same ? step : step + 1), next];
        if (history.length > 60) {
            history.shift();
        }
        step = history.length - 1;
        show(next, animated ? from : null);
        queueSave();
    }

    function show(next, from) {
        now = next;
        if (from) {
            animate(from, next);
        } else {
            cancelAnimationFrame(tween);
            paint(next);
        }
        refresh();
    }

    function travel(direction) {
        const target = step + direction;
        if (history[target]) {
            step = target;
            show(history[target], now);
            queueSave();
        }
    }

    function queueSave() {
        clearTimeout(saveTimer);
        status.textContent = t('saving');
        saveTimer = setTimeout(save, SAVE_DELAY);
    }

    async function save() {
        clearTimeout(saveTimer);
        saveTimer = 0;
        const body = new FormData();
        body.set('model', JSON.stringify({ photo, sketch, base, now }));
        const result = await K.request(`/studio/trees/${data.tree}/model`, { method: 'POST', body });
        if (saveTimer === 0) {
            status.textContent = result.ok ? t('saved') : (result.data.message ?? t('save_failed'));
        }
    }

    // Wyjście ze strony przed upływem opóźnienia nie gubi ostatniej zmiany.
    window.addEventListener('pagehide', () => {
        if (saveTimer) {
            const body = new FormData();
            body.set('model', JSON.stringify({ photo, sketch, base, now }));
            body.set('_csrf', doc.querySelector('meta[name="csrf-token"]')?.content ?? '');
            navigator.sendBeacon(`/studio/trees/${data.tree}/model`, body);
        }
    });

    // ---------- Panel ----------
    function refresh() {
        updateMarks();
        renderBranch();
        renderTips();
        renderPlan();
        $('[data-undo]').disabled = step === 0;
        $('[data-redo]').disabled = step >= history.length - 1;
        $('[data-reset]').disabled = T.plan(base, now, t).length === 0;
    }

    function setRange(name, value, text) {
        const input = $(`[data-range="${name}"]`);
        if (doc.activeElement !== input || !input.matches(':active')) {
            input.value = String(value);
        }
        $(`[data-output="${name}"]`).textContent = text;
        input.setAttribute('aria-valuetext', text);
    }

    function renderBranch() {
        const branch = selected > 0 ? T.find(now, selected) : null;
        panel.dataset.mode = selected === -1 ? 'trunk' : branch ? 'branch' : 'none';
        $('[data-branch-title]').textContent = selected === -1 ? t('trunk') : branch ? capital(label(branch)) : t('choose');
        if (selected === -1) {
            setRange('lean', Math.round(now.lean), now.lean === 0 ? t('upright') : t(now.lean < 0 ? 'lean_left' : 'lean_right', { degrees: Math.abs(Math.round(now.lean)) }));
            return;
        }
        if (!branch) {
            return;
        }
        const pose = T.pose(now, branch);
        const bent = T.bends(base, now, branch);
        const straight = pose.angle - bent.tilt; // kąt bez drutu, środek zakresu suwaka
        const angle = Math.round(pose.angle);
        const range = $('[data-range="angle"]');
        range.min = String(Math.ceil(straight - T.MAX_BEND));
        range.max = String(Math.floor(straight + T.MAX_BEND));
        setRange('angle', angle, angle === 0 ? t('level') : t(angle < 0 ? 'below' : 'above', { degrees: Math.abs(angle) }));
        const turn = Math.round(bent.spin);
        setRange('turn', turn, `${turn}°`);
        const size = Math.round(T.size(base, branch) * 100);
        setRange('size', size, `${size}%`);
        const density = Math.round(branch.density * 100);
        setRange('density', density, `${density}%`);
        const gone = branch.cut || branch.jin;
        $$('[data-range="angle"], [data-range="turn"]', panel).forEach((input) => {
            input.disabled = branch.cut || (branch.apex && pose.length < 0.03);
        });
        $$('[data-range="size"], [data-range="density"]', panel).forEach((input) => {
            input.disabled = gone;
        });
        $('[data-cut]').setAttribute('aria-pressed', String(branch.cut));
        $('[data-cut] span:last-child').textContent = t(branch.cut ? 'restore' : 'cut');
        $('[data-jin]').setAttribute('aria-pressed', String(branch.jin));
        $('[data-jin] span:last-child').textContent = t(branch.jin ? 'restore_jin' : 'jin');
    }

    function season(op) {
        const months = data.months[op];
        if (months.includes(data.month)) {
            return { good: true, text: t('season_now') };
        }
        const next = [...months].sort((a, b) => ((a - data.month + 12) % 12) - ((b - data.month + 12) % 12))[0];
        return { good: false, text: t('season_later', { month: t(`month.${next}`) }) };
    }

    function renderTips() {
        const list = T.tips(base, now, about).slice(0, now.bare ? 6 : 5);
        const holder = $('[data-tips]');
        const params = (tip) => ({ ...tip.params, side: tip.params.side ? t(`side_${tip.params.side}`) : '' });
        holder.replaceChildren(...list.map((tip) => {
            const item = make('li', `workshop-tip${tip.warn ? ' is-warn' : ''}`);
            item.append(make('h3', 'workshop-tip__title', t(`tips.${tip.id}.title`, params(tip))), make('p', 'workshop-tip__text', t(`tips.${tip.id}.text`, params(tip))));
            const foot = make('div', 'workshop-tip__foot');
            if (tip.apply) {
                const when = season(tip.op);
                const time = make('span', `workshop-tip__season${when.good ? ' is-good' : ''}`);
                time.append(icon(when.good ? 'check_circle' : 'event'), when.text);
                const apply = make('button', 'btn btn--tonal btn--sm', t('apply'));
                apply.type = 'button';
                apply.setAttribute('aria-label', `${t('apply')}: ${t(`tips.${tip.id}.title`, params(tip))}`);
                apply.addEventListener('click', () => {
                    select(tip.branches[0] ?? 0);
                    commit(tip.apply(now));
                });
                foot.append(time, apply);
            }
            item.append(foot);
            item.addEventListener('pointerenter', () => hint(tip.branches));
            item.addEventListener('pointerleave', () => hint([]));
            return item;
        }));
        $('[data-tips-empty]').hidden = list.length > 0;
        $('[data-propose]').hidden = !list.some((tip) => tip.apply);
    }

    /** Wskazówka pod kursorem wyróżnia na modelu gałęzie, których dotyczy. */
    function hint(numbers) {
        $$('[data-branch]', marks).forEach((button) => {
            const n = Number(button.dataset.branch);
            button.classList.toggle('is-hinted', numbers.includes(n));
            button.hidden = isMinor(T.find(now, n)) && !numbers.includes(n);
        });
        scene.render();
    }

    function renderPlan() {
        const steps = T.plan(base, now, t);
        $('[data-plan]').replaceChildren(...steps.map((item) => {
            const row = make('li', 'workshop-plan__step');
            row.append(icon({ prune: 'content_cut', refine: 'grass', wire: 'gesture', jin: 'brush', repot: 'potted_plant' }[item.op]), make('span', 'workshop-plan__text', item.text), make('span', 'workshop-plan__when', season(item.op).good ? t('now') : t(`month.${nextMonth(item.op)}`)));
            return row;
        }));
        $('[data-plan-empty]').hidden = steps.length > 0;
        $('[data-schedule]').disabled = steps.length === 0;

        const left = Math.round((T.total(now) / T.total(base)) * 100);
        const shift = Math.round(T.balance(now) * 100);
        $('[data-metric="foliage"]').textContent = `${left}%`;
        $('[data-metric="foliage"]').classList.toggle('is-warn', left < 67);
        $('[data-metric="balance"]').textContent = Math.abs(shift) < 6 ? t('centered') : t(shift < 0 ? 'shift_left' : 'shift_right', { percent: Math.abs(shift) });
    }

    const nextMonth = (op) => [...data.months[op]].sort((a, b) => ((a - data.month + 12) % 12) - ((b - data.month + 12) % 12))[0];

    function select(n) {
        selected = n;
        scene.select(Math.max(0, n));
        updateMarks();
        renderBranch();
    }

    // ---------- Wskaźnik: obracanie, wyginanie, nożyce ----------
    let grab = null;

    function trim(n) {
        const branch = T.find(now, n);
        if (!T.alive(branch)) {
            return;
        }
        const size = T.size(base, branch);
        select(n);
        const bite = now.bare ? 0.2 : 0.12;
        if (size <= 0.45) {
            commit(T.patch(now, n, { cut: true }));
            return;
        }
        commit(T.resize(base, now, n, size - bite));
    }

    stage.addEventListener('pointerdown', (event) => {
        if (event.button !== 0 || !now || event.target.closest('[data-no-drag]')) {
            return;
        }
        const mark = event.target.closest('.workshop-mark');
        const box = canvas.getBoundingClientRect();
        const node = mark?.dataset.node ? Number(mark.dataset.node) : 0;
        const branch = mark?.dataset.branch ? Number(mark.dataset.branch) : node || event.pointerType === 'touch' ? 0 : scene.pick(event.clientX - box.left, event.clientY - box.top);
        const touched = event.pointerType === 'touch' && !mark ? scene.pick(event.clientX - box.left, event.clientY - box.top) : branch;
        grab = { id: event.pointerId, x: event.clientX, y: event.clientY, startX: event.clientX, startY: event.clientY, branch, touched, node, moved: false, before: now, live: now, yaw: scene.camera.yaw, pitch: scene.camera.pitch };
        if (branch && tool === 'hand') {
            const item = T.find(now, branch);
            grab.point = [item.x, item.y, item.z];
            grab.depth = scene.project(grab.point).depth;
        } else if (node) {
            grab.depth = scene.project(now.trunk[node]).depth;
        }
    });

    window.addEventListener('pointermove', (event) => {
        if (!grab || event.pointerId !== grab.id) {
            return;
        }
        const [dx, dy] = [event.clientX - grab.x, event.clientY - grab.y];
        if (!grab.moved) {
            if (Math.hypot(event.clientX - grab.startX, event.clientY - grab.startY) < 5) {
                return;
            }
            grab.moved = true;
            stage.classList.add('is-dragging');
            stage.setPointerCapture?.(event.pointerId);
            if (grab.branch && tool === 'hand') {
                select(grab.branch);
            }
        }
        grab.x = event.clientX;
        grab.y = event.clientY;

        if (grab.node) {
            now = T.bendTrunk(base, now, grab.node, scene.drag(dx, dy, grab.depth));
            paint(now);
        } else if (grab.point && !T.find(now, grab.branch).cut) {
            grab.point = grab.point.map((value, i) => value + scene.drag(dx, dy, grab.depth)[i]);
            const result = T.bendTo(base, now, grab.branch, grab.point);
            now = result.model;
            paint(now);
            renderBranch();
            if (result.limited && !grab.warned) {
                grab.warned = true;
                K.toast(t('limit'), 'info');
            }
        } else {
            scene.camera.yaw -= dx * 0.009;
            if (event.pointerType !== 'touch') {
                scene.camera.pitch = clamp(scene.camera.pitch + dy * 0.006, -0.12, 1.25);
            }
            scene.render();
        }
    });

    function release(event) {
        if (!grab || event.pointerId !== grab.id) {
            return;
        }
        const done = grab;
        grab = null;
        stage.classList.remove('is-dragging');
        if (done.moved) {
            if (now !== done.before) {
                const next = now;
                now = done.before;
                commit(next, { animated: false });
            }
            return;
        }
        if (event.type === 'pointercancel' || done.node) {
            return;
        }
        if (done.touched && tool === 'shears') {
            trim(done.touched);
        } else {
            select(done.touched === selected ? 0 : done.touched);
        }
    }
    window.addEventListener('pointerup', release);
    window.addEventListener('pointercancel', release);

    // Klawiatura na znacznikach: Enter wybiera, strzałki wyginają, Delete usuwa.
    marks.addEventListener('keydown', (event) => {
        const mark = event.target.closest('.workshop-mark');
        const arrows = { ArrowUp: [0, 1], ArrowDown: [0, -1], ArrowLeft: [-1, 0], ArrowRight: [1, 0] };
        if (mark.dataset.node) {
            if (arrows[event.key]) {
                event.preventDefault();
                commit(T.bendTrunk(base, now, Number(mark.dataset.node), [arrows[event.key][0] * 0.015, arrows[event.key][1] * 0.015, 0]), { animated: false, merge: `node${mark.dataset.node}` });
            }
            return;
        }
        const n = Number(mark.dataset.branch);
        const branch = T.find(now, n);
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            if (tool === 'shears') {
                trim(n);
            } else {
                select(selected === n ? 0 : n);
            }
        } else if (event.key === 'Delete' || event.key === 'Backspace') {
            event.preventDefault();
            select(n);
            commit(T.patch(now, n, { cut: !branch.cut, jin: false }));
        } else if (arrows[event.key] && !branch.cut) {
            event.preventDefault();
            select(n);
            const pose = T.pose(now, branch);
            commit(T.bend(base, now, n, pose.angle + arrows[event.key][1] * 3, pose.turn + arrows[event.key][0] * 4), { animated: false, merge: `mark${n}` });
        }
    });

    // ---------- Suwaki i przyciski ----------
    let sliding = null;

    panel.addEventListener('input', (event) => {
        const { range } = event.target.dataset;
        if (!range) {
            return;
        }
        sliding ??= now;
        const value = Number(event.target.value);
        if (range === 'lean') {
            now = T.lean(now, value);
        } else if (range === 'angle') {
            now = T.bend(base, now, selected, value);
        } else if (range === 'turn') {
            const branch = T.find(now, selected);
            now = T.bend(base, now, selected, undefined, T.pose(now, branch).turn - T.bends(base, now, branch).spin + value);
        } else if (range === 'size') {
            now = T.resize(base, now, selected, value / 100);
        } else {
            now = T.patch(now, selected, { density: value / 100 });
        }
        paint(now);
        renderBranch();
    });
    panel.addEventListener('change', (event) => {
        if (event.target.dataset.range && sliding) {
            const next = now;
            now = sliding;
            sliding = null;
            commit(next, { animated: false, merge: `${event.target.dataset.range}${selected}` });
        }
    });

    function turnCamera(yaw, pitch) {
        const from = { yaw: scene.camera.yaw, pitch: scene.camera.pitch };
        const start = performance.now();
        const frame = (time) => {
            const k = K.reduceMotion ? 1 : clamp((time - start) / 420, 0, 1);
            const ease = 1 - (1 - k) ** 3;
            scene.camera.yaw = from.yaw + (yaw - from.yaw) * ease;
            scene.camera.pitch = from.pitch + (pitch - from.pitch) * ease;
            scene.render();
            if (k < 1) {
                requestAnimationFrame(frame);
            }
        };
        requestAnimationFrame(frame);
    }

    const actions = {
        undo: () => travel(-1),
        redo: () => travel(1),
        reset: () => commit(T.copy(base)),
        cut: () => commit(T.patch(now, selected, { cut: !T.find(now, selected).cut, jin: false })),
        jin: () => commit(T.patch(now, selected, { jin: !T.find(now, selected).jin, cut: false })),
        propose() {
            select(0);
            commit(T.proposal(base, now, about));
            $('[data-help]').textContent = t('proposed');
        },
        'select-trunk'() {
            tool = 'hand';
            stage.dataset.tool = tool;
            $('[data-help]').textContent = t('help_hand');
            select(selected === -1 ? 0 : -1);
        },
        front: () => turnCamera(0, 0.1),
        side: () => turnCamera(Math.PI / 2, 0.1),
        top: () => turnCamera(scene.camera.yaw, 1.2),
        closer: () => zoom(1.2),
        further: () => zoom(1 / 1.2),
        fit: () => openFit(),
        'fit-build': () => build(),
        'fit-cancel': () => closeFit(),
        'fit-auto': () => rereadFit('auto'),
        'fit-add': () => addPad(),
        'fit-remove': () => removePad(),
        schedule,
    };

    function zoom(factor) {
        scene.camera.zoom = clamp(scene.camera.zoom * factor, 0.7, 2.6);
        scene.render();
    }

    workshop.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button || button.disabled) {
            return;
        }
        const name = Object.keys(actions).find((key) => button.hasAttribute(`data-${key}`));
        if (name) {
            actions[name]();
        } else if (button.dataset.tool) {
            tool = button.dataset.tool;
            stage.dataset.tool = tool;
            if (selected === -1) {
                select(0);
            }
            updateMarks();
            $('[data-help]').textContent = t(`help_${tool}`);
        } else if (button.dataset.photo) {
            usePhoto(button.dataset.photo);
        }
    });

    $('[data-fit-bare]').addEventListener('change', (event) => rereadFit(event.target.checked ? 'bare' : 'leaves'));
    $('[data-style-goal]').addEventListener('change', (event) => {
        about.style = event.target.value;
        renderTips();
    });

    async function schedule() {
        const button = $('[data-schedule]');
        const body = new FormData();
        T.plan(base, now, t).forEach((item, i) => {
            body.set(`step[${i}]`, item.text);
            body.set(`op[${i}]`, item.op);
        });
        button.disabled = true;
        const result = await K.request(`/studio/trees/${data.tree}/plan`, { method: 'POST', body });
        button.disabled = false;
        K.toast(result.data.message ?? t('save_failed'), result.ok ? 'success' : 'error');
    }

    // ---------- Punkty na zdjęciu ----------
    const fit = $('[data-fitting]');
    const board = $('[data-fit-board]');
    let draft = null;
    let picked = -1;

    function openFit() {
        draft = structuredClone(sketch);
        picked = -1;
        workshop.classList.add('is-fitting');
        $('.workshop-panel').inert = true;
        fit.hidden = false;
        $('[data-fit-photo]').src = photo;
        $('[data-fit-cancel]').hidden = now === null;
        $('[data-range-width]').value = String(Math.round(draft.width * 1000));
        drawFit();
        $('[data-fit-title]').focus({ preventScroll: true });
    }

    function closeFit() {
        fit.hidden = true;
        workshop.classList.remove('is-fitting');
        $('.workshop-panel').inert = false;
        scene.render();
    }

    const H = () => 1000 / (image.naturalWidth / image.naturalHeight);

    function drawFit() {
        const h = H();
        board.setAttribute('viewBox', `0 0 1000 ${h.toFixed(1)}`);
        const svg = (tag, attributes, className) => {
            const element = doc.createElementNS(NS, tag);
            Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, typeof value === 'number' ? value.toFixed(1) : value));
            if (className) {
                element.setAttribute('class', className);
            }
            return element;
        };
        const handle = (kind, index, x, y, name) => {
            const group = svg('g', { transform: `translate(${(x * 1000).toFixed(1)} ${(y * h).toFixed(1)})`, tabindex: '0', role: 'button', 'aria-label': name, 'data-kind': kind, 'data-index': String(index) }, `workshop-fit__handle workshop-fit__handle--${kind}`);
            group.append(svg('circle', { r: draft.shoots && kind !== 'left' && kind !== 'right' && kind !== 'bottom' ? 15 : 26 }, 'workshop-fit__hit'), svg('circle', { r: { pad: 13, tip: 6 }[kind] ?? 9 }));
            return group;
        };
        const { pot } = draft;
        const focus = doc.activeElement?.closest?.('.workshop-fit__handle');
        const key = focus ? `[data-kind="${focus.dataset.kind}"][data-index="${focus.dataset.index}"]` : null;
        board.replaceChildren(
            svg('rect', { x: (pot.x - pot.w / 2) * 1000, y: pot.y * h, width: pot.w * 1000, height: pot.h * h, rx: 6 }, 'workshop-fit__pot'),
            ...draft.pads.map((pad, i) => svg('ellipse', { cx: pad.x * 1000, cy: pad.y * h, rx: pad.rx * 1000, ry: pad.ry * h, 'data-shape': String(i) }, `workshop-fit__pad${i === picked ? ' is-active' : ''}`)),
            svg('polyline', { points: draft.trunk.map(([x, y]) => `${(x * 1000).toFixed(1)},${(y * h).toFixed(1)}`).join(' '), 'stroke-width': Math.max(5, draft.width * 1000 * 0.55) }, 'workshop-fit__trunk'),
            ...draft.trunk.map(([x, y], i) => handle('trunk', i, x, y, t('fit_trunk', { n: i + 1 }))),
            ...(draft.shoots ?? []).map((shoot, i) => svg('polyline', { points: shoot.line.map(([x, y]) => `${(x * 1000).toFixed(1)},${(y * h).toFixed(1)}`).join(' '), 'data-shoot': String(i) }, `workshop-fit__shoot${i === picked ? ' is-active' : ''}`)),
            ...draft.pads.map((pad, i) => handle('pad', i, pad.x, pad.y, t('fit_pad', { n: i + 1 }))),
            ...(draft.shoots ?? []).map((shoot, i) => handle('tip', i, shoot.line.at(-1)[0], shoot.line.at(-1)[1], t('fit_tip', { n: i + 1 }))),
            ...(draft.shoots && picked >= 0 ? ['root', 'middle'].map((kind) => {
                const { line } = draft.shoots[picked];
                const point = line[kind === 'root' ? 0 : line.length >> 1];
                return handle(kind, picked, point[0], point[1], t(kind === 'root' ? 'fit_root' : 'fit_middle', { n: picked + 1 }));
            }) : []),
            ...(!draft.shoots && picked >= 0 ? [handle('size', picked, draft.pads[picked].x + draft.pads[picked].rx, draft.pads[picked].y + draft.pads[picked].ry, t('fit_size'))] : []),
            handle('left', 0, pot.x - pot.w / 2, pot.y, t('fit_pot_left')),
            handle('right', 0, pot.x + pot.w / 2, pot.y, t('fit_pot_right')),
            handle('bottom', 0, pot.x, pot.y + pot.h, t('fit_pot_bottom')),
        );
        if (key) {
            $(key, board)?.focus({ preventScroll: true });
        }
        const parts = draft.shoots ?? draft.pads;
        $('[data-fit-remove]').disabled = picked < 0 || parts.length <= 2;
        $('[data-fit-add]').disabled = parts.length >= (draft.shoots ? 58 : 14);
        $('[data-fit-bare]').checked = draft.shoots !== undefined;
        $('[data-fit-text]').textContent = t(draft.shoots ? 'fit_text_bare' : 'fit_text');
        $('[data-fit-add] span:last-child').textContent = t(draft.shoots ? 'fit_add_branch' : 'fit_add');
        $('[data-fit-remove] span:last-child').textContent = t(draft.shoots ? 'fit_remove_branch' : 'fit_remove');
    }

    function moveHandle(kind, index, dx, dy) {
        const { pot } = draft;
        const inside = (value) => clamp(value, 0, 1);
        if (kind === 'trunk') {
            const point = draft.trunk[index];
            point[0] = inside(point[0] + dx);
            point[1] = inside(point[1] + dy);
        } else if (kind === 'pad') {
            const pad = draft.pads[index];
            pad.x = inside(pad.x + dx);
            pad.y = inside(pad.y + dy);
        } else if (kind === 'tip' || kind === 'root' || kind === 'middle') {
            const shoot = draft.shoots[index];
            const last = shoot.line.length - 1;
            // Ciągnięty punkt przesuwa się w całości, reszta linii coraz słabiej.
            const pull = { tip: (k) => k, root: (k) => 1 - k, middle: (k) => Math.sin(k * Math.PI) }[kind];
            shoot.line.forEach((point, i) => {
                point[0] = inside(point[0] + dx * pull(i / last));
                point[1] = inside(point[1] + dy * pull(i / last));
            });
            if (kind === 'root') {
                shoot.parent = attach(index);
            }
        } else if (kind === 'size') {
            const pad = draft.pads[index];
            pad.rx = clamp(pad.rx + dx, 0.02, 0.5);
            pad.ry = clamp(pad.ry + dy, 0.015, 0.4);
        } else if (kind === 'bottom') {
            pot.h = clamp(pot.h + dy, 0.03, 0.7);
        } else {
            const side = kind === 'left' ? -1 : 1;
            const other = pot.x - (side * pot.w) / 2;
            const edge = pot.x + (side * pot.w) / 2 + dx;
            if (Math.abs(edge - other) > 0.06 && Math.sign(edge - other) === side) {
                pot.w = Math.abs(edge - other);
                pot.x = (edge + other) / 2;
            }
            pot.y = inside(pot.y + dy);
        }
        drawFit();
    }

    /** Z czego wyrasta gałązka: najbliższa wcześniejsza linia albo pień (-1). */
    function attach(index) {
        const [x, y] = draft.shoots[index].line[0];
        const h = H() / 1000;
        const distance = (points) => {
            let best = Infinity;
            for (let u = 0; u <= 1; u += 0.04) {
                const p = vision.alongTrunk(points, u);
                best = Math.min(best, Math.hypot(p[0] - x, (p[1] - y) * h));
            }
            return best;
        };
        return draft.shoots.slice(0, index).reduce((best, shoot, i) => {
            const d = distance(shoot.line);
            return d < best.d ? { d, i } : best;
        }, { d: distance(draft.trunk), i: -1 }).i;
    }

    let fitGrab = null;
    board.addEventListener('pointerdown', (event) => {
        const target = event.target.closest('.workshop-fit__handle');
        const shape = event.target.dataset.shape;
        const shoot = event.target.dataset.shoot;
        if (!target && shoot !== undefined) {
            picked = Number(shoot);
            drawFit();
            return;
        }
        if (!target && shape === undefined) {
            return;
        }
        event.preventDefault();
        const kind = target?.dataset.kind ?? 'pad';
        const index = Number(target?.dataset.index ?? shape);
        fitGrab = { id: event.pointerId, kind, index, x: event.clientX, y: event.clientY };
        board.setPointerCapture(event.pointerId);
        if (kind === 'pad' || kind === 'tip') {
            picked = index;
            drawFit();
        }
    });
    board.addEventListener('pointermove', (event) => {
        if (fitGrab?.id === event.pointerId) {
            const box = board.getBoundingClientRect();
            moveHandle(fitGrab.kind, fitGrab.index, (event.clientX - fitGrab.x) / box.width, (event.clientY - fitGrab.y) / box.height);
            fitGrab.x = event.clientX;
            fitGrab.y = event.clientY;
        }
    });
    ['pointerup', 'pointercancel'].forEach((type) => board.addEventListener(type, () => {
        fitGrab = null;
    }));
    board.addEventListener('keydown', (event) => {
        const target = event.target.closest('.workshop-fit__handle');
        const move = { ArrowUp: [0, -1], ArrowDown: [0, 1], ArrowLeft: [-1, 0], ArrowRight: [1, 0] }[event.key];
        if (target && move) {
            event.preventDefault();
            moveHandle(target.dataset.kind, Number(target.dataset.index), move[0] * 0.01, move[1] * 0.01);
        } else if (['pad', 'tip'].includes(target?.dataset.kind) && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            picked = Number(target.dataset.index);
            drawFit();
        }
    });
    $('[data-range-width]').addEventListener('input', (event) => {
        draft.width = Number(event.target.value) / 1000;
        drawFit();
    });

    function addPad() {
        if (draft.shoots) {
            const [x, y] = vision.alongTrunk(draft.trunk, 0.6);
            const side = x < 0.5 ? 1 : -1;
            draft.shoots.push({ parent: -1, line: [0, 0.35, 0.7, 1].map((k) => [clamp(x + side * k * 0.16, 0, 1), clamp(y - k * 0.05, 0, 1), 0.006 * (1 - k * 0.4)]) });
            picked = draft.shoots.length - 1;
            drawFit();
            return;
        }
        draft.pads.push({ x: draft.trunk.at(-1)[0], y: 0.5 * (draft.trunk[0][1] + draft.trunk.at(-1)[1]), rx: 0.12, ry: 0.06 });
        picked = draft.pads.length - 1;
        drawFit();
    }

    function removePad() {
        if (draft.shoots && picked >= 0) {
            // Razem z gałęzią znikają jej odgałęzienia; pozostałe dostają nowe numery.
            const gone = new Set([picked]);
            draft.shoots.forEach((shoot, i) => gone.has(shoot.parent) && gone.add(i));
            const index = new Map();
            draft.shoots.forEach((_, i) => !gone.has(i) && index.set(i, index.size));
            if (index.size >= 2) {
                draft.shoots = draft.shoots.filter((_, i) => !gone.has(i)).map((shoot) => ({ ...shoot, parent: index.get(shoot.parent) ?? -1 }));
            }
            picked = -1;
            drawFit();
            return;
        }
        if (picked >= 0 && draft.pads.length > 2) {
            draft.pads.splice(picked, 1);
            picked = -1;
            drawFit();
        }
    }

    /** Model z punktów na zdjęciu; zaczyna formowanie od nowa. */
    function build() {
        sketch = draft ?? sketch;
        start(vision.toModel(sketch, image, data.leaf));
        closeFit();
        save();
    }

    // ---------- Start ----------
    function start(first, current = null, silent = false) {
        base = first;
        now = current ?? T.copy(first);
        history = current ? [T.copy(first), current] : [now];
        step = history.length - 1;
        selected = 0;
        scene.select(0);
        scene.frameModel(base);
        scene.dress(image ? skin.build(image, sketch, base) : null, base);
        Object.assign(scene.camera, { yaw: silent || K.reduceMotion ? 0 : -0.7, pitch: 0.1, zoom: 1 });
        buildMarks();
        paint(now);
        refresh();
        workshop.classList.toggle('is-bare', base.bare === true);
        $('[data-metric-label]').textContent = t(base.bare ? 'wood_left' : 'foliage_left');
        workshop.classList.add('is-ready');
        if (!silent) {
            turnCamera(0, 0.1);
        }
    }

    function markPhoto() {
        $$('[data-photo]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.photo === photo)));
        $('[data-inset]').src = photo;
        $('[data-default-photo]').hidden = !photo.endsWith('/tree-default.webp');
    }

    /**
     * Odczyt zdjęcia. Drzewko z liśćmi czyta `vision.analyze`, a bez liści `bare.read` (gałązka po gałązce).
     * `mode`: `auto` rozpoznaje to samo, `leaves` i `bare` wymuszają wybór hodowcy.
     */
    function analyze(mode = 'auto') {
        const leafy = mode === 'bare' ? null : vision.analyze(image);
        const found = mode === 'bare' || (mode === 'auto' && leafy.leafless) ? bare.read(image, { face: vision.potFace }) : null;
        if (mode === 'bare' && (found === null || found.shoots.length < 2)) {
            return null;
        }
        const { confident, leafless, ...points } = found !== null && found.shoots.length >= 4 || mode === 'bare' ? found : leafy;

        return { points, confident };
    }

    /** Zdjęcia przykładowe mają gotowe punkty. */
    function readPhoto() {
        const known = data.sketches[photo];
        const { points, confident } = known ? { points: structuredClone(known), confident: true } : analyze();
        sketch = points;
        return confident;
    }

    /** Ponowny odczyt w edytorze, z liśćmi albo bez. */
    function rereadFit(mode) {
        const result = analyze(mode);
        if (result === null) {
            K.toast(t('bare_failed'), 'error');
            drawFit();
            return;
        }
        draft = result.points;
        picked = -1;
        $('[data-range-width]').value = String(Math.round(draft.width * 1000));
        drawFit();
    }

    async function usePhoto(url) {
        const previous = photo;
        photo = url;
        markPhoto();
        workshop.classList.remove('is-ready');
        try {
            image = await vision.loadImage(url);
        } catch {
            K.toast(t('photo_failed'), 'error');
            photo = previous;
            markPhoto();
            workshop.classList.toggle('is-ready', now !== null);
            return;
        }
        // Oddaje klatkę, żeby napis o odczycie zdążył się pokazać przed liczeniem.
        await K.sleep(30);
        const confident = readPhoto();
        start(vision.toModel(sketch, image, data.leaf));
        status.textContent = '';
        if (!confident) {
            openFit();
            K.toast(t('unsure'), 'info');
        }
    }

    async function boot() {
        const shelf = $('.workshop-trees');
        const active = $('.workshop-tree.is-active');
        shelf.scrollLeft = active.offsetLeft - (shelf.clientWidth - active.offsetWidth) / 2;
        if (!data.saved) {
            await usePhoto(photo);
            return;
        }
        photo = data.saved.photo;
        markPhoto();
        sketch = data.saved.sketch;
        // Wygląd modelu pochodzi ze zdjęcia; bez niego zostają kolory zapisane w modelu.
        image = await vision.loadImage(photo).catch(() => null);
        await K.sleep(30);
        const changed = JSON.stringify(data.saved.now) !== JSON.stringify(data.saved.base);
        // Model sprzed rozpoznawania drzewek bez liści miał zmyślone gałęzie: nietknięty czyta się od nowa.
        if (image && !sketch.shoots && !data.sketches[photo] && vision.analyze(image).leafless) {
            if (!changed) {
                await usePhoto(photo);
                return;
            }
            K.toast(t('bare_hint'), 'info');
        }
        start(data.saved.base, changed ? data.saved.now : null);
        status.textContent = t('restored');
        $('[data-fit]').disabled = image === null;
    }

    boot();
})();
