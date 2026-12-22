/**
 * Studio formowania: czynności na modelu i wskazówki. Wszystko liczy się z geometrii modelu (kąty, wysokości, masa ulistnienia),
 * więc wskazówki zmieniają się razem z drzewkiem. Każda czynność zwraca nowy model i niczego nie zmienia w poprzednim.
 */
(() => {
    'use strict';

    const { clamp } = window.KomorebiStudio.vision;
    const { spline, lost } = window.KomorebiStudio.scene;
    const DEG = 180 / Math.PI;
    const MAX_CUT = 1 / 3; // tyle ulistnienia można zdjąć w jednym sezonie
    const SHORTEN = 0.35; // przycięta chmura cofa się w stronę pnia o tę część skrócenia
    const MAX_BEND = 60; // stopnie od położenia ze zdjęcia, dalej gałąź pęka
    const MAX_TRUNK = 0.22;

    const copy = (model) => structuredClone(model);
    const find = (model, n) => model.branches.find((branch) => branch.n === n);
    const root = (model, branch) => (branch.line ? branch.line[0].slice(0, 3) : spline(model.trunk, branch.at));
    const alive = (branch) => !branch.cut && !branch.jin;
    const foliage = (branch) => (alive(branch) ? branch.rx * branch.rz * branch.density : 0);
    const total = (model) => model.branches.reduce((sum, branch) => sum + (lost(model, branch) ? 0 : foliage(branch)), 0);
    /** Gałąź razem ze wszystkim, co z niej wyrasta (drzewko bez liści). */
    const family = (model, n) => {
        const list = [find(model, n)];
        for (let i = 0; i < list.length; i++) {
            list.push(...model.branches.filter((branch) => branch.parent === list[i].n));
        }
        return list;
    };

    /** Położenie gałęzi względem pnia: długość, kąt nad poziomem i kierunek wokół pnia (0 = w prawo, 90 = do widza). */
    function pose(model, branch) {
        const r = root(model, branch);
        const [dx, dy, dz] = [branch.x - r[0], branch.y - r[1], branch.z - r[2]];
        const flat = Math.hypot(dx, dz);

        return { root: r, length: Math.hypot(flat, dy), reach: flat, angle: Math.atan2(dy, flat) * DEG, turn: Math.atan2(dz, dx) * DEG };
    }

    const wrap = (angle) => ((((angle + 180) % 360) + 360) % 360) - 180;
    const size = (base, branch) => branch.rx / find(base, branch.n).rx;

    function height(model) {
        const tops = model.branches.filter((branch) => alive(branch) && !lost(model, branch)).map((branch) => branch.y + branch.ry);
        return Math.max(...tops, model.trunk.at(-1)[1]);
    }

    /** Środek masy korony względem nasady, jako część połowy jej szerokości (−1…1). */
    function balance(model) {
        const lean = model.lean / DEG;
        const list = model.branches.filter((branch) => foliage(branch) > 0 && !lost(model, branch)).map((branch) => ({ x: branch.x * Math.cos(lean) + branch.y * Math.sin(lean), rx: branch.rx, mass: foliage(branch) }));
        if (list.length === 0) {
            return 0;
        }
        const mass = list.reduce((sum, item) => sum + item.mass, 0);
        const half = Math.max(...list.map((item) => Math.abs(item.x) + item.rx));

        return list.reduce((sum, item) => sum + item.mass * item.x, 0) / mass / half;
    }

    // ---------- Czynności ----------

    /** Własne wygięcie gałęzi względem zdjęcia: w górę lub w dół (`tilt`) i wokół pnia (`spin`), w stopniach. */
    function bends(base, model, branch) {
        if (branch.line) {
            return { tilt: branch.tilt ?? 0, spin: branch.spin ?? 0 };
        }
        const [first, now] = [pose(base, find(base, branch.n)), pose(model, branch)];

        return { tilt: now.angle - first.angle, spin: wrap(now.turn - first.turn) };
    }

    /** Obraca gałązki wokół nasady pierwszej z nich: o różnicę kierunku wokół pnia i kąta nad poziomem. Kształt linii zostaje. */
    function swing(list, from, angle, turn) {
        const [ox, oy, oz] = from.root;
        const before = from.turn / DEG;
        const rise = angle - from.angle / DEG;
        const [cb, sb, cr, sr, ct, st] = [Math.cos(before), Math.sin(before), Math.cos(rise), Math.sin(rise), Math.cos(turn), Math.sin(turn)];
        list.forEach((branch) => {
            branch.line = branch.line.map(([px, py, pz, r]) => {
                const [x, y, z] = [px - ox, py - oy, pz - oz];
                const [along, across] = [x * cb + z * sb, -x * sb + z * cb];
                const [far, high] = [along * cr - y * sr, along * sr + y * cr];
                return [ox + far * ct - across * st, oy + high, oz + far * st + across * ct, r];
            });
            [branch.x, branch.y, branch.z] = branch.line.at(-1);
        });
    }

    /** Ustawia gałąź pod kątem; długość wynika z przycięcia, bo drut gałęzi nie wydłuży. */
    function place(base, model, n, angle, turn) {
        const branch = find(model, n);
        const origin = find(base, n);
        const first = pose(base, origin);
        const now = pose(model, branch);
        const length = first.length * (1 - SHORTEN * (1 - branch.rx / origin.rx));
        if (branch.line) {
            // Odgałęzienie jedzie razem z gałęzią, więc granica liczy się od jego własnego wygięcia (tilt, spin), a nie od zdjęcia.
            const done = bends(base, model, branch);
            const wanted = (angle ?? now.angle) - now.angle + done.tilt;
            const tilt = clamp(wanted, -MAX_BEND, MAX_BEND);
            const spin = clamp(wrap((turn ?? now.turn) - now.turn + done.spin), -MAX_BEND, MAX_BEND);
            swing(family(model, n), now, (now.angle + tilt - done.tilt) / DEG, (now.turn + spin - done.spin) / DEG);
            Object.assign(branch, { tilt, spin });
            return Math.abs(wanted) > MAX_BEND;
        }
        const a = clamp(angle ?? now.angle, first.angle - MAX_BEND, first.angle + MAX_BEND) / DEG;
        const t = (first.turn + clamp(wrap((turn ?? now.turn) - first.turn), -MAX_BEND, MAX_BEND)) / DEG;
        branch.x = now.root[0] + Math.cos(a) * Math.cos(t) * length;
        branch.y = now.root[1] + Math.sin(a) * length;
        branch.z = now.root[2] + Math.cos(a) * Math.sin(t) * length;

        return Math.abs((angle ?? now.angle) - first.angle) > MAX_BEND;
    }

    function bend(base, model, n, angle, turn) {
        const next = copy(model);
        place(base, next, n, angle, turn);
        return next;
    }

    /** Wygięcie gałęzi w stronę punktu wskazanego kursorem. */
    function bendTo(base, model, n, point) {
        const next = copy(model);
        const branch = find(next, n);
        const r = root(next, branch);
        const [dx, dy, dz] = [point[0] - r[0], point[1] - r[1], point[2] - r[2]];
        const limited = place(base, next, n, Math.atan2(dy, Math.hypot(dx, dz)) * DEG, Math.atan2(dz, dx) * DEG);

        return { model: next, limited };
    }

    function resize(base, model, n, share) {
        const next = copy(model);
        const branch = find(next, n);
        const origin = find(base, n);
        const k = clamp(share, 0.35, 1);
        branch.rx = origin.rx * k;
        if (branch.line) {
            branch.keep = k; // drewno ucina się na końcu, a kierunek zostaje
            return next;
        }
        branch.rz = origin.rz * k;
        branch.ry = origin.ry * (0.4 + 0.6 * k);
        place(base, next, n);
        return next;
    }

    function patch(model, n, values) {
        const next = copy(model);
        Object.assign(find(next, n), values);
        return next;
    }

    const lean = (model, degrees) => ({ ...copy(model), lean: clamp(degrees, -30, 30) });

    /** Przesuwa punkt pnia; część powyżej idzie za nim, część poniżej ugina się coraz słabiej, a gałęzie zostają na pniu. */
    function bendTrunk(base, model, index, vector) {
        const next = copy(model);
        // Odgałęzienia jadą razem z gałęzią, z której wyrastają.
        const top = (branch) => (branch.parent ? top(find(next, branch.parent)) : branch);
        const hold = (branch) => spline(next.trunk, top(branch).at);
        const before = next.branches.map(hold);
        next.trunk.forEach((point, i) => {
            if (i === 0) {
                return;
            }
            const k = i >= index ? 1 : Math.exp(-(((index - i) / 1.1) ** 2));
            vector.forEach((value, axis) => {
                const origin = base.trunk[i][axis];
                point[axis] = clamp(point[axis] + value * k, origin - MAX_TRUNK, origin + MAX_TRUNK);
            });
        });
        next.branches.forEach((branch, i) => {
            const move = hold(branch).map((value, axis) => value - before[i][axis]);
            branch.x += move[0];
            branch.y += move[1];
            branch.z += move[2];
            branch.line = branch.line?.map((point) => [point[0] + move[0], point[1] + move[1], point[2] + move[2], point[3]]);
        });
        return next;
    }

    /** Liczby w połowie drogi między dwoma modelami o tych samych gałęziach (płynna zmiana). */
    function between(a, b, k) {
        const mixed = copy(b);
        const lerp = (x, y) => x + (y - x) * k;
        mixed.lean = lerp(a.lean, b.lean);
        mixed.trunk = b.trunk.map((point, i) => point.map((value, axis) => lerp(a.trunk[i][axis], value)));
        mixed.branches.forEach((branch, i) => {
            const from = a.branches[i];
            ['x', 'y', 'z', 'rx', 'ry', 'rz', 'density'].forEach((key) => {
                branch[key] = lerp(from[key], branch[key]);
            });
            if (branch.line) {
                branch.line = branch.line.map((point, p) => point.map((value, axis) => lerp(from.line[p][axis], value)));
                branch.keep = lerp(from.keep ?? 1, b.branches[i].keep ?? 1);
            }
            const gone = Number(!alive(b.branches[i])) - Number(!alive(from));
            if (gone > 0 && k < 1) {
                // Usuwana chmura najpierw się przerzedza, dopiero na końcu zostaje samo drewno.
                branch.cut = from.cut;
                branch.jin = from.jin;
                branch.density = from.density * (1 - k);
            } else if (gone < 0) {
                branch.density = b.branches[i].density * k;
            }
        });
        return mixed;
    }

    // ---------- Plan: różnica między drzewkiem ze zdjęcia a modelem ----------
    function plan(base, model, t) {
        const steps = [];
        const add = (op, branch, key, params = {}) => steps.push({ op, branch, text: t(`plan.${key}`, { branch: branch ? t(branch.apex ? 'apex' : 'branch', { n: branch.n }) : '', ...params }) });
        model.branches.forEach((branch) => {
            const origin = find(base, branch.n);
            if (lost(model, branch)) {
                return; // znika razem z gałęzią, z której wyrasta
            }
            if (branch.cut) {
                add('prune', branch, 'cut');
                return;
            }
            if (branch.jin) {
                add('jin', branch, 'jin');
                return;
            }
            const shorter = Math.round((1 - branch.rx / origin.rx) * 100);
            const thinner = Math.round((1 - branch.density) * 100);
            const first = pose(base, origin);
            const bent = bends(base, model, branch);
            const tilt = Math.round(bent.tilt);
            const turn = Math.round(bent.spin);
            if (shorter >= 3) {
                add('prune', branch, 'shorten', { percent: shorter });
            }
            if (thinner >= 3) {
                add('refine', branch, 'thin', { percent: thinner });
            }
            if (Math.abs(tilt) >= 3) {
                add('wire', branch, tilt < 0 ? 'lower' : 'raise', { degrees: Math.abs(tilt) });
            }
            if (Math.abs(turn) >= 6 && first.reach > 0.04) {
                add('wire', branch, 'turn', { degrees: Math.abs(turn) });
            }
        });
        const shift = model.trunk.at(-1)[0] - base.trunk.at(-1)[0];
        const curve = Math.max(...model.trunk.map((point, i) => Math.hypot(...point.map((value, axis) => value - base.trunk[i][axis]))));
        if (Math.abs(shift) > 0.02) {
            add('wire', null, shift < 0 ? 'trunk_left' : 'trunk_right', { percent: Math.round((Math.abs(shift) / height(base)) * 100) });
        } else if (curve > 0.02) {
            add('wire', null, 'trunk_curve');
        }
        const tilt = Math.round(model.lean);
        if (tilt !== 0) {
            add('repot', null, tilt < 0 ? 'lean_left' : 'lean_right', { degrees: Math.abs(tilt) });
        }

        return steps;
    }

    // ---------- Wskazówki ----------
    const UPRIGHT = ['chokkan', 'moyogi', 'hokidachi'];

    /** Drzewko bez liści: szkielet widać w całości, więc można ocenić każdą gałązkę. */
    function bareTips(base, model, { living, room, share, push }) {
        const weight = (branch) => family(model, branch.n).reduce((sum, item) => sum + share(item), 0);
        const cut = (list) => (m) => list.reduce((next, branch) => patch(next, branch.n, { cut: true }), m);

        // Krzyżujące się gałązki ocierają korę: zostaje grubsza
        const hits = [];
        living.forEach((a, i) => living.slice(i + 1).forEach((b) => {
            if (a.parent === b.n || b.parent === a.n || hits.some((pair) => pair.includes(a) || pair.includes(b))) {
                return;
            }
            const meets = a.line.slice(1).some((q, k) => b.line.slice(1).some((s, l) => {
                const [p, r] = [a.line[k], b.line[l]];
                const side = (o, d, e) => (d[0] - o[0]) * (e[1] - o[1]) - (d[1] - o[1]) * (e[0] - o[0]);
                return side(p, q, r) * side(p, q, s) < 0 && side(r, s, p) * side(r, s, q) < 0;
            }));
            if (meets) {
                hits.push(weight(a) < weight(b) ? [a, b] : [b, a]);
            }
        }));
        const crossing = hits.sort((x, y) => weight(y[1]) - weight(x[1])).slice(0, 3);
        if (crossing.length > 0 && crossing.reduce((sum, [a]) => sum + weight(a), 0) < room) {
            const list = crossing.map(([a]) => a);
            push('crossing', 'prune', crossing.flat(), { branches: list.map((branch) => branch.n).join(', '), other: crossing.map(([, b]) => b.n).join(', ') }, cut(list));
        }

        // Pędy zawracające do środka korony
        const inward = living.filter((branch) => {
            const [from, to] = [branch.line[0], branch.line.at(-1)];
            const axis = spline(model.trunk, clamp((from[1] + to[1]) / 2 / Math.max(0.1, model.trunk.at(-1)[1]), 0, 1))[0];
            return branch.parent > 0 && Math.abs(from[0] - axis) > 0.1 && Math.abs(to[0] - axis) < Math.abs(from[0] - axis) - 0.07;
        }).sort((a, b) => weight(a) - weight(b)).slice(0, 3);
        if (inward.length > 0 && inward.reduce((sum, branch) => sum + weight(branch), 0) < room) {
            push('inward', 'prune', inward, { branches: inward.map((branch) => branch.n).join(', ') }, cut(inward));
        }

        // Wybujałe pędy: skrócenie pobudza rozgałęzianie bliżej pnia
        const lengths = living.map((branch) => branch.rx).sort((a, b) => a - b);
        const usual = lengths[lengths.length >> 1];
        const long = living.filter((branch) => branch.rx > usual * 1.45 && size(base, branch) > 0.95).sort((a, b) => b.rx - a.rx).slice(0, 4);
        if (long.length > 1) {
            push('long', 'prune', long, { branches: long.map((branch) => branch.n).join(', ') }, (m) => long.reduce((next, branch) => resize(base, next, branch.n, 0.75), m));
        }
    }

    /**
     * @param {{style: string, category: string}} about cel formowania i rodzaj drzewka
     * @returns {Array<{id: string, op: string, branches: number[], params: object, apply: Function|null, warn: boolean}>}
     */
    function tips(base, model, about) {
        const list = [];
        const push = (id, op, branches, params, apply, warn = false) => list.push({ id, op, branches: branches.map((branch) => branch.n), params, apply, warn });
        const { style } = about;
        const tall = height(model);
        const living = model.branches.filter((branch) => alive(branch) && !lost(model, branch));
        const limbs = living.filter((branch) => !branch.apex && !branch.parent);
        const place3 = new Map(limbs.map((branch) => [branch.n, pose(model, branch)]));
        const at = (branch) => place3.get(branch.n);
        const removed = 1 - total(model) / total(base);
        const room = MAX_CUT - removed;
        const share = (branch) => foliage(branch) / total(base);

        if (model.bare) {
            push('alive', 'refine', [], {}, null, true);
        }
        if (removed > MAX_CUT) {
            push('too_much', 'prune', [], { percent: Math.round(removed * 100) }, null, true);
        }

        if (model.bare) {
            bareTips(base, model, { living, room, share, push });
        }

        // Kannuki-eda: dwie gałęzie naprzeciw siebie na jednej wysokości
        const opposite = [];
        // Kierunek do widza i od widza jest tylko przybliżony, więc regułę sprawdzają gałęzie boczne.
        const sideways = limbs.filter((branch) => Math.abs(Math.cos(at(branch).turn / DEG)) > 0.7);
        sideways.forEach((a, i) => sideways.slice(i + 1).forEach((b) => {
            const [pa, pb] = [at(a), at(b)];
            const facing = Math.abs(wrap(pa.turn - pb.turn)) > 125;
            if (facing && Math.abs(pa.root[1] - pb.root[1]) < tall * 0.045 && Math.min(pa.reach, pb.reach) > 0.12) {
                opposite.push(foliage(a) < foliage(b) ? [a, b] : [b, a]);
            }
        }));
        if (opposite.length > 0) {
            const [weaker, stronger] = opposite.sort((x, y) => foliage(x[0]) - foliage(y[0]))[0];
            if (share(weaker) < room) {
                push('bar', 'prune', [weaker, stronger], { a: weaker.n, b: stronger.n }, (m) => patch(m, weaker.n, { cut: true }));
            } else {
                push('bar_later', 'prune', [weaker, stronger], { a: weaker.n, b: stronger.n }, (m) => resize(base, m, weaker.n, size(base, weaker) * 0.8));
            }
        }

        // Pędy w górę: starsze drzewo ma konary poziome albo opadające
        const steep = about.category === 'conifer' ? 14 : 34;
        const goal = about.category === 'conifer' ? -8 : 12;
        // Kaskada ma nad donicą własną koronę, której gałęzie rosną w górę.
        const crown = style === 'kengai' ? Math.max(...model.trunk.map((point) => point[1])) : Infinity;
        const rising = limbs.filter((branch) => branch.y < crown && at(branch).angle > steep && !(model.bare && at(branch).angle > 66) && at(branch).reach > 0.06).sort((a, b) => at(b).angle - at(a).angle).slice(0, 3);
        if (rising.length > 0) {
            push('rising', 'wire', rising, { branches: rising.map((branch) => branch.n).join(', '), degrees: Math.round(at(rising[0]).angle), goal: Math.abs(goal) }, (m) => rising.reduce((next, branch) => bend(base, next, branch.n, model.bare ? Math.max(goal, at(branch).angle - 25) : goal), m));
        }

        // Górna gałąź szersza od dolnej po tej samej stronie zabiera jej światło
        const shading = [];
        limbs.forEach((low) => limbs.forEach((high) => {
            const same = Math.abs(wrap(at(low).turn - at(high).turn)) < 70;
            const above = high.y - low.y;
            if (same && above > tall * 0.08 && above < tall * 0.5) {
                const over = (at(high).reach + high.rx) / (at(low).reach + low.rx);
                if (over > 1.12) {
                    shading.push({ low, high, over });
                }
            }
        }));
        if (!model.bare && shading.length > 0 && style !== 'kengai' && style !== 'fukinagashi') {
            const { low, high, over } = shading.sort((a, b) => b.over - a.over)[0];
            const k = clamp(size(base, high) / over, 0.55, 0.9);
            push('shade', 'prune', [high, low], { high: high.n, low: low.n, percent: Math.round((1 - k) * 100) }, (m) => resize(base, m, high.n, k));
        }

        // Wierzchołek względem nasady
        const top = model.trunk.at(-1);
        const offset = (top[0] * Math.cos(model.lean / DEG) + top[1] * Math.sin(model.lean / DEG)) / Math.max(tall, 0.1);
        if (UPRIGHT.includes(style) && Math.abs(offset) > (style === 'chokkan' ? 0.07 : 0.14)) {
            const step = clamp(-top[0] * 0.7, -0.16, 0.16);
            push('apex', 'wire', [], { percent: Math.round(Math.abs(offset) * 100), side: offset < 0 ? 'left' : 'right' }, (m) => bendTrunk(base, m, m.trunk.length - 2, [step, 0, 0]));
        }
        if (style === 'shakan' && Math.abs(offset) < 0.2) {
            const direction = offset < 0 ? -1 : 1;
            push('shakan', 'repot', [], { degrees: 12 }, (m) => lean(m, m.lean + 12 * direction));
        }

        // Środek ciężkości korony
        const shift = balance(model);
        if (UPRIGHT.includes(style) && Math.abs(shift) > 0.16) {
            const heavy = limbs.filter((branch) => Math.sign(branch.x) === Math.sign(shift) && size(base, branch) > 0.7).sort((a, b) => foliage(b) * Math.abs(b.x) - foliage(a) * Math.abs(a.x))[0];
            if (heavy) {
                push('balance', 'prune', [heavy], { side: shift < 0 ? 'left' : 'right', percent: Math.round(Math.abs(shift) * 100), n: heavy.n }, (m) => resize(base, m, heavy.n, size(base, heavy) - 0.2));
            }
        }

        // Kaskada schodzi poniżej krawędzi donicy, a wiatr zostawia gałęzie tylko z jednej strony
        if (style === 'kengai') {
            const lowest = [...living].sort((a, b) => a.y - b.y)[0];
            if (lowest && lowest.y - lowest.ry > model.pot.y - model.pot.h * 0.35 && at(lowest)) {
                push('kengai', 'wire', [lowest], { n: lowest.n }, (m) => bend(base, m, lowest.n, at(lowest).angle - 25));
            }
        }
        if (style === 'fukinagashi') {
            const wind = Math.sign(shift) || 1;
            const against = limbs.filter((branch) => Math.sign(branch.x) !== wind && at(branch).reach > 0.1).sort((a, b) => foliage(a) - foliage(b))[0];
            if (against && share(against) < room) {
                push('wind', 'prune', [against], { n: against.n, side: wind < 0 ? 'left' : 'right' }, (m) => patch(m, against.n, { jin: true }));
            }
        }

        // Pierwsza gałąź na ok. 1/3 wysokości: poniżej 1/5 pień ginie w zieleni
        if (style !== 'kengai' && style !== 'yose-ue' && limbs.length > 4) {
            const lowest = [...limbs].sort((a, b) => at(a).root[1] - at(b).root[1])[0];
            const level = at(lowest).root[1] / tall;
            if (level < 0.2 && share(lowest) < room && !list.some((tip) => tip.branches.includes(lowest.n) && tip.op === 'prune')) {
                push('low', 'prune', [lowest], { n: lowest.n, percent: Math.round(level * 100) }, (m) => patch(m, lowest.n, { cut: true }));
            }
        }

        // Duże, pełne chmury: środek nie dostaje światła
        const dense = living.filter((branch) => !branch.line && branch.density > 0.85 && branch.rx > 0.15).sort((a, b) => b.rx - a.rx).slice(0, 3);
        if (dense.length > 0 && room > 0.12) {
            push('dense', 'refine', dense, { branches: dense.map((branch) => branch.n).join(', ') }, (m) => dense.reduce((next, branch) => patch(next, branch.n, { density: 0.75 }), m));
        }

        return list;
    }

    /** Propozycja formy: kolejne wskazówki, dopóki zostają 2/3 ulistnienia. */
    function proposal(base, model, about) {
        let next = model;
        const used = new Set();
        for (let i = 0; i < 8; i++) {
            const tip = tips(base, next, about).find((item) => item.apply && !used.has(item.id));
            if (!tip) {
                break;
            }
            used.add(tip.id);
            const candidate = tip.apply(next);
            if (1 - total(candidate) / total(base) <= MAX_CUT) {
                next = candidate;
            }
        }
        return next;
    }

    window.KomorebiStudio.tips = {
        copy, find, bends, family, lost, alive, pose, size, total, balance, height, wrap, bend, bendTo, resize, patch, lean, bendTrunk, between, plan, tips, proposal, MAX_CUT, MAX_BEND,
    };
})();
