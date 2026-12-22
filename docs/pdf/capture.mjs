// Zrzuty ekranów do README (docs/screenshots), planszy (docs/mockup/img) i PDF-ów (docs/user-stories/img), konta demonstracyjne.
// Użycie (z katalogu repozytorium, aplikacja musi działać): node docs/pdf/capture.mjs
// Poza listą zostają kadry docinane ręcznie (user-stories/img/model.jpg, use-cases/img/consultant.jpg) i user-stories/img/profile.jpg,
// bo konto demonstracyjne ma pusty profil (zrzut z wpisanym opisem, miejscem i rokiem).
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const docs = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const { chromium } = createRequire(path.join(docs, '../Marketing/_tools/package.json'))('playwright');
const BASE = process.env.APP_URL ?? 'http://localhost:8080';

const desktop = (scale = 1) => ({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: scale });
const mobile = (scale = 2) => ({ viewport: { width: 390, height: 844 }, deviceScaleFactor: scale, isMobile: true, hasTouch: true });
const readmePages = { home: '/', collection: '/collection', 'tree-card': '/collection/1', schedule: '/schedule' };
const readme = (device, options) => [
    { user: 'hodowca', options, shots: Object.entries(readmePages).map(([name, url]) => [`screenshots/${device}-${name}.png`, url]) },
    { user: 'admin', options, shots: [[`screenshots/${device}-admin-users.png`, '/admin/users?q=komorebi']] },
];

const sessions = [
    ...readme('desktop', desktop()),
    ...readme('mobile', mobile()),
    { options: desktop(), shots: [['mockup/img/home-light.jpg', '/']] },
    { user: 'hodowca', options: desktop(), shots: [['mockup/img/collection-light.jpg', '/collection'], ['mockup/img/schedule-light.jpg', '/schedule']] },
    { user: 'hodowca', theme: 'dark', options: desktop(), shots: [['mockup/img/studio-dark.jpg', '/studio'], ['mockup/img/specimen-dark.jpg', '/collection/1']] },
    { user: 'hodowca', options: mobile(1.5), shots: [['mockup/img/m-collection-light.jpg', '/collection'], ['mockup/img/m-schedule-light.jpg', '/schedule']] },
    { user: 'hodowca', theme: 'dark', options: mobile(1.5), shots: [['mockup/img/m-home-dark.jpg', '/'], ['mockup/img/m-specimen-dark.jpg', '/collection/1'], ['mockup/img/m-clinic-dark.jpg', '/clinic']] },
    { options: desktop(1.5), shots: [['user-stories/img/login.jpg', '/login']] },
    { user: 'hodowca', options: desktop(1.5), shots: [['user-stories/img/clinic.jpg', '/clinic']] },
    { user: 'admin', options: desktop(1.5), shots: [['user-stories/img/admin.jpg', '/admin/users?q=komorebi']] },
    { user: 'hodowca', theme: 'dark', lang: 'en', options: mobile(), shots: [['user-stories/img/m-collection-dark-en.jpg', '/collection']] },
];

const browser = await chromium.launch();
for (const { user, theme = 'light', lang = 'pl', options, shots } of sessions) {
    const context = await browser.newContext({ ...options, reducedMotion: 'reduce', colorScheme: theme });
    await context.addCookies([{ name: 'theme', value: theme, url: BASE }]);
    // Tylko odczyt: jedyny zapis to formularz logowania.
    await context.route('**/*', (route) => (route.request().method() === 'POST' && !route.request().url().endsWith('/login') ? route.abort() : route.continue()));
    const page = await context.newPage();
    if (user) {
        await page.goto(`${BASE}/login`);
        await page.fill('#login-login', user);
        await page.fill('#login-password', user);
        await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.press('#login-password', 'Enter')]);
    }
    // Język dopiero po logowaniu, bo logowanie zapisuje go na koncie.
    await context.addCookies([{ name: 'lang', value: lang, url: BASE }]);
    for (const [file, url] of shots) {
        const response = await page.goto(BASE + url, { waitUntil: 'networkidle' });
        if (!response.ok() || new URL(page.url()).pathname !== url.split('?')[0]) throw new Error(`${url}: ${response.status()} ${page.url()}`);
        await page.evaluate(async () => {
            await document.fonts.ready;
            await Promise.all([...document.images].filter((image) => image.getBoundingClientRect().top < innerHeight)
                .map((image) => { image.loading = 'eager'; return image.decode().catch(() => null); }));
        });
        if (url === '/studio') await page.waitForSelector('.workshop-stage__loading', { state: 'hidden', timeout: 30000 });
        await page.waitForTimeout(url === '/studio' ? 1500 : 300);
        await page.screenshot({ path: path.join(docs, file), ...(file.endsWith('.jpg') ? { type: 'jpeg', quality: 88 } : {}) });
        console.log(file);
    }
    await context.close();
}
await browser.close();
