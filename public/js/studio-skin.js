/**
 * Studio formowania: wygląd modelu wzięty ze zdjęcia. Wycina z fotografii ulistnienie, korę i donicę (dwie tekstury),
 * rozkłada kępki liści dokładnie tam, gdzie rosną na zdjęciu, i mierzy grubość pnia oraz kształt donicy.
 * Wynik zależy tylko od zdjęcia i punktów, więc nie jest zapisywany: po wczytaniu modelu liczy się ponownie.
 */
(() => {
    'use strict';

    const { clamp, pixels, backdrop, isGreen, isAutumn, percentile, smooth, lum, alongTrunk, frame } = window.KomorebiStudio.vision;
    const { trunkRadius, random } = window.KomorebiStudio.scene;
    const MASK = 420; // szerokość masek
    const TEXTURE = 1024; // największa szerokość tekstury
    const CARD = { pine: 0.075, scale: 0.058, broad: 0.058, maple: 0.066 }; // bok kępki w jednostkach drzewka

    /** Uzupełnia kolor poza maską kolorem najbliższych pikseli maski (piramida), żeby tło nie wychodziło na krawędziach. */
    function fill(color, mask, w, h) {
        const levels = [{ w, h, c: Float32Array.from(color), m: Float32Array.from(mask) }];
        while (levels.at(-1).w > 2 && levels.at(-1).h > 2) {
            const up = levels.at(-1);
            const [nw, nh] = [Math.ceil(up.w / 2), Math.ceil(up.h / 2)];
            const c = new Float32Array(nw * nh * 3);
            const m = new Float32Array(nw * nh);
            for (let y = 0; y < up.h; y++) {
                for (let x = 0; x < up.w; x++) {
                    const i = y * up.w + x;
                    const j = (y >> 1) * nw + (x >> 1);
                    m[j] += up.m[i];
                    for (let k = 0; k < 3; k++) {
                        c[j * 3 + k] += up.c[i * 3 + k] * up.m[i];
                    }
                }
            }
            for (let j = 0; j < m.length; j++) {
                if (m[j] > 0) {
                    for (let k = 0; k < 3; k++) {
                        c[j * 3 + k] /= m[j];
                    }
                    m[j] = Math.min(1, m[j]);
                }
            }
            levels.push({ w: nw, h: nh, c, m });
        }
        for (let l = levels.length - 2; l >= 0; l--) {
            const fine = levels[l];
            const coarse = levels[l + 1];
            for (let y = 0; y < fine.h; y++) {
                for (let x = 0; x < fine.w; x++) {
                    const i = y * fine.w + x;
                    const keep = fine.m[i];
                    if (keep < 1) {
                        const [fx, fy] = [clamp(x / 2 - 0.25, 0, coarse.w - 1), clamp(y / 2 - 0.25, 0, coarse.h - 1)];
                        const [x0, y0] = [Math.floor(fx), Math.floor(fy)];
                        const [x1, y1] = [Math.min(coarse.w - 1, x0 + 1), Math.min(coarse.h - 1, y0 + 1)];
                        const [tx, ty] = [fx - x0, fy - y0];
                        const [a, b] = [(y0 * coarse.w + x0) * 3, (y0 * coarse.w + x1) * 3];
                        const [c, d] = [(y1 * coarse.w + x0) * 3, (y1 * coarse.w + x1) * 3];
                        for (let k = 0; k < 3; k++) {
                            const soft = (coarse.c[a + k] * (1 - tx) + coarse.c[b + k] * tx) * (1 - ty) + (coarse.c[c + k] * (1 - tx) + coarse.c[d + k] * tx) * ty;
                            fine.c[i * 3 + k] = fine.c[i * 3 + k] * keep + soft * (1 - keep);
                        }
                    }
                }
            }
        }

        return levels[0].c;
    }

    function sharp(image, width, height) {
        const element = document.createElement('canvas');
        element.width = width;
        element.height = height;
        const context = element.getContext('2d', { willReadFrequently: true });
        context.imageSmoothingQuality = 'high';
        context.drawImage(image, 0, 0, width, height);
        return context.getImageData(0, 0, width, height).data;
    }

    /** Tekstura: zdjęcie w pełnej ostrości wewnątrz maski, uzupełniony kolor poza nią, maska w kanale alfa. */
    function texture(image, rgb, mask, w, h, belongs = null) {
        const soft = fill(rgb, mask, w, h);
        const base = new ImageData(w, h);
        const cover = new ImageData(w, h);
        for (let i = 0; i < w * h; i++) {
            base.data.set([soft[i * 3], soft[i * 3 + 1], soft[i * 3 + 2], 255], i * 4);
            cover.data.set([255, 255, 255, mask[i] * 255], i * 4);
        }
        const width = Math.min(TEXTURE, image.naturalWidth);
        const height = Math.round((width * h) / w);
        const canvas = (cw, ch) => {
            const element = document.createElement('canvas');
            element.width = cw;
            element.height = ch;
            return element.getContext('2d', { willReadFrequently: true });
        };
        const small = canvas(w, h);
        const cut = canvas(width, height);
        const out = canvas(width, height);
        [cut, out].forEach((context) => {
            context.imageSmoothingQuality = 'high';
        });
        small.putImageData(base, 0, 0);
        out.drawImage(small.canvas, 0, 0, width, height);
        small.putImageData(cover, 0, 0);
        cut.drawImage(small.canvas, 0, 0, width, height);
        const alpha = cut.getImageData(0, 0, width, height).data;
        cut.globalCompositeOperation = 'source-in';
        cut.drawImage(image, 0, 0, width, height);
        const under = belongs ? out.getImageData(0, 0, width, height).data : null;
        out.drawImage(cut.canvas, 0, 0);
        const result = out.getImageData(0, 0, width, height);
        const source = belongs ? sharp(image, width, height) : null;
        for (let i = 3; i < alpha.length; i += 4) {
            // Maska jest zgrubna; o brzegu igły decyduje kolor piksela w pełnej rozdzielczości.
            const inside = source && alpha[i] > 20 && belongs(source[i - 3], source[i - 2], source[i - 1]);
            result.data[i] = source ? (inside ? 255 : 0) : alpha[i];
            if (source && !inside) {
                // Poza liściem zostaje kolor uzupełniony, więc wygładzanie krawędzi nie wciąga jasnej ściany.
                result.data[i - 3] = under[i - 3];
                result.data[i - 2] = under[i - 2];
                result.data[i - 1] = under[i - 1];
            }
        }

        return { width, height, data: new Uint8Array(result.data.buffer) };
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

    function build(image, sketch, base) {
        const aspect = image.naturalWidth / image.naturalHeight;
        const { w, h, at } = pixels(image, MASK);
        const { far } = backdrop(w, h, at);
        const { bx, by, unit } = frame(sketch, aspect);
        const toPhoto = (x, y) => [bx + x / (aspect * unit), by - y / unit];
        const size = w * h;
        const rgb = new Float32Array(size * 3);
        const green = new Uint8Array(size);
        const autumn = new Uint8Array(size);
        const solid = new Uint8Array(size);
        const firm = new Uint8Array(size); // pewny przedmiot: jasna ściana między gałęziami nie może trafić na korę
        const { pot } = sketch;
        const face = potFace(at, w, h, pot);
        // Poza drzewkiem i donicą nie ma czego mierzyć.
        const inReach = (u, v) => (v > pot.y - 0.04 && v < Math.max(pot.y + pot.h * 1.05, face.bottom) && Math.abs(u - pot.x) < pot.w * 0.56)
            || sketch.pads.some((pad) => ((u - pad.x) / pad.rx) ** 2 + ((v - pad.y) / pad.ry) ** 2 < 2.4)
            || sketch.trunk.some(([x, y]) => Math.hypot(u - x, v - y) < 0.16);
        // Blade, szare piksele to tło widoczne między liśćmi.
        const vivid = (c) => Math.max(...c) - Math.min(...c) > Math.max(...c) * 0.2;

        // Liście: zieleń albo jesienna barwa w zasięgu owali, ale nie na donicy.
        let greens = 0;
        let others = 0;
        for (let i = 0; i < size; i++) {
            const c = at(i);
            rgb.set(c, i * 3);
            const [u, v] = [(i % w) / w, Math.floor(i / w) / h];
            if (!inReach(u, v)) {
                continue;
            }
            const d = far(c, i);
            solid[i] = d > 30 ? 1 : 0;
            firm[i] = d > 46 ? 1 : 0;
            const inPot = v > pot.y - 0.012 && Math.abs(u - pot.x) < pot.w * 0.52;
            // Tuż nad donicą zieleń poza owalem to mech, a nie dolna gałąź.
            const loose = Math.abs(u - pot.x) < pot.w * 0.52 && v > pot.y - 0.15 ? 1.05 : 2.4;
            if (!inPot && sketch.pads.some((pad) => ((u - pad.x) / pad.rx) ** 2 + ((v - pad.y) / pad.ry) ** 2 < loose)) {
                green[i] = d > 22 && isGreen(c) && vivid(c) ? 1 : 0;
                autumn[i] = d > 36 && isAutumn(c) ? 1 : 0;
                greens += green[i];
                others += autumn[i];
            }
        }
        const leaf = smooth(greens > others * 0.5 ? green : autumn, w, h, 4);
        const leafColor = percentile(Array.from({ length: 900 }, (_, i) => Math.floor((i / 900) * size)).filter((i) => leaf[i]).map(at), 0.4) ?? base.colors.foliage[1];

        // Drewno: przedmiot, nie liść, blisko linii pnia. Donica: jej przednia ścianka, bez ziemi widocznej nad krawędzią.
        const wood = new Uint8Array(size);
        const line = Array.from({ length: 60 }, (_, i) => alongTrunk(sketch.trunk, i / 59));
        const near = (u, v, i) => {
            const half = sketch.width * (0.95 - 0.55 * (i / 59)) * (i < 8 ? 1.5 : 1);
            return Math.hypot(u - line[i][0], (v - line[i][1]) / aspect) < half;
        };
        for (let i = 0; i < size; i++) {
            const [u, v] = [(i % w) / w, Math.floor(i / w) / h];
            if (v > pot.y) {
                wood[i] = Math.abs(u - pot.x) < pot.w * 0.5 && v > face.top && v < face.bottom && !leaf[i] && !(isGreen(at(i)) && v < face.top + (face.bottom - face.top) * 0.2) ? 1 : 0;
            } else if (firm[i] && !leaf[i] && !green[i]) {
                for (let k = 0; k < 60 && !wood[i]; k++) {
                    wood[i] = near(u, v, k) ? 1 : 0;
                }
            }
        }
        const bark = smooth(wood, w, h);
        // Bez widocznego drewna albo donicy uzupełnianie nie ma skąd wziąć koloru, więc dostaje średni kolor modelu.
        const seed = (u, v, c) => {
            const i = clamp(Math.round(v * h), 0, h - 1) * w + clamp(Math.round(u * w), 0, w - 1);
            if (!bark[i]) {
                bark[i] = 1;
                rgb.set(c, i * 3);
            }
        };
        if (!line.some(([u, v]) => bark[clamp(Math.round(v * h), 0, h - 1) * w + clamp(Math.round(u * w), 0, w - 1)])) {
            line.forEach(([u, v]) => seed(u, v, base.colors.bark));
        }
        // Korona pnia chowa się w liściach: kolor kory, a nie cienia między igłami.
        line.slice(42).forEach(([u, v]) => seed(u, v, base.colors.bark));

        // Grubość pnia mierzona w poprzek linii, względem domyślnego zwężania; tam, gdzie pień zasłaniają liście, zostaje domyślna.
        const measured = Array.from({ length: 14 }, (_, i) => {
            const u = i / 13;
            const p = alongTrunk(sketch.trunk, u);
            const q = alongTrunk(sketch.trunk, Math.min(1, u + 0.03));
            const o = alongTrunk(sketch.trunk, Math.max(0, u - 0.03));
            const dir = [(q[0] - o[0]) * aspect, q[1] - o[1]];
            const l = Math.hypot(...dir) || 1;
            const normal = [-dir[1] / l / aspect, dir[0] / l];
            const reach = (side) => {
                let last = 0;
                for (let s = 0; s < 60; s++) {
                    const d = (s / 60) * sketch.width * aspect * 1.4;
                    const [x, y] = [Math.round((p[0] + normal[0] * d * side) * w), Math.round((p[1] + normal[1] * d * side) * h)];
                    if (x < 0 || y < 0 || x >= w || y >= h || !bark[y * w + x]) {
                        if (s - last > 3) {
                            break;
                        }
                    } else {
                        last = s;
                    }
                }
                return (last / 60) * sketch.width * aspect * 1.4 * unit;
            };
            const radius = (reach(-1) + reach(1)) / 2;
            return radius > base.width * 0.12 ? clamp(radius / trunkRadius(base, u), 0.7, 1.55) : null;
        });
        const known = measured.map((value) => value ?? 1);
        const girth = known.map((value, i) => ((known[i - 1] ?? value) + value * 2 + (known[i + 1] ?? value)) / 4);

        // Kształt donicy: szerokość przedmiotu w kolejnych wierszach
        const rows = [0.08, 0.25, 0.42, 0.58, 0.74, 0.9].map((t) => {
            const y = clamp(Math.round((face.top + (face.bottom - face.top) * t) * h), 0, h - 1);
            const reach = (side) => {
                let last = 0;
                for (let s = 0; s <= 60; s++) {
                    const x = Math.round((pot.x + (side * s * pot.w * 0.54) / 60) * w);
                    if (x >= 0 && x < w && solid[y * w + x]) {
                        last = s;
                    }
                }
                return last / 60;
            };
            const k = ((reach(-1) + reach(1)) / 2) * 1.08;
            return k > 0.45 ? [t, Math.min(k, 1)] : null;
        });
        const shape = rows.every(Boolean) ? rows.map(([t, k], i) => [t, ((rows[i - 1]?.[1] ?? k) + k * 2 + (rows[i + 1]?.[1] ?? k)) / 4]) : null;

        // Ziemia: pas nad krawędzią donicy mówi, czy leży tam mech, i jaki ma kolor.
        const mossy = [];
        const grit = [];
        for (let y = Math.round((pot.y - 0.035) * h); y < Math.max(pot.y + 0.012, face.top - 0.006) * h; y++) {
            for (let x = Math.round((pot.x - pot.w * 0.42) * w); x < (pot.x + pot.w * 0.42) * w; x += 2) {
                const i = y * w + x;
                if (y >= 0 && y < h && x >= 0 && x < w && solid[i] && !leaf[i]) {
                    const c = at(i);
                    if (lum(c) > 36 && vivid(c) && (isGreen(c) || (c[1] > c[2] * 1.25 && c[1] > c[0] * 0.96))) {
                        mossy.push(c);
                    } else if (lum(c) > 25 && lum(c) < 190) {
                        grit.push(c);
                    }
                }
            }
        }
        const share = mossy.length / Math.max(1, mossy.length + grit.length);
        // Mech w cieniu korony wychodzi na zdjęciu prawie czarny, a scena ma własny cień.
        const lift = (c, least) => c.map((value) => value * Math.max(1, least / lum(c)));
        const ground = {
            moss: mossy.length + grit.length < 60 ? 0.35 : clamp(share * 1.15, 0.12, 0.9),
            grit: grit.length > 60 ? lift(percentile(grit, 0.55), 82) : null,
            mossColor: mossy.length > 40 ? lift(percentile(mossy, 0.6), 78) : [92, 108, 52],
        };

        // Kępki: losowe piksele liści, każdy przypisany do najbliższej gałęzi, z głębią jak na kopule.
        const edge = CARD[base.leaf] ?? CARD.broad;
        const groups = new Map(base.branches.map((branch) => [branch.n, []]));
        const rnd = random(77);
        for (let i = 0; i < size; i++) {
            if (!leaf[i]) {
                continue;
            }
            const [u, v] = [((i % w) + 0.5) / w, (Math.floor(i / w) + 0.5) / h];
            const [x, y] = [(u - bx) * aspect * unit, (by - v) * unit];
            let best = 3;
            let owner = null;
            base.branches.forEach((branch) => {
                const d = ((x - branch.x) / branch.rx) ** 2 + ((y - branch.y) / branch.ry) ** 2;
                if (d < best) {
                    best = d;
                    owner = branch;
                }
            });
            if (owner) {
                groups.get(owner.n).push([u, v, (x - owner.x) / owner.rx, (y - owner.y) / owner.ry, i]);
            }
        }
        const pixel = ((aspect * unit) / w) ** 2;
        const tint = (i) => {
            // Piksel z brzegu liścia jest zmieszany z tłem, więc zostaje z niego tylko jasność.
            const c = at(i);
            const k = clamp(lum(c) / lum(leafColor), 0.6, 1.45);
            return leafColor.map((value) => value * k);
        };
        const leaves = new Map();
        groups.forEach((list, n) => {
            const area = list.length * pixel;
            const branch = base.branches.find((item) => item.n === n);
            if (list.length < 30 || area < Math.PI * branch.rx * branch.ry * 0.12) {
                return; // nic nie widać (np. ręcznie dodany owal): scena użyje liści rysowanych
            }
            const amount = clamp(Math.round((area / edge ** 2) * 15), 120, 1300);
            const stride = list.length / amount;
            leaves.set(n, Array.from({ length: amount }, (_, k) => {
                // Równy krok po liście pikseli: kępki pokrywają całą gałąź, bez przypadkowych dziur.
                const [u, v, lx, ly, i] = list[Math.min(list.length - 1, Math.floor((k + rnd()) * stride))];
                const dome = Math.sqrt(Math.max(0.12, 1 - Math.min(1, (lx * lx + ly * ly) / 2.1)));
                const side = rnd() < 0.58 ? 1 : -1;
                return { u, v, lx, ly, lz: side * dome * (0.25 + 0.75 * rnd() ** 0.5), keep: rnd(), spin: rnd(), size: 0.75 + rnd() * 0.5, color: tint(i) };
            }));
        });

        const warm = others * 0.5 >= greens;
        const leafy = (red, greenish, blue) => {
            const [high, low] = [Math.max(red, greenish, blue), Math.min(red, greenish, blue)];
            // Najciemniejsze szczeliny między liśćmi należą do korony.
            return high < 52 || (high - low > high * (high > 150 ? 0.36 : 0.17) && (warm ? red > blue * 1.4 : greenish > red * 0.97 && greenish > blue * 1.05));
        };

        return {
            base,
            toPhoto,
            /** Ścianka modelu donicy pokrywa się ze ścianką na zdjęciu, a nie z całym zaznaczonym prostokątem. */
            toPot(x, y) {
                const t = clamp((base.pot.y - y) / base.pot.h, 0.01, 0.99);
                return [toPhoto(x, y)[0], face.top + (face.bottom - face.top) * t];
            },
            clay: face.color,
            edge: [edge / (aspect * unit), edge / unit],
            card: edge,
            leaf: texture(image, fallbackColor(rgb, leaf, leafColor), smooth(leaf, w, h, 2), w, h, leafy),
            wood: texture(image, rgb, bark, w, h),
            leaves,
            girth,
            pot: shape,
            ground,
        };
    }

    /** Pusta maska (zdjęcie bez zieleni) dostaje jeden piksel koloru, żeby uzupełnianie miało z czego czerpać. */
    function fallbackColor(rgb, mask, color) {
        if (!mask.includes(1)) {
            rgb.set(color, 0);
            mask[0] = 1;
        }
        return rgb;
    }

    window.KomorebiStudio.skin = { build };
})();
