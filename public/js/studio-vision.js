/**
 * Studio formowania: odczyt drzewka ze zdjęcia. Działa w przeglądarce, na pikselach: szuka tła, zieleni, donicy i pnia,
 * dzieli koronę na chmury i pobiera kolory. Wynik (`guess`) ma współrzędne ułamkowe zdjęcia (0–1) i jest tylko propozycją:
 * hodowca poprawia punkty na zdjęciu. `toModel()` zamienia punkty na model w jednostkach drzewka.
 */
(() => {
    'use strict';

    const WIDTH = 220; // szerokość analizowanej kopii: wystarcza do obrysu, a liczenie trwa kilkadziesiąt ms
    const TRUNK_POINTS = 7;
    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
    const lum = (c) => 0.3 * c[0] + 0.59 * c[1] + 0.11 * c[2];

    function loadImage(url) {
        return new Promise((resolve, reject) => {
            const image = new Image();
            image.onload = () => resolve(image);
            image.onerror = () => reject(new Error('photo'));
            image.src = url;
        });
    }

    /** Grupowanie k-średnich z deterministycznym startem (najdalszy punkt), więc to samo zdjęcie daje ten sam wynik. */
    function kmeans(points, k) {
        const distance = (a, b) => a.reduce((sum, value, i) => sum + (value - b[i]) ** 2, 0);
        const centers = [[...points[0]]];
        while (centers.length < k) {
            let far = points[0];
            let best = -1;
            for (const point of points) {
                const d = Math.min(...centers.map((center) => distance(point, center)));
                if (d > best) {
                    best = d;
                    far = point;
                }
            }
            centers.push([...far]);
        }

        const labels = new Uint8Array(points.length);
        for (let round = 0; round < 14; round++) {
            const sums = centers.map((center) => ({ n: 0, v: center.map(() => 0) }));
            points.forEach((point, index) => {
                let label = 0;
                let best = Infinity;
                centers.forEach((center, c) => {
                    const d = distance(point, center);
                    if (d < best) {
                        best = d;
                        label = c;
                    }
                });
                labels[index] = label;
                sums[label].n += 1;
                point.forEach((value, i) => {
                    sums[label].v[i] += value;
                });
            });
            sums.forEach((sum, c) => {
                if (sum.n > 0) {
                    centers[c] = sum.v.map((value) => value / sum.n);
                }
            });
        }

        return { centers, labels };
    }

    function percentile(colors, share) {
        if (colors.length === 0) {
            return null;
        }
        const sorted = [...colors].sort((a, b) => lum(a) - lum(b));
        const from = clamp(Math.floor(sorted.length * share) - 20, 0, sorted.length - 1);
        const slice = sorted.slice(from, from + 40);

        return [0, 1, 2].map((i) => Math.round(slice.reduce((sum, c) => sum + c[i], 0) / slice.length));
    }

    /** Usuwa pojedyncze piksele i domyka dziury: piksel przyjmuje wartość większości z otoczenia 3 × 3. */
    function smooth(mask, w, h, least = 5) {
        const out = new Uint8Array(mask.length);
        for (let y = 1; y < h - 1; y++) {
            for (let x = 1; x < w - 1; x++) {
                let n = 0;
                for (let dy = -1; dy <= 1; dy++) {
                    for (let dx = -1; dx <= 1; dx++) {
                        n += mask[(y + dy) * w + x + dx];
                    }
                }
                out[y * w + x] = n >= least ? 1 : 0;
            }
        }

        return out;
    }

    /** Najdłuższy ciąg pikseli maski w wierszu, z przerwami do 3 px. */
    function longestRun(mask, w, y) {
        let best = null;
        let start = -1;
        let last = -1;
        for (let x = 0; x < w + 4; x++) {
            const on = x < w && mask[y * w + x] === 1;
            if (on) {
                if (start < 0) {
                    start = x;
                }
                last = x;
            } else if (start >= 0 && x - last > 3) {
                if (!best || last - start > best[1] - best[0]) {
                    best = [start, last];
                }
                start = -1;
            }
        }

        return best;
    }

    /** Pozioma, prosta dolna krawędź zieleni szersza niż 1/5 zdjęcia: mech w donicy (dół korony jest zawsze poszarpany). */
    function flatEdge(leaf, w, h) {
        const bottom = new Int16Array(w).fill(-1);
        for (let x = 0; x < w; x++) {
            for (let y = h - 2; y > h * 0.45; y--) {
                if (leaf[y * w + x]) {
                    bottom[x] = y;
                    break;
                }
            }
        }
        let best = null;
        for (let from = 0; from < w; from++) {
            let low = bottom[from];
            let high = low;
            let to = from;
            while (low > 0 && to + 1 < w && bottom[to + 1] > 0 && Math.max(high, bottom[to + 1]) - Math.min(low, bottom[to + 1]) <= Math.max(3, h * 0.014)) {
                to++;
                low = Math.min(low, bottom[to]);
                high = Math.max(high, bottom[to]);
            }
            if (low > 0 && to - from > w * 0.2 && (!best || to - from > best.to - best.from)) {
                best = { from, to, y: high + 1 };
            }
        }
        if (!best) {
            return null;
        }
        // Grubość warstwy mchu: mediana wysokości zieleni nad krawędzią, najwyżej 12% zdjęcia.
        const depths = [];
        for (let x = best.from; x <= best.to; x++) {
            let y = bottom[x];
            while (y > 0 && leaf[y * w + x]) {
                y--;
            }
            depths.push(bottom[x] - y);
        }
        depths.sort((a, b) => a - b);

        return { ...best, depth: Math.min(Math.round(h * 0.12), depths[Math.floor(depths.length / 2)] + 2) };
    }

    /** Punkt wyjścia, gdy zdjęcie jest nieczytelne: drzewko o prostym pniu z pięcioma chmurami do przesunięcia. */
    function fallback(aspect) {
        const w = Math.min(0.62, 0.62 / aspect);
        const pad = (dx, y, rx, ry) => ({ x: 0.5 + dx * w, y, rx: rx * w, ry });

        return {
            trunk: [0.76, 0.68, 0.6, 0.51, 0.42, 0.34, 0.26].map((y, i) => [0.5 + [0, -0.04, -0.02, 0.04, 0.05, 0.02, 0][i] * w, y]),
            width: 0.09 * w,
            pads: [pad(-0.42, 0.56, 0.26, 0.06), pad(0.42, 0.5, 0.25, 0.06), pad(-0.32, 0.4, 0.2, 0.05), pad(0.28, 0.34, 0.18, 0.045), pad(0, 0.22, 0.22, 0.07)],
            pot: { x: 0.5, y: 0.76, w: 0.62 * w, h: 0.1 },
            confident: false,
        };
    }

    const isGreen = (c) => c[1] > c[0] * 1.01 && c[1] > c[2] * 1.06 && Math.max(...c) - Math.min(...c) > 14;
    const isAutumn = (c) => c[0] > 90 && c[0] > c[2] * 1.6 && Math.max(...c) - Math.min(...c) > 70;

    /** Kontekst nowego płótna do odczytu pikseli, z gładkim skalowaniem. */
    function surface(width, height) {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.imageSmoothingQuality = 'high';
        return context;
    }

    /** Piksele RGBA zdjęcia przeskalowanego do podanego rozmiaru. */
    function scaled(image, width, height) {
        const context = surface(width, height);
        context.drawImage(image, 0, 0, width, height);
        return context.getImageData(0, 0, width, height).data;
    }

    /** Zmniejszona kopia zdjęcia jako dostęp do pikseli. */
    function pixels(image, width = WIDTH) {
        const w = Math.min(width, image.naturalWidth);
        const h = Math.round((w * image.naturalHeight) / image.naturalWidth);
        const data = scaled(image, w, h);

        return { w, h, at: (index) => [data[index * 4], data[index * 4 + 1], data[index * 4 + 2]] };
    }

    /** Kolory liści, kory i donicy z miejsc wskazanych punktami, więc poprawka punktów poprawia też kolory. */
    function colorsFrom(image, guess) {
        const { w, h, at } = pixels(image);
        const read = (x, y) => at(clamp(Math.round(y * h), 0, h - 1) * w + clamp(Math.round(x * w), 0, w - 1));
        const greens = [];
        const others = [];
        guess.pads.forEach((pad) => {
            for (let i = 0; i < 260; i++) {
                const a = i * 2.39996;
                const d = Math.sqrt(i / 260) * 0.9;
                const c = read(pad.x + Math.cos(a) * d * pad.rx, pad.y + Math.sin(a) * d * pad.ry);
                (isGreen(c) ? greens : isAutumn(c) ? others : []).push(c);
            }
        });
        const leaves = greens.length > others.length * 0.5 ? greens : others;
        const barks = [];
        for (let u = 0.04; u < 0.5; u += 0.012) {
            const [x, y] = alongTrunk(guess.trunk, u);
            [-0.2, 0, 0.2].forEach((k) => {
                const c = read(x + k * guess.width, y);
                if (!isGreen(c)) {
                    barks.push(c);
                }
            });
        }
        const clay = [];
        for (let i = 0; i < 90; i++) {
            clay.push(read(guess.pot.x + ((i % 15) / 14 - 0.5) * guess.pot.w * 0.6, guess.pot.y + guess.pot.h * (0.35 + Math.floor(i / 15) * 0.09)));
        }
        // Prześwietlona kora wyglądałaby jak martwe drewno, więc jasność ma górną granicę.
        const bark = percentile(barks, 0.45) ?? [104, 82, 64];
        const dim = Math.min(1, 150 / lum(bark));

        return {
            foliage: leaves.length > 40 ? [0.15, 0.5, 0.86].map((share) => percentile(leaves, share)) : [[38, 58, 34], [74, 102, 58], [124, 150, 92]],
            bark: bark.map((value) => Math.round(value * dim)),
            pot: percentile(clay, 0.5),
        };
    }

    /** Tło zdjęcia: `far(kolor, indeks)` to odległość piksela od tła, `sides` to kolory lewego i prawego brzegu w każdym wierszu. */
    function backdrop(w, h, at) {
        // Tło: kolor lewego i prawego brzegu zdjęcia na tej samej wysokości (ściana u góry, blat na dole), z przejściem między nimi.
        const margin = Math.max(3, Math.round(w * 0.04));
        const sideColor = (y, from) => {
            const list = [];
            for (let dy = -3; dy <= 3; dy++) {
                const row = clamp(y + dy, 0, h - 1) * w;
                for (let x = from; x < from + margin; x++) {
                    list.push(at(row + x));
                }
            }
            return percentile(list, 0.5);
        };
        const sides = Array.from({ length: h }, (_, y) => [sideColor(y, 0), sideColor(y, w - margin)]);
        const gap = (c, b) => {
            const ratio = (lum(c) + 1) / (lum(b) + 1);
            // Cień drzewka na jasnej ścianie ma jej odcień i jest tylko trochę ciemniejszy, więc nie liczy się jako przedmiot.
            const scale = lum(b) > 90 && ratio < 1 && ratio > 0.52 ? ratio : 1;
            return Math.hypot(c[0] - b[0] * scale, c[1] - b[1] * scale, c[2] - b[2] * scale) * (scale === 1 ? 1 : 1.7);
        };

        const far = (c, i) => {
            const [left, right] = sides[Math.floor(i / w)];
            const k = (i % w) / w;
            return Math.min(gap(c, left), gap(c, right), gap(c, left.map((value, axis) => value + (right[axis] - value) * k)));
        };

        return { far, sides };
    }

    function analyze(image) {
        const { w, h, at } = pixels(image);
        const spare = fallback(image.naturalWidth / image.naturalHeight);

        const { far, sides } = backdrop(w, h, at);
        const size = w * h;
        const front = new Uint8Array(size);
        const green = new Uint8Array(size);
        const autumn = new Uint8Array(size);
        let greens = 0;
        for (let i = 0; i < size; i++) {
            const c = at(i);
            const d = far(c, i);
            front[i] = d > 34 ? 1 : 0;
            green[i] = d > 26 && isGreen(c) ? 1 : 0;
            autumn[i] = d > 40 && isAutumn(c) ? 1 : 0;
            greens += green[i];
        }
        let leaf = smooth(smooth(greens > size * 0.03 ? green : autumn, w, h), w, h);

        // Donica: pierwszy wiersz od góry, w którym pas przedmiotu pod koroną nagle się rozszerza.
        const solid = smooth(front, w, h);
        const wood = solid.map((value, i) => (value && !leaf[i] ? 1 : 0));
        const runs = [];
        for (let y = 0; y < h; y++) {
            runs.push(longestRun(wood, w, y));
        }
        const length = (y) => (runs[y] ? runs[y][1] - runs[y][0] + 1 : 0);
        const steps = [];
        for (let y = Math.round(h * 0.4); y < h * 0.95; y++) {
            const wide = Math.min(length(y), length(y + 2), length(Math.min(h - 1, y + 4)));
            const before = Math.min(length(y - 2), length(y - 4), length(y - 6));
            const held = [6, 9, 12].filter((dy) => length(Math.min(h - 1, y + dy)) > wide * 0.72).length;
            if (held >= 2 && wide > w * 0.14 && wide < w * 0.86 && wide - before > w * 0.1) {
                steps.push({ y, jump: wide - before });
            }
        }
        // Pod donicą bywa stolik, równie szeroki: liczy się pierwszy wyraźny skok od góry.
        const highest = Math.max(0, ...steps.map((item) => item.jump));
        let rim = steps.find((item) => item.jump >= highest * 0.42)?.y ?? -1;
        // Zdjęcie z góry: najpierw widać ziemię, a dopiero niżej, jeszcze szerzej, przednią krawędź donicy. Donica zwęża się ku dołowi, ziemia nie.
        const across = rim > 0 ? length(Math.min(h - 1, rim + 4)) : 0;
        const lower = steps.find((item) => item.y > rim + 4 && item.y - rim < across * 0.24 && length(item.y - 2) >= across * 0.92 && length(Math.min(h - 1, item.y + 3)) > across * 1.08);
        rim = rim > 0 && lower ? lower.y : rim;
        const pot = { ...spare.pot };
        const moss = flatEdge(leaf, w, h);
        if (moss && (rim < 0 || moss.y < rim - h * 0.03)) {
            // Jasna donica na jasnym tle znika z maski, ale mech kończy się przy niej prostą, poziomą krawędzią.
            rim = moss.y;
            const width = (moss.to - moss.from + 1) * 1.05;
            pot.x = (moss.from + moss.to) / 2 / w;
            pot.w = width / w;
            pot.y = rim / h;
            pot.h = (width * 0.24) / h;
        } else if (rim > 0) {
            const run = [2, 4, 6, 8, 10].map((dy) => runs[Math.min(h - 1, rim + dy)]).filter((item) => item && item[1] - item[0] < w * 0.86)
                .reduce((best, item) => (item[1] - item[0] > best[1] - best[0] ? item : best));
            const width = run[1] - run[0] + 1;
            let bottom = rim + Math.round(width * 0.14);
            while (bottom < h - 1 && length(bottom + 1) > width * 0.55 && length(bottom + 1) < width * 1.22 && bottom - rim < width * 1.3) {
                bottom++;
            }
            pot.x = (run[0] + run[1]) / 2 / w;
            pot.w = width / w;
            pot.y = rim / h;
            pot.h = Math.max(bottom - rim, width * 0.14) / h;
        }

        // Mech i trawa przy donicy to nie korona.
        const soil = Math.round(pot.y * h);
        const low = Math.round(h * 0.035);
        for (let y = Math.max(0, soil - (moss ? moss.depth + 2 : low)); y < Math.min(h, soil + low); y++) {
            const from = Math.max(0, Math.round((pot.x - pot.w / 2) * w));
            const to = Math.min(w - 1, Math.round((pot.x + pot.w / 2) * w));
            leaf.fill(0, y * w + from, y * w + to + 1);
        }

        const leaves = [];
        for (let i = 0; i < size; i++) {
            if (leaf[i]) {
                leaves.push([i % w, Math.floor(i / w)]);
            }
        }
        const share = leaves.length / size;
        const middle = leaves.filter(([x]) => x > w * 0.14 && x < w * 0.86).length / size;
        if (share < 0.02 || share > 0.62 || middle < 0.018) {
            return { ...spare, leafless: share < 0.62, pot: rim > 0 ? pot : spare.pot };
        }

        // Chmury korony: im więcej liści względem wysokości korony, tym więcej grup. Pion liczy się mocniej, bo chmury są płaskie.
        const xs = leaves.map((p) => p[0]).sort((a, b) => a - b);
        const ys = leaves.map((p) => p[1]).sort((a, b) => a - b);
        const edge = (list, q) => list[Math.floor((list.length - 1) * q)];
        const spread = Math.hypot(edge(xs, 0.98) - edge(xs, 0.02), edge(ys, 0.98) - edge(ys, 0.02));
        const count = clamp(Math.round(leaves.length / (Math.PI * (spread * 0.098) ** 2)), 5, 11);
        const FLAT = 1.7;
        const step = Math.max(1, Math.floor(leaves.length / 2600));
        const sample = leaves.filter((_, i) => i % step === 0).map(([x, y]) => [x, y * FLAT]);
        const { labels } = kmeans(sample, count);
        let pads = [];
        for (let c = 0; c < count; c++) {
            const group = sample.filter((_, i) => labels[i] === c);
            if (group.length < sample.length * 0.025) {
                continue;
            }
            const mx = group.reduce((sum, p) => sum + p[0], 0) / group.length;
            const my = group.reduce((sum, p) => sum + p[1] / FLAT, 0) / group.length;
            const sx = Math.sqrt(group.reduce((sum, p) => sum + (p[0] - mx) ** 2, 0) / group.length);
            const sy = Math.sqrt(group.reduce((sum, p) => sum + (p[1] / FLAT - my) ** 2, 0) / group.length);
            // Zieleń nad samą donicą albo na niej to mech lub odbicie w szkliwie.
            if (Math.abs(mx / w - pot.x) < pot.w * 0.5 && my > soil - h * (moss ? 0.17 : 0.1) && my < soil + pot.h * h * 1.2) {
                continue;
            }
            pads.push({ x: mx / w, y: my / h, rx: Math.max(0.03, (sx * 2.1) / w), ry: Math.max(0.018, (sy * 2) / h) });
        }

        if (pads.length < 2) {
            return { ...spare, pot };
        }

        // Pień: najtańsza droga od nasady do wierzchołka. Drewno jest tanie, liście droższe, tło najdroższe.
        const top = pads.reduce((best, pad) => (pad.y - pad.ry < best.y - best.ry ? pad : best), pads[0]);
        const endY = clamp(Math.round(top.y * h), 1, soil - 12);
        const endX = Math.round(top.x * w);
        const cost = (x, y) => {
            const i = y * w + x;
            return leaf[i] ? 1 : solid[i] ? 0.12 : 4;
        };
        let row = new Float32Array(w);
        for (let x = 0; x < w; x++) {
            const off = Math.abs(x / w - pot.x) / pot.w;
            row[x] = off < 0.42 ? off * 6 : Infinity;
        }
        const from = [];
        for (let y = soil - 1; y >= endY; y--) {
            const next = new Float32Array(w).fill(Infinity);
            const back = new Int16Array(w).fill(-1);
            for (let x = 0; x < w; x++) {
                for (let dx = -5; dx <= 5; dx++) {
                    const x0 = x + dx;
                    if (x0 >= 0 && x0 < w && row[x0] + Math.abs(dx) * 0.32 < next[x]) {
                        next[x] = row[x0] + Math.abs(dx) * 0.32;
                        back[x] = x0;
                    }
                }
                next[x] += cost(x, y);
            }
            from.push(back);
            row = next;
        }
        let x = endX;
        for (let dx = -Math.round(top.rx * w * 0.5); dx <= top.rx * w * 0.5; dx++) {
            const x0 = clamp(endX + dx, 0, w - 1);
            if (row[x0] < row[x]) {
                x = x0;
            }
        }
        const path = [];
        for (let i = from.length - 1; i >= 0; i--) {
            path.push([x, soil - 1 - i]);
            x = from[i][x];
        }
        path.reverse();
        const trunk = [];
        for (let i = 0; i < TRUNK_POINTS; i++) {
            const index = Math.round((i / (TRUNK_POINTS - 1)) * (path.length - 1));
            const window = path.slice(Math.max(0, index - 3), index + 4);
            trunk.push([window.reduce((sum, p) => sum + p[0], 0) / window.length / w, path[index][1] / h]);
        }

        const widths = [];
        path.slice(2, Math.round(path.length * 0.45)).forEach(([px, py]) => {
            let left = px;
            let right = px;
            while (left > 0 && wood[py * w + left - 1]) {
                left--;
            }
            while (right < w - 1 && wood[py * w + right + 1]) {
                right++;
            }
            if (wood[py * w + px]) {
                widths.push(right - left + 1);
            }
        });
        widths.sort((a, b) => a - b);
        const crown = edge(xs, 0.98) - edge(xs, 0.02);
        const width = clamp(widths[Math.floor(widths.length * 0.4)] ?? crown * 0.09, crown * 0.05, crown * 0.2) / w;

        return {
            trunk,
            width,
            pads,
            pot,
            confident: rim > 0 && widths.length > path.length * 0.12 && sides.filter(([a, b]) => isGreen(a) || isGreen(b)).length < h * 0.3,
        };
    }

    /**
     * Przednia ścianka donicy na zdjęciu. Przy ujęciu z góry nad krawędzią widać pas ziemi: jest ziarnisty,
     * a ścianka gładka, więc ścianka zaczyna się tam, gdzie znika różnica jasności sąsiednich pikseli.
     */
    function potFace(at, w, h, pot) {
        const ROUGH = 7;
        const from = Math.max(0, Math.round((pot.x - pot.w * 0.4) * w));
        const to = Math.min(w - 2, Math.round((pot.x + pot.w * 0.4) * w));
        const row = (y) => {
            const colors = [];
            let change = 0;
            let light = 0;
            for (let x = from; x <= to; x++) {
                const c = at(y * w + x);
                colors.push(c);
                light += lum(c);
                change += Math.abs(lum(c) - lum(at(y * w + x + 1)));
            }
            const mean = light / colors.length;
            return { rough: (100 * change) / colors.length / (mean + 25), mean, colors };
        };
        const first = clamp(Math.round(pot.y * h), 0, h - 2);
        const wide = (pot.w * w) / h; // szerokość donicy w wysokościach zdjęcia
        const last = Math.min(h - 1, Math.round((pot.y + Math.max(pot.h, wide * 0.6)) * h));
        const rows = [];
        for (let y = first; y <= last; y++) {
            rows.push(row(y));
        }
        const smoothFrom = rows.findIndex((_, i) => i + 3 < rows.length && [0, 1, 2, 3].every((k) => rows[i + k].rough < ROUGH));
        const box = pot.y + pot.h;
        if (smoothFrom < 0) {
            return { top: pot.y, bottom: box, color: null };
        }

        const top = (first + smoothFrom + (smoothFrom > 0 ? 1 : 0)) / h;
        let bottom = box;
        if (box - top < pot.h * 0.5) {
            // Zaznaczony prostokąt obejmował głównie ziemię: ścianka ciągnie się niżej, do cienia albo do blatu.
            let i = smoothFrom + 4;
            while (i < rows.length - 1 && rows[i].rough < ROUGH && rows[i].mean > 14 && (i - smoothFrom) / h < wide * 0.32) {
                i++;
            }
            bottom = Math.max((first + i) / h, top + pot.h * 0.25);
        }
        const middle = rows.slice(smoothFrom + Math.round((bottom - top) * h * 0.2), smoothFrom + Math.max(2, Math.round((bottom - top) * h * 0.8))).flatMap((item) => item.colors);

        return { top, bottom, color: percentile(middle, 0.5) };
    }

    /** Punkt na łamanej pnia dla parametru 0–1 (nasada–wierzchołek). */
    function alongTrunk(trunk, u) {
        const t = clamp(u, 0, 1) * (trunk.length - 1);
        const i = Math.min(trunk.length - 2, Math.floor(t));

        return trunk[i].map((value, axis) => value + (trunk[i + 1][axis] - value) * (t - i));
    }

    /** Przejście ze zdjęcia na model: nasada pnia (bx, by), skala i połowa szerokości korony. */
    function frame(guess, aspect) {
        const [bx, by] = guess.trunk[0];
        const areas = [...guess.pads, ...(guess.shoots ?? []).flatMap((shoot) => shoot.line.map(([x, y]) => ({ x, y, rx: 0, ry: 0 })))];
        const topY = Math.max(...areas.map((pad) => by - pad.y + pad.ry), by - guess.trunk.at(-1)[1]);
        const lowY = Math.min(...areas.map((pad) => by - pad.y - pad.ry), 0);
        const left = Math.min(...areas.map((pad) => (pad.x - pad.rx - bx) * aspect));
        const right = Math.max(...areas.map((pad) => (pad.x + pad.rx - bx) * aspect));
        const unit = 1 / Math.max(topY, (topY - lowY) * 0.8, (right - left) * 0.75, 0.05);

        return { bx, by, unit, half: ((right - left) * unit) / 2 };
    }

    /** Donica owalna: przednia krawędź na zdjęciu z góry jest łukiem, a w prostokątnej donicy linią. */
    function isOval(image, pot) {
        const { w, h, at } = pixels(image, 420);
        const edge = (x) => potFace(at, w, h, { x, y: pot.y - pot.w * (w / h) * 0.12, w: pot.w * 0.16, h: pot.h }).top;
        const middle = edge(pot.x);
        const rise = (k) => ((middle - edge(pot.x + k * pot.w)) * (h / w)) / pot.w;
        const near = [rise(-0.28), rise(0.28)];
        const wide = [rise(-0.36), rise(0.36)];

        // Łuk wznosi się po obu stronach podobnie i coraz mocniej; plama mchu albo gałąź podnosi tylko jedną.
        return near.every((value) => value > 0.007 && value < 0.15) && wide.every((value, i) => value > 0.02 && value < 0.2 && value > near[i]) && Math.abs(wide[0] - wide[1]) < 0.025;
    }

    const round = (value) => Math.round(value * 1e4) / 1e4;

    /**
     * Drzewko bez liści: każda gałązka jest linią `line` z punktów [x, y, z, promień], a `parent` wskazuje gałąź, z której wyrasta.
     * Głębia jest dopowiedziana: kolejne gałązki odchylają się na zmianę do widza i od widza.
     */
    function bareModel(guess, { px, py, unit, aspect, trunk, pot, leaf, colors }) {
        const nearest = (points, x, y) => {
            let best = [Infinity, 0];
            for (let u = 0; u <= 1; u += 0.01) {
                const p = alongTrunk(points, u);
                const d = Math.hypot(p[0] - x, p[1] - y);
                best = d < best[0] ? [d, u] : best;
            }
            return best[1];
        };
        const flat = guess.shoots.map((shoot, index) => ({ ...shoot, index, line: shoot.line.map(([x, y, r]) => [px(x) * unit, py(y) * unit, 0, Math.max(0.0028, r * aspect * unit)]) }));
        // Numery: najpierw gałęzie z pnia, od najniższej, potem ich odgałęzienia.
        const order = [...flat].sort((a, b) => Number(a.parent >= 0) - Number(b.parent >= 0) || (a.parent < 0 ? a.line[0][1] - b.line[0][1] : a.index - b.index));
        const number = new Map(order.map((shoot, i) => [shoot.index, i + 1]));
        const lines = new Map();
        const branches = [];
        // Rodzic musi mieć policzoną głębię przed dzieckiem; na liście odczytu zawsze stoi wcześniej.
        flat.forEach((shoot) => {
            const n = number.get(shoot.index);
            const source = shoot.parent < 0 ? trunk : lines.get(shoot.parent);
            const at = nearest(source, shoot.line[0][0], shoot.line[0][1]);
            const root = alongTrunk(source, at);
            const side = n % 2 === 0 ? 1 : -1;
            const slope = side * (0.3 + 0.32 * ((n * 0.618) % 1));
            let run = 0;
            const line = shoot.line.map((point, i) => {
                run += i === 0 ? 0 : Math.hypot(point[0] - shoot.line[i - 1][0], point[1] - shoot.line[i - 1][1]);
                return i === 0 ? [root[0], root[1], root[2], point[3]] : [point[0], point[1], root[2] + slope * run, point[3]];
            }).map((point) => point.map(round));
            lines.set(shoot.index, line);
            const tip = line.at(-1);
            const mass = round(Math.sqrt(run * 0.05) + 0.004);
            branches.push({ n, parent: shoot.parent < 0 ? 0 : number.get(shoot.parent), at: round(at), apex: false, x: tip[0], y: tip[1], z: tip[2], rx: mass, ry: 0.02, rz: mass, density: 1, jin: false, cut: false, line });
        });

        return {
            v: 1, bare: true, leaf, colors, lean: 0,
            width: clamp(guess.width * aspect * unit, 0.012, 0.2),
            trunk, pot,
            branches: branches.sort((a, b) => a.n - b.n),
        };
    }

    /**
     * Model w jednostkach drzewka: 1 = większy z wymiarów (wysokość nad ziemią, 3/4 rozpiętości), środek nasady w (0, 0, 0), oś y w górę.
     * Głębi nie widać na jednym zdjęciu: gałęzie blisko osi pnia idą na zmianę do tyłu i do przodu.
     */
    function toModel(guess, image, leaf) {
        const aspect = image.naturalWidth / image.naturalHeight;
        const { bx, by, unit, half } = frame(guess, aspect);
        const px = (x) => (x - bx) * aspect;
        const py = (y) => by - y;

        // Na zdjęciu z góry przednia krawędź donicy leży niżej niż nasada, a w rzeczywistości ziemia jest na jednym poziomie.
        const pot = { x: px(guess.pot.x) * unit, y: clamp(py(guess.pot.y) * unit, -0.02, 0.05), w: guess.pot.w * aspect * unit, h: guess.pot.h * unit, oval: isOval(image, guess.pot) };
        const last = guess.trunk.length - 1;
        const trunk = guess.trunk.map(([x, y], i) => [px(x) * unit, py(y) * unit, i === 0 || i === last ? 0 : Math.sin(i * 2.1) * 0.02]);
        if (guess.shoots?.length > 0) {
            return bareModel(guess, { px, py, unit, aspect, trunk, pot, leaf, colors: colorsFrom(image, guess) });
        }
        const end = trunk[last];
        const apex = guess.pads.reduce((best, pad, i) => {
            const d = Math.hypot(px(pad.x) * unit - end[0], py(pad.y) * unit - end[1]);
            return d < best.d ? { d, i } : best;
        }, { d: Infinity, i: 0 }).i;

        let side = -1;
        const branches = guess.pads
            .map((pad, i) => ({ pad, apex: i === apex }))
            .sort((a, b) => a.apex - b.apex || b.pad.y - a.pad.y)
            .map(({ pad, apex: isApex }) => {
                const rx = pad.rx * aspect * unit;
                const x = px(pad.x) * unit;
                const y = py(pad.y) * unit;
                let at = 1;
                let z = 0;
                if (!isApex) {
                    let best = Infinity;
                    for (let u = 0.14; u <= 0.93; u += 0.01) {
                        const p = alongTrunk(trunk, u);
                        const reach = Math.abs(x - p[0]);
                        const d = Math.abs(p[1] - (y - 0.03 - reach * 0.1)) + reach * 0.22;
                        if (d < best) {
                            best = d;
                            at = u;
                        }
                    }
                    const across = Math.abs(x - alongTrunk(trunk, at)[0]) / Math.max(half, 0.2);
                    z = side * Math.max(0.05, 1 - across * 1.15) * half * 0.62;
                    side = -side;
                }

                return { at: +at.toFixed(3), apex: isApex, x, y, z, rx, ry: pad.ry * unit, rz: rx * 0.82, density: 1, jin: false, cut: false };
            });

        return {
            v: 1,
            leaf,
            colors: colorsFrom(image, guess),
            lean: 0,
            width: clamp(guess.width * aspect * unit, 0.03, 0.2),
            trunk,
            pot,
            branches: branches.map((branch, i) => ({ n: i + 1, ...branch })),
        };
    }

    window.KomorebiStudio = { vision: { loadImage, analyze, toModel, alongTrunk, clamp, surface, scaled, pixels, backdrop, frame, isGreen, isAutumn, percentile, smooth, lum, potFace } };
})();
