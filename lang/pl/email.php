<?php

declare(strict_types=1);

// E-maile (App\Service\EmailTemplate): potwierdzenie adresu i przypomnienie o podlaniu.
return [
    'signature' => 'KOMOREBI, dziennik opiekuna bonsai',
    'verification' => [
        'subject' => 'Potwierdź adres e-mail w KOMOREBI',
        'title' => 'Potwierdź adres e-mail',
        'preheader' => 'Jedno kliknięcie i możesz się zalogować. Link działa 24 godziny.',
        'intro' => 'Cześć {name}, dziękujemy za założenie konta. Twój login to {login}. Potwierdź adres, aby się zalogować.',
        'button' => 'Potwierdź adres e-mail',
        'expiry' => 'Link działa 24 godziny i można go użyć raz.',
        'fallback' => 'Jeśli przycisk nie działa, skopiuj adres:',
        'ignore' => 'Jeśli to nie Ty zakładałeś konto, zignoruj tę wiadomość.',
    ],
    'watering' => [
        'subject' => 'Drzewka czekają na podlanie | KOMOREBI',
        'title' => [
            'one' => '{count} drzewko czeka dziś na wodę',
            'few' => '{count} drzewka czekają dziś na wodę',
            'many' => '{count} drzewek czeka dziś na wodę',
        ],
        'intro' => 'Cześć {name}, przed podlaniem sprawdź podłoże palcem. Potem zapisz podlanie, żeby stan drzewka i harmonogram były aktualne.',
        'moisture' => 'wilgotność podłoża',
        'button' => 'Zapisz podlanie',
        'footer' => 'Przypomnienie przychodzi rano, tylko gdy któreś drzewko z Twojej kolekcji czeka na wodę.',
    ],
];
