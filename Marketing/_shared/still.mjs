// Eksport grafik statycznych: każdy element [data-shot="nazwa"] strony HTML trafia do osobnego PNG w rozmiarze 1:1.
// Element ma stały rozmiar w CSS (np. 1290 x 2796 px); opcjonalnie data-theme="light|dark" na elemencie.
//
// Użycie (z katalogu repozytorium):
//   node Marketing/_shared/still.mjs Marketing/<zestaw>            -> <zestaw>/out/<nazwa>.png
//   node Marketing/_shared/still.mjs Marketing/<zestaw> --only 02  -> tylko nazwy zawierające "02"
//   node Marketing/_shared/still.mjs Marketing/<zestaw> --sheet    -> dodatkowo out/_sheet.png (miniatury do przeglądu)
import { mkdir } from 'node:fs/promises';
import path from 'node:path';
import { chromium, runFfmpeg, serve } from './composition.mjs';

const args = process.argv.slice(2);
const target = args.find((arg, index) => !arg.startsWith('--') && args[index - 1] !== '--only');
const only = args.includes('--only') ? args[args.indexOf('--only') + 1] : null;
const { server, dir, url } = await serve(target);

const browser = await chromium.launch({ args: ['--force-color-profile=srgb'] });
const page = await (await browser.newContext({ viewport: { width: 1600, height: 1000 }, deviceScaleFactor: 1, locale: 'pl-PL' })).newPage();
page.on('pageerror', (error) => console.error('[page error]', error.message));
page.on('requestfailed', (request) => console.error('[brak zasobu]', request.url()));
page.on('response', (response) => { if (response.status() >= 400) console.error(`[${response.status()}]`, response.url()); });
await page.goto(url, { waitUntil: 'networkidle' });
await page.evaluate(async () => {
    await document.fonts.ready;
    await Promise.all([...document.images].map((image) => image.decode().catch(() => null)));
});

const out = path.join(dir, 'out');
await mkdir(out, { recursive: true });
const files = [];
for (const shot of await page.locator('[data-shot]').all()) {
    const name = await shot.getAttribute('data-shot');
    if (only && !name.includes(only)) continue;
    const box = await shot.boundingBox();
    await page.setViewportSize({ width: Math.ceil(box.width), height: Math.ceil(box.height) });
    await shot.scrollIntoViewIfNeeded();
    const file = path.join(out, `${name}.png`);
    await shot.screenshot({ path: file, animations: 'disabled' });
    files.push(file);
    console.log(file, `${Math.round(box.width)}x${Math.round(box.height)}`);
}
await browser.close();
server.close();

if (args.includes('--sheet') && files.length > 0) {
    const inputs = files.flatMap((file) => ['-i', file]);
    const scaled = files.map((_, index) => `[${index}:v]scale=-2:520,pad=iw+16:ih+16:8:8:color=0x808080[s${index}]`).join(';');
    const stack = files.length > 1 ? `;${files.map((_, index) => `[s${index}]`).join('')}hstack=inputs=${files.length}` : ';[s0]null';
    await runFfmpeg(['-y', ...inputs, '-filter_complex', scaled + stack, '-frames:v', '1', path.join(out, '_sheet.png')]);
    console.log(path.join(out, '_sheet.png'));
}
