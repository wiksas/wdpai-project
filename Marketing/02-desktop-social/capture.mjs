// Zrzuty do zestawu 02-desktop-social: każdy w skali, w jakiej trafia na planszę (1:1, bez powiększania).
// Uruchom z katalogu repozytorium: node Marketing/02-desktop-social/capture.mjs  (aplikacja na http://localhost:8080)
// Jedyny POST to formularz logowania; reszta to odczyt stron konta demonstracyjnego.
import { mkdir } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { BASE, launch, logIn, openPage, ready } from '../_shared/app.mjs';

const here = path.dirname(fileURLToPath(import.meta.url));
const OUT = path.join(here, 'shots');
const DESKTOP = 1280;

// view: okno przeglądarki (viewport) po przewinięciu (`scroll` w px albo `top`: element pod paskiem górnym);
// crop: jeden element strony; width: szerokość okna, gdy wycinek ma mieć układ telefonu.
const SHOTS = [
    { name: 'd-collection', route: '/collection', height: 800, scale: 1.75 },
    { name: 'd-specimen', route: 'specimen', height: 760, scroll: 84, scale: 1.75 },
    { name: 'd-schedule', route: '/schedule', height: 1000, scale: 1.6 },
    { name: 'd-clinic', route: '/clinic', height: 1000, scroll: 200, scale: 1.7 },
    { name: 'd-studio', route: '/studio', height: 760, top: '.workshop-trees', scale: 1.75 },
    { name: 'duo-desktop-light', route: '/collection', height: 800, scale: 1.6 },
    { name: 'duo-desktop-dark', route: '/collection', height: 800, scale: 1.6, theme: 'dark' },
    { name: 'duo-mobile-light', route: '/collection', mobile: true, scale: 1.6 },
    { name: 'duo-mobile-dark', route: '/collection', mobile: true, scale: 1.6, theme: 'dark' },
    { name: 'c-year', route: 'specimen', crop: '.passport-year', width: 390, scale: 2.35 },
    { name: 'c-protocol', route: '/clinic', crop: '.clinic-protocol', scale: 1.2 },
    { name: 'c-season', route: '/schedule', crop: '.schedule-season', width: 600, scale: 0.85 },
    { name: 'c-week', route: '/schedule', crop: '.schedule-week', width: 600, scale: 0.85 },
    { name: 'c-styles', route: '/studio', crop: '.studio-styles', scale: 1.5 },
    { name: 'c-diagram', route: '/studio', crop: 'svg.studio-detail__diagram', scale: 1.6 },
    { name: 'c-status', route: 'specimen', crop: '.passport-hero__body', width: 390, scale: 2.4 },
];

await mkdir(OUT, { recursive: true });
const browser = await launch();

const loginPage = await openPage(browser, {});
await logIn(loginPage);
await loginPage.goto(BASE + '/collection', { waitUntil: 'networkidle' });
// Karta okazu, który stoi pierwszy na liście „Wymaga zabiegu teraz” (Zelkova).
const specimen = await loginPage.evaluate(() => {
    const name = document.querySelector('.dash-due__item--lead .dash-due__name')?.textContent.trim().split(/\s+/)[0];
    return [...document.querySelectorAll('.dash-list a[href], .dash-due a[href]')]
        .find((a) => /^\/collection\/\d+$/.test(a.getAttribute('href')) && a.closest('li')?.textContent.includes(name))?.getAttribute('href');
});
console.log('specimen', specimen);
const storageState = await loginPage.context().storageState();
await loginPage.context().close();

// Opcjonalny argument: fragmenty nazw rozdzielone przecinkami, np. `capture.mjs specimen,c-status`.
const only = process.argv[2]?.split(',');
for (const shot of SHOTS.filter((item) => !only || only.some((part) => item.name.includes(part)))) {
    const viewport = shot.mobile ? { width: 390, height: 844 } : { width: shot.width ?? DESKTOP, height: shot.height ?? 1400 };
    const page = await openPage(browser, {
        viewport, deviceScaleFactor: shot.scale, storageState, theme: shot.theme,
        ...(shot.mobile ? { isMobile: true, hasTouch: true } : {}),
    });
    await page.goto(BASE + (shot.route === 'specimen' ? specimen : shot.route), { waitUntil: 'networkidle' });
    await ready(page);
    const file = path.join(OUT, `${shot.name}.png`);
    if (shot.crop) {
        // Element ustawiony pod przyklejonym paskiem górnym, wycinany prostokątem (bez zmian w DOM).
        const top = await page.locator(shot.crop).first().evaluate((el) => el.getBoundingClientRect().top + window.scrollY);
        await page.evaluate((y) => window.scrollTo(0, y), Math.max(0, top - 120));
        await page.waitForTimeout(150);
        const box = await page.locator(shot.crop).first().boundingBox();
        await page.screenshot({ path: file, clip: box });
        console.log(shot.name, `${Math.round(box.width * shot.scale)}x${Math.round(box.height * shot.scale)}`);
    } else {
        await page.evaluate(({ top, scroll }) => window.scrollTo(0, top ? document.querySelector(top).getBoundingClientRect().top + scrollY - 104 : scroll), { top: shot.top, scroll: shot.scroll ?? 0 });
        await page.waitForTimeout(150);
        await page.screenshot({ path: file });
        console.log(shot.name, `${Math.round(viewport.width * shot.scale)}x${Math.round(viewport.height * shot.scale)}`);
    }
    await page.context().close();
}
await browser.close();
