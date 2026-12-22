// Przypadki użycia w PDF: treść i krótkie nazwy na diagram z docs/use-cases.md, obszary z docs/user-stories.md, skład w docs/pdf.
// Użycie (z katalogu repozytorium): node docs/use-cases/build.mjs
import { areas, areaSheets, coverHtml, mapHtml, plural, prose, readDoc, renderPdf } from '../pdf/layout.mjs';

const source = await readDoc('use-cases.md');
const shortNames = Object.fromEntries([...source.matchAll(/^\s+UC\d+\[(UC-\d+) (.+)\]$/gm)].map((match) => [match[1], match[2]]));
const section = (text, title) => text.match(new RegExp(`^${title}:\\n((?:.+\\n?)+)`, 'm'))?.[1].trim().split('\n') ?? [];
const cases = source.split(/^## (?=UC-)/m).slice(1).map((text) => {
    const [, id, name] = text.match(/^(UC-\d+) (.+)/);
    const field = (label) => text.match(new RegExp(`^\\| ${label} \\| (.+?) \\|$`, 'm'))?.[1] ?? '';
    const branches = (title) => section(text, title).map((line) => {
        const [, step, body] = line.match(/^- (?:(\d+[a-z](?: \/ \d+[a-z])*)\. )?(.+)$/);

        return { step: step?.replace(' / ', '/') ?? '', body };
    });

    return {
        id, name, short: shortNames[id], actor: field('Aktor'), stories: field('Historyjki').match(/US-\d+/g) ?? [],
        before: field('Warunki początkowe').replace(/^Brak\.$/, ''), after: field('Warunki końcowe'),
        steps: section(text, 'Przebieg główny').map((line) => line.replace(/^\d+\. /, '')),
        branches: branches('Scenariusze alternatywne'),
        errors: branches('Wyjątki'),
    };
});

const allStories = areas.flatMap((area) => area.stories);
const known = new Set(allStories.map((story) => story.id));
for (const item of cases) {
    if (!item.short || !item.steps.length || !item.stories.length || item.stories.some((id) => !known.has(id))) throw new Error(`${item.id}: brak nazwy na diagramie, kroków albo historyjki`);
}
const uncovered = allStories.filter((story) => !cases.some((item) => item.stories.includes(story.id)));
if (uncovered.length) throw new Error(`Historyjki bez przypadku użycia: ${uncovered.map((story) => story.id).join(', ')}`);

const count = (n) => plural(n, 'przypadek użycia', 'przypadki użycia', 'przypadków użycia');
const groups = areas.map((area) => ({ area, items: cases.filter((item) => area.stories.some((story) => story.id === item.stories[0])) }));

const branchList = (items) => `<dl class="branches">${items.map((item) => `<div><dt>${item.step}</dt><dd>${prose(item.body)}</dd></div>`).join('')}</dl>`;
const flowHtml = (item) => `
        <div class="flow">
            <h4>Przebieg główny</h4>
            <ol>${item.steps.map((step) => `<li><span>${prose(step)}</span></li>`).join('')}</ol>
            ${item.branches.length ? `<h4>Gdy coś pójdzie inaczej</h4>${branchList(item.branches)}` : ''}
            ${item.errors.length ? `<h4>Wyjątki</h4>${branchList(item.errors)}` : ''}
        </div>`;
const caseHtml = (item) => `
    <article class="story story--case" id="${item.id}">
        <p class="story__no" aria-hidden="true">${item.id.slice(3)}</p>
        <div class="story__text">
            <h3><span class="sr">${item.id} </span>${prose(item.name)}</h3>
            <dl class="facts">
                <div><dt>Aktor</dt><dd>${prose(item.actor)}</dd></div>
                ${item.before ? `<div><dt>Zanim zacznie</dt><dd>${prose(item.before)}</dd></div>` : ''}
                ${item.after ? `<div><dt>Po zakończeniu</dt><dd>${prose(item.after)}</dd></div>` : ''}
                <div><dt>Historyjki</dt><dd>${item.stories.join(', ')}</dd></div>
            </dl>
        </div>
        ${flowHtml(item)}
    </article>`;

/* Diagram UML: po lewej gość, administrator i czujnik, po prawej hodowca. Połączenia hodowcy wynikają z pola „Aktor”,
   a kolejność w kolumnach trzyma obok siebie przypadki połączone strzałką albo tym samym systemem. */
