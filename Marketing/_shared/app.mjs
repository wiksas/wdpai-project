// Wspólne dla skryptów robiących zrzuty działającej aplikacji (Marketing/*, docs/pdf/capture.mjs). Playwright pochodzi z Marketing/_tools.
import { createRequire } from 'node:module';

const { chromium } = createRequire(new URL('../_tools/package.json', import.meta.url))('playwright');

export const BASE = process.env.APP_URL ?? 'http://localhost:8080';
export const launch = () => chromium.launch();

/** Nowa karta w podanym motywie. Studio zapisuje model przy wejściu na stronę, więc każdy zapis poza logowaniem jest blokowany. */
export async function openPage(browser, { theme = 'light', ...options }) {
    const context = await browser.newContext({ locale: 'pl-PL', reducedMotion: 'reduce', colorScheme: theme, ...options });
    await context.addCookies([{ name: 'theme', value: theme, url: BASE }]);
    await context.route('**/*', (route) => (
        route.request().method() === 'POST' && !route.request().url().endsWith('/login') ? route.abort() : route.continue()
    ));
    return context.newPage();
}

/** Konta demonstracyjne mają hasło takie jak login. */
export async function logIn(page, user = 'hodowca') {
    await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
    await page.fill('#login-login', user);
    await page.fill('#login-password', user);
    await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.press('#login-password', 'Enter')]);
}

/** Pierwszy odnośnik strony pasujący do wzorca (np. karta okazu). */
export const findLink = (page, pattern) => page.evaluate((source) => [...document.querySelectorAll('a[href]')]
    .map((a) => a.getAttribute('href')).find((href) => new RegExp(source).test(href)), pattern.source);

/** Czeka na fonty, obrazy (także z loading="lazy") i model 3D w Studiu, który powstaje ze zdjęcia w przeglądarce. */
export async function ready(page) {
    await page.evaluate(async () => {
        document.querySelectorAll('img[loading="lazy"]').forEach((image) => { image.loading = 'eager'; });
        await Promise.all([...document.images].map((image) => image.decode().catch(() => null)));
        await document.fonts.ready;
    });
    if (!page.url().includes('/studio')) return;
    await page.waitForSelector('.workshop-stage__loading', { state: 'hidden', timeout: 30000 });
    await page.waitForTimeout(1500);
}
