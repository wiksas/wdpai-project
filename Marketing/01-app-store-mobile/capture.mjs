// Zrzuty stanów KOMOREBI na telefonie (390 x 844 CSS px, 3x) do paneli App Store: przewinięte widoki i wycinki elementów.
// Uruchom z katalogu repozytorium: node Marketing/01-app-store-mobile/capture.mjs [fragment nazwy]
// Tylko odczyt: jedyny wysyłany formularz to logowanie.
import { mkdir } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { BASE, findLink, launch, logIn, openPage, ready } from '../_shared/app.mjs';

const here = path.dirname(fileURLToPath(import.meta.url));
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

const browser = await launch();
await mkdir(OUT, { recursive: true });

for (const theme of ['light', 'dark']) {
    for (const scale of [3, 5]) {
        const shots = SHOTS.filter((shot) => shot.theme === theme && (shot.scale ?? 3) === scale && shot.name.includes(only));
        if (shots.length === 0) continue;
        // Bez isMobile: karta okazu ma element szerszy od ekranu i emulacja telefonu pomniejsza przez to cały widok.
        const page = await openPage(browser, { viewport: { width: 390, height: 844 }, deviceScaleFactor: scale, hasTouch: true, theme });
        await logIn(page);
        await page.goto(BASE + '/collection', { waitUntil: 'networkidle' });
        const specimen = await findLink(page, /^\/collection\/\d+$/);

        for (const shot of shots) {
            await page.goto(BASE + (shot.route === 'specimen' ? specimen : shot.route), { waitUntil: 'networkidle' });
            await ready(page);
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
        await page.context().close();
    }
}
await browser.close();
