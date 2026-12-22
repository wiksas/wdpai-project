// Historyjki użytkownika w PDF: treść z docs/user-stories.md, nazwy wymagań z docs/specification.md, wygląd z tokenów aplikacji.
// Użycie (z katalogu repozytorium, Playwright z Marketing/_tools): node docs/user-stories/build.mjs
import { createRequire } from 'node:module';
import { readFile, rm, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const repo = path.resolve(here, '../..');
const { chromium } = createRequire(path.join(repo, 'Marketing/_tools/package.json'))('playwright');

const escape = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
// Jednoliterowe spójniki i przyimki nie zostają na końcu wiersza; `kod` z Markdowna bez znaczników.
const prose = (text) => escape(text.replace(/`/g, ''))
    .replace(/(^|[\s(„])([aiouwzAIOUWZ]) /g, '$1$2\u00a0')
    .replace(/e-mail\p{L}*/gu, '<span class="nb">$&</span>');

/* Treść */
const source = (await readFile(path.join(repo, 'docs/user-stories.md'), 'utf8')).replace(/\r/g, '');
const areas = source.split(/^## \d+\. /m).slice(1).map((block) => {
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
const stories = areas.flatMap((area) => area.stories);
const roles = [...source.split(/^## /m)[0].matchAll(/^- \*\*(.+?)\*\*: (.+)$/gm)].map((match) => ({
    name: match[1],
    text: match[2],
    count: stories.filter((story) => match[1].toLowerCase().startsWith(story.role.toLowerCase())).length,
}));
const requirements = [...(await readFile(path.join(repo, 'docs/specification.md'), 'utf8')).matchAll(/^\| (FR-\d+) \| (.+?) \|\s*$/gm)].map((match) => ({
    id: match[1],
    // „Studio: kalkulator …” i „Klinika: skan …” zostają z tym, co po dwukropku, bo sam moduł się powtarza.
    name: match[2].replace(/`/g, '').replace(/ \([^)]*\)/g, '').match(/^(?:(?:Studio|Klinika): )?[^:.;(,]+/)[0].trim(),
    stories: stories.filter((story) => story.requirements.includes(match[1])),
}));

/* Obraz otwierający obszar: ton pasa i zrzut ekranu, który pokazuje właśnie tę część aplikacji. */
const shot = (file, className, alt) => `<img class="shot ${className}" src="${file}" alt="${alt}">`;
const openers = [
    ['paper', shot('img/login.jpg', 'shot--wide', 'Strona logowania')],
    ['sky', shot('../mockup/img/m-collection-light.jpg', 'shot--phone', 'Kolekcja po polsku, jasny motyw') + shot('img/m-collection-dark-en.jpg', 'shot--phone shot--second', 'Kolekcja po angielsku, ciemny motyw')],
    ['ink', shot('../mockup/img/home-light.jpg', 'shot--wide', 'Strona główna')],
    ['sky', shot('../mockup/img/collection-light.jpg', 'shot--wide', 'Kolekcja')],
    ['ink', shot('../mockup/img/studio-dark.jpg', 'shot--wide', 'Studio formowania')],
    ['paper', shot('img/clinic.jpg', 'shot--wide', 'Skaner zdjęcia w Klinice')],
    ['sky', shot('../mockup/img/schedule-light.jpg', 'shot--wide', 'Harmonogram')],
    ['ink', shot('img/admin.jpg', 'shot--wide', 'Panel administratora')],
];
// Zrzut pod ostatnią historyjką obszaru, gdy sama zajmuje stronę.
const closers = {
    'Studio formowania': '<figure class="closer"><figcaption>Model sosny Matsu odczytany z małego zdjęcia w rogu. Numery to gałęzie, które można wygiąć albo przyciąć.</figcaption><img src="img/model.jpg" alt="Model 3D sosny w Studiu z numerami gałęzi"></figure>',
};
if (openers.length !== areas.length) throw new Error('Każdy obszar potrzebuje obrazu w `openers`.');

