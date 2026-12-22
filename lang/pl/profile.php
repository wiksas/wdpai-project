<?php

declare(strict_types=1);

// Profil hodowcy (/profile) i jego edycja (/profile/edit).
return [
    'pageTitle' => 'Twój profil | KOMOREBI',
    'private' => 'Na razie ten profil widzisz tylko Ty.',
    'photoAlt' => 'Zdjęcie profilowe: {name}',
    'editLink' => 'Edytuj profil',
    'saved' => 'Profil zapisany.',
    'years' => [
        'one' => '{count} rok z bonsai',
        'few' => '{count} lata z bonsai',
        'many' => '{count} lat z bonsai',
    ],
    'firstYear' => 'Pierwszy rok z bonsai',
    'rings' => 'Każdy słój wokół portretu to jeden rok.',
    'labels' => [
        'name' => 'Imię',
        'location' => 'Skąd',
        'since' => 'Bonsai od roku',
        'bio' => 'O mnie',
        'level' => 'Doświadczenie',
        'species' => 'Gatunki',
        'photo' => 'Zdjęcie',
    ],
    'missing' => [
        'lead' => 'Możesz jeszcze dodać: {items}.',
        'photo' => 'zdjęcie',
        'location' => 'skąd jesteś',
        'since' => 'od kiedy prowadzisz bonsai',
        'bio' => 'kilka zdań o sobie',
    ],
    'trees' => [
        'title' => 'Moje drzewka',
        'lead' => 'Od najstarszego.',
        'all' => 'Cała kolekcja',
        'empty' => 'W kolekcji nie ma jeszcze drzewek. Dodane pojawią się tutaj ze zdjęciem i wiekiem.',
        'add' => 'Dodaj drzewko',
    ],
    'edit' => [
        'pageTitle' => 'Edycja profilu | KOMOREBI',
        'topbar' => 'Profil',
        'title' => 'Edytuj profil',
        'lead' => 'Login, e-mail i hasło zostają bez zmian.',
        'back' => 'Wróć do profilu',
        'optional' => '(opcjonalnie)',
        'photoHint' => 'JPG, PNG lub WebP. Duże zdjęcie zmniejszymy przed wysłaniem (limit 2 MB).',
        'photoPreview' => 'Podgląd wybranego zdjęcia',
        'photoDiscard' => 'Cofnij wybór zdjęcia',
        'photoRemove' => 'Usuń obecne zdjęcie',
        'locationHint' => 'Miasto albo region, bez dokładnego adresu.',
        'locationPlaceholder' => 'np. Kraków',
        'sincePlaceholder' => 'np. 2018',
        'bioPlaceholder' => 'np. od czego zaczęła się Twoja kolekcja i co teraz formujesz',
        'notSaved' => 'Zmiany nie zostały zapisane.',
        'fix' => ['one' => 'Popraw jedno pole:', 'few' => 'Popraw {count} pola:', 'many' => 'Popraw {count} pól:'],
        'photoNote' => 'Jeśli było wybrane nowe zdjęcie, wskaż je ponownie.',
        'submit' => 'Zapisz profil',
        'cancel' => 'Anuluj',
    ],
    'errors' => [
        'location' => 'Miejsce może mieć do 60 znaków.',
        'since' => 'Podaj rok od {min} do {max} albo zostaw pole puste.',
        'bio' => 'Opis może mieć do 300 znaków.',
        'level' => 'Wybierz poziom doświadczenia z listy.',
    ],
];
