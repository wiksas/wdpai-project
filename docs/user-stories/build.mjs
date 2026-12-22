// Historyjki użytkownika w PDF: treść z docs/user-stories.md, nazwy wymagań z docs/specification.md, skład w docs/pdf.
// Użycie (z katalogu repozytorium): node docs/user-stories/build.mjs
import { areas, areaSheets, coverHtml, mapHtml, plural, prose, readDoc, renderPdf, storiesSource } from '../pdf/layout.mjs';

const stories = areas.flatMap((area) => area.stories);
const count = (n) => plural(n, 'historyjka', 'historyjki', 'historyjek');
const roles = [...storiesSource.split(/^## /m)[0].matchAll(/^- \*\*(.+?)\*\*: (.+)$/gm)].map((match) => ({
    name: match[1],
    text: match[2],
    count: stories.filter((story) => match[1].toLowerCase().startsWith(story.role.toLowerCase())).length,
}));
const requirements = [...(await readDoc('specification.md')).matchAll(/^\| (FR-\d+) \| (.+?) \|\s*$/gm)].map((match) => ({
    id: match[1],
    // „Studio: kalkulator …” i „Klinika: skan …” zostają z tym, co po dwukropku, bo sam moduł się powtarza.
    name: match[2].replace(/`/g, '').replace(/ \([^)]*\)/g, '').match(/^(?:(?:Studio|Klinika): )?[^:.;(,]+/)[0].trim(),
    stories: stories.filter((story) => story.requirements.includes(match[1])),
}));

// Zrzut pod ostatnią historyjką obszaru, gdy sama zajmuje stronę.
const closers = {
    'Studio formowania': '<figure class="closer"><figcaption>Model sosny Matsu odczytany z małego zdjęcia w rogu. Numery to gałęzie, które można wygiąć albo przyciąć.</figcaption><img src="../user-stories/img/model.jpg" alt="Model 3D sosny w Studiu z numerami gałęzi"></figure>',
};

const ticks = (story) => `<ul class="ticks">${story.criteria.map((item) => `<li>${prose(item)}</li>`).join('')}</ul>`;
const storyHtml = (story) => `
    <article class="story" id="${story.id}">
        <p class="story__no" aria-hidden="true">${story.id.slice(3)}</p>
        <div class="story__text">
            <h3><span class="sr">${story.id} </span>${prose(story.name)}</h3>
            <p class="story__say">Jako ${story.role} chcę${story.comma ? ',' : ''} <strong>${prose(story.goal)}</strong>, aby\u00a0${prose(story.benefit)}.</p>
            <p class="story__ref">${story.requirements.join(', ')}</p>
        </div>
        ${ticks(story)}
    </article>`;

const example = stories.find((story) => story.id === 'US-12');

await renderPdf({
    title: 'historyjki użytkownika',
    output: 'user-stories/komorebi-user-stories.pdf',
    body: `
${coverHtml({
        title: 'Historyjki',
        accent: 'użytkownika',
        lead: `Czego potrzebuje opiekun bonsai i po czym poznamy, że aplikacja mu to daje. ${count(stories.length)} z kryteriami akceptacji, w ${areas.length} obszarach.`,
        desk: ['../mockup/img/collection-light.jpg', 'Kolekcja KOMOREBI na komputerze'],
        phone: ['../mockup/img/m-specimen-dark.jpg', 'Karta okazu na telefonie, ciemny motyw'],
    })}

<section class="sheet" data-numbered>
    <h2>Jak czytać historyjkę</h2>
    <div class="anatomy">
        <p class="anatomy__say">Jako <u>${example.role}</u> chcę <u>${prose(example.goal)}</u>, aby <u>${prose(example.benefit)}</u>.</p>
        <dl>
            <div><dt>Rola</dt><dd>Kto prosi. Od roli zależy, co widać i co wolno.</dd></div>
            <div><dt>Cel</dt><dd>Co chce zrobić, bez opisu przycisków i ekranów.</dd></div>
            <div><dt>Korzyść</dt><dd>Po co. Gdy nie da się jej nazwać, funkcja jest zbędna.</dd></div>
        </dl>
        ${ticks(example)}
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
    ${mapHtml(areas.map((area) => ({ area, items: area.stories })))}
</section>

${areas.map((area) => areaSheets(area, area.stories.map(storyHtml).join(''), closers[area.title])).join('')}

<section class="sheet" data-numbered>
    <h2>Wymagania i historyjki</h2>
    <p class="lead">Każde wymaganie funkcjonalne ze specyfikacji i historyjki, które je realizują.</p>
    <table class="trace">
        <thead><tr><th scope="col">Wymaganie</th><th scope="col">Czego dotyczy</th><th scope="col">Historyjki</th></tr></thead>
        <tbody>${requirements.map((item) => `<tr><td>${item.id}</td><td>${prose(item.name)}</td><td>${item.stories.map((story) => `<a href="#${story.id}">${story.id}</a>`).join(', ') || 'dotyczy całej aplikacji'}</td></tr>`).join('')}</tbody>
    </table>
</section>`,
});
