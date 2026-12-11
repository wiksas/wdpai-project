<?php

declare(strict_types=1);

/** Panel aplikacji po zalogowaniu: panel boczny, pasek górny, wyszukiwarka, powiadomienia, błędy JSON. */
return [
    'sidebar' => [
        'label' => 'Panel boczny',
        'status' => 'Status kolekcji',
        'health' => 'Stan kolekcji',
        'healthValue' => '{value}% zdrowia',
        'allWatered' => 'Wszystko nawodnione',
        'thirsty' => [
            'one' => '{count} wymaga podlania',
            'few' => '{count} wymagają podlania',
            'many' => '{count} wymagają podlania',
        ],
        'total' => [
            'one' => '{count} okaz',
            'few' => '{count} okazy',
            'many' => '{count} okazów',
        ],
        'nav' => 'Moduły aplikacji',
        'home' => 'Strona główna',
        'admin' => 'Administracja',
    ],
    'topbar' => [
        'back' => 'Wróć',
        'searchLabel' => 'Szukaj okazu',
        'searchPlaceholder' => 'Wyszukaj okaz w szklarni (drzewko, styl, donica)...',
        'searchResults' => 'Okazy pasujące do frazy',
    ],
    'notifications' => [
        'label' => 'Powiadomienia',
        'labelUnread' => 'Powiadomienia ({count} nowych)',
        'title' => 'Powiadomienia',
        'readAll' => 'Oznacz wszystkie jako przeczytane',
        'empty' => 'Brak powiadomień. Pojawią się tu, gdy drzewko będzie wymagało podlania, kontroli drutu albo zacznie się nowa pora sekki.',
        'markRead' => 'Oznacz jako przeczytane: {title}',
        'openSchedule' => 'Otwórz harmonogram',
        'readAllDone' => 'Oznaczono wszystkie jako przeczytane.',
        'readDone' => 'Oznaczono jako przeczytane.',
        'critical' => [
            'title' => 'Krytyczna wilgotność: {name}',
            'text' => '{moisture}%: {alert}. Wykonaj kąpiel zanurzeniową.',
        ],
        'attention' => [
            'title' => '{name} wymaga działania',
            'text' => '{alert} (wilgotność {moisture}%).',
        ],
        'wire' => [
            'title' => 'Kontrola drutu: {name}',
            'text' => '{care}. Sprawdź, czy drut nie wrasta w kambium.',
        ],
        'tasks' => [
            'title' => [
                'one' => 'Dziś: {count} zabieg do wykonania',
                'few' => 'Dziś: {count} zabiegi do wykonania',
                'many' => 'Dziś: {count} zabiegów do wykonania',
            ],
            'text' => 'Najpilniejszy: {task}.',
        ],
        'tasksDone' => [
            'title' => 'Wszystkie zadania na dziś wykonane',
            'text' => 'Na dziś nie zostało nic do zrobienia.',
        ],
        'sekki' => [
            'title' => 'Nowy sekki: {romaji} ({kanji})',
            'text' => '{name}: {blurb}',
        ],
        'when' => [
            'urgent' => 'pilne',
            'today' => 'dziś',
            'thisWeek' => 'ten tydzień',
            'soon' => 'wkrótce',
            'season' => 'sezon',
        ],
    ],
    'errors' => [
        'database' => 'Baza danych chwilowo nie odpowiada. Spróbuj ponownie za chwilę.',
        'server' => 'Wystąpił błąd serwera. Spróbuj ponownie za chwilę.',
    ],
    'js' => [
        'notifications' => [
            'label' => 'Powiadomienia',
            'labelUnread' => 'Powiadomienia ({count} nowych)',
        ],
        'search' => [
            'loading' => 'Szukam w kolekcji…',
            'empty' => 'Brak okazów pasujących do „{query}”.',
            'all' => 'Pokaż wszystkie wyniki',
            'partial' => [
                'one' => '{shown} z {count} okazu',
                'few' => '{shown} z {count} okazów',
                'many' => '{shown} z {count} okazów',
            ],
            'total' => [
                'one' => '{count} okaz',
                'few' => '{count} okazy',
                'many' => '{count} okazów',
            ],
            'found' => [
                'one' => 'Znaleziono {count} okaz. Strzałka w dół wybiera wynik.',
                'few' => 'Znaleziono {count} okazy. Strzałka w dół wybiera wynik.',
                'many' => 'Znaleziono {count} okazów. Strzałka w dół wybiera wynik.',
            ],
            'offline' => 'Brak połączenia z serwerem.',
            'tooMany' => 'Za dużo wyszukiwań w krótkim czasie. Odczekaj chwilę.',
            'badResponse' => 'Serwer nie odpowiedział poprawnie. Spróbuj za chwilę.',
            'retry' => 'Spróbuj ponownie',
            'retryHint' => '{message} Możesz spróbować ponownie.',
        ],
    ],
];