const PITCH = 50;
const left = ['UC-01', 'UC-03', 'UC-02', 'UC-04', 'UC-06', 'UC-16', 'UC-17', 'UC-23', 'UC-24', 'UC-22'];
const right = ['UC-05', 'UC-25', 'UC-26', 'UC-27', 'UC-07', 'UC-18', 'UC-19', 'UC-20', 'UC-08', 'UC-09', 'UC-10', 'UC-21', 'UC-15', 'UC-11', 'UC-14', 'UC-13', 'UC-12'];
if (left.length + right.length !== cases.length) throw new Error('Dopisz nowy przypadek do kolumny diagramu.');
const leftGap = ((right.length - 1) * PITCH) / (left.length - 1);
const at = (id) => (left.includes(id) ? { x: 242, y: 40 + left.indexOf(id) * leftGap } : { x: 454, y: 40 + right.indexOf(id) * PITCH });
const middle = (ids) => ids.reduce((sum, id) => sum + at(id).y, 0) / ids.length;
const withActor = (name) => cases.filter((item) => item.actor.toLowerCase().includes(name)).map((item) => item.id);
const actors = [
    { name: 'Gość', side: 'left', cases: withActor('gość'), y: middle(['UC-04', 'UC-06']) },
    { name: 'Administrator', side: 'left', cases: withActor('administrator') },
    { name: 'Czujnik', side: 'left', cases: withActor('czujnik'), system: true },
    { name: 'Hodowca', side: 'right', cases: withActor('hodowca'), y: middle(['UC-09', 'UC-10']) },
    { name: 'Serwer poczty', side: 'left', cases: ['UC-01', 'UC-03'], system: true, y: at('UC-01').y },
    { name: 'Model Ollama', side: 'right', cases: ['UC-12', 'UC-13'], system: true },
].map((actor) => ({ ...actor, x: actor.side === 'left' ? 44 : 646, y: actor.y ?? middle(actor.cases) }));
// Przypadki wspólne z gościem leżą w lewej kolumnie: linia hodowcy przechodzi do nich między elipsami prawej.
const gaps = { 'UC-06': 7.5, 'UC-16': 8.5, 'UC-17': 9.5 };
const lines = actors.flatMap((actor) => actor.cases.map((id) => {
    const target = at(id);
    const direction = actor.side === 'left' ? 1 : -1;
    if (actor.side === 'right' && left.includes(id)) {
        const y = 40 + gaps[id] * PITCH;

        return `<path d="M${actor.x - 26} ${actor.y}L542 ${y}H366L${target.x + 88} ${target.y}"/>`;
    }

    return `<path class="${actor.system ? 'is-system' : ''}" d="M${actor.x + direction * 26} ${actor.y}L${target.x - direction * 88} ${target.y}"/>`;
}));
const figure = '<svg viewBox="0 0 24 40" width="24" height="40" aria-hidden="true"><path d="M12 13V26M3 18H21M12 26L4 38M12 26L20 38"/><circle cx="12" cy="7" r="5.5"/></svg>';
const height = 40 + (right.length - 1) * PITCH + 40;
const umlHtml = `
    <div class="uml" style="height:${height}px">
        <div class="uml__system"></div>
        <svg class="uml__lines" viewBox="0 0 690 ${height}" aria-hidden="true">
            <defs><marker id="arrow" viewBox="0 0 8 8" refX="7" refY="4" markerWidth="8" markerHeight="8" orient="auto"><path d="M1 1L7 4L1 7"/></marker></defs>
            ${lines.join('')}
            <path class="is-extend" marker-end="url(#arrow)" d="M454 ${at('UC-11').y + 20}V${at('UC-14').y - 20}"/>
            <path class="is-extend" marker-end="url(#arrow)" d="M454 ${at('UC-13').y - 20}V${at('UC-14').y + 20}"/>
        </svg>
        ${cases.map((item) => `<a class="uml__case" href="#${item.id}" style="left:${at(item.id).x}px;top:${at(item.id).y}px"><span>${prose(item.short)}</span></a>`).join('')}
        ${actors.map((actor) => `<p class="uml__actor${actor.system ? ' uml__actor--system' : ''}" style="left:${actor.x}px;top:${actor.y}px">${actor.system ? '' : figure}<span>${actor.name}</span></p>`).join('')}
    </div>`;

