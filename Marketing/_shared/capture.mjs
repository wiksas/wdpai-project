// Zrzuty prawdziwego interfejsu KOMOREBI (konto demonstracyjne hodowca/hodowca) do _shared/shots/.
// Uruchom: node Marketing/_shared/capture.mjs  (aplikacja musi działać, domyślnie http://localhost:8080)
import { createRequire } from 'node:module';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const require = createRequire(path.join(here, '../_tools/package.json'));
const { chromium } = require('playwright');

const BASE = process.env.APP_URL ?? 'http://localhost:8080';
const OUT = path.join(here, 'shots');

const DEVICES = {
    desktop: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 },
    mobile: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true },
};
const THEMES = ['light', 'dark'];

// Studio zapisuje model przy wejściu na stronę, więc każdy zapis poza logowaniem jest blokowany.
const readOnly = (context) => context.route('**/*', (route) => (
    route.request().method() === 'POST' && !route.request().url().endsWith('/login') ? route.abort() : route.continue()
));
// Model 3D powstaje ze zdjęcia w przeglądarce: czekamy, aż zniknie napis o wczytywaniu.
const studioReady = async (page) => {
    if (!page.url().includes('/studio')) return;
    await page.waitForSelector('.workshop-stage__loading', { state: 'hidden', timeout: 30000 });
    await page.waitForTimeout(1500);
};

const browser = await chromium.launch();
const texts = {};

for (const [device, options] of Object.entries(DEVICES)) {
    for (const theme of THEMES) {
        const context = await browser.newContext({ ...options, locale: 'pl-PL', reducedMotion: 'reduce', colorScheme: theme });
        await context.addCookies([{ name: 'theme', value: theme, url: BASE }]);
        await readOnly(context);
        const page = await context.newPage();
        const dir = path.join(OUT, device, theme);
        await mkdir(dir, { recursive: true });

        const shoot = async (name, route) => {
            await page.goto(BASE + route, { waitUntil: 'networkidle' });
            await page.evaluate(async () => {
                document.querySelectorAll('img[loading="lazy"]').forEach((image) => { image.loading = 'eager'; });
                await Promise.all([...document.images].map((image) => image.decode().catch(() => null)));
                await document.fonts.ready;
            });
            await studioReady(page);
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

        await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
        await page.fill('#login-login', 'hodowca');
        await page.fill('#login-password', 'hodowca');
        await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.press('#login-password', 'Enter')]);

        await shoot('home', '/');
        await shoot('collection', '/collection');
        const specimen = await page.evaluate(() => [...document.querySelectorAll('a[href]')]
            .map((a) => a.getAttribute('href')).find((href) => /^\/collection\/\d+$/.test(href)));
        if (specimen) await shoot('specimen', specimen);
        await shoot('tree-new', '/collection/new');
        await shoot('studio', '/studio');
        await shoot('clinic', '/clinic');
        const scan = await page.evaluate(() => [...document.querySelectorAll('a[href]')]
            .map((a) => a.getAttribute('href')).find((href) => /^\/clinic\/scans\/[0-9a-f]+$/.test(href)));
        if (scan) await shoot('clinic-scan', scan);
        await shoot('schedule', '/schedule');

        await context.close();
    }
}

await mkdir(path.join(OUT, 'text'), { recursive: true });
for (const [name, text] of Object.entries(texts)) {
    await writeFile(path.join(OUT, 'text', `${name}.txt`), text, 'utf8');
}
await browser.close();
