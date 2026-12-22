// Wspólna część dokumentów PDF (historyjki użytkownika i przypadki użycia): treść historyjek, otwarcia obszarów i skład na strony A4.
// Playwright pochodzi z Marketing/_tools. Ścieżki do obrazów w HTML są względem tego katalogu.
import { createRequire } from 'node:module';
import { readFile, rm, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const repo = path.resolve(here, '../..');
const { chromium } = createRequire(path.join(repo, 'Marketing/_tools/package.json'))('playwright');

export const readDoc = async (name) => (await readFile(path.join(repo, 'docs', name), 'utf8')).replace(/\r/g, '');

const escape = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
// Jednoliterowe spójniki i przyimki nie zostają na końcu wiersza; `kod` z Markdowna bez znaczników.
export const prose = (text) => escape(text.replace(/`/g, ''))
    .replace(/(^|[\s(„])([aiouwzAIOUWZ]) /g, '$1$2\u00a0')
    .replace(/e-mail\p{L}*|(?:UC|US|FR)-\d+|krok\p{L}* \d+/gu, '<span class="nb">$&</span>');

export const plural = (n, one, few, many) => `${n} ${n === 1 ? one : [2, 3, 4].includes(n % 10) && ![12, 13, 14].includes(n % 100) ? few : many}`;

/* Obszary i historyjki z docs/user-stories.md */
export const storiesSource = await readDoc('user-stories.md');
export const areas = storiesSource.split(/^## \d+\. /m).slice(1).map((block) => {
    const [head, ...stories] = block.split(/^### /m);
    const [title, ...intro] = head.trim().split('\n');

    return {
        title,
        intro: intro.join(' ').trim(),
        stories: stories.map((text) => {
            const [, id, name] = text.match(/^(US-\d+) (.+)$/m);
            const sentence = text.match(/^Jako (\S+) chcę,? (.+), aby (.+)\.$/m);
            if (!sentence) throw new Error(`${id}: brak zdania „Jako … chcę …, aby …”`);

            return {
                id, name, role: sentence[1], goal: sentence[2], benefit: sentence[3], comma: /chcę,/.test(sentence[0]),
                criteria: [...text.matchAll(/^- (.+)$/gm)].map((match) => match[1]),
                requirements: [...text.matchAll(/FR-\d+/g)].map((match) => match[0]),
            };
        }),
    };
});

/* Obraz otwierający obszar: ton pasa i zrzut ekranu, który pokazuje właśnie tę część aplikacji. */
const shot = (file, className, alt) => `<img class="shot ${className}" src="${file}" alt="${alt}">`;
const openers = [
    ['paper', shot('../user-stories/img/login.jpg', 'shot--wide', 'Strona logowania')],
    ['sky', shot('../mockup/img/m-collection-light.jpg', 'shot--phone', 'Kolekcja po polsku, jasny motyw') + shot('../user-stories/img/m-collection-dark-en.jpg', 'shot--phone shot--second', 'Kolekcja po angielsku, ciemny motyw')],
    ['ink', shot('../mockup/img/home-light.jpg', 'shot--wide', 'Strona główna')],
    ['sky', shot('../mockup/img/collection-light.jpg', 'shot--wide', 'Kolekcja')],
    ['ink', shot('../mockup/img/studio-dark.jpg', 'shot--wide', 'Studio formowania')],
    ['paper', shot('../user-stories/img/clinic.jpg', 'shot--wide', 'Skaner zdjęcia w Klinice')],
    ['sky', shot('../mockup/img/schedule-light.jpg', 'shot--wide', 'Harmonogram')],
    ['paper', shot('../user-stories/img/profile.jpg', 'shot--wide', 'Profil hodowcy ze słojami za lata z bonsai')],
    ['ink', shot('../user-stories/img/admin.jpg', 'shot--wide', 'Panel administratora')],
];
if (openers.length !== areas.length) throw new Error('Każdy obszar potrzebuje obrazu w `openers`.');

/** Strony obszaru: otwarcie ze zrzutem i pozycje, które skład podzieli między kartki. `closer` staje pod ostatnią pozycją. */
export const areaSheets = (area, items, closer = '') => {
    const [tone, image] = openers[areas.indexOf(area)];

    return `
<section class="sheet area" data-numbered data-area>
    <header class="opener opener--${tone}">
        <div class="opener__text"><h2>${prose(area.title)}</h2><p>${prose(area.intro)}</p></div>
        ${image}
    </header>
    <div class="stories">${items}</div>
    ${closer}
</section>`;
};

/** Spis pozycji ({id, name}) według obszarów, z numerami stron wpisywanymi przy składzie. */
export const mapHtml = (groups) => `
    <div class="map">${groups.map(({ area, items }) => `
        <div class="map__area">
            <h3>${prose(area.title)}</h3>
            <ol>${items.map((item) => `<li><a href="#${item.id}"><span class="map__no">${item.id.slice(3)}</span><span>${prose(item.name)}</span><span class="map__page" data-page-of="${item.id}"></span></a></li>`).join('')}</ol>
        </div>`).join('')}
    </div>`;

export const coverHtml = ({ title, accent, lead, desk, phone }) => `
<section class="sheet cover">
    <div class="cover__text">
        <p class="cover__brand"><img src="../../public/favicon.svg" alt="" width="56" height="56"> KOMOREBI <span lang="ja">木漏れ日</span></p>
        <h1>${title}&nbsp;<br><em>${accent}</em></h1>
        <p class="cover__lead">${prose(lead)}</p>
    </div>
    <div class="cover__stage">
        <img class="shot cover__desk" src="${desk[0]}" alt="${desk[1]}">
        <img class="shot cover__phone" src="${phone[0]}" alt="${phone[1]}">
    </div>
</section>`;

/** Skład: pozycja nigdy nie dzieli się między strony, a spis dostaje prawdziwe numery stron. `output` względem docs/. */
export async function renderPdf({ title, body, output }) {
    const temporary = path.join(here, `.${path.basename(output, '.pdf')}.html`);
    await writeFile(temporary, `<!DOCTYPE html>
<html lang="pl" data-theme="light">
<head>
<meta charset="utf-8">
<title>KOMOREBI: ${title}</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;1,400&family=Zen+Kaku+Gothic+New:wght@400;500;700&family=Zen+Old+Mincho&display=block" rel="stylesheet">
<link rel="stylesheet" href="../../public/css/style.css">
<link rel="stylesheet" href="style.css">
</head>
<body>${body}</body>
</html>`);

    const browser = await chromium.launch();
    try {
        const page = await browser.newPage({ viewport: { width: 794, height: 1123 } });
        await page.goto(pathToFileURL(temporary).href, { waitUntil: 'networkidle' });
        const report = await page.evaluate(async (footer) => {
            await document.fonts.ready;
            for (const first of document.querySelectorAll('[data-area]')) {
                // Obszar, który przy niskim otwarciu mieści się na jednej stronie, oddaje resztę miejsca zrzutowi ekranu.
                const opener = first.querySelector('.opener');
                const setHeight = (height) => opener.style.setProperty('--h', `${height}px`);
                const closer = first.querySelector('.closer');
                closer?.remove();
                const lowest = 200;
                setHeight(lowest);
                const spare = first.getBoundingClientRect().bottom - 72 - first.querySelector('.stories').getBoundingClientRect().bottom;
                // Gdy obszar zajmuje więcej stron, otwarcie zostawia miejsce przynajmniej na pierwszą pozycję.
                const beside = first.getBoundingClientRect().bottom - 72 - first.querySelector('.story').getBoundingClientRect().bottom;
                setHeight(spare < 0 ? Math.min(290, lowest + Math.max(0, beside)) : Math.min(lowest + spare, opener.querySelector('.shot--phone') ? 474 : 600));
                let sheet = first;
                for (const story of [...first.querySelectorAll('.story')]) {
                    if (sheet !== first) sheet.querySelector('.stories').append(story);
                    const list = sheet.querySelector('.stories');
                    if (list.firstElementChild !== story && story.getBoundingClientRect().bottom > sheet.getBoundingClientRect().bottom - 72) {
                        const next = document.createElement('section');
                        next.className = 'sheet area area--next';
                        next.dataset.numbered = '';
                        next.innerHTML = '<div class="stories"></div>';
                        sheet.after(next);
                        next.firstChild.append(story);
                        // Kolejne pozycje z pierwszej strony idą za tą, która się nie zmieściła.
                        sheet = next;
                    }
                }
                if (closer) sheet.append(closer);
            }
            const sheets = [...document.querySelectorAll('.sheet')];
            sheets.forEach((sheet, index) => {
                if (!('numbered' in sheet.dataset)) return;
                const foot = document.createElement('p');
                foot.className = 'folio';
                foot.innerHTML = `<span>KOMOREBI, ${footer}</span><span>${index + 1}</span>`;
                sheet.append(foot);
            });
            document.querySelectorAll('[data-page-of]').forEach((cell) => {
                cell.textContent = sheets.indexOf(document.getElementById(cell.dataset.pageOf).closest('.sheet')) + 1;
            });

            const overflow = sheets.flatMap((sheet, index) => {
                const limit = sheet.getBoundingClientRect();
                return [...sheet.querySelectorAll('.story, .closer, table, .map, .anatomy, .uml, .uml__case')]
                    .filter((item) => item.getBoundingClientRect().bottom > limit.bottom - 56 || item.scrollWidth > item.clientWidth + 1)
                    .map((item) => `strona ${index + 1}: ${item.id || item.className} ${item.className === 'uml__case' ? item.textContent : ''}`);
            });

            return { pages: sheets.length, overflow, missing: [...document.images].filter((image) => !image.naturalWidth).map((image) => image.src) };
        }, title);
        if (report.overflow.length || report.missing.length) throw new Error(`Skład: ${JSON.stringify(report)}`);

        await page.pdf({ path: path.join(repo, 'docs', output), preferCSSPageSize: true, printBackground: true, tagged: true, outline: true });
        console.log(`${report.pages} stron: docs/${output}`);
    } finally {
        await browser.close();
        await rm(temporary);
    }
}