// Zrzut pod ostatnim przypadkiem obszaru, gdy sam zajmuje stronę.
const closers = {
    'Klinika': '<figure class="closer closer--wide"><figcaption>Konsultant w Klinice: pytania o drzewka z kolekcji po lewej, rozmowa i częste pytania po prawej.</figcaption><img src="../use-cases/img/consultant.jpg" alt="Panel konsultanta w Klinice"></figure>',
};

const example = cases.find((item) => item.id === 'UC-08');
const roles = [
    ['Gość', 'Osoba niezalogowana, także ta, która właśnie zakłada konto.', withActor('gość').length],
    ['Hodowca', 'Zalogowana osoba z potwierdzonym adresem e-mail, widzi własne dane i profile, które inni zgodzili się pokazać.', withActor('hodowca').length],
    ['Administrator', 'Zarządza kontami, a poza tym może wszystko to, co hodowca.', withActor('administrator').length],
    ['Czujnik', 'Urządzenie w donicy, które samo wysyła odczyty wilgotności podłoża.', withActor('czujnik').length],
];

await renderPdf({
    title: 'przypadki użycia',
    output: 'use-cases/komorebi-use-cases.pdf',
    body: `
${coverHtml({
        title: 'Przypadki',
        accent: 'użycia',
        lead: `Krok po kroku: co robi człowiek, co odpowiada aplikacja i co się dzieje, gdy coś pójdzie inaczej. ${count(cases.length)} dla ${allStories.length} historyjek użytkownika.`,
        desk: ['../mockup/img/schedule-light.jpg', 'Harmonogram KOMOREBI na komputerze'],
        phone: ['../mockup/img/m-clinic-dark.jpg', 'Klinika na telefonie, ciemny motyw'],
    })}

<section class="sheet" data-numbered>
    <h2>Jak czytać przypadek użycia</h2>
    <div class="anatomy anatomy--case">
        <p class="anatomy__say">${prose(example.name)}</p>
        ${flowHtml(example)}
        <p class="anatomy__note">Przebieg główny to droga, na której wszystko się udaje. Niżej są odstępstwa: numer mówi, przy którym kroku się zaczynają, a litera odróżnia kilka odstępstw od tego samego kroku. Liczba w nawiasie, np. 422, to kod odpowiedzi serwera.</p>
    </div>
    <h2 class="roles__title">Aktorzy</h2>
    <table class="roles">
        <tbody>${roles.map(([name, text, n]) => `<tr><th scope="row">${name}</th><td>${prose(text)}</td><td class="roles__count">${count(n)}</td></tr>`).join('')}</tbody>
    </table>
    <p class="lead">Trzy przypadki są wspólne dla gościa i hodowcy, więc liczą się u obu.</p>
</section>

<section class="sheet" data-numbered>
    <h2>Diagram przypadków użycia</h2>
    ${umlHtml}
    <p class="uml__note">Linia ciągła: aktor uruchamia przypadek. Linia przerywana: łączy go z urządzeniem albo innym systemem. Strzałka: przypadek może dodać zadania do harmonogramu. Administrator ma też wszystkie przypadki hodowcy.</p>
</section>

<section class="sheet" data-numbered>
    <h2>Mapa przypadków użycia</h2>
    <p class="lead">Obszary są te same co w historyjkach użytkownika. Po prawej numer strony.</p>
    ${mapHtml(groups)}
</section>

${groups.map(({ area, items }) => areaSheets(area, items.map(caseHtml).join(''), closers[area.title])).join('')}

<section class="sheet" data-numbered>
    <h2>Historyjki i przypadki użycia</h2>
    <p class="lead">Każda historyjka ma przypadek użycia, który ją realizuje.</p>
    <table class="trace trace--dense">
        <thead><tr><th scope="col">Historyjka</th><th scope="col">Nazwa</th><th scope="col">Przypadki użycia</th></tr></thead>
        <tbody>${allStories.map((story) => `<tr><td>${story.id}</td><td>${prose(story.name)}</td><td>${cases.filter((item) => item.stories.includes(story.id)).map((item) => `<a href="#${item.id}">${item.id}</a>`).join(', ')}</td></tr>`).join('')}</tbody>
    </table>
</section>`,
});
