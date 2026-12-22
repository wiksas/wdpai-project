// Liczby do filmu prosto z działającej aplikacji (konto demonstracyjne hodowca/hodowca) -> stats.json.
// Uruchom: node Marketing/04-film-premiera/stats.mjs   (aplikacja pod http://localhost:8080 albo APP_URL)
// Tylko odczyt: jedyny POST to formularz logowania.
import { createRequire } from 'node:module';
import { writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const require = createRequire(path.join(here, '../_tools/package.json'));
const { chromium } = require('playwright');

const BASE = process.env.APP_URL ?? 'http://localhost:8080';

// Każdy zapis poza logowaniem jest blokowany, żeby odczyt nic nie zmienił na koncie.
const readOnly = (context) => context.route('**/*', (route) => (
    route.request().method() === 'POST' && !route.request().url().endsWith('/login') ? route.abort() : route.continue()
));

const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, locale: 'pl-PL', reducedMotion: 'reduce', colorScheme: 'light' });
await context.addCookies([{ name: 'theme', value: 'light', url: BASE }]);
await readOnly(context);
const page = await context.newPage();

await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
await page.fill('#login-login', 'hodowca');
await page.fill('#login-password', 'hodowca');
await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.press('#login-password', 'Enter')]);

await page.goto(BASE + '/collection', { waitUntil: 'networkidle' });
const collection = await page.evaluate(() => {
    const clean = (node) => (node?.textContent ?? '').replace(/\s+/g, ' ').trim();
    /** "4 drzewka w kolekcji" -> { count: 4, label: "drzewka w kolekcji" } */
    const counted = (text) => {
        const match = text.match(/(\d+)\s*(%?)\s*(.*)/);
        return match ? { count: Number(match[1]), label: match[3].trim() } : null;
    };
    const summary = clean(document.querySelector('[data-summary]'));
    const tasksLink = clean(document.querySelector('[data-summary] a'));
    const thirstyNode = document.querySelector('[data-sidebar-thirsty]');
    const thirstyText = clean(thirstyNode).replace(/^water_drop\s*/, '');
    const statusRows = [...document.querySelectorAll('.status-card__row')];

    return {
        trees: counted(summary.split('.')[0]),
        due: [...summary.matchAll(/(\d+) (do [^,.]+)/g)].map((match) => ({ count: Number(match[1]), label: match[2] })),
        openTasks: { ...counted(tasksLink.split(':')[1] ?? ''), prefix: tasksLink.split(':')[0] },
        health: { title: clean(statusRows[0]?.firstElementChild), ...counted(clean(document.querySelector('[data-sidebar-health]'))) },
        thirsty: /^\d/.test(thirstyText) ? counted(thirstyText) : { count: 0, label: thirstyText },
        specimens: counted(clean(statusRows[1]?.lastElementChild)),
        filters: [...document.querySelectorAll('.dash-filter')].map((link) => {
            const count = Number(clean(link.querySelector('.dash-filter__count')));
            return { label: clean(link).replace(/\s*\d+$/, ''), count };
        }),
        list: [...document.querySelectorAll('[data-trees] .dash-row')].map((row) => {
            const term = row.querySelector('.dash-row__name .term');
            const kanji = clean(term.querySelector('[lang="ja"]'));
            const species = row.querySelector('.dash-row__species');
            return {
                name: clean(term).replace(kanji, '').trim(),
                kanji,
                commonName: clean(species).split(',')[0],
                species: clean(species.querySelector('i')),
                status: clean(row.querySelector('.dash-row__status')),
                alert: row.querySelector('.dash-row__status').classList.contains('is-alert'),
                moisture: Number(row.querySelector('.dash-row__meter').getAttribute('aria-valuenow')),
                moistureLabel: clean(row.querySelector('.dash-row__moisture')).replace(/\s*\d+%$/, ''),
                watered: clean(row.querySelector('.dash-row__water')),
            };
        }),
        notifications: (() => {
            const badge = document.querySelector('[data-notif-count]');
            return !badge || badge.hidden ? 0 : Number.parseInt(clean(badge), 10);
        })(),
    };
});

await page.goto(BASE + '/schedule', { waitUntil: 'networkidle' });
const schedule = await page.evaluate(() => {
    const clean = (node) => (node?.textContent ?? '').replace(/\s+/g, ' ').trim();
    const term = document.querySelector('.schedule-season__term');
    const kanji = clean(term.querySelector('[lang="ja"]'));
    const meta = clean(document.querySelector('.schedule-season__meta'));
    const [, number, total, unit, day, length] = meta.match(/(\d+) z (\d+) (\S+), dzień (\d+) z (\d+)/);
    const urgent = document.querySelector('[data-urgent]');
    const summary = clean(document.querySelector('[data-day-summary]'));
    const windowCount = clean(document.querySelector('.schedule-window__count'));

    return {
        sekki: {
            romaji: clean(term).replace(kanji, '').trim(),
            kanji,
            name: clean(document.querySelector('.schedule-season__pl')),
            number: Number(number),
            total: Number(total),
            unit: unit.replace(/[,.]$/, ''),
            day: Number(day),
            length: Number(length),
            next: meta.match(/Następna: ([^.]+)/)?.[1] ?? '',
        },
        today: {
            title: clean(document.querySelector('#schedule-today-title')),
            summary,
            date: summary.replace(/,\s*\d+\s+\S+$/, ''),
            urgent: urgent.hidden ? 0 : Number(clean(urgent).match(/\d+/)[0]),
            urgentLabel: clean(urgent).replace(/:?\s*\d+$/, ''),
            tasks: [...document.querySelectorAll('[data-tasks] [data-task]')].map((task) => ({
                title: clean(task.querySelector('.schedule-task__title')),
                when: clean(task.querySelector('.schedule-task__when span:not(.ms)')),
                urgent: task.querySelector('.schedule-task__urgent') !== null,
                done: task.classList.contains('is-done'),
            })),
        },
        week: {
            title: clean(document.querySelector('.schedule-week__title')).replace(clean(document.querySelector('.schedule-week__range')), '').trim(),
            days: [...document.querySelectorAll('.schedule-day')].map((day) => ({
                label: clean(day.querySelector('.schedule-day__label')),
                date: Number(clean(day.querySelector('.schedule-day__date'))),
                open: Number.parseInt(clean(day.querySelector('.schedule-day__count')), 10) || 0,
                today: day.classList.contains('is-today'),
            })),
        },
        window: {
            kicker: clean(document.querySelector('.schedule-window__kicker')),
            title: clean(document.querySelector('.schedule-window__title')),
            days: Number(windowCount),
            label: clean(document.querySelector('.schedule-window__days')).replace(windowCount, '').trim(),
        },
    };
});

await browser.close();

const stats = { source: BASE, scrapedAt: new Date().toISOString(), collection, schedule };
await writeFile(path.join(here, 'stats.json'), JSON.stringify(stats, null, 4) + '\n', 'utf8');
console.log(JSON.stringify(stats, null, 2));
