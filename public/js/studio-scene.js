/**
 * Studio formowania: model 3D drzewka w WebGL2, bez bibliotek. Siatki pnia, gałęzi, donicy i drutu liczy z modelu
 * (studio-vision.js `toModel`), a wygląd bierze ze zdjęcia (studio-skin.js): kępki liści to jego wycinki, kora i donica są nim pokryte.
 * Ziemia to osobne ziarna podłoża i mech.
 * Rysuje tylko po zmianie; `scene.set(model)` przebudowuje geometrię w kilka milisekund.
 */
(() => {
    'use strict';

    const TAU = Math.PI * 2;
    const { clamp } = window.KomorebiStudio.vision;
    const LEAVES = {
        pine: { shape: 0, size: 0.044, cover: 4.6 },
        scale: { shape: 1, size: 0.03, cover: 3.2 },
        broad: { shape: 2, size: 0.028, cover: 3.4 },
        maple: { shape: 3, size: 0.036, cover: 3.2 },
    };

    // Wektory i macierze (kolumnowo, jak w WebGL)
    const add = (a, b, s = 1) => [a[0] + b[0] * s, a[1] + b[1] * s, a[2] + b[2] * s];
    const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
    const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
    const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
    const length = (a) => Math.hypot(a[0], a[1], a[2]);
    const norm = (a) => {
        const l = length(a) || 1;
        return [a[0] / l, a[1] / l, a[2] / l];
    };
    const mix = (a, b, t) => a.map((value, i) => value + (b[i] - value) * t);

    function multiply(a, b) {
        const out = new Float32Array(16);
        for (let c = 0; c < 4; c++) {
            for (let r = 0; r < 4; r++) {
                out[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3];
            }
        }
        return out;
    }

    function lookAt(eye, target) {
        const z = norm(sub(eye, target));
        const x = norm(cross([0, 1, 0], z));
        const y = cross(z, x);
        return { x, y, z, matrix: new Float32Array([x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0, -dot(x, eye), -dot(y, eye), -dot(z, eye), 1]) };
    }

    function perspective(fov, aspect, near, far) {
        const f = 1 / Math.tan(fov / 2);
        return new Float32Array([f / aspect, 0, 0, 0, 0, f, 0, 0, 0, 0, (far + near) / (near - far), -1, 0, 0, (2 * far * near) / (near - far), 0]);
    }

    const ortho = (r, near, far) => new Float32Array([1 / r, 0, 0, 0, 0, 1 / r, 0, 0, 0, 0, -2 / (far - near), 0, 0, 0, -(far + near) / (far - near), 1]);

    function random(seed) {
        let s = seed * 7919 + 13;
        return () => {
            s = (s + 0x6d2b79f5) | 0;
            let t = Math.imul(s ^ (s >>> 15), 1 | s);
            t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
    }

    /** Krzywa Catmulla-Roma przez punkty; `u` od 0 do 1. */
    function spline(points, u) {
        const t = clamp(u, 0, 1) * (points.length - 1);
        const i = Math.min(points.length - 2, Math.floor(t));
        const f = t - i;
        const p1 = points[i];
        const p2 = points[i + 1];
        const p0 = points[i - 1] ?? p1.map((v, a) => 2 * v - p2[a]);
        const p3 = points[i + 2] ?? p2.map((v, a) => 2 * v - p1[a]);
        return p1.map((v, a) => 0.5 * (2 * v + (p2[a] - p0[a]) * f + (2 * p0[a] - 5 * v + 4 * p2[a] - p3[a]) * f * f + (3 * v - p0[a] - 3 * p2[a] + p3[a]) * f * f * f));
    }

    const trunkRadius = (model, u) => (model.width / 2) * (0.2 + 0.8 * (1 - u) ** 0.85) * (1 + 0.6 * Math.exp(-u * 16));
    const lookup = (list, u) => {
        const k = clamp(u, 0, 1) * (list.length - 1);
        const i = Math.min(list.length - 2, Math.floor(k));
        return list[i] + (list[i + 1] - list[i]) * (k - i);
    };

    // Pochylenie całego drzewka (kąt posadzenia): obrót wokół nasady w płaszczyźnie frontu; donica stoi prosto.
    function leaned(model, p) {
        const a = (-model.lean * Math.PI) / 180;
        return [p[0] * Math.cos(a) - p[1] * Math.sin(a), p[0] * Math.sin(a) + p[1] * Math.cos(a), p[2]];
    }

    /** Oś gałęzi: wychodzi z pnia lekko w górę i wchodzi pod chmurę. */
    function limb(model, branch) {
        const root = spline(model.trunk, branch.at);
        const tip = [branch.x, branch.y - branch.ry * 0.15, branch.z];
        const flat = [tip[0] - root[0], 0, tip[2] - root[2]];
        const reach = length(flat);
        const rise = clamp((tip[1] - root[1]) * 0.35, -0.05, 0.08);
        return [root, add(add(root, flat, 0.34), [0, 0.02 + rise * 0.6 + reach * 0.05, 0]), add(add(root, flat, 0.72), [0, (tip[1] - root[1]) * 0.82 + reach * 0.03, 0]), tip];
    }

    const limbRadius = (model, branch) => clamp(trunkRadius(model, branch.at) * 0.55, model.width * 0.09, model.width * 0.24) * (0.7 + clamp(branch.rx, 0, 0.4));

    const NO_PHOTO = [-1, -1];

    /** Gałązka bezlistna znika, gdy usunięto albo skrócono poniżej jej nasady gałąź, z której wyrasta. */
    function lost(model, branch) {
        const parent = branch.parent ? model.branches.find((item) => item.n === branch.parent) : null;
        return parent !== null && parent !== undefined && (parent.cut || branch.at > (parent.keep ?? 1) || lost(model, parent));
    }

    const FINE = { pine: 0.6, scale: 0.2, broad: 0.12, maple: 0.12 }; // udział kępek z dodatkowym rysowanym liściem

    // ---------- Siatki ----------
    class Mesh {
        constructor() {
            this.data = [];
            this.index = [];
        }

        /** `uv` to miejsce na zdjęciu; [-1, -1] = kolor bez zdjęcia. */
        vertex(p, n, c, rough, uv = NO_PHOTO) {
            this.data.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0] / 255, c[1] / 255, c[2] / 255, rough, uv[0], uv[1]);
            return this.data.length / 12 - 1;
        }

        /** Rura wzdłuż krzywej; `radius(t, kąt)` pozwala na nabiegi korzeniowe i nierówną korę. */
        tube(curve, radius, color, rough, { rings = 24, sides = 12, cap = true, uv = null } = {}) {
            let normal = null;
            let previous = null;
            for (let i = 0; i <= rings; i++) {
                const t = i / rings;
                const p = curve(t);
                const ahead = norm(sub(curve(Math.min(1, t + 0.01)), curve(Math.max(0, t - 0.01))));
                normal = normal ? norm(sub(normal, ahead.map((v) => v * dot(normal, ahead)))) : norm(cross(ahead, Math.abs(ahead[2]) < 0.9 ? [0, 0, 1] : [1, 0, 0]));
                const side = cross(ahead, normal);
                const ring = [];
                for (let s = 0; s <= sides; s++) {
                    const a = (s / sides) * TAU;
                    const n = add(normal.map((v) => v * Math.cos(a)), side, Math.sin(a));
                    const d = radius(t, a);
                    ring.push(this.vertex(add(p, n, d), n, color(t, a), rough, uv ? uv(t, n, d) : NO_PHOTO));
                }
                if (previous) {
                    for (let s = 0; s < sides; s++) {
                        this.index.push(previous[s], previous[s + 1], ring[s], previous[s + 1], ring[s + 1], ring[s]);
                    }
                }
                previous = ring;
            }
            if (cap) {
                const p = curve(1);
                const n = norm(sub(p, curve(0.98)));
                const center = this.vertex(p, n, color(1, 0), rough, uv ? uv(1, n, 0) : NO_PHOTO);
                for (let s = 0; s < sides; s++) {
                    this.index.push(previous[s], previous[s + 1], center);
                }
            }
        }

        /** Bryła obrotowa o przekroju superelipsy (n = 2 okrągła, n = 6 prostokątna z miękkimi rogami). */
        loft(center, profile, square, depth, color, rough, uv = null) {
            const sides = 48;
            let previous = null;
            profile.forEach(([r, y, shade = 1], i) => {
                const ring = [];
                const [r0, y0] = profile[Math.max(0, i - 1)];
                const [r1, y1] = profile[Math.min(profile.length - 1, i + 1)];
                const slope = norm([y1 - y0, r0 - r1, 0]);
                for (let s = 0; s <= sides; s++) {
                    const a = (s / sides) * TAU;
                    const [ca, sa] = [Math.cos(a), Math.sin(a)];
                    const k = (Math.abs(ca) ** square + Math.abs(sa) ** square) ** (-1 / square);
                    const nx = Math.sign(ca) * Math.abs(ca) ** (square - 1);
                    const nz = Math.sign(sa) * Math.abs(sa) ** (square - 1);
                    const flat = norm([nx, 0, nz]);
                    const p = [center[0] + ca * k * r, center[1] + y, center[2] + sa * k * r * depth];
                    ring.push(this.vertex(p, norm([flat[0] * slope[0], slope[1], flat[2] * slope[0]]), color.map((v) => v * shade), rough, uv ? uv(p) : NO_PHOTO));
                }
                if (previous) {
                    for (let s = 0; s < sides; s++) {
                        this.index.push(previous[s], ring[s], previous[s + 1], previous[s + 1], ring[s], ring[s + 1]);
                    }
                }
                previous = ring;
            });
        }
    }

    const PALE = [214, 200, 178];

    /** Superelipsa donicy: 1 na krawędzi, 0 w środku. */
    const potShape = (pot) => {
        const tall = pot.h > pot.w * 0.55;
        return { square: tall ? 2.2 : pot.oval ? 2.5 : 6, depth: tall ? 1 : 0.68, tall };
    };

    /** Wysokość ziemi: kopczyk opadający ku krawędzi donicy, z garbem przy pniu. */
    function soilHeight(model, x, z) {
        const { pot } = model;
        const { square, depth } = potShape(pot);
        const r = (pot.w / 2) * 0.925;
        const [dx, dz] = [Math.abs(x - pot.x) / r, Math.abs(z) / (r * depth)];
        const n = Math.min(1, (dx ** square + dz ** square) ** (1 / square));
        const hill = Math.exp(-(x * x + z * z) / (model.width * 1.5) ** 2);
        return { n, y: pot.y - Math.min(pot.h * 0.1, 0.012) + (1 - n ** 2.2) * pot.w * 0.045 + hill * (1 - n ** 4) * model.width * 0.16 };
    }

    /** Gałązka bezlistna: rura wzdłuż odczytanej linii, z węzłami i krótkimi odrostami. */
    function bareBranch(mesh, model, branch, options, skin, project) {
        if (lost(model, branch)) {
            return;
        }
        const points = branch.line.map((p) => leaned(model, p));
        const radii = branch.line.map((p) => p[3]);
        const origin = skin?.base.branches.find((item) => item.n === branch.n);
        const cover = branch.jin || !origin?.line ? null : project(origin.line);
        const bark = model.colors.bark;
        const curve = (t) => spline(points, t).slice(0, 3);
        const seed = branch.n * 1.7;
        const thick = (t) => Math.max(0.0026, lookup(radii, t)) * (1 + 0.16 * Math.sin(t * 23 + seed) * Math.sin(t * 9 + seed * 2));
        const total = points.reduce((sum, p, i) => sum + (i === 0 ? 0 : length(sub(p, points[i - 1]))), 0);
        if (branch.cut) {
            const stub = clamp((trunkRadius(model, branch.parent ? 1 : branch.at) + 0.012) / (total || 1), 0.03, 0.4);
            mesh.tube((t) => curve(t * stub), () => thick(0), (t) => (t > 0.85 ? PALE : bark), 0.6, { rings: 4, sides: 8 });
            return;
        }
        const keep = branch.keep ?? 1;
        // Składowa powyżej 255 oznacza dla shadera zaznaczoną gałąź.
        const tone = branch.jin ? PALE : branch.n === options.selected ? [bark[0] + 400, bark[1], bark[2]] : bark;
        const rough = branch.jin ? 0.45 : 1;
        const rings = clamp(Math.round(total * 70), 8, 44);
        mesh.tube((t) => curve(t * keep), (t, a) => thick(t * keep) * (1 + 0.09 * Math.sin(a * 3 + t * 15 + seed)) * (t > 0.96 && keep === 1 ? 0.75 : 1), () => tone, rough, { rings, sides: 9, uv: cover && ((t, n, d) => cover(t * keep, n, d)) });

        // Krótkie odrosty i pąki: na zdjęciu widać je jako zgrubienia
        const rnd = random(branch.n * 43);
        const spurs = clamp(Math.round(total * keep * 16), 1, 9);
        for (let i = 0; i < spurs; i++) {
            const t = (0.2 + 0.78 * rnd()) * keep;
            const p = curve(t);
            const ahead = norm(sub(curve(Math.min(1, t + 0.02)), curve(Math.max(0, t - 0.02))));
            const a = rnd() * TAU;
            const out = norm(add(add(cross(ahead, [Math.cos(a), 0.2, Math.sin(a)]), ahead, 0.5), [0, 1, 0], 0.35));
            const size = 0.008 + rnd() * 0.014;
            const r = thick(t) * (0.45 + rnd() * 0.25);
            mesh.tube((k) => add(p, out, thick(t) * 0.4 + size * k), (k) => r * (1 - 0.25 * k + 0.35 * Math.sin(k * 3)), () => tone, rough, { rings: 4, sides: 6, uv: cover && ((k, n, d) => cover(t, n, d)) });
        }

        if (options.wired?.has(branch.n) && !branch.jin) {
            const turns = clamp((total * keep) / (thick(0.3) * 7), 3, 18);
            mesh.tube((k) => {
                const u = k * 0.94 * keep;
                const ahead = norm(sub(curve(Math.min(1, u + 0.02)), curve(Math.max(0, u - 0.02))));
                const n = norm(cross(ahead, Math.abs(ahead[1]) < 0.9 ? [0, 1, 0] : [1, 0, 0]));
                const a = k * turns * TAU;
                const d = thick(u) * 1.2 + 0.0014;
                return add(add(curve(u), n, Math.cos(a) * d), cross(ahead, n), Math.sin(a) * d);
            }, () => 0.0021, () => [196, 118, 72], 0, { rings: Math.round(turns * 12), sides: 5 });
        }
    }

    function buildWood(model, options, skin) {
        const mesh = new Mesh();
        const bark = model.colors.bark;
        const trunk = (t) => leaned(model, spline(model.trunk, t));
        const girth = (t) => (skin ? lookup(skin.girth, t) : 1);
        // Zdjęcie jest rzutowane z przodu na drzewko sprzed formowania, więc przy wyginaniu kora jedzie razem z drewnem.
        const project = (points) => (skin ? (t, n, d) => {
            const p = add(spline(points, t), n, d);
            return skin.toPhoto(p[0], p[1]);
        } : null);
        mesh.tube(
            (t) => add(trunk(t), [0, -0.012, 0], 1 - t),
            (t, a) => trunkRadius(model, t) * girth(t) * (1 + 0.06 * Math.sin(a * 3 + t * 9) + 0.045 * Math.sin(a * 5 - t * 17) + 0.02 * Math.sin(a * 9 + t * 31) + Math.exp(-t * 18) * 0.2 * Math.sin(a * 5 + 0.6)),
            (t) => mix(bark, bark.map((v) => Math.min(255, v * 1.14 + 6)), t),
            1,
            { rings: 64, sides: 24, uv: project(skin?.base.trunk) },
        );

        // Nebari: korzenie rozchodzą się od nasady i chowają w ziemi.
        const rootRnd = random(5);
        const foot = trunkRadius(model, 0.02) * girth(0);
        const roots = 7;
        for (let i = 0; i < roots; i++) {
            const a = (i / roots) * TAU + rootRnd() * 0.5;
            let reach = foot * (1.7 + rootRnd() * 1.1);
            // Korzeń musi zniknąć w ziemi, zanim dojdzie do ścianki donicy.
            while (reach > foot * 0.6 && soilHeight(model, Math.cos(a) * reach, Math.sin(a) * reach).n > 0.72) {
                reach *= 0.86;
            }
            const thick = foot * (0.24 + rootRnd() * 0.14);
            const bend = (rootRnd() - 0.5) * 0.5;
            const spot = (k, lift) => {
                const angle = a + bend * k;
                const [x, z] = [Math.cos(angle) * reach * k, Math.sin(angle) * reach * k];
                return [x, soilHeight(model, x, z).y + lift, z];
            };
            const start = [Math.cos(a) * foot * 0.35, foot * 0.75 + soilHeight(model, 0, 0).y, Math.sin(a) * foot * 0.35];
            const points = [start, spot(0.42, thick * 0.55), spot(0.7, thick * 0.1), spot(1, -thick * 1.6)];
            // Kolor z nasady pnia: dalej na zdjęciu jest już ziemia albo donica.
            const near = points.map((p) => [p[0] * 0.4, Math.max(p[1], 0) + foot * 0.5, p[2]]);
            mesh.tube((t) => spline(points, t), (t, b) => thick * (1.15 - 0.75 * t) * (1 + 0.08 * Math.sin(b * 4 + t * 13)), () => bark, 1, { rings: 12, sides: 9, uv: project(near) });
        }

        model.branches.forEach((branch) => {
            if (branch.line) {
                bareBranch(mesh, model, branch, options, skin, project);
                return;
            }
            if (branch.cut) {
                // Ślad po cięciu: krótki jasny sęk.
                const points = limb(model, branch).map((p) => leaned(model, p));
                const stub = clamp((trunkRadius(model, branch.at) * 1.35) / (length(sub(points[3], points[0])) || 1), 0.05, 0.5);
                mesh.tube((t) => spline(points, t * stub), () => limbRadius(model, branch) * 0.95, (t) => (t > 0.9 ? PALE : bark), 0.6, { rings: 4, sides: 10 });
                return;
            }
            const straight = limb(model, branch);
            // Gałąź nie jest łukiem z cyrkla: lekko się łamie, mocniej w połowie długości.
            const kink = random(branch.n * 17);
            [1, 2].forEach((k) => {
                straight[k] = straight[k].map((v, axis) => v + (kink() - 0.5) * (axis === 1 ? 0.045 : 0.035));
            });
            const points = straight.map((p) => leaned(model, p));
            const cover = project(skin ? limb(skin.base, skin.base.branches.find((item) => item.n === branch.n)) : null);
            const r = limbRadius(model, branch);
            const tone = branch.jin ? PALE : mix(bark, bark.map((v) => Math.min(255, v * 1.1 + 4)), 0.5);
            const reach = branch.jin ? 0.9 : 1;
            if (!branch.apex || length(sub(points[3], points[0])) > 0.03) {
                mesh.tube((t) => spline(points, t * reach), (t, a) => r * (1 - t * (branch.jin ? 0.93 : 0.62)) * (1 + 0.07 * Math.sin(a * 3 + t * 11)), () => tone, branch.jin ? 0.45 : 1, { rings: 20, sides: 10, uv: branch.jin ? null : cover });
            }

            // Gałązki rozchodzące się w chmurze
            const rnd = random(branch.n * 31);
            const twigs = branch.jin ? 3 : clamp(Math.round(branch.rx * 40), 4, 9);
            for (let i = 0; i < twigs; i++) {
                const start = spline(points, reach * (branch.jin ? 0.45 + i * 0.16 : 0.62 + rnd() * 0.36));
                const a = (i / twigs) * TAU + rnd();
                const k = branch.jin ? 0.32 : 0.62;
                const end = leaned(model, [branch.x + Math.cos(a) * branch.rx * k, branch.y + branch.ry * (branch.jin ? 0.6 : 0.3), branch.z + Math.sin(a) * branch.rz * k]);
                const middle = add(mix(start, end, 0.5), [0, -0.01, 0]);
                mesh.tube((t) => spline([start, middle, end], t), (t) => r * (branch.jin ? 0.34 : 0.3) * (1 - t * 0.75), () => tone, branch.jin ? 0.45 : 1, { rings: 5, sides: 5 });
            }

            if (options.wired?.has(branch.n) && !branch.jin) {
                const turns = clamp(length(sub(points[3], points[0])) / (r * 5.2), 3, 14);
                mesh.tube((t) => {
                    const u = t * 0.94;
                    const p = spline(points, u);
                    const ahead = norm(sub(spline(points, u + 0.02), spline(points, u - 0.02)));
                    const n = norm(cross(ahead, Math.abs(ahead[1]) < 0.9 ? [0, 1, 0] : [1, 0, 0]));
                    const s = cross(ahead, n);
                    const a = t * turns * TAU;
                    const d = r * (1 - u * 0.62) + r * 0.16;
                    return add(add(p, n, Math.cos(a) * d), s, Math.sin(a) * d);
                }, () => Math.max(0.0022, r * 0.17), () => [196, 118, 72], 0, { rings: Math.round(turns * 14), sides: 5 });
            }
        });

        if (options.trunkWired) {
            const turns = 9;
            mesh.tube((t) => {
                const u = 0.05 + t * 0.8;
                const p = trunk(u);
                const a = t * turns * TAU;
                const ahead = norm(sub(trunk(u + 0.01), trunk(u - 0.01)));
                const n = norm(cross(ahead, [0, 0, 1]));
                const d = trunkRadius(model, u) * 1.06 + 0.003;
                return add(add(p, n, Math.cos(a) * d), cross(ahead, n), Math.sin(a) * d);
            }, () => 0.0046, () => [196, 118, 72], 0, { rings: turns * 16, sides: 5 });
        }

        // Donica: niska prostokątna albo wysoka okrągła, zależnie od proporcji na zdjęciu
        const { pot } = model;
        const { square, depth, tall } = potShape(pot);
        const r = pot.w / 2;
        const inside = -Math.min(pot.h * 0.1, 0.012);
        const c = skin?.clay ?? model.colors.pot;
        const wall = skin?.pot
            ? [...skin.pot].reverse().map(([k, width], i) => [r * width, -pot.h * k, i === 0 ? 0.8 : 1])
            : [[r * (tall ? 0.7 : 0.82), -pot.h * 0.94, 0.85], [r * (tall ? 0.86 : 0.93), -pot.h * 0.35, 1], [r * 0.95, -pot.h * 0.16, 1]];
        const lip = Math.max(0.99, (skin?.pot?.[0][1] ?? 0.95) + 0.012);
        mesh.loft([pot.x, pot.y, 0], [
            [r * 0.2, -pot.h, 0.5], [wall[0][0] * 0.96, -pot.h, 0.6], ...wall,
            [r * lip, -pot.h * 0.06, 1.05], [r * lip * 1.005, -pot.h * 0.015, 1.1], [r * lip * 0.99, 0, 1.1], [r * 0.94, 0, 1], [r * 0.925, inside - 0.004, 0.6],
        ], square, depth, c, 0.25, skin ? (p) => skin.toPot(p[0], p[1]) : null);
        // Nóżki unoszą donicę nad blat.
        if (!tall && !pot.oval) {
            [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([sx, sz]) => mesh.loft([pot.x + sx * wall[0][0] * 0.74, pot.y - pot.h, sz * wall[0][0] * depth * 0.7], [[0.0001, -0.016, 0.5], [r * 0.12, -0.016, 0.6], [r * 0.14, 0.004, 0.75]], 5, 0.6, c, 0.25));
        }

        // Ciemne dno pod ziarnami podłoża
        const steps = 10;
        const bed = [];
        for (let i = 0; i <= steps; i++) {
            const n = 1 - i / steps;
            bed.push([r * 0.925 * n + 0.0001, inside + (1 - n ** 2.2) * pot.w * 0.045 - 0.003, 1]);
        }
        mesh.loft([pot.x, pot.y, 0], bed, square, depth, [46, 36, 26], 2);

        return mesh;
    }

    /** Liście rysowane na kilku kopułkach w każdej chmurze: dla gałęzi, których nie widać na zdjęciu. */
    function drawnLeaves(model, selected, skin) {
        const kind = LEAVES[model.leaf] ?? LEAVES.broad;
        const out = [];
        const [dark, middle, light] = model.colors.foliage;
        model.branches.forEach((branch) => {
            if (branch.line || branch.cut || branch.jin || skin?.leaves.has(branch.n)) {
                return;
            }
            const rnd = random(branch.n * 101);
            const domes = clamp(Math.round(5 + branch.rx * 26), 6, 15);
            const amount = clamp(Math.round(((Math.PI * branch.rx * branch.rz) / kind.size ** 2) * kind.cover * 1.5), 90, 3200);
            const centers = [];
            for (let i = 0; i < domes; i++) {
                const a = i * 2.39996 + rnd() * 0.4;
                const d = Math.sqrt((i + 0.35) / domes) * 0.72;
                centers.push([Math.cos(a) * d, (1 - d * d) * 0.34 - 0.1 + rnd() * 0.12, Math.sin(a) * d, 0.36 + rnd() * 0.12]);
            }
            for (let i = 0; i < amount; i++) {
                const dome = centers[Math.floor(rnd() * domes)];
                const a = rnd() * TAU;
                const up = rnd() ** 0.8 * 1.25 - 0.25;
                const flat = Math.sqrt(Math.max(0, 1 - up * up));
                const shell = 0.62 + 0.4 * rnd() ** 0.6;
                const dir = [Math.cos(a) * flat, up, Math.sin(a) * flat];
                const keep = rnd();
                const spin = rnd() * TAU;
                const tilt = rnd();
                const tone = rnd();
                if (keep > branch.density) {
                    continue;
                }
                const local = [dome[0] + dir[0] * dome[3] * shell, dome[1] + dir[1] * dome[3] * shell * 1.15, dome[2] + dir[2] * dome[3] * shell];
                const p = leaned(model, [branch.x + local[0] * branch.rx, branch.y + local[1] * branch.ry * 1.55, branch.z + local[2] * branch.rz]);
                const n = norm([dir[0] * 0.75 + local[0] * 0.35, dir[1] * 0.7 + 0.42, dir[2] * 0.75 + local[2] * 0.35]);
                const height = clamp(local[1] * 0.75 + 0.42 + dir[1] * 0.3, 0, 1);
                const k = clamp(height * 0.72 + tone * 0.42 - 0.08, 0, 1);
                const color = k < 0.5 ? mix(dark, middle, k * 2) : mix(middle, light, k * 2 - 1);
                const shade = 0.38 + 0.62 * height * (0.55 + 0.45 * shell);
                out.push(p[0], p[1], p[2], n[0], n[1], n[2], color[0] / 255, color[1] / 255, color[2] / 255, shade, kind.size * (0.72 + tone * 0.5), spin, tilt, branch.n === selected ? 1 : 0);
            }
        });

        return out;
    }

    /** Szum 0–1 o miękkich plamach (dwie skale), do rozkładu mchu. */
    function patches(x, z) {
        const cell = (px, pz) => {
            const s = Math.sin(px * 127.1 + pz * 311.7) * 43758.5453;
            return s - Math.floor(s);
        };
        const smooth = (scale, shift) => {
            const [gx, gz] = [x * scale + shift, z * scale + shift];
            const [ix, iz] = [Math.floor(gx), Math.floor(gz)];
            const [fx, fz] = [gx - ix, gz - iz].map((f) => f * f * (3 - 2 * f));
            return (cell(ix, iz) * (1 - fx) + cell(ix + 1, iz) * fx) * (1 - fz) + (cell(ix, iz + 1) * (1 - fx) + cell(ix + 1, iz + 1) * fx) * fz;
        };
        return smooth(9, 3.7) * 0.7 + smooth(23, 8.1) * 0.3;
    }

    // Akadama, lawa i pumeks: typowa mieszanka podłoża do bonsai
    const GRAINS = [[150, 102, 62], [168, 120, 78], [128, 84, 52], [112, 74, 50], [84, 62, 50], [70, 58, 52], [176, 158, 132]];

    /** Ziemia: ziarna podłoża i poduszki mchu, każde jako mała kula zwrócona do kamery. */
    function buildSoil(model, skin) {
        const { pot } = model;
        const { square, depth } = potShape(pot);
        const rnd = random(913);
        const r = (pot.w / 2) * 0.925;
        const moss = skin?.ground.moss ?? 0.45;
        const green = skin?.ground.mossColor ?? [92, 108, 52];
        // Próg szumu dobrany tak, żeby mech zajął udział zmierzony na zdjęciu.
        const samples = Array.from({ length: 400 }, () => patches((rnd() - 0.5) * pot.w, (rnd() - 0.5) * pot.w)).sort((a, b) => b - a);
        const limit = moss === 0 ? 2 : samples[Math.min(399, Math.floor(moss * 400))];
        const out = [];
        const area = pot.w * pot.w * depth;
        const scatter = (amount, place) => {
            for (let i = 0; i < amount; i++) {
                const [x, z] = [pot.x + (rnd() * 2 - 1) * r, (rnd() * 2 - 1) * r * depth];
                const ground = soilHeight(model, x, z);
                if ((Math.abs((x - pot.x) / r) ** square + Math.abs(z / (r * depth)) ** square) < 0.985) {
                    place(x, z, ground);
                }
            }
        };
        scatter(clamp(Math.round(area / 0.0085 ** 2) * 2.1, 900, 9000), (x, z, ground) => {
            if (patches(x, z) > limit + 0.04) {
                return;
            }
            const mineral = GRAINS[Math.floor(rnd() * GRAINS.length)];
            const tone = skin?.ground.grit ? mix(mineral, skin.ground.grit, 0.72) : mineral;
            const size = 0.0042 + rnd() ** 2 * 0.0052;
            const wet = 0.62 + rnd() * 0.4;
            out.push(x, ground.y + size * (0.1 + rnd() * 0.7), z, (tone[0] * wet) / 255, (tone[1] * wet) / 255, (tone[2] * wet) / 255, size, 0, rnd());
        });
        scatter(clamp(Math.round(area / 0.0075 ** 2) * 3.4, 1200, 15000), (x, z, ground) => {
            const depthOf = patches(x, z) - limit;
            if (depthOf < 0) {
                return;
            }
            const puff = clamp(depthOf * 7, 0, 1);
            const size = 0.0048 + rnd() * 0.004;
            const tone = 0.7 + rnd() * 0.5;
            const dry = rnd() < 0.12 ? 1.25 : 1;
            out.push(x, ground.y + puff * 0.011 + rnd() * 0.003, z, (green[0] * tone * dry) / 255, (green[1] * tone) / 255, (green[2] * tone * 0.9) / 255, size, 1, rnd());
        });

        return new Float32Array(out);
    }

    /** Kępki ze zdjęcia (karty) i drobne liście w kolorze tego samego miejsca, które rozbijają krawędzie kart. */
    function buildLeaves(model, selected, skin) {
        const fine = drawnLeaves(model, selected, skin);
        const cards = [];
        const kind = LEAVES[model.leaf] ?? LEAVES.broad;
        model.branches.forEach((branch) => {
            const list = skin?.leaves.get(branch.n);
            if (!list || branch.cut || branch.jin) {
                return;
            }
            const pick = branch.n === selected ? 1 : 0;
            const rnd = random(branch.n * 57);
            list.forEach((leaf) => {
                const p = leaned(model, [branch.x + leaf.lx * branch.rx, branch.y + leaf.ly * branch.ry, branch.z + leaf.lz * branch.rz]);
                const n = norm([leaf.lx * 0.8, leaf.ly * 0.7 + 0.45, leaf.lz * 0.9]);
                const deep = clamp(0.66 + 0.34 * (leaf.lx ** 2 + leaf.ly ** 2 + leaf.lz ** 2), 0.66, 1);
                const jitter = [rnd(), rnd(), rnd(), rnd()];
                if (leaf.keep > branch.density) {
                    return;
                }
                cards.push(...p, ...n, leaf.u, leaf.v, skin.card * leaf.size, deep, leaf.spin, 0, pick);
                if (jitter[3] < (FINE[model.leaf] ?? 0.12)) {
                    const s = skin.card * 0.55;
                    fine.push(p[0] + (jitter[0] - 0.5) * s, p[1] + (jitter[1] - 0.4) * s, p[2] + (jitter[2] - 0.5) * s + 0.01 * Math.sign(leaf.lz), ...n, leaf.color[0] / 255, leaf.color[1] / 255, leaf.color[2] / 255, 1, kind.size * (0.45 + jitter[0] * 0.3), jitter[1] * TAU, jitter[2], pick);
                }
            });
        });

        return { fine: new Float32Array(fine), cards: new Float32Array(cards) };
    }

    // ---------- Shadery ----------
    const LIGHT = `
        uniform mat4 uLight; uniform sampler2D uShadow; uniform vec3 uSun; uniform vec3 uSky; uniform vec3 uGround;
        float lit(vec3 world, float bias) {
            vec4 q = uLight * vec4(world, 1.0);
            vec3 s = q.xyz * 0.5 + 0.5;
            if (s.x < 0.0 || s.x > 1.0 || s.y < 0.0 || s.y > 1.0) return 1.0;
            // Próbki na obróconej spirali: miękki brzeg cienia bez pasków
            float sum = 0.0, turn = fract(sin(dot(gl_FragCoord.xy, vec2(12.9898, 78.233))) * 43758.5453) * 6.283;
            vec2 px = 2.6 / vec2(textureSize(uShadow, 0));
            for (int i = 0; i < 14; i++) {
                float a = turn + float(i) * 2.39996, r = sqrt((float(i) + 0.5) / 14.0);
                sum += texture(uShadow, s.xy + vec2(cos(a), sin(a)) * r * px).r + bias < s.z ? 0.0 : 1.0;
            }
            return sum / 14.0;
        }
        vec3 finish(vec3 c) { c = c / (c * 0.28 + 0.86); return pow(clamp(c, 0.0, 1.0), vec3(1.0 / 2.2)); }`;

    const WOOD_VERTEX = `#version 300 es
        layout(location=0) in vec3 aPos; layout(location=1) in vec3 aNormal; layout(location=2) in vec3 aColor; layout(location=3) in float aRough; layout(location=4) in vec2 aUv;
        uniform mat4 uCamera; out vec3 vPos; out vec3 vNormal; out vec3 vColor; out float vRough; out vec2 vUv;
        void main() { vUv = aUv; vPos = aPos; vNormal = aNormal; vColor = aColor; vRough = aRough; gl_Position = uCamera * vec4(aPos, 1.0); }`;
    const WOOD_FRAGMENT = `#version 300 es
        precision highp float; in vec3 vPos; in vec3 vNormal; in vec3 vColor; in float vRough; in vec2 vUv; out vec4 color; uniform vec3 uEye; uniform sampler2D uPhoto; uniform float uHasPhoto; ${LIGHT}
        float hash(vec3 p) { p = fract(p * 0.3183 + 0.1); p *= 17.0; return fract(p.x * p.y * p.z * (p.x + p.y + p.z)); }
        float noise(vec3 x) { vec3 i = floor(x), f = fract(x); f = f * f * (3.0 - 2.0 * f);
            return mix(mix(mix(hash(i), hash(i + vec3(1,0,0)), f.x), mix(hash(i + vec3(0,1,0)), hash(i + vec3(1,1,0)), f.x), f.y),
                       mix(mix(hash(i + vec3(0,0,1)), hash(i + vec3(1,0,1)), f.x), mix(hash(i + vec3(0,1,1)), hash(i + vec3(1,1,1)), f.x), f.y), f.z); }
        void main() {
            vec3 n = normalize(vNormal); vec3 base = pow(vec3(vColor.r > 1.2 ? vColor.r - 400.0 / 255.0 : vColor.r, vColor.gb), vec3(2.2)); vec3 view = normalize(uEye - vPos);
            bool photo = uHasPhoto > 0.5 && vUv.x > -0.5;
            if (vRough > 1.5) {
                base *= 0.6 + noise(vPos * 120.0) * 0.8;
            } else if (vRough > 0.3) {
                float grain = noise(vec3(vPos.x * 60.0, vPos.y * 17.0, vPos.z * 60.0)); float crack = noise(vec3(vPos.x * 130.0, vPos.y * 38.0, vPos.z * 130.0));
                float relief = 0.5 + grain * 0.75 + crack * 0.3;
                if (photo) {
                    // Z przodu prawdziwa kora ze zdjęcia, na bokach i z tyłu jej kolor z rysowaną fakturą.
                    vec4 shot = texture(uPhoto, vUv); vec3 blur = pow(textureLod(uPhoto, vUv, 4.0).rgb, vec3(2.2));
                    float facing = smoothstep(0.2, 0.75, abs(n.z)) * (0.35 + 0.65 * shot.a);
                    base = mix(max(blur, base * 0.35) * relief * 1.1, pow(shot.rgb, vec3(2.2)) * mix(1.0, relief, 0.3), facing);
                } else { base *= mix(1.0, relief, vRough); }
                n = normalize(n + (vec3(crack, grain, crack) - 0.5) * 0.7 * vRough);
            } else if (photo) {
                vec4 shot = texture(uPhoto, vUv); vec3 blur = pow(textureLod(uPhoto, vUv, 5.0).rgb, vec3(2.2));
                float facing = smoothstep(0.35, 0.85, n.z) * shot.a;
                float speck = 0.92 + 0.16 * noise(vPos * 160.0);
                base = mix(mix(base, blur, 0.5) * speck, pow(shot.rgb, vec3(2.2)), facing);
            }
            float s = lit(vPos, 0.004); float d = max(dot(n, uSun), 0.0);
            vec3 ambient = mix(uGround, uSky, n.y * 0.5 + 0.5);
            vec3 c = base * (ambient * 0.8 + vec3(1.45, 1.36, 1.2) * d * s);
            float gloss = vRough < 0.1 ? 0.7 : vRough < 0.3 ? 0.10 : 0.0;
            c += gloss * s * pow(max(dot(n, normalize(uSun + view)), 0.0), vRough < 0.1 ? 28.0 : 36.0) * mix(vec3(1.0), vColor * 1.6, vRough < 0.1 ? 1.0 : 0.0);
            if (vColor.r > 1.2) c = c * 1.45 + vec3(0.05, 0.045, 0.015);
            color = vec4(finish(c), 1.0);
        }`;
    const LEAF_VERTEX = `#version 300 es
        layout(location=0) in vec2 aCorner; layout(location=1) in vec3 aPos; layout(location=2) in vec3 aNormal; layout(location=3) in vec3 aColor; layout(location=4) in vec2 aShade; layout(location=5) in vec3 aTurn;
        uniform mat4 uCamera; uniform vec3 uFacing; out vec2 vUv; out vec3 vPos; out vec3 vNormal; out vec3 vColor; out float vShade; out float vPick;
        void main() {
            vec3 face = normalize(mix(aNormal, uFacing * (dot(aNormal, uFacing) < 0.0 ? -1.0 : 1.0), 0.45 + aTurn.y * 0.35));
            vec3 u = normalize(cross(face, abs(face.y) < 0.95 ? vec3(0,1,0) : vec3(1,0,0))); vec3 v = cross(u, face);
            float c = cos(aTurn.x), s = sin(aTurn.x); vec2 q = mat2(c, s, -s, c) * aCorner;
            vPos = aPos + (u * q.x + v * q.y) * aShade.y; vUv = aCorner; vNormal = aNormal; vColor = aColor; vShade = aShade.x; vPick = aTurn.z;
            gl_Position = uCamera * vec4(vPos, 1.0);
        }`;
    const LEAF_SHAPE = `
        uniform int uShape;
        float cover(vec2 p) {
            float r = length(p), a = atan(p.x, p.y);
            if (uShape == 0) { if (r > 1.0) return -1.0; return 0.085 * (1.2 - r) + 0.012 - abs(sin(a * 6.5)) * r * 0.42; }
            if (uShape == 1) return 0.62 + 0.26 * cos(a * 5.0) + 0.1 * cos(a * 9.0 + 1.0) - r;
            if (uShape == 2) return 0.5 * (1.0 - p.y * p.y) - abs(p.x);
            float lobes = pow(abs(cos(a * 2.5)), 2.4); float fade = mix(1.0, 0.55, smoothstep(2.0, 3.0, abs(a)));
            return (0.26 + 0.74 * lobes) * fade - r;
        }`;
    const LEAF_FRAGMENT = `#version 300 es
        precision highp float; in vec2 vUv; in vec3 vPos; in vec3 vNormal; in vec3 vColor; in float vShade; in float vPick; out vec4 color; uniform vec3 uFacing; uniform float uGlow; ${LIGHT} ${LEAF_SHAPE}
        void main() {
            if (cover(vUv) < 0.0) discard;
            vec3 n = normalize(vNormal); vec3 base = pow(vColor, vec3(2.2)) * (0.86 + 0.3 * (1.0 - length(vUv)));
            float s = lit(vPos, 0.012); float d = max((dot(n, uSun) + 0.25) / 1.25, 0.0);
            float through = pow(max(dot(-uFacing, uSun), 0.0), 2.0) * 0.5;
            vec3 ambient = mix(uGround, uSky, n.y * 0.5 + 0.5);
            vec3 c = base * vShade * (ambient * 0.62 + vec3(1.3, 1.2, 1.0) * (d + through) * mix(0.1, 1.0, s));
            c = mix(c, c * 1.35 + vec3(0.035, 0.03, 0.01), vPick * uGlow);
            color = vec4(finish(c), 1.0);
        }`;
    const CARD_VERTEX = `#version 300 es
        layout(location=0) in vec2 aCorner; layout(location=1) in vec3 aPos; layout(location=2) in vec3 aNormal; layout(location=3) in vec2 aUv; layout(location=4) in vec2 aSize; layout(location=5) in vec3 aTurn;
        uniform mat4 uCamera; uniform vec3 uFacing; uniform vec2 uEdge; uniform float uCard;
        out vec2 vUv; out vec2 vCorner; out vec3 vPos; out vec3 vNormal; out float vShade; out float vPick; out float vSeed;
        void main() {
            // Karta patrzy na kamerę i tylko lekko się odchyla, a wycinek zdjęcia stoi prosto: z przodu układają się w to samo ulistnienie.
            vec3 face = normalize(mix(aNormal, uFacing * (dot(aNormal, uFacing) < 0.0 ? -1.0 : 1.0), 0.78));
            vec3 u = normalize(cross(vec3(0.0, 1.0, 0.001), face)); vec3 v = cross(face, u);
            float a = (aTurn.x - 0.5) * 0.5, c = cos(a), s = sin(a); vec2 q = mat2(c, s, -s, c) * aCorner;
            vPos = aPos + (u * q.x + v * q.y) * aSize.x * 0.5; vCorner = aCorner;
            float grow = aSize.x / uCard;
            vUv = aUv + vec2(q.x, -q.y) * uEdge * grow * 0.5; vNormal = aNormal; vShade = aSize.y; vPick = aTurn.z; vSeed = aTurn.x * 40.0;
            gl_Position = uCamera * vec4(vPos, 1.0);
        }`;
    const CARD_SHAPE = `
        uniform sampler2D uPhoto;
        float cover(vec2 uv, vec2 p, float seed) {
            float a = atan(p.y, p.x);
            float edge = 0.86 + 0.09 * sin(a * 5.0 + seed) + 0.07 * sin(a * 11.0 - seed * 2.0) - length(p);
            return min(texture(uPhoto, uv).a - 0.42, edge);
        }`;
    const CARD_FRAGMENT = `#version 300 es
        precision highp float; in vec2 vUv; in vec2 vCorner; in vec3 vPos; in vec3 vNormal; in float vShade; in float vPick; in float vSeed; out vec4 color; uniform vec3 uFacing; uniform float uGlow; ${LIGHT} ${CARD_SHAPE}
        void main() {
            if (cover(vUv, vCorner, vSeed) < 0.0) discard;
            vec3 n = normalize(vNormal); vec3 base = pow(texture(uPhoto, vUv).rgb, vec3(2.2));
            float s = lit(vPos, 0.018); float d = max((dot(n, uSun) + 0.35) / 1.35, 0.0);
            // Zdjęcie ma już własne światło, więc słońce sceny tylko je modeluje.
            vec3 c = base * vShade * (0.62 + 0.95 * d * mix(0.2, 1.0, s)) * vec3(1.04, 1.02, 0.94);
            c = mix(c, c * 1.35 + vec3(0.035, 0.03, 0.01), vPick * uGlow);
            color = vec4(finish(c), 1.0);
        }`;
    const CARD_DEPTH_FRAGMENT = `#version 300 es
        precision highp float; in vec2 vUv; in vec2 vCorner; in float vSeed; ${CARD_SHAPE} void main() { if (cover(vUv, vCorner, vSeed) < 0.0) discard; }`;
    const GRAIN_VERTEX = `#version 300 es
        layout(location=0) in vec2 aCorner; layout(location=1) in vec3 aPos; layout(location=2) in vec3 aColor; layout(location=3) in vec3 aKind;
        uniform mat4 uCamera; uniform vec3 uRight; uniform vec3 uUp; uniform vec3 uFacing; out vec2 vCorner; out vec3 vPos; out vec3 vColor; out float vMoss; out float vSeed;
        void main() {
            vec2 q = aCorner; q.x *= 0.85 + 0.35 * fract(aKind.z * 7.0);
            vPos = aPos + (uRight * q.x + uUp * q.y) * aKind.x; vCorner = aCorner; vColor = aColor; vMoss = aKind.y; vSeed = aKind.z * 50.0;
            gl_Position = uCamera * vec4(vPos + uFacing * aKind.x * 0.5, 1.0);
        }`;
    const GRAIN_FRAGMENT = `#version 300 es
        precision highp float; in vec2 vCorner; in vec3 vPos; in vec3 vColor; in float vMoss; in float vSeed; out vec4 color; uniform vec3 uRight; uniform vec3 uUp; uniform vec3 uFacing; ${LIGHT}
        void main() {
            float r = length(vCorner), a = atan(vCorner.y, vCorner.x);
            // Ziarno jest kanciaste, mech ma włoskowaty brzeg.
            float rim = vMoss > 0.5 ? 0.72 + 0.26 * abs(sin(a * 7.0 + vSeed)) : 0.84 + 0.1 * sin(a * 3.0 + vSeed) + 0.06 * sin(a * 5.0 - vSeed);
            if (r > rim) discard;
            vec3 local = vec3(vCorner / rim, sqrt(max(0.0, 1.0 - min(1.0, r * r / (rim * rim)))));
            if (vMoss < 0.5) local = normalize(floor(local * 2.6 + 0.5 + fract(vSeed)) + 0.35 * local);
            vec3 n = normalize(uRight * local.x + uUp * local.y + uFacing * local.z);
            n = normalize(mix(n, vec3(0.0, 1.0, 0.0), vMoss > 0.5 ? 0.45 : 0.15));
            float s = lit(vPos, 0.006); float d = max(dot(n, uSun), 0.0);
            float tuck = mix(0.42, 1.0, smoothstep(-0.9, 0.5, vCorner.y));
            vec3 c = pow(vColor, vec3(2.2)) * tuck * (mix(uGround, uSky, n.y * 0.5 + 0.5) * 0.8 + vec3(1.5, 1.4, 1.2) * d * s);
            color = vec4(finish(c), 1.0);
        }`;
    const DEPTH_FRAGMENT = `#version 300 es
        precision highp float; void main() {}`;
    const LEAF_DEPTH_FRAGMENT = `#version 300 es
        precision highp float; in vec2 vUv; ${LEAF_SHAPE} void main() { if (cover(vUv) < 0.0) discard; }`;
    const FLOOR_VERTEX = `#version 300 es
        layout(location=0) in vec2 aCorner; uniform mat4 uCamera; uniform vec4 uFloor; out vec3 vPos; out vec2 vUv;
        void main() { vUv = aCorner; vPos = vec3(uFloor.x + aCorner.x * uFloor.w, uFloor.y, uFloor.z + aCorner.y * uFloor.w); gl_Position = uCamera * vec4(vPos, 1.0); }`;
    const FLOOR_FRAGMENT = `#version 300 es
        precision highp float; in vec3 vPos; in vec2 vUv; out vec4 color; uniform vec4 uPot; ${LIGHT}
        void main() {
            float fade = 1.0 - smoothstep(0.35, 1.0, length(vUv));
            float contact = exp(-max(length((vPos.xz - uPot.xy) / uPot.zw) - 0.78, 0.0) * 5.0);
            float a = max((1.0 - lit(vPos, 0.004)) * 0.26, contact * 0.34) * fade;
            color = vec4(vec3(0.05, 0.07, 0.06) * a, a);
        }`;

    function program(gl, vertex, fragment) {
        const id = gl.createProgram();
        [[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, fragment]].forEach(([type, source]) => {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS) && !gl.isContextLost()) {
                throw new Error(gl.getShaderInfoLog(shader));
            }
            gl.attachShader(id, shader);
        });
        gl.linkProgram(id);
        const names = new Map();
        return { id, at: (name) => {
            if (!names.has(name)) {
                names.set(name, gl.getUniformLocation(id, name));
            }
            return names.get(name);
        } };
    }

    /** @returns {object|null} `null`, gdy przeglądarka nie ma WebGL2 */
    function createScene(canvas) {
        const gl = canvas.getContext('webgl2', { antialias: true, alpha: true, premultipliedAlpha: true });
        if (!gl) {
            return null;
        }

        const SHADOW = 1536;
        const FOV = 0.48;
        const sun = norm([-0.55, 1.15, 0.75]);
        let programs;
        let buffers;
        let shadow;
        let model = null;
        let options = {};
        let selected = 0;
        let glow = 1;
        let woodCount = 0;
        let leafCount = 0;
        let cardCount = 0;
        let grainCount = 0;
        let skin = null;
        let photos = null;
        let frame = 0;
        let view = null;
        const listeners = new Set();
        const camera = { yaw: 0, pitch: 0.1, zoom: 1, target: [0, 0.4, 0], radius: 0.8 };

        function setup() {
            programs = {
                wood: program(gl, WOOD_VERTEX, WOOD_FRAGMENT),
                leaf: program(gl, LEAF_VERTEX, LEAF_FRAGMENT),
                woodDepth: program(gl, WOOD_VERTEX, DEPTH_FRAGMENT),
                leafDepth: program(gl, LEAF_VERTEX, LEAF_DEPTH_FRAGMENT),
                floor: program(gl, FLOOR_VERTEX, FLOOR_FRAGMENT),
                card: program(gl, CARD_VERTEX, CARD_FRAGMENT),
                cardDepth: program(gl, CARD_VERTEX, CARD_DEPTH_FRAGMENT),
                grain: program(gl, GRAIN_VERTEX, GRAIN_FRAGMENT),
            };
            const quad = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, quad);
            gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
            buffers = { quad, wood: gl.createBuffer(), index: gl.createBuffer(), leaf: gl.createBuffer(), woodArray: gl.createVertexArray(), leafArray: gl.createVertexArray(), floorArray: gl.createVertexArray(), card: gl.createBuffer(), cardArray: gl.createVertexArray(), grain: gl.createBuffer(), grainArray: gl.createVertexArray() };

            const attributes = (list, stride, divisor) => {
                let offset = 0;
                list.forEach(([location, size]) => {
                    gl.enableVertexAttribArray(location);
                    gl.vertexAttribPointer(location, size, gl.FLOAT, false, stride * 4, offset * 4);
                    gl.vertexAttribDivisor(location, divisor);
                    offset += size;
                });
            };
            gl.bindVertexArray(buffers.woodArray);
            gl.bindBuffer(gl.ARRAY_BUFFER, buffers.wood);
            attributes([[0, 3], [1, 3], [2, 3], [3, 1], [4, 2]], 12, 0);
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, buffers.index);
            gl.bindVertexArray(buffers.leafArray);
            gl.bindBuffer(gl.ARRAY_BUFFER, quad);
            attributes([[0, 2]], 2, 0);
            gl.bindBuffer(gl.ARRAY_BUFFER, buffers.leaf);
            attributes([[1, 3], [2, 3], [3, 3], [4, 2], [5, 3]], 14, 1);
            [[buffers.cardArray, buffers.card, [[1, 3], [2, 3], [3, 2], [4, 2], [5, 3]], 13], [buffers.grainArray, buffers.grain, [[1, 3], [2, 3], [3, 3]], 9]].forEach(([array, buffer, list, stride]) => {
                gl.bindVertexArray(array);
                gl.bindBuffer(gl.ARRAY_BUFFER, quad);
                attributes([[0, 2]], 2, 0);
                gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
                attributes(list, stride, 1);
            });
            gl.bindVertexArray(buffers.floorArray);
            gl.bindBuffer(gl.ARRAY_BUFFER, quad);
            attributes([[0, 2]], 2, 0);
            gl.bindVertexArray(null);

            const texture = gl.createTexture();
            gl.bindTexture(gl.TEXTURE_2D, texture);
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.DEPTH_COMPONENT24, SHADOW, SHADOW, 0, gl.DEPTH_COMPONENT, gl.UNSIGNED_INT, null);
            [[gl.TEXTURE_MIN_FILTER, gl.NEAREST], [gl.TEXTURE_MAG_FILTER, gl.NEAREST], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(([key, value]) => gl.texParameteri(gl.TEXTURE_2D, key, value));
            const target = gl.createFramebuffer();
            gl.bindFramebuffer(gl.FRAMEBUFFER, target);
            gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.TEXTURE_2D, texture, 0);
            gl.bindFramebuffer(gl.FRAMEBUFFER, null);
            shadow = { texture, target };
        }

        function uploadPhoto({ width, height, data }) {
            const texture = gl.createTexture();
            gl.bindTexture(gl.TEXTURE_2D, texture);
            gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false);
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, width, height, 0, gl.RGBA, gl.UNSIGNED_BYTE, data);
            gl.generateMipmap(gl.TEXTURE_2D);
            [[gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(([key, value]) => gl.texParameteri(gl.TEXTURE_2D, key, value));
            return texture;
        }

        /** Tekstury i ziemia zmieniają się tylko ze zdjęciem, więc nie wchodzą do przebudowy przy każdym ruchu gałęzi. */
        function dress(source) {
            if (photos) {
                gl.deleteTexture(photos.leaf);
                gl.deleteTexture(photos.wood);
            }
            photos = skin ? { leaf: uploadPhoto(skin.leaf), wood: uploadPhoto(skin.wood) } : null;
            const grains = buildSoil(source, skin);
            gl.bindBuffer(gl.ARRAY_BUFFER, buffers.grain);
            gl.bufferData(gl.ARRAY_BUFFER, grains, gl.STATIC_DRAW);
            grainCount = grains.length / 9;
        }

        function upload() {
            const wood = buildWood(model, { ...options, selected }, skin);
            gl.bindVertexArray(null);
            gl.bindBuffer(gl.ARRAY_BUFFER, buffers.wood);
            gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(wood.data), gl.DYNAMIC_DRAW);
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, buffers.index);
            gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint32Array(wood.index), gl.DYNAMIC_DRAW);
            woodCount = wood.index.length;
            const { fine, cards } = buildLeaves(model, selected, skin);
            gl.bindBuffer(gl.ARRAY_BUFFER, buffers.leaf);
            gl.bufferData(gl.ARRAY_BUFFER, fine, gl.DYNAMIC_DRAW);
            leafCount = fine.length / 14;
            gl.bindBuffer(gl.ARRAY_BUFFER, buffers.card);
            gl.bufferData(gl.ARRAY_BUFFER, cards, gl.DYNAMIC_DRAW);
            cardCount = cards.length / 13;
        }

        function updateView() {
            const aspect = canvas.width / Math.max(1, canvas.height);
            const fit = camera.radius / Math.sin(FOV / 2) / Math.min(1, aspect * 0.94);
            const distance = fit / camera.zoom;
            const eye = add(camera.target, [Math.sin(camera.yaw) * Math.cos(camera.pitch) * distance, Math.sin(camera.pitch) * distance, Math.cos(camera.yaw) * Math.cos(camera.pitch) * distance]);
            const look = lookAt(eye, camera.target);
            view = { eye, axes: look, distance, aspect, matrix: multiply(perspective(FOV, aspect, distance * 0.05, distance * 4), look.matrix) };
        }

        function draw() {
            frame = 0;
            if (!model || gl.isContextLost()) {
                return;
            }
            const ratio = Math.min(2, window.devicePixelRatio || 1);
            const [width, height] = [Math.round(canvas.clientWidth * ratio), Math.round(canvas.clientHeight * ratio)];
            if (width === 0 || height === 0) {
                return;
            }
            if (canvas.width !== width || canvas.height !== height) {
                canvas.width = width;
                canvas.height = height;
            }
            updateView();

            const lightView = lookAt(add(camera.target, sun, 3), camera.target);
            const light = multiply(ortho(camera.radius * 1.25, 0.5, 6), lightView.matrix);
            const leafShape = (LEAVES[model.leaf] ?? LEAVES.broad).shape;
            gl.enable(gl.DEPTH_TEST);
            gl.disable(gl.BLEND);

            const drawWood = () => {
                gl.bindVertexArray(buffers.woodArray);
                gl.drawElements(gl.TRIANGLES, woodCount, gl.UNSIGNED_INT, 0);
            };
            const drawLeaves = () => {
                gl.bindVertexArray(buffers.leafArray);
                gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, leafCount);
            };

            const drawCards = (item, facing) => {
                gl.uniform3fv(item.at('uFacing'), facing);
                gl.uniform2fv(item.at('uEdge'), skin.edge);
                gl.uniform1f(item.at('uCard'), skin.card);
                gl.uniform1i(item.at('uPhoto'), 1);
                gl.activeTexture(gl.TEXTURE1);
                gl.bindTexture(gl.TEXTURE_2D, photos.leaf);
                gl.activeTexture(gl.TEXTURE0);
                gl.bindVertexArray(buffers.cardArray);
                gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, cardCount);
            };

            gl.bindFramebuffer(gl.FRAMEBUFFER, shadow.target);
            gl.viewport(0, 0, SHADOW, SHADOW);
            gl.clear(gl.DEPTH_BUFFER_BIT);
            gl.useProgram(programs.woodDepth.id);
            gl.uniformMatrix4fv(programs.woodDepth.at('uCamera'), false, light);
            drawWood();
            gl.useProgram(programs.leafDepth.id);
            gl.uniformMatrix4fv(programs.leafDepth.at('uCamera'), false, light);
            gl.uniform3fv(programs.leafDepth.at('uFacing'), sun);
            gl.uniform1i(programs.leafDepth.at('uShape'), leafShape);
            drawLeaves();
            if (photos) {
                gl.useProgram(programs.cardDepth.id);
                gl.uniformMatrix4fv(programs.cardDepth.at('uCamera'), false, light);
                drawCards(programs.cardDepth, sun);
            }

            gl.bindFramebuffer(gl.FRAMEBUFFER, null);
            gl.viewport(0, 0, width, height);
            gl.clearColor(0, 0, 0, 0);
            gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
            gl.activeTexture(gl.TEXTURE0);
            gl.bindTexture(gl.TEXTURE_2D, shadow.texture);

            const begin = (item) => {
                gl.useProgram(item.id);
                gl.uniformMatrix4fv(item.at('uCamera'), false, view.matrix);
                gl.uniformMatrix4fv(item.at('uLight'), false, light);
                gl.uniform1i(item.at('uShadow'), 0);
                gl.uniform3fv(item.at('uSun'), sun);
                gl.uniform3f(item.at('uSky'), 0.62, 0.7, 0.74);
                gl.uniform3f(item.at('uGround'), 0.26, 0.24, 0.2);
            };
            begin(programs.wood);
            gl.uniform3fv(programs.wood.at('uEye'), view.eye);
            gl.uniform1i(programs.wood.at('uPhoto'), 1);
            gl.uniform1f(programs.wood.at('uHasPhoto'), photos ? 1 : 0);
            gl.activeTexture(gl.TEXTURE1);
            gl.bindTexture(gl.TEXTURE_2D, photos?.wood ?? null);
            gl.activeTexture(gl.TEXTURE0);
            drawWood();
            begin(programs.grain);
            gl.uniform3fv(programs.grain.at('uRight'), view.axes.x);
            gl.uniform3fv(programs.grain.at('uUp'), view.axes.y);
            gl.uniform3fv(programs.grain.at('uFacing'), view.axes.z);
            gl.bindVertexArray(buffers.grainArray);
            gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, grainCount);
            if (photos) {
                begin(programs.card);
                gl.uniform1f(programs.card.at('uGlow'), glow);
                drawCards(programs.card, view.axes.z);
            }
            begin(programs.leaf);
            gl.uniform3fv(programs.leaf.at('uFacing'), view.axes.z);
            gl.uniform1i(programs.leaf.at('uShape'), leafShape);
            gl.uniform1f(programs.leaf.at('uGlow'), glow);
            drawLeaves();

            begin(programs.floor);
            const { pot } = model;
            gl.enable(gl.BLEND);
            gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
            gl.uniform4f(programs.floor.at('uFloor'), pot.x, pot.y - pot.h - (pot.oval || pot.h > pot.w * 0.55 ? 0.001 : 0.017), 0, camera.radius * 1.7);
            gl.uniform4f(programs.floor.at('uPot'), pot.x, 0, pot.w / 2, (pot.w / 2) * (pot.h > pot.w * 0.55 ? 1 : 0.68));
            gl.bindVertexArray(buffers.floorArray);
            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
            gl.bindVertexArray(null);
            listeners.forEach((listener) => listener());
        }

        const render = () => {
            frame ||= requestAnimationFrame(draw);
        };

        /** Kadr z modelu ze zdjęcia: późniejsze formowanie nie przesuwa kamery. */
        function frameModel(source) {
            const low = [Infinity, Infinity, Infinity];
            const high = [-Infinity, -Infinity, -Infinity];
            const grow = (p, r) => p.forEach((value, i) => {
                low[i] = Math.min(low[i], value - r[i]);
                high[i] = Math.max(high[i], value + r[i]);
            });
            source.trunk.forEach((p) => grow(p, [0.03, 0.03, 0.03]));
            source.branches.forEach((b) => grow([b.x, b.y, b.z], [b.rx, b.ry, b.rz]));
            grow([source.pot.x, source.pot.y - source.pot.h / 2, 0], [source.pot.w / 2, source.pot.h / 2, 0.1]);
            camera.target = [(low[0] + high[0]) / 2, (low[1] + high[1]) / 2, 0];
            camera.radius = Math.max((high[1] - low[1]) * 0.6, (high[0] - low[0]) * 0.56);
        }

        setup();
        canvas.addEventListener('webglcontextlost', (event) => event.preventDefault());
        canvas.addEventListener('webglcontextrestored', () => {
            setup();
            photos = null;
            if (model) {
                dress(skin?.base ?? model);
                upload();
                render();
            }
        });
        new ResizeObserver(render).observe(canvas);

        return {
            camera,
            render,
            frameModel,
            /** Wygląd ze zdjęcia (`skin.build`) dla nowego modelu; `null` = kolory i kształty rysowane. */
            dress(next, source) {
                skin = next;
                dress(source);
            },
            set(next, nextOptions = {}) {
                model = next;
                options = nextOptions;
                upload();
                render();
            },
            select(n) {
                if (selected !== n) {
                    selected = n;
                    if (model) {
                        upload();
                        render();
                    }
                }
            },
            onDraw: (listener) => listeners.add(listener),
            /** Punkt modelu (przed pochyleniem) na współrzędne płótna w px CSS. */
            project(point) {
                if (!view) {
                    return null;
                }
                const p = leaned(model, point);
                const m = view.matrix;
                const w = m[3] * p[0] + m[7] * p[1] + m[11] * p[2] + m[15];
                return {
                    x: (((m[0] * p[0] + m[4] * p[1] + m[8] * p[2] + m[12]) / w) * 0.5 + 0.5) * canvas.clientWidth,
                    y: (0.5 - ((m[1] * p[0] + m[5] * p[1] + m[9] * p[2] + m[13]) / w) * 0.5) * canvas.clientHeight,
                    depth: w,
                };
            },
            /** Przesunięcie wskaźnika w px na wektor w płaszczyźnie ekranu na głębokości `depth`, w układzie modelu. */
            drag(dx, dy, depth) {
                const scale = (2 * depth * Math.tan(FOV / 2)) / canvas.clientHeight;
                const v = add(view.axes.x.map((value) => value * dx * scale), view.axes.y, -dy * scale);
                const a = (model.lean * Math.PI) / 180;
                return [v[0] * Math.cos(a) - v[1] * Math.sin(a), v[0] * Math.sin(a) + v[1] * Math.cos(a), v[2]];
            },
            /** Numer gałęzi pod wskaźnikiem albo 0. */
            pick(x, y) {
                if (!view || !model) {
                    return 0;
                }
                const k = Math.tan(FOV / 2);
                const nx = ((x / canvas.clientWidth) * 2 - 1) * k * view.aspect;
                const ny = (1 - (y / canvas.clientHeight) * 2) * k;
                const ray = norm(add(add(view.axes.z.map((v) => -v), view.axes.x, nx), view.axes.y, ny));
                let best = 0;
                let nearest = Infinity;
                if (model.bare) {
                    // Cienka gałązka: liczy się odległość od jej linii na ekranie.
                    model.branches.filter((branch) => !lost(model, branch)).forEach((branch) => {
                        const dots = branch.line.map((p) => this.project(p));
                        dots.slice(1).forEach((q, i) => {
                            const p = dots[i];
                            const [dx, dy] = [q.x - p.x, q.y - p.y];
                            const t = clamp(((x - p.x) * dx + (y - p.y) * dy) / (dx * dx + dy * dy || 1), 0, 1);
                            const d = Math.hypot(x - p.x - dx * t, y - p.y - dy * t);
                            if (d < 13 && d + p.depth < nearest) {
                                nearest = d + p.depth;
                                best = branch.n;
                            }
                        });
                    });
                    return best;
                }
                model.branches.forEach((branch) => {
                    const c = leaned(model, [branch.x, branch.y + branch.ry * 0.2, branch.z]);
                    const r = branch.cut || branch.jin ? [0.05, 0.05, 0.05] : [branch.rx, branch.ry * 1.2, branch.rz];
                    const o = sub(view.eye, c).map((v, i) => v / r[i]);
                    const d = ray.map((v, i) => v / r[i]);
                    const [a, b, q] = [dot(d, d), dot(o, d), dot(o, o) - 1];
                    const disc = b * b - a * q;
                    const t = (-b - Math.sqrt(Math.max(0, disc))) / a;
                    if (disc >= 0 && t > 0 && t < nearest) {
                        nearest = t;
                        best = branch.n;
                    }
                });
                return best;
            },
        };
    }

    window.KomorebiStudio.scene = { create: createScene, spline, trunkRadius, random, lost };
})();