const sentence = (story) => `Jako ${escape(story.role)} chcę${story.comma ? ',' : ''} <strong>${prose(story.goal)}</strong>, aby\u00a0${prose(story.benefit)}.`;
const storyHtml = (story) => `
    <article class="story" id="${story.id}">
        <p class="story__no" aria-hidden="true">${story.id.slice(3)}</p>
        <div class="story__text">
            <h3><span class="sr">${story.id} </span>${prose(story.name)}</h3>
            <p class="story__say">${sentence(story)}</p>
            <p class="story__ref">${story.requirements.join(', ')}</p>
        </div>
        <ul class="ticks">${story.criteria.map((item) => `<li>${prose(item)}</li>`).join('')}</ul>
    </article>`;

const example = stories.find((story) => story.id === 'US-12');
const count = (n) => (n === 1 ? '1 historyjka' : `${n} ${[2, 3, 4].includes(n % 10) && ![12, 13, 14].includes(n % 100) ? 'historyjki' : 'historyjek'}`);

const html = `<!DOCTYPE html>
<html lang="pl" data-theme="light">
<head>
<meta charset="utf-8">
<title>KOMOREBI: historyjki użytkownika</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;1,400&family=Zen+Kaku+Gothic+New:wght@400;500;700&family=Zen+Old+Mincho&display=block" rel="stylesheet">
<link rel="stylesheet" href="../../public/css/style.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<section class="sheet cover">
    <div class="cover__text">
        <p class="cover__brand"><img src="../../public/favicon.svg" alt="" width="56" height="56"> KOMOREBI <span lang="ja">木漏れ日</span></p>
        <h1>Historyjki&nbsp;<br><em>użytkownika</em></h1>
        <p class="cover__lead">Czego potrzebuje opiekun bonsai i po czym poznamy, że aplikacja mu to daje. ${count(stories.length)} z kryteriami akceptacji, w ${areas.length} obszarach.</p>
    </div>
    <div class="cover__stage">
        <img class="shot cover__desk" src="../mockup/img/collection-light.jpg" alt="Kolekcja KOMOREBI na komputerze">
        <img class="shot cover__phone" src="../mockup/img/m-specimen-dark.jpg" alt="Karta okazu na telefonie, ciemny motyw">
    </div>
</section>

<section class="sheet" data-numbered>
    <h2>Jak czytać historyjkę</h2>
    <div class="anatomy">
        <p class="anatomy__say">Jako <u>${example.role}</u> chcę <u>${prose(example.goal)}</u>, aby <u>${prose(example.benefit)}</u>.</p>
        <dl>
            <div><dt>Rola</dt><dd>Kto prosi. Od roli zależy, co widać i co wolno.</dd></div>
            <div><dt>Cel</dt><dd>Co chce zrobić, bez opisu przycisków i ekranów.</dd></div>
            <div><dt>Korzyść</dt><dd>Po co. Gdy nie da się jej nazwać, funkcja jest zbędna.</dd></div>
        </dl>
        <ul class="ticks">${example.criteria.map((item) => `<li>${prose(item)}</li>`).join('')}</ul>
        <p class="anatomy__note">Pod historyjką są kryteria akceptacji: historyjka jest gotowa, gdy można odhaczyć każde z nich. Numer FR wskazuje wymaganie w specyfikacji.</p>
    </div>
    <h2 class="roles__title">Kto korzysta z KOMOREBI</h2>
    <table class="roles">
        <tbody>${roles.map((role) => `<tr><th scope="row">${role.name}</th><td>${prose(role.text)}</td><td class="roles__count">${count(role.count)}</td></tr>`).join('')}</tbody>
    </table>
</section>

<section class="sheet" data-numbered>
    <h2>Mapa historyjek</h2>
    <p class="lead">Numer jest stały: nowe historyjki dostają kolejne, dlatego w obszarze nie zawsze idą po kolei. Po prawej numer strony.</p>
    <div class="map">${areas.map((area) => `
        <div class="map__area">
            <h3>${prose(area.title)}</h3>
            <ol>${area.stories.map((story) => `<li><a href="#${story.id}"><span class="map__no">${story.id.slice(3)}</span><span>${prose(story.name)}</span><span class="map__page" data-page-of="${story.id}"></span></a></li>`).join('')}</ol>
        </div>`).join('')}
    </div>
</section>

${areas.map((area, index) => `
<section class="sheet area" data-numbered data-area>
    <header class="opener opener--${openers[index][0]}">
        <div class="opener__text"><h2>${prose(area.title)}</h2><p>${prose(area.intro)}</p></div>
        ${openers[index][1]}
    </header>
    <div class="stories">${area.stories.map(storyHtml).join('')}</div>
    ${closers[area.title] ?? ''}
