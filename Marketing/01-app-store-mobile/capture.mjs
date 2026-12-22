// Zrzuty stanów KOMOREBI na telefonie (390 x 844 CSS px, 3x) do paneli App Store: przewinięte widoki i wycinki elementów.
// Uruchom z katalogu repozytorium: node Marketing/01-app-store-mobile/capture.mjs [fragment nazwy]
// Tylko odczyt: jedyny wysyłany formularz to logowanie.
import { createRequire } from 'node:module';
import { mkdir } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const require = createRequire(path.join(here, '../_tools/package.json'));
const { chromium } = require('playwright');

const BASE = process.env.APP_URL ?? 'http://localhost:8080';
const OUT = path.join(here, 'shots');
const only = process.argv[2] ?? '';

// `top`: selektor elementu, który ma stanąć `gap` px pod przyklejonym nagłówkiem. `clip`: selektory, których wspólny prostokąt trafia do zrzutu (wycinek do powiększenia).
// `scale`: gęstość pikseli; wycinki powiększane w panelu mają 5x, żeby nie były rozciągane ponad 1:1.
const SHOTS = [
    { name: 'home', route: '/', theme: 'light' },
    { name: 'collection-due', route: '/collection', theme: 'light', top: '#dash-due-title', gap: 20 },
    { name: 'specimen-state', route: 'specimen', theme: 'light' },
    { name: 'schedule-dark', route: '/schedule', theme: 'dark' },
    { name: 'clinic-scanner', route: '/clinic', theme: 'light', top: '.clinic-scanner', gap: 16 },
    { name: 'studio-detail', route: '/studio', theme: 'light', top: '.workshop-stage', gap: 16 },
    { name: 'clip-due', route: '/collection', theme: 'light', scale: 5, clip: ['.dash-due__item--lead .dash-due__reason', '.dash-due__item--lead .dash-due__form'] },
];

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
await mkdir(OUT, { recursive: true });

for (const theme of ['light', 'dark']) {
    for (const scale of [3, 5]) {
        const shots = SHOTS.filter((shot) => shot.theme === theme && (shot.scale ?? 3) === scale && shot.name.includes(only));
        if (shots.length === 0) continue;
        // Bez isMobile: karta okazu ma element szerszy od ekranu i emulacja telefonu pomniejsza przez to cały widok.
        const context = await browser.newContext({
            viewport: { width: 390, height: 844 }, deviceScaleFactor: scale, hasTouch: true,
            locale: 'pl-PL', reducedMotion: 'reduce', colorScheme: theme,
        });
        await context.addCookies([{ name: 'theme', value: theme, url: BASE }]);
        await readOnly(context);
        const page = await context.newPage();
        await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
        await page.fill('#login-login', 'hodowca');
        await page.fill('#login-password', 'hodowca');
        await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.press('#login-password', 'Enter')]);
        await page.goto(BASE + '/collection', { waitUntil: 'networkidle' });
        const specimen = await page.evaluate(() => [...document.querySelectorAll('a[href]')]
            .map((a) => a.getAttribute('href')).find((href) => /^\/collection\/\d+$/.test(href)));

        for (const shot of shots) {
            await page.goto(BASE + (shot.route === 'specimen' ? specimen : shot.route), { waitUntil: 'networkidle' });
            await page.evaluate(() => document.fonts.ready);
            await studioReady(page);
            // Zdjęcia mają loading="lazy": przejazd przez całą stronę wczytuje je przed zrzutem.
            await page.evaluate(async () => {
                for (let y = 0; y < document.documentElement.scrollHeight; y += 600) {
                    scrollTo({ top: y, behavior: 'instant' });
                    await new Promise((resolve) => setTimeout(resolve, 60));
                }
                scrollTo({ top: 0, behavior: 'instant' });
            });
            await page.waitForLoadState('networkidle');
            await page.evaluate(() => Promise.all([...document.images].map((image) => Promise.race([
                image.decode().catch(() => null),
                new Promise((resolve) => setTimeout(resolve, 2000)),
            ]))));
            if (shot.top) {
                await page.evaluate(({ selector, gap }) => {
                    const header = document.querySelector('.app-topbar') ?? document.querySelector('header');
                    const target = document.querySelector(selector);
                    scrollTo({ top: target.getBoundingClientRect().top + scrollY - header.getBoundingClientRect().bottom - gap, behavior: 'instant' });
                }, { selector: shot.top, gap: shot.gap ?? 16 });
                await page.waitForTimeout(150);
            }
            const file = path.join(OUT, `${shot.name}.png`);
            if (shot.clip) {
                // Wycinek robimy z pełnej strony, żeby przyklejony nagłówek i dolna nawigacja go nie zasłaniały.
                const clip = await page.evaluate((selectors) => {
                    const boxes = selectors.map((selector) => document.querySelector(selector).getBoundingClientRect());
                    const left = Math.min(...boxes.map((box) => box.left));
                    const top = Math.min(...boxes.map((box) => box.top));
                    return {
                        x: left + scrollX, y: top + scrollY,
                        width: Math.max(...boxes.map((box) => box.right)) - left,
                        height: Math.max(...boxes.map((box) => box.bottom)) - top,
                    };
                }, shot.clip);
                // Przez CSSOM, bo CSP aplikacji blokuje wstrzyknięty <style>.
                await page.evaluate(() => document.querySelectorAll('.app-topbar, .bottom-nav').forEach((bar) => { bar.style.visibility = 'hidden'; }));
                await page.screenshot({ path: file, fullPage: true, clip });
            } else {
                await page.screenshot({ path: file });
            }
            console.log(shot.name, theme, `${scale}x`, await page.evaluate(() => Math.round(scrollY)));
        }
        await context.close();
    }
}
await browser.close();
