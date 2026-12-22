// Zrzuty prawdziwego interfejsu KOMOREBI (konto demonstracyjne hodowca/hodowca) do _shared/shots/.
// Uruchom: node Marketing/_shared/capture.mjs  (aplikacja musi działać, domyślnie http://localhost:8080)
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { BASE, findLink, launch, logIn, openPage, ready } from './app.mjs';

const here = path.dirname(fileURLToPath(import.meta.url));
const OUT = path.join(here, 'shots');

const DEVICES = {
    desktop: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 },
    mobile: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true },
};
const THEMES = ['light', 'dark'];

const browser = await launch();
const texts = {};

for (const [device, options] of Object.entries(DEVICES)) {
    for (const theme of THEMES) {
        const page = await openPage(browser, { ...options, theme });
        const dir = path.join(OUT, device, theme);
        await mkdir(dir, { recursive: true });

        const shoot = async (name, route) => {
            await page.goto(BASE + route, { waitUntil: 'networkidle' });
            await ready(page);
            await page.screenshot({ path: path.join(dir, `${name}.png`) });
            await page.screenshot({ path: path.join(dir, `${name}-full.png`), fullPage: true });
            if (device === 'desktop' && theme === 'light') {
                texts[name] = await page.evaluate(() => document.querySelector('main')?.innerText ?? document.body.innerText);
            }
            console.log(device, theme, name);
        };

        await shoot('home-guest', '/');
        await shoot('login', '/login');
        await shoot('register', '/register');

        await logIn(page);

        await shoot('home', '/');
        await shoot('collection', '/collection');
        const specimen = await findLink(page, /^\/collection\/\d+$/);
        if (specimen) await shoot('specimen', specimen);
        await shoot('tree-new', '/collection/new');
        await shoot('studio', '/studio');
        await shoot('clinic', '/clinic');
        const scan = await findLink(page, /^\/clinic\/scans\/[0-9a-f]+$/);
        if (scan) await shoot('clinic-scan', scan);
        await shoot('schedule', '/schedule');

        await page.context().close();
    }
}

await mkdir(path.join(OUT, 'text'), { recursive: true });
for (const [name, text] of Object.entries(texts)) {
    await writeFile(path.join(OUT, 'text', `${name}.txt`), text, 'utf8');
}
await browser.close();