</section>`).join('')}

<section class="sheet" data-numbered>
    <h2>Wymagania i historyjki</h2>
    <p class="lead">Każde wymaganie funkcjonalne ze specyfikacji i historyjki, które je realizują.</p>
    <table class="trace">
        <thead><tr><th scope="col">Wymaganie</th><th scope="col">Czego dotyczy</th><th scope="col">Historyjki</th></tr></thead>
        <tbody>${requirements.map((item) => `<tr><td>${item.id}</td><td>${prose(item.name)}</td><td>${item.stories.map((story) => `<a href="#${story.id}">${story.id}</a>`).join(', ') || 'dotyczy całej aplikacji'}</td></tr>`).join('')}</tbody>
    </table>
</section>
</body>
</html>`;

/* Skład: historyjka nigdy nie dzieli się między strony, a spis dostaje prawdziwe numery stron. */
const temporary = path.join(here, '.build.html');
await writeFile(temporary, html);
const browser = await chromium.launch();
try {
    const page = await browser.newPage({ viewport: { width: 794, height: 1123 } });
    await page.goto(pathToFileURL(temporary).href, { waitUntil: 'networkidle' });
    const report = await page.evaluate(async () => {
        await document.fonts.ready;
        for (const first of document.querySelectorAll('[data-area]')) {
            // Obszar, który przy niskim otwarciu mieści się na jednej stronie, oddaje resztę miejsca zrzutowi ekranu.
            const opener = first.querySelector('.opener');
            const setHeight = (height) => opener.style.setProperty('--h', `${height}px`);
            const closer = first.querySelector('.closer');
            closer?.remove();
            setHeight(215);
            const spare = first.getBoundingClientRect().bottom - 72 - first.querySelector('.stories').getBoundingClientRect().bottom;
            setHeight(spare < 0 ? 290 : Math.min(215 + spare, opener.querySelector('.shot--phone') ? 474 : 600));
            let sheet = first;
            for (const story of [...first.querySelectorAll('.story')]) {
                if (sheet !== first) sheet.querySelector('.stories').append(story);
                const list = sheet.querySelector('.stories');
                if (list.children.length > 1 && story.getBoundingClientRect().bottom > sheet.getBoundingClientRect().bottom - 72) {
                    const next = document.createElement('section');
                    next.className = 'sheet area area--next';
                    next.dataset.numbered = '';
                    next.innerHTML = '<div class="stories"></div>';
                    sheet.after(next);
                    next.firstChild.append(story);
                    // Kolejne historyjki z pierwszej strony idą za tą, która się nie zmieściła.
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
            foot.innerHTML = `<span>KOMOREBI, historyjki użytkownika</span><span>${index + 1}</span>`;
            sheet.append(foot);
        });
        document.querySelectorAll('[data-page-of]').forEach((cell) => {
            cell.textContent = sheets.indexOf(document.getElementById(cell.dataset.pageOf).closest('.sheet')) + 1;
        });

        const overflow = sheets.flatMap((sheet, index) => {
            const limit = sheet.getBoundingClientRect();
            return [...sheet.querySelectorAll('.story, .closer, table, .map, .anatomy')]
                .filter((item) => item.getBoundingClientRect().bottom > limit.bottom - 56 || item.scrollWidth > item.clientWidth + 1)
                .map((item) => `strona ${index + 1}: ${item.id || item.className}`);
        });

        return { pages: sheets.length, overflow, missing: [...document.images].filter((image) => !image.naturalWidth).map((image) => image.src) };
    });
    if (report.overflow.length || report.missing.length) throw new Error(`Skład: ${JSON.stringify(report)}`);

    await page.pdf({ path: path.join(here, 'komorebi-user-stories.pdf'), preferCSSPageSize: true, printBackground: true, tagged: true, outline: true });
    console.log(`${stories.length} historyjek, ${report.pages} stron: docs/user-stories/komorebi-user-stories.pdf`);
} finally {
    await browser.close();
    await rm(temporary);
}
