<?php

declare(strict_types=1);

// Harmonogram: widok, kontroler, zadania z reguł (ScheduleService) i teksty schedule.js.
return [
    'page_title' => 'Harmonogram | KOMOREBI',
    'title' => 'Harmonogram',
    'types' => [
        'water' => 'Nawadnianie',
        'shape' => 'Cięcie i formowanie',
        'care' => 'Pielęgnacja',
    ],
    'season' => [
        'meta' => 'Pora {number} z 24 sekki, dzień {day} z {length}. Następna: {next}.',
        'arc' => 'Droga słońca przez rok nad drzewkiem bonsai. Teraz: {name}, pora {number} z 24.',
    ],
    'week' => [
        'title' => 'Tydzień {number}',
        'prev' => 'Poprzedni tydzień',
        'next' => 'Następny tydzień',
        'today' => 'Dziś',
        'hint' => 'Liczba to zabiegi do zrobienia.',
    ],
    'day' => [
        'today' => 'Dziś',
        'tomorrow' => 'Jutro',
        'tasks_today' => 'Zadania na dziś',
        'tasks_on' => 'Zadania: {day}',
        'urgent_count' => 'Pilne: {count}',
        'progress_label' => 'Wykonane zabiegi tego dnia',
        'empty' => 'Na ten dzień reguły pielęgnacji nie wyznaczyły podlewania ani formowania i nie dodano własnych zabiegów.',
        'add_custom' => 'Dodaj własny zabieg',
    ],
    'summary' => [
        'total' => [
            'one' => '{date}, {count} zabieg',
            'few' => '{date}, {count} zabiegi',
            'many' => '{date}, {count} zabiegów',
        ],
        'done' => ', wykonano {done}',
    ],
    'task' => [
        'mark_done' => 'Oznacz jako wykonane: {title}',
        'urgent' => 'Pilne',
        'save' => 'Zapisz',
        'delete' => 'Usuń zabieg',
        'delete_label' => 'Usuń zabieg: {title}',
        'when' => '{type}, {time}',
    ],
    'add' => [
        'toggle' => 'Dodaj własny zabieg',
        'lead' => 'Zabieg nie został dodany.',
        'day' => 'Dzień: {date}',
        'title_label' => 'Nazwa zabiegu',
        'title_placeholder' => 'np. Przesadzenie wiązu',
        'type_label' => 'Rodzaj',
        'time_label' => 'Godzina (opcjonalnie)',
        'time_field' => 'Godzina',
        'time_bad' => 'Wpisz pełną godzinę albo zostaw pole puste.',
        'note_label' => 'Notatka (opcjonalnie)',
        'note_field' => 'Notatka',
        'note_placeholder' => 'Co przygotować, na co uważać',
        'submit' => 'Dodaj do harmonogramu',
    ],
    'window' => [
        'open' => 'Trwa okno sezonowe',
        'soon' => 'Najbliższe okno sezonowe',
        'days_left' => ['one' => 'dzień do końca', 'few' => 'dni do końca', 'many' => 'dni do końca'],
        'days_to_open' => ['one' => 'dzień do otwarcia', 'few' => 'dni do otwarcia', 'many' => 'dni do otwarcia'],
        'species' => 'Dotyczy: {species}',
        'link' => 'Kalendarz zabiegów w Studio',
        'ends' => 'Okno trwa do {date}. {text}',
        'opens' => 'Okno otwiera się {date}. {text}',
    ],
    'upcoming' => [
        'title' => 'Najbliższe zabiegi',
        'scope' => 'Kolejne 14 dni, bez podlewania',
        'empty' => 'W najbliższych dwóch tygodniach nie ma formowania, nawożenia ani własnych zabiegów.',
        'plan' => 'Zaplanuj własny zabieg',
    ],
    'tip' => [
        'eyebrow' => 'Zasada miesiąca',
        'title' => 'Czego unikać w {month}?',
    ],
    'messages' => [
        'invalid_task' => 'Nieprawidłowe zadanie.',
        'task_not_found' => 'Nie znaleziono zadania.',
        'task_done' => 'Zadanie wykonane.',
        'task_restored' => 'Przywrócono zadanie.',
        'title_length' => 'Podaj nazwę zabiegu (3–80 znaków).',
        'note_type' => 'Sprawdź opis (maks. 240 znaków) i rodzaj zabiegu.',
        'limit' => 'Osiągnięto limit własnych zabiegów. Usuń nieaktualne.',
        'added' => 'Dodano zabieg: {title}.',
        'deleted' => 'Usunięto zabieg.',
        'not_found' => 'Nie znaleziono zabiegu.',
    ],

    // Zadania generowane regułami (ScheduleService::generate()).
    'time' => [
        'all_day' => 'Cały dzień',
        'before_noon' => 'Przed 11:30',
        'afternoon' => 'Popołudnie',
        'evening' => 'Wieczorem',
        'morning' => 'Rano',
        'early_morning' => 'Wczesny ranek',
        'forenoon' => 'Przedpołudnie',
    ],
    'rules' => [
        'custom_meta' => 'Własny zabieg',
        'water' => [
            'title' => 'Podlanie: {name} ({common})',
            'critical' => 'Podłoże przeschnięte w rdzeniu: kąpiel zanurzeniowa przez około 12 minut.',
            'attention' => 'Niska wilgotność: kąpiel podsiąkowa w odstanej deszczówce przez 15 minut.',
            'default' => 'Sprawdź wilgotność patyczkiem i podlej, gdy górny centymetr podłoża przeschnie.',
            'note' => 'Wilgotność {value}%',
        ],
        'wire' => [
            'title' => 'Kontrola wcinania drutu: {name}',
            'text' => 'Gałąź boczna poddana silnym naprężeniom; sprawdź przyrost kalusa i w razie potrzeby zdejmij drut.',
            'meta' => 'Kontrola drutu',
        ],
        'candles' => [
            'title' => 'Uszczykiwanie świeczek: {name}',
            'text' => 'Wyrównanie wigoru: najpierw silne świeczki u góry, po 5 dniach dolne partie.',
            'note' => 'Palcami, nie nożyczkami',
        ],
        'defoliation' => [
            'title' => 'Defoliacja selektywna: {name}',
            'text' => 'Redukcja wielkości liści w zewnętrznej partii korony; wykonuj poza pełnym słońcem.',
            'meta' => 'Redukcja liści',
            'note' => 'Nożyczki Satsuki',
        ],
        'mist' => [
            'title' => 'Zraszanie korony: {name}',
            'text' => 'Delikatne zraszanie igieł miękką wodą poprawia turgor i zmywa kurz.',
            'meta' => 'Zraszanie',
            'note' => 'Bez zwilżania pnia',
        ],
        'feed' => [
            'title' => 'Nawożenie organiczne',
            'text' => 'Rozmieść koszyczki z granulatem wokół krawędzi donic u wszystkich dojrzałych okazów.',
            'meta' => 'Wszystkie dojrzałe okazy liściaste i iglaste',
        ],
    ],

    // 24 sekki w kolejności ScheduleService::SEKKI: polska nazwa pory.
    'sekki' => [
        'Początek wiosny', 'Deszczowa woda', 'Przebudzenie owadów', 'Równonoc wiosenna', 'Czysta jasność', 'Deszcz zbóż',
        'Początek lata', 'Małe pełnienie', 'Kłosy zbóż', 'Przesilenie letnie', 'Małe upały', 'Wielkie upały',
        'Początek jesieni', 'Kres upałów', 'Biała rosa', 'Równonoc jesienna', 'Zimna rosa', 'Opadanie szronu',
        'Początek zimy', 'Mały śnieg', 'Wielki śnieg', 'Przesilenie zimowe', 'Mały chłód', 'Wielki chłód',
    ],
    'season_blurbs' => [
        'spring' => 'Soki ruszają, a pąki pękają: czas przesadzania, drutowania i pierwszych nawozów.',
        'summer' => 'Pierwsze żary i żywy wzrost pędów: pilnuj podlewania, osłony przed południowym słońcem i pinczowania.',
        'autumn' => 'Drzewa gromadzą zapasy: ogranicz azot, przygotuj stanowisko do zimowania i kontroluj druty.',
        'winter' => 'Okres spoczynku: rzadkie podlewanie, ochrona korzeni przed mrozem i planowanie cięcia strukturalnego.',
    ],
    // Okna zabiegowe w kolejności ScheduleService::WINDOWS.
    'windows' => [
        ['title' => 'Przesadzanie klonów i wiązów', 'species' => 'Acer palmatum, Ulmus parvifolia', 'text' => 'Przesadzaj, zanim pąki zaczną się rozwijać.'],
        ['title' => 'Drutowanie młodych pędów', 'species' => 'Juniperus chinensis (jałowiec Shimpaku)', 'text' => 'Zakładaj drut, zanim pędy zdrewnieją.'],
        ['title' => 'Mekiri: wycinanie świec sosny', 'species' => 'Pinus thunbergii (sosna czarna)', 'text' => 'Skracanie tegorocznych świec wyrównuje wigor korony.'],
        ['title' => 'Letnie pinczowanie i osłona od słońca', 'species' => 'Acer palmatum, Zelkova serrata', 'text' => 'Czas intensywnego wzrostu: skracaj pędy i osłaniaj liście przed południowym słońcem.'],
        ['title' => 'Drutowanie jesienne iglastych', 'species' => 'Pinus thunbergii, Juniperus chinensis', 'text' => 'Drutuj iglaste przed spoczynkiem zimowym.'],
        ['title' => 'Przygotowanie do zimowania', 'species' => 'cała kolekcja', 'text' => 'Zabezpiecz donice i stanowisko przed pierwszymi przymrozkami.'],
        ['title' => 'Cięcie strukturalne w spoczynku', 'species' => 'drzewa liściaste', 'text' => 'Tnij gałęzie strukturalne, dopóki drzewa są w spoczynku.'],
    ],
    // Zasada miesiąca, klucz to numer miesiąca.
    'tips' => [
        1 => 'Nie podlewaj zamarzniętej bryły: poczekaj, aż podłoże odmarznie, i chroń korzenie w donicach przed przemarznięciem.',
        2 => 'Nie przesadzaj przed ruszeniem pąków; cięcie strukturalne wykonuj tylko w suche, bezmroźne dni.',
        3 => 'Nie nawoź drzew przed rozwinięciem pierwszych liści: zimne korzenie nie pobiorą składników.',
        4 => 'Nie wystawiaj świeżo przesadzonych drzew na pełne słońce i wiatr; chroń młode liście klonów.',
        5 => 'Nie przycinaj pędów klonów w pełnym słońcu: grozi to wyciekiem soków i zaschnięciem kambium. Tnij wczesnym rankiem lub po zmierzchu.',
        6 => 'Nie podlewaj w upalne południe zimną wodą. Rób to rano lub wieczorem, najlepiej odstaną deszczówką.',
        7 => 'Nie dopuszczaj do przesuszenia bryły w upały; na parapecie południowym sprawdzaj wilgotność dwa razy dziennie.',
        8 => 'Nie stosuj nawozów z dużą ilością azotu: pędy nie zdążą zdrewnieć przed jesienią.',
        9 => 'Nie wykonuj mocnych cięć na drzewach iglastych; ogranicz nawożenie i kontroluj wrastanie drutu.',
        10 => 'Nie zwlekaj z przygotowaniem stanowiska zimowego: drzewa liściaste potrzebują chłodu, ale nie mrozu poniżej -8°C.',
        11 => 'Nie trzymaj drzew liściastych w ciepłym mieszkaniu: spoczynek zimowy jest niezbędny do wiosennego wzrostu.',
        12 => 'Nie nawoź w okresie spoczynku i nie podlewaj „na kalendarz”. Sprawdzaj wilgotność przed każdym podlaniem.',
    ],

    'js' => [
        'day' => [
            'label' => '{name}, {day}{today}: {tasks}',
            'today' => ' (dziś)',
            'none' => 'brak zabiegów',
            'tasks' => [
                'one' => '{count} zabieg, do zrobienia {open}',
                'few' => '{count} zabiegi, do zrobienia {open}',
                'many' => '{count} zabiegów, do zrobienia {open}',
            ],
        ],
        'urgent' => 'Pilne: {count}',
        'progress' => '{done} z {total}',
        'save_failed' => 'Nie udało się zapisać zadania.',
        'all_done' => 'Wszystkie zadania na ten dzień wykonane.',
        'delete_failed' => 'Nie udało się usunąć zabiegu.',
        'add_failed' => 'Nie udało się dodać zabiegu.',
    ],
];
