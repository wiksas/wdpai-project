// Zrzuty ekranów do filmu: te same strony (Kolekcja, Harmonogram) na komputerze i telefonie, w obu motywach,
// jako długie obrazy do przewijania w ramkach, plus położenia elementów (shots.json) do przewijania i masek.
// Uruchom: node Marketing/04-film-premiera/shots.mjs   Tylko odczyt: jedyny POST to formularz logowania.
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
    desktop: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1.5, maxHeight: 2100 },
    mobile: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, maxHeight: 3400 },
};
const PAGES = { collection: '/collection', schedule: '/schedule' };
/** Elementy, których położenie (px CSS względem dokumentu) trafia do shots.json. */
const RECTS = {
    topbar: '.app-topbar',
    sidebar: '.app-sidebar',
    nav: '.bottom-nav',
    toggle: '.theme-toggle__button',
    bell: '.notif__trigger',
    lead: '.dash-due__item--lead',
    due: '[data-due]',
    trees: '.dash-trees',
    list: '[data-trees]',
    season: '.schedule-season',
    week: '[data-week]',
    today: '[data-day-panel]',
    window: '.schedule-window',
};

await mkdir(OUT, { recursive: true });
// Każdy zapis poza logowaniem jest blokowany, żeby zrzuty nic nie zmieniły na koncie.
const readOnly = (context) => context.route('**/*', (route) => (
    route.request().method() === 'POST' && !route.request().url().endsWith('/login') ? route.abort() : route.continue()
));

const browser = await chromium.launch();
const meta = {};

for (const [device, { maxHeight, ...options }] of Object.entries(DEVICES)) {
    meta[device] = { width: options.viewport.width, height: options.viewport.height, scale: options.deviceScaleFactor, pages: {} };
    for (const theme of ['light', 'dark']) {
        const context = await browser.newContext({ ...options, locale: 'pl-PL', reducedMotion: 'reduce', colorScheme: theme });
        await context.addCookies([{ name: 'theme', value: theme, url: BASE }]);
        await readOnly(context);
        const page = await context.newPage();
        await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
        await page.fill('#login-login', 'hodowca');
        await page.fill('#login-password', 'hodowca');
        await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.press('#login-password', 'Enter')]);

        for (const [name, route] of Object.entries(PAGES)) {
            await page.goto(BASE + route, { waitUntil: 'networkidle' });
            // Obrazy z loading="lazy" ładują się dopiero po przewinięciu.
            await page.evaluate(async () => {
                document.querySelectorAll('img[loading="lazy"]').forEach((image) => { image.loading = 'eager'; });
                await Promise.all([...document.images].map((image) => image.decode().catch(() => null)));
                await document.fonts.ready;
            });
            const info = await page.evaluate((selectors) => {
                const rects = {};
                for (const [key, selector] of Object.entries(selectors)) {
                    const node = [...document.querySelectorAll(selector)].find((item) => item.getClientRects().length > 0);
                    if (!node) continue;
                    const box = node.getBoundingClientRect();
                    rects[key] = { x: box.x + scrollX, y: box.y + scrollY, w: box.width, h: box.height };
                }
                const rows = [...document.querySelectorAll('[data-trees] .dash-row')].map((row) => { const box = row.getBoundingClientRect(); return { x: box.x + scrollX, y: box.y + scrollY, w: box.width, h: box.height }; });
                return { pageHeight: document.documentElement.scrollHeight, rects, rows };
            }, RECTS);
            const height = Math.min(info.pageHeight, maxHeight);

            // Dolna nawigacja telefonu jest przyklejona do okna: osobny zrzut okna (pasek) i długi zrzut bez niej (treść).
            if (device === 'mobile') {
                await page.screenshot({ path: path.join(OUT, `${device}-${name}-${theme}-view.png`) });
                // Przez CSSOM, bo CSP aplikacji blokuje wstrzyknięty <style>.
                await page.evaluate(() => { document.querySelector('.bottom-nav').style.visibility = 'hidden'; });
            }
            await page.screenshot({ path: path.join(OUT, `${device}-${name}-${theme}.png`), fullPage: true, clip: { x: 0, y: 0, width: options.viewport.width, height } });
            meta[device].pages[name] = { height, pageHeight: info.pageHeight, rects: info.rects, rows: info.rows };
            console.log(device, theme, name, height);
        }
        await context.close();
    }
}

await browser.close();
await writeFile(path.join(here, 'shots.json'), JSON.stringify(meta, null, 4) + '\n', 'utf8');
