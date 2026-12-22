/**
 * Studio formowania: odczyt drzewka bez liści. Oddziela drewno od tła, a potem prowadzi najtańszą drogę po drewnie od nasady
 * do każdego czubka. Powstaje pień i gałązki (`shoots`) z grubością i miejscem, z którego wyrastają.
 * Współrzędne są ułamkami zdjęcia, promień jest ułamkiem jego szerokości.
 */
(() => {
    'use strict';

    const { clamp, pixels, backdrop, isGreen, percentile, lum } = window.KomorebiStudio.vision;
    const WIDTH = 560;
    const MAX_SHOOTS = 56;
    const TRUNK_POINTS = 9;

    /** Mediana kolorów, osobno w każdym kanale. */
    const median = (colors) => [0, 1, 2].map((k) => colors.map((c) => c[k]).sort((a, b) => a - b)[colors.length >> 1]);

    /**
     * Mapa „to nie jest tło”. Tło wiersza jest z brzegów zdjęcia (blat, ściana), a tło kolumny z góry kadru (framuga, zasłona, listwa).
     */
    function objectMap(w, h, at) {
        const { far, sides } = backdrop(w, h, at);
        const columns = [];
        for (let x = 0; x < w; x++) {
            const list = [];
            for (let y = 1; y < h * 0.12; y += 2) {
                list.push(at(y * w + x));
            }
            columns.push(median(list));
        }
        const gap = (c, b, low, high) => {
            // Cień i światło na tle nie zmieniają odcienia, więc jasność tła może się trochę wahać.
            const k = clamp((lum(c) + 8) / (lum(b) + 8), low, high);
            return Math.hypot(c[0] - b[0] * k, c[1] - b[1] * k, c[2] - b[2] * k);
        };
        // Kolumna z własnym tłem (framuga, listwa) różni się u góry kadru od obu brzegów zdjęcia; tam brzegi nic nie mówią.
        const edges = [0, 1].map((side) => median(sides.slice(0, Math.round(h * 0.12)).map((pair) => pair[side])));
        const own = columns.map((c) => Math.min(...edges.map((edge) => gap(c, edge, 0.8, 1.2))) > 40);
        // Oświetlenie tła zmienia się w dół kadru: mediana jasności wiersza względem góry, osobno dla obu rodzajów kolumn.
        const levels = [false, true].map((kind) => {
            const list = [];
            for (let x = 0; x < w; x += 2) {
                if (own[x] === kind) {
                    list.push(x);
                }
            }
            const raw = Array.from({ length: h }, (_, y) => {
                const ratios = list.map((x) => (lum(at(y * w + x)) + 4) / (lum(columns[x]) + 4)).sort((p, q) => p - q);
                return ratios.length > 12 ? ratios[Math.floor(ratios.length * (kind ? 0.42 : 0.6))] : 1;
            });
            return raw.map((_, y) => {
                const part = raw.slice(Math.max(0, y - 9), y + 10).sort((p, q) => p - q);
                return clamp(part[part.length >> 1], 0.45, 1.5);
            });
        });
        const score = new Float32Array(w * h);
        const mass = new Float32Array(w * h); // duże przedmioty (donica): wystarczy różnica od obu teł naraz
        for (let y = 0; y < h; y++) {
            const spread = 6 + Math.round((y / h) * 14); // pionowe krawędzie tła rzadko są na zdjęciu idealnie pionowe
            for (let x = 0; x < w; x++) {
                const i = y * w + x;
                const c = at(i);
                let best = Infinity;
                let dark = false;
                for (let k = -spread; k <= spread; k += 2) {
                    const px = clamp(x + k, 0, w - 1);
                    const level = levels[Number(own[px])][y];
                    const shade = lum(columns[px]) * level < 110;
                    const d = gap(c, columns[px].map((v) => v * level), shade ? 0.86 : 0.8, shade ? 1.1 : 1.22);
                    if (d < best) {
                        best = d;
                        dark = shade;
                    }
                }
                if (!own[x]) {
                    best = Math.min(best, ...sides[y].map((side) => gap(c, side, 0.8, 1.2)));
                }
                mass[i] = Math.min(far(c, i), gap(c, columns[x], 0.72, 1.35));
                // Na ciemnym tle drewno różni się mniej niż na jasnym, więc wynik jest skalowany do wspólnego progu.
                score[i] = dark ? best * 1.6 : best * 0.85;
            }
        }

        return { score, mass };
    }

    /** Odległość każdego piksela maski od jej brzegu (dwa przebiegi, metryka 3–4). */
    function thickness(mask, w, h) {
        const d = new Float32Array(w * h);
        const pass = (y, x, list) => {
            const i = y * w + x;
            if (!mask[i]) {
                return;
            }
            let best = d[i] || 1e6;
            list.forEach(([dx, dy, step]) => {
                const [px, py] = [x + dx, y + dy];
                best = Math.min(best, (px < 0 || py < 0 || px >= w || py >= h ? 0 : d[py * w + px]) + step);
            });
            d[i] = best;
        };
        for (let y = 0; y < h; y++) {
            for (let x = 0; x < w; x++) {
                pass(y, x, [[-1, 0, 1], [0, -1, 1], [-1, -1, 1.36], [1, -1, 1.36]]);
            }
        }
        for (let y = h - 1; y >= 0; y--) {
            for (let x = w - 1; x >= 0; x--) {
                pass(y, x, [[1, 0, 1], [0, 1, 1], [1, 1, 1.36], [-1, 1, 1.36]]);
            }
        }

        return d;
    }

    /** Usuwa plamki mniejsze niż `least` pikseli. */
    function drop(mask, w, h, least) {
        const seen = new Uint8Array(w * h);
        const stack = [];
        for (let start = 0; start < mask.length; start++) {
            if (!mask[start] || seen[start]) {
                continue;
            }
            const group = [];
            stack.push(start);
            seen[start] = 1;
            while (stack.length > 0) {
                const i = stack.pop();
                group.push(i);
                const x = i % w;
                for (let dy = -1; dy <= 1; dy++) {
                    for (let dx = -1; dx <= 1; dx++) {
                        const j = i + dy * w + dx;
                        if (x + dx >= 0 && x + dx < w && j >= 0 && j < mask.length && mask[j] && !seen[j]) {
                            seen[j] = 1;
                            stack.push(j);
                        }
                    }
                }
            }
            if (group.length < least) {
                group.forEach((i) => {
                    mask[i] = 0;
                });
            }
        }
    }

    /** Zlepione, gęste miejsca: zostaje to, co odróżnia się od tła mocniej niż najbliższe otoczenie, więc widać pojedyncze gałązki. */
    function refine(mask, score, w, rows) {
        const depth = thickness(mask, w, rows);
        const reach = Math.round(w * 0.016);
        const sums = new Float64Array((w + 1) * (rows + 1));
        for (let y = 0; y < rows; y++) {
            let line = 0;
            for (let x = 0; x < w; x++) {
                line += Math.min(150, score[y * w + x]);
                sums[(y + 1) * (w + 1) + x + 1] = sums[y * (w + 1) + x + 1] + line;
            }
        }
        // Zlepek to piksele w pobliżu miejsca grubszego niż jakakolwiek gałąź.
        const thick = new Uint8Array(w * rows);
        const limit = w * 0.0125;
        for (let y = 0; y < rows; y++) {
            for (let x = 0; x < w; x++) {
                if (depth[y * w + x] > limit) {
                    for (let py = Math.max(0, y - reach); py <= Math.min(rows - 1, y + reach); py++) {
                        thick.fill(1, py * w + Math.max(0, x - reach), py * w + Math.min(w, x + reach + 1));
                    }
                }
            }
        }
        for (let y = 0; y < rows; y++) {
            for (let x = 0; x < w; x++) {
                const i = y * w + x;
                if (mask[i] && thick[i]) {
                    const [x0, x1, y0, y1] = [Math.max(0, x - reach), Math.min(w, x + reach + 1), Math.max(0, y - reach), Math.min(rows, y + reach + 1)];
                    const mean = (sums[y1 * (w + 1) + x1] - sums[y0 * (w + 1) + x1] - sums[y1 * (w + 1) + x0] + sums[y0 * (w + 1) + x0]) / ((x1 - x0) * (y1 - y0));
                    mask[i] = Math.min(150, score[i]) > mean ? 1 : 0;
                }
            }
        }
    }

    /** Dijkstra od nasady: koszt drogi i poprzednik każdego piksela (kolejka kubełkowa, koszty całkowite). */
    function routes(cost, w, h, start) {
        const dist = new Float64Array(w * h).fill(Infinity);
        const from = new Int32Array(w * h).fill(-1);
        const buckets = [[start]];
        dist[start] = 0;
        for (let b = 0; b < buckets.length; b++) {
            const bucket = buckets[b];
            for (let q = 0; bucket && q < bucket.length; q++) {
                const i = bucket[q];
                if (Math.floor(dist[i]) !== b) {
                    continue;
                }
                const x = i % w;
                for (let dy = -1; dy <= 1; dy++) {
                    for (let dx = -1; dx <= 1; dx++) {
                        const j = i + dy * w + dx;
                        if ((dx === 0 && dy === 0) || x + dx < 0 || x + dx >= w || j < 0 || j >= cost.length || cost[j] === Infinity) {
                            continue;
                        }
                        const next = dist[i] + cost[j] * (dx && dy ? 1.414 : 1);
                        if (next < dist[j]) {
                            dist[j] = next;
                            from[j] = i;
                            const k = Math.floor(next);
                            (buckets[k] ??= []).push(j);
                        }
                    }
                }
            }
            buckets[b] = null;
        }

        return { dist, from };
    }

    /** Donica i ziemia: pierwszy szeroki, trwały pas przedmiotu od góry to tylna krawędź donicy. */
    function findPot(score, w, h) {
        const run = (y) => {
            let best = null;
            let start = -1;
            let last = -1;
            for (let x = 0; x <= w + 8; x++) {
                if (x < w && score[y * w + x] > 26) {
                    start = start < 0 ? x : start;
                    last = x;
                } else if (start >= 0 && x - last > 7) {
                    if (!best || last - start > best[1] - best[0]) {
                        best = [start, last];
                    }
                    start = -1;
                }
            }
            return best ?? [0, 0];
        };
        const runs = Array.from({ length: h }, (_, y) => run(y));
        const wide = (y) => (runs[y] ? runs[y][1] - runs[y][0] : 0);
        for (let y = Math.round(h * 0.35); y < h * 0.93; y++) {
            const held = [0, 0.015, 0.03, 0.045, 0.06].every((step) => wide(Math.min(h - 1, y + Math.round(step * h))) > w * 0.3);
            if (held && wide(y) < w * 0.95) {
                // Tylna krawędź jest łukiem: jej najwyższy, węższy fragment leży kilka wierszy wyżej.
                let back = y;
                while (back > y - h * 0.08 && wide(back - 1) > w * 0.17) {
                    back--;
                }
                const band = runs.slice(y, Math.min(h, y + Math.round(h * 0.16))).filter((item) => item[1] - item[0] < w * 0.92);
                const lefts = band.map((item) => item[0]).sort((a, b) => a - b);
                const rights = band.map((item) => item[1]).sort((a, b) => a - b);
                return { back, left: lefts[Math.floor(lefts.length * 0.25)], right: rights[Math.floor(rights.length * 0.75)], wide };
            }
        }

        return null;
    }

    function read(image, { face } = {}) {
        const { w, h, at } = pixels(image, WIDTH);
        const { score, mass } = objectMap(w, h, at);
        const found = findPot(mass, w, h);
        if (!found) {
            return null;
        }
        const { back, left, right } = found;
        const pot = { x: (left + right) / 2 / w, y: back / h, w: (right - left) / w, h: Math.min(0.3, 1 - back / h) };
        // Tylna krawędź też jest gładka, więc szukanie przedniej ścianki zaczyna się niżej, już od ziemi.
        const front = face?.(at, w, h, { ...pot, y: pot.y + pot.w * (w / h) * 0.07, h: pot.h * 0.8 });
        if (front) {
            pot.y = front.top;
            // Dół donicy: tam, gdzie przedmiot wyraźnie się zwęża albo zmienia kolor (stolik, blat).
            const wall = front.color ?? [0, 0, 0];
            let bottom = Math.round(front.top * h) + Math.round((right - left) * 0.14);
            const limit = Math.min(h - 1, Math.round(front.top * h) + Math.round((right - left) * 0.75));
            for (let miss = 0; bottom < limit && miss < 4; bottom++) {
                const row = percentile(Array.from({ length: 40 }, (_, k) => at(bottom * w + Math.round(left + ((right - left) * (k + 8)) / 56))), 0.5);
                const warm = (c) => c[0] - c[2];
                const other = Math.abs(warm(row) - warm(wall)) > 42 || lum(row) > lum(wall) + 60 || found.wide(bottom) < (right - left) * 0.5;
                miss = other ? miss + 1 : 0;
            }
            pot.h = clamp(bottom / h - front.top, 0.03, 0.6);
            // Szerokość ze ścianki: od środka na boki, dopóki trwa jej odcień.
            const middleX = Math.round((left + right) / 2);
            const spans = [0.15, 0.25, 0.35, 0.45].map((k) => {
                const y = clamp(Math.round((front.top + pot.h * k) * h), 0, h - 1);
                return [-1, 1].map((side) => {
                    let last = 0;
                    for (let s = 0; s - last < 8 && s < w; s++) {
                        const x = middleX + side * s;
                        const c = x >= 0 && x < w ? at(y * w + x) : null;
                        last = c && Math.abs(c[0] - c[2] - wall[0] + wall[2]) < 45 && mass[y * w + x] > 20 ? s : last;
                    }
                    return last;
                });
            });
            const [toLeft, toRight] = [0, 1].map((side) => Math.max(...spans.map((item) => item[side])));
            if (toLeft + toRight > (right - left) * 0.7 && toLeft + toRight < (right - left) * 1.15) {
                pot.x = (middleX + (toRight - toLeft) / 2) / w;
                pot.w = (toLeft + toRight) / w;
            }
        }

        // Drewno: przedmiot nad donicą, który nie jest zielony ani niebieski (drut, sznurek).
        const wood = new Uint8Array(w * h);
        const string = (c) => c[2] > c[0] * 1.15 && c[2] > 40;
        const brass = (c) => c[0] > 110 && c[0] - c[2] > c[0] * (c[0] > 135 ? 0.47 : 0.53); // mosiądz okuć i lampek jest dużo żółtszy od kory
        for (let i = 0; i < back * w; i++) {
            const c = at(i);
            wood[i] = score[i] > 27 && !isGreen(c) && !string(c) && !brass(c) ? 1 : 0;
        }
        // Pień stoi w ziemi, a nie na tylnej krawędzi donicy: jego kolor prowadzi w dół aż do nasady.
        const near = [];
        const reach = Math.round((right - left) * 0.36);
        const middle = Math.round((left + right) / 2);
        let foot = null;
        const slab = Math.round(w * 0.13);
        for (let y = back - Math.round(h * 0.015); y > back - Math.round(h * 0.085); y--) {
            let start = -1;
            for (let x = middle - reach; x <= middle + reach + 1; x++) {
                const on = x <= middle + reach && wood[y * w + x] === 1;
                if (on && start < 0) {
                    start = x;
                } else if (!on && start >= 0) {
                    if (x - start > 5 && x - start < slab) {
                        near.push([start, x - 1, y]);
                    }
                    start = -1;
                }
            }
        }
        // Pień to pas obecny w największej liczbie kolejnych wierszy tuż nad donicą; gałęzie i brzeg donicy przecinają tylko kilka.
        let most = 0;
        near.forEach(([a, b]) => {
            const x = (a + b) / 2;
            const mine = near.filter((item) => Math.abs((item[0] + item[1]) / 2 - x) < w * 0.022);
            const rows = new Set(mine.map((item) => item[2])).size;
            const half = Math.max(3, mine.map((item) => (item[1] - item[0]) / 2).sort((p, q) => p - q)[mine.length >> 1]);
            const value = rows * Math.sqrt(half);
            if (value > most) {
                most = value;
                foot = { x: mine.reduce((sum, item) => sum + (item[0] + item[1]) / 2, 0) / mine.length, half };
            }
        });
        if (!foot) {
            return null;
        }
        const bark = percentile(near.filter(([a, b]) => Math.abs((a + b) / 2 - foot.x) < foot.half * 2).flatMap(([a, b, y]) => Array.from({ length: b - a + 1 }, (_, k) => at(y * w + a + k))), 0.5);
        const soilColors = [];
        for (let y = back + 6; y < Math.min(h - 1, pot.y * h - 4); y += 2) {
            for (let x = middle - reach; x < middle + reach; x += 3) {
                if (Math.abs(x - foot.x) > foot.half * 4) {
                    soilColors.push(at(y * w + x));
                }
            }
        }
        let base = back;
        if (soilColors.length > 30) {
            const soil = percentile(soilColors, 0.5);
            let x = foot.x;
            let miss = 0;
            for (let y = back; y < pot.y * h - 6 && miss < 5; y++) {
                const hits = [];
                for (let px = Math.round(x - foot.half * 1.8); px <= x + foot.half * 1.8; px++) {
                    const c = at(y * w + px);
                    const toBark = Math.hypot(...c.map((v, k) => v - bark[k]));
                    const toSoil = Math.hypot(...c.map((v, k) => v - soil[k]));
                    if (toBark < toSoil * 0.9) {
                        hits.push(px);
                        wood[y * w + px] = 1;
                    }
                }
                if (hits.length > foot.half * 0.6) {
                    x = x * 0.7 + (hits.reduce((sum, v) => sum + v, 0) / hits.length) * 0.3;
                    base = y;
                    miss = 0;
                } else {
                    miss++;
                }
            }
            foot.x = x;
        }

        drop(wood, w, h, Math.round((w * w) / 9000));
        const full = thickness(wood, w, h); // grubość liczy się przed rozdzieleniem zlepków, droga po nim
        refine(wood, score, w, back);
        const radius = thickness(wood, w, h);
        const cost = new Float32Array(w * h).fill(Infinity);
        for (let y = 0; y <= base; y++) {
            for (let x = 0; x < w; x++) {
                const i = y * w + x;
                cost[i] = wood[i] ? 1 + 4 / radius[i] : 11;
            }
        }
        const start = base * w + clamp(Math.round(foot.x), 0, w - 1);
        const { dist, from } = routes(cost, w, h, start);
        const trace = (i) => {
            const path = [];
            for (let p = i; p >= 0; p = from[p]) {
                path.push(p);
            }
            return path.reverse();
        };

        // Pień: droga do czubka, który jest najwyżej i najbliżej osi.
        let apex = start;
        let top = -Infinity;
        for (let i = 0; i < back * w; i++) {
            if (wood[i] && dist[i] < Infinity) {
                const value = base - Math.floor(i / w) - Math.abs((i % w) - foot.x) * 0.42 - dist[i] * 0.02;
                if (value > top) {
                    top = value;
                    apex = i;
                }
            }
        }
        const owner = new Int16Array(w * h).fill(-1); // numer drogi, na której leży piksel
        const covered = new Uint8Array(w * h);
        const cover = (path) => path.forEach((i) => {
            const r = Math.min(12, Math.ceil(radius[i] * 1.6 + 4));
            const [cx, cy] = [i % w, Math.floor(i / w)];
            for (let y = Math.max(0, cy - r); y <= Math.min(h - 1, cy + r); y++) {
                for (let x = Math.max(0, cx - r); x <= Math.min(w - 1, cx + r); x++) {
                    if ((x - cx) ** 2 + (y - cy) ** 2 <= r * r) {
                        covered[y * w + x] = 1;
                    }
                }
            }
        });
        const paths = [];
        const keep = (path, parent) => {
            path.forEach((i) => {
                if (owner[i] < 0) {
                    owner[i] = paths.length;
                }
            });
            paths.push({ path, parent });
            cover(path);
        };
        keep(trace(apex), -1);

        const candidates = [];
        for (let i = 0; i < back * w; i++) {
            // Tuż nad ziemią zostaje tylko tylna krawędź donicy i jej cień.
            if (wood[i] && dist[i] < Infinity && i < (back - h * 0.028) * w) {
                candidates.push(i);
            }
        }
        candidates.sort((a, b) => dist[b] - dist[a]);
        const least = w * 0.03;
        for (const tip of candidates) {
            if (paths.length > MAX_SHOOTS) {
                break;
            }
            if (covered[tip]) {
                continue;
            }
            const path = [];
            let p = tip;
            while (p >= 0 && owner[p] < 0) {
                path.push(p);
                p = from[p];
            }
            const solid = path.reduce((sum, i) => sum + wood[i], 0) / path.length;
            if (path.length < least || solid < 0.72 || p < 0) {
                cover(path.slice(0, 6));
                continue;
            }
            path.push(p);
            keep(path.reverse(), owner[p]);
        }

        // Droga z pikseli na kilka punktów z promieniem
        const thin = (path, count) => Array.from({ length: count }, (_, k) => {
            const index = Math.round((k / (count - 1)) * (path.length - 1));
            const part = path.slice(Math.max(0, index - 3), index + 4);
            const mean = (f) => part.reduce((sum, i) => sum + f(i), 0) / part.length;
            const end = k === 0 || k === count - 1;
            const x = end ? path[index] % w : mean((i) => i % w);
            const y = end ? Math.floor(path[index] / w) : mean((i) => Math.floor(i / w));
            return [x / w, y / h, clamp(mean((i) => Math.max(radius[i], full[i] * 0.9)) * 1.12, w * 0.0036, w * 0.0125) / w];
        });
        const trunkPath = paths[0].path;
        const trunk = thin(trunkPath, TRUNK_POINTS);
        // Maska pnia bywa dziurawa, więc dolną połowę mierzy się w poprzek, z przerwami do 5 px.
        trunk.slice(0, 5).forEach((point) => {
            const [cx, cy] = [Math.round(point[0] * w), Math.round(point[1] * h)];
            const reachTo = (side) => {
                let last = 0;
                for (let s = 1; s - last < 6 && s < w * 0.045; s++) {
                    const x = cx + side * s;
                    last = x >= 0 && x < w && wood[cy * w + x] ? s : last;
                }
                return last;
            };
            point[2] = Math.max(point[2], Math.min(w * 0.032, (reachTo(-1) + reachTo(1)) / 2) / w);
        });
        const girths = trunk.map((point) => point[2]);
        for (let i = girths.length - 2; i >= 0; i--) {
            girths[i] = Math.max(girths[i], girths[i + 1]); // pień nie grubieje ku górze
        }
        const shoots = paths.slice(1).map(({ path, parent }) => ({ parent: parent - 1, line: thin(path, clamp(Math.round(path.length / (w * 0.028)), 3, 8)) }));
        // Odgałęzienie nie jest grubsze od gałęzi, z której wyrasta, i zwęża się ku końcowi.
        shoots.forEach(({ parent, line }) => {
            const [x, y] = line[0];
            const source = parent < 0 ? trunk.map((point, i) => [point[0], point[1], girths[i]]) : shoots[parent].line;
            const root = source.reduce((best, point) => (Math.hypot(point[0] - x, point[1] - y) < Math.hypot(best[0] - x, best[1] - y) ? point : best));
            let limit = Math.max(root[2] * 0.88, 0.0034);
            line.forEach((point) => {
                point[2] = Math.min(point[2], limit);
                limit = Math.max(point[2], limit * 0.94);
            });
        });

        return {
            trunk: trunk.map(([x, y]) => [x, y]),
            girths,
            width: clamp(girths[1] * 2, 0.012, 0.2),
            pads: [],
            shoots,
            pot,
            confident: shoots.length >= 4,
        };
    }

    window.KomorebiStudio.bare = { read };
})();
