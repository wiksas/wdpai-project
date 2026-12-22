// Zrzuty ekranów do README (docs/screenshots), planszy (docs/mockup/img) i PDF-ów (docs/user-stories/img), konta demonstracyjne.
// Użycie (z katalogu repozytorium, aplikacja musi działać): node docs/pdf/capture.mjs
// Poza listą zostają kadry docinane ręcznie (user-stories/img/model.jpg, use-cases/img/consultant.jpg) i user-stories/img/profile.jpg,
// bo konto demonstracyjne ma pusty profil (zrzut z wpisanym opisem, miejscem i rokiem).
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { BASE, launch, logIn, openPage, ready } from '../../Marketing/_shared/app.mjs';

const docs = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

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

const browser = await launch();
for (const { user, theme = 'light', lang = 'pl', options, shots } of sessions) {
    const page = await openPage(browser, { ...options, theme });
    if (user) await logIn(page, user);
    // Język dopiero po logowaniu, bo logowanie zapisuje go na koncie.
    await page.context().addCookies([{ name: 'lang', value: lang, url: BASE }]);
    for (const [file, url] of shots) {
        const response = await page.goto(BASE + url, { waitUntil: 'networkidle' });
        if (!response.ok() || new URL(page.url()).pathname !== url.split('?')[0]) throw new Error(`${url}: ${response.status()} ${page.url()}`);
        await ready(page);
        await page.screenshot({ path: path.join(docs, file), ...(file.endsWith('.jpg') ? { type: 'jpeg', quality: 88 } : {}) });
        console.log(file);
    }
    await page.context().close();
}
await browser.close();
