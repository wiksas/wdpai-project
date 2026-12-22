<?php

declare(strict_types=1);

/**
 * Polski katalog tekstów interfejsu (język domyślny i zapasowy dla brakujących kluczy innych języków).
 * Klucze zagnieżdżone, w kodzie z kropkami: `auth.login.title`. `{nazwa}` to parametr, tablica `one`/`few`/`many`
 * to formy liczby mnogiej wybierane parametrem `count`. Gałąź `js` trafia do przeglądarki (Komorebi.t w app.js).
 * Zakres: strony publiczne, logowanie, rejestracja, potwierdzanie e-maila, wspólne elementy układu i strony błędów.
 */
return [
    'meta' => [
        'ogImageAlt' => 'KOMOREBI: dziennik i kalendarz Twoich bonsai, obok tydzień zabiegów w harmonogramie',
    ],

    'chrome' => [
        'brandHome' => 'KOMOREBI, strona główna',
        'skipToContent' => 'Przejdź do treści',
        'toasts' => 'Komunikaty',
        'search' => [
            'label' => 'Szukaj okazu',
            'placeholder' => 'Szukaj okazu lub stylu (np. Pinus thunbergii)',
        ],
        'nav' => [
            'main' => 'Główna nawigacja',
            'collection' => 'Moja kolekcja',
            'clinic' => 'Klinika',
            'studio' => 'Studio formowania',
            'schedule' => 'Harmonogram',
            'keepers' => 'Hodowcy',
        ],
        'bottomNav' => [
            'label' => 'Nawigacja mobilna',
            'collection' => 'Kolekcja',
            'studio' => 'Studio',
            'home' => 'Start',
        ],
        'auth' => [
            'login' => 'Zaloguj się',
            'register' => 'Zarejestruj się',
        ],
        'footer' => [
            'lead' => 'Dziennik i kalendarz Twoich bonsai: karta każdego drzewka, zadania na dziś i podpowiedź, gdy liście więdną.',
            'appHeading' => 'Po zalogowaniu',
            'guideHeading' => 'Na stronie głównej',
            'risk' => 'Ocena ryzyka przesuszenia',
            'causes' => 'Dlaczego bonsai usychają',
            'rescue' => 'Pierwsza pomoc',
            'styles' => 'Style formowania',
            'faq' => 'Pytania o aplikację i pielęgnację',
            'bottom' => 'Projekt edukacyjny: okazy w kolekcji to dane demonstracyjne.',
            'photos' => 'Autorzy zdjęć',
            'photosLead' => 'Zdjęcia z Wikimedia Commons, przycięte i zmniejszone. Każdy odnośnik prowadzi do oryginału.',
        ],
        'authPanel' => [
            'imageAlt' => 'Rysunek tuszem: sosna bonsai w płaskiej donicy na czerpanym papierze',
            'lead' => 'Światło przesączające się przez liście. Tu prowadzisz dziennik swoich drzew.',
            'collectionTitle' => 'Kolekcja.',
            'collectionText' => 'Karta każdego drzewa ze zdjęciami i dziennikiem zabiegów.',
            'scheduleTitle' => 'Harmonogram.',
            'scheduleText' => 'Podlewanie, nawożenie i cięcie rozpisane na kolejne dni.',
            'clinicTitle' => 'Klinika.',
            'clinicText' => 'Wgraj zdjęcie drzewka, a skaner wskaże prawdopodobną przyczynę więdnięcia i kroki ratunku.',
        ],
        'theme' => [
            'dark' => 'Ciemny motyw',
            'unknown' => 'Nieznany motyw.',
            'system' => 'Motyw zgodny z ustawieniami systemu.',
            'darkOn' => 'Włączono ciemny motyw.',
            'lightOn' => 'Włączono jasny motyw.',
        ],
        'language' => [
            'label' => 'Język',
            'unknown' => 'Nieznany język.',
        ],
        'userMenu' => [
            'trigger' => 'Menu konta: {name}',
            'login' => 'Login: {login}',
            'profile' => 'Profil',
            'admin' => 'Administracja',
            'logout' => 'Wyloguj się',
        ],
    ],

    'errors' => [
        'code' => 'Błąd {code}',
        'pageTitle' => 'Błąd {code} | KOMOREBI',
        'generic' => [
            'title' => 'Coś poszło nie tak',
        ],
        'sessionExpired' => 'Sesja wygasła. Zaloguj się ponownie.',
        '401' => [
            'message' => 'Ta operacja wymaga zalogowania. Zaloguj się i spróbuj ponownie.',
        ],
        '403' => [
            'message' => 'Ta część aplikacji jest dostępna tylko dla administratora.',
        ],
        '404' => [
            'pageTitle' => 'Nie znaleziono strony | KOMOREBI',
            'title' => 'Nie ma takiej strony',
            'message' => 'Strona o podanym adresie nie istnieje.',
            'hint' => 'Sprawdź adres albo wróć do kolekcji, jeśli szukasz konkretnego okazu.',
        ],
        '419' => [
            'message' => 'Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.',
        ],
        '500' => [
            'pageTitle' => 'Błąd serwera | KOMOREBI',
            'title' => 'Coś poszło nie tak po naszej stronie',
            'message' => 'Nie udało się dokończyć tej operacji. Spróbuj ponownie za chwilę.',
        ],
        '503' => [
            'pageTitle' => 'Serwis chwilowo niedostępny | KOMOREBI',
            'title' => 'Baza danych chwilowo nie odpowiada',
            'message' => 'Nie możemy teraz odczytać kont ani zapisać zmian. Spróbuj ponownie za chwilę.',
        ],
        'toCollection' => 'Przejdź do kolekcji',
        'toHome' => 'Strona główna',
    ],

    'auth' => [
        'tabs' => [
            'label' => 'Wybór formularza',
            'login' => 'Logowanie',
            'register' => 'Nowe konto',
        ],
        'field' => [
            'login' => 'Login',
            'name' => 'Imię',
            'email' => 'Adres e-mail',
            'password' => 'Hasło',
            'passwordRepeat' => 'Powtórz hasło',
            'terms' => 'Zgoda',
        ],
        'login' => [
            'pageTitle' => 'Logowanie | KOMOREBI',
            'title' => 'Zaloguj się do dziennika bonsai',
            'lead' => 'Po zalogowaniu zobaczysz drzewka do podlania i zabiegi zaplanowane na dziś.',
            'summaryLead' => 'Nie zalogowano.',
            'identifier' => 'Login lub adres e-mail',
            'identifierRequired' => 'Podaj login lub adres e-mail.',
            'passwordRequired' => 'Podaj hasło.',
            'submit' => 'Zaloguj się',
            'resend' => 'Wyślij link aktywacyjny ponownie',
            'demo' => 'Konto demonstracyjne: login {login}, hasło {password}.',
            'missing' => 'Podaj login lub adres e-mail oraz hasło.',
            'throttled' => [
                'one' => 'Za dużo nieudanych prób logowania. Spróbuj ponownie za {count} minutę.',
                'few' => 'Za dużo nieudanych prób logowania. Spróbuj ponownie za {count} minuty.',
                'many' => 'Za dużo nieudanych prób logowania. Spróbuj ponownie za {count} minut.',
            ],
            'invalid' => 'Nieprawidłowy login lub hasło.',
            'blocked' => 'To konto zostało zablokowane przez administratora.',
            'unverified' => 'Najpierw potwierdź adres e-mail: kliknij link z wiadomości, którą wysłaliśmy po rejestracji.',
        ],
        'register' => [
            'pageTitle' => 'Załóż konto: dziennik i kalendarz bonsai | KOMOREBI',
            'pageDescription' => 'Konto zakładasz jednym formularzem: login, imię, e-mail i hasło. Aktywujesz je linkiem z e-maila, ważnym 24 godziny, i od razu dodajesz pierwsze drzewko.',
            'errorPageTitle' => 'Nowe konto | KOMOREBI',
            'title' => 'Załóż konto w dzienniku bonsai',
            'lead' => 'Jeden formularz, potem link aktywacyjny z e-maila, ważny 24 godziny. Po zalogowaniu prowadzisz kolekcję do 12 drzewek z dziennikiem zabiegów i harmonogramem.',
            'summaryLead' => 'Konto nie zostało założone.',
            'passwordNote' => 'Ze względów bezpieczeństwa hasło nie jest zachowywane. Wpisz je ponownie w obu polach.',
            'lowercaseHint' => 'Login zostanie zapisany małymi literami:',
            'loginHint' => 'Unikalny, 3–30 znaków: litery bez polskich znaków, cyfry, kropka, _ lub -. Wielkość liter nie ma znaczenia.',
            'emailPlaceholder' => 'ty@przyklad.pl',
            'passwordHint' => 'Od 8 do 128 znaków. Zapisujemy tylko skrót hasła (Argon2id), nigdy samo hasło.',
            'experience' => 'Doświadczenie w bonsai',
            'levels' => [
                'beginner' => ['title' => 'Początkujący', 'text' => 'Pierwsze drzewko w kolekcji'],
                'enthusiast' => ['title' => 'Pasjonat', 'text' => '2–5 lat doświadczenia'],
                'master' => ['title' => 'Mistrz', 'text' => 'Ponad 5 lat praktyki'],
            ],
            'species' => 'Gatunki w Twojej kolekcji',
            'speciesOptional' => '(opcjonalnie, możesz wybrać kilka)',
            'speciesOptions' => [
                'pinus' => 'Sosna (Pinus)',
                'acer' => 'Klon palmowy (Acer)',
                'juniperus' => 'Jałowiec (Juniperus)',
                'ficus' => 'Fikus ginseng',
                'ulmus' => 'Wiąz drobnolistny (Ulmus)',
            ],
            'terms' => 'Rozumiem, że KOMOREBI to projekt edukacyjny, a dane konta są zapisywane na tym serwerze demonstracyjnym.',
            'submit' => 'Załóż konto',
            'mailFailed' => 'Konto zostało założone, ale nie udało się wysłać e-maila. Wyślij link ponownie za chwilę.',
        ],
    ],

    'validation' => [
        'name' => 'Podaj imię (od 2 do 60 znaków).',
        'password' => 'Hasło musi mieć od 8 do 128 znaków.',
        'passwordRepeat' => 'Hasła nie są takie same.',
        'terms' => 'Zaznacz to pole, aby założyć konto.',
        'login' => [
            'invalid' => 'Login musi mieć 3–30 znaków: litery bez polskich znaków, cyfry, kropka, _ lub -, na początku litera.',
            'taken' => 'Ten login jest już zajęty. Wybierz inny.',
        ],
        'email' => [
            'invalid' => 'Podaj poprawny adres e-mail.',
            'taken' => 'Konto z tym adresem e-mail już istnieje. Zaloguj się albo użyj innego adresu.',
        ],
        'check' => [
            'missing' => 'Podaj login lub adres e-mail do sprawdzenia.',
            'invalid' => 'Nieprawidłowa wartość do sprawdzenia.',
            'tooMany' => 'Za dużo sprawdzeń. Odczekaj chwilę.',
        ],
    ],

    'verify' => [
        'resendMissing' => 'Podaj login albo adres e-mail konta.',
        'resendFailed' => 'Nie udało się wysłać wiadomości. Spróbuj ponownie za chwilę.',
        'resendDone' => 'Jeśli konto czeka na potwierdzenie, wysłaliśmy nowy link. Kolejny można wysłać po minucie.',
        'confirmed' => 'Adres e-mail potwierdzony. Zaloguj się, aby zacząć.',
        'alreadyConfirmed' => 'Ten adres jest już potwierdzony. Zaloguj się.',
        'sent' => [
            'title' => 'Sprawdź skrzynkę',
            'lead' => 'Wysłaliśmy link aktywacyjny na {email}. Otwórz wiadomość i kliknij {action}, a potem zaloguj się.',
            'action' => 'Potwierdź adres e-mail',
            'step1' => 'Link działa 24 godziny i można go użyć raz.',
            'step2' => 'Nie widzisz wiadomości? Sprawdź folder spam albo oferty.',
            'step3' => 'Do czasu potwierdzenia adresu logowanie jest zablokowane.',
            'resend' => 'Nie dotarło? Wyślij link ponownie',
        ],
        'resend' => [
            'title' => 'Wyślij link ponownie',
            'lead' => 'Podaj login albo adres e-mail konta, które czeka na potwierdzenie. Wyślemy nowy link aktywacyjny.',
            'submit' => 'Wyślij link aktywacyjny',
        ],
        'expired' => [
            'title' => 'Link wygasł',
            'lead' => 'Link aktywacyjny działa 24 godziny. Wyślij nowy na {email}, a poprzedni przestanie działać.',
            'resend' => 'Wyślij nowy link',
        ],
        'invalid' => [
            'title' => 'Link nie działa',
            'lead' => 'Ten link jest nieprawidłowy albo nieaktualny. Jeśli adres jest już potwierdzony, po prostu {login}. W innym wypadku wyślij nowy link.',
            'loginLink' => 'zaloguj się',
        ],
        'devMail' => 'Środowisko deweloperskie: wiadomości nie wychodzą na zewnątrz, tylko trafiają do skrzynki testowej {mailpit}.',
    ],

    'home' => [
        'meta' => [
            'title' => 'Pielęgnacja bonsai: dziennik i kalendarz zabiegów | KOMOREBI',
            'description' => 'Dziennik i kalendarz Twoich bonsai: karta każdego drzewka, zadania na dziś i podpowiedź, gdy liście więdną. Skaner zdjęć wskaże przyczynę i pierwsze kroki.',
        ],
        'schema' => [
            'description' => 'Dziennik i kalendarz Twoich bonsai: karta każdego drzewka, zadania na dziś i podpowiedź, gdy liście więdną.',
            'operatingSystem' => 'Przeglądarka internetowa',
            'features' => [
                'Karta drzewka: gatunek, styl, wiek, donica, zdjęcia i dziennik zabiegów (do 12 drzewek)',
                'Harmonogram: podlewanie, zraszanie, nawożenie i kontrola drutu rozpisane na tydzień',
                'Klinika: ocena zdjęcia drzewka (przesuszenie, przelanie, szkodniki, niedobór składników) z pewnością wyniku i krokami',
                'Studio formowania: model 3D drzewka zbudowany z jego zdjęcia, wyginanie i przycinanie gałęzi, wskazówki i plan w harmonogramie',
                'Opcjonalny czujnik wilgotności podłoża (ESP32)',
            ],
        ],
        'hero' => [
            'title' => 'Bonsai rośnie latami. {em} powinny nadążać.',
            'titleEm' => 'Twoje notatki',
            'lead' => 'KOMOREBI to dziennik opiekuna bonsai. Drzewko dodajesz jednym formularzem: gatunek, styl, wiek, donica i zdjęcie. Harmonogram rozpisuje podlewanie, zraszanie i nawożenie na kolejne dni, a gdy liście więdną, wgrywasz zdjęcie w Klinice i dostajesz prawdopodobną przyczynę z krokami ratunku.',
            'openCollection' => 'Otwórz kolekcję',
            'checkRisk' => 'Sprawdź ryzyko',
            'imageAlt' => 'Stary jałowiec bonsai o skręconym pniu na tle jasnej ściany',
        ],
        'inside' => [
            'title' => 'Od razu widzisz, które drzewko czeka',
            'lead' => 'Kolekcja stawia na górze okazy, które dziś czegoś potrzebują. Zabieg zapisujesz jednym kliknięciem.',
            'points' => [
                'water' => ['title' => 'Kogo podlać', 'text' => 'Wilgotność podłoża każdego drzewka i data ostatniego podlewania.'],
                'week' => ['title' => 'Co w tym tygodniu', 'text' => 'Podlewanie, zraszanie, nawożenie i kontrola drutu rozpisane na dni.'],
                'photo' => ['title' => 'Co mu dolega', 'text' => 'Zdjęcie liści w Klinice daje prawdopodobną przyczynę i kroki ratunku.'],
            ],
            'caption' => 'Tak wygląda konto po pierwszym zalogowaniu: cztery przykładowe drzewka czekają, żeby je wypróbować.',
            'collectionAlt' => 'Ekran kolekcji: na górze drzewka do podlania, obok najbliższe zabiegi',
            'scheduleAlt' => 'Harmonogram na telefonie: tydzień i zadania na dziś',
        ],
        'tools' => [
            'navLabel' => 'Narzędzia aplikacji',
            'guestTitle' => 'Po zalogowaniu',
            'userTitle' => 'Twoje narzędzia',
            'collection' => 'Kolekcja',
            'collectionText' => 'karta okazu i historia zabiegów',
            'schedule' => 'Harmonogram',
            'scheduleText' => 'zadania na dziś i na kolejne dni',
            'clinic' => 'Klinika',
            'clinicText' => 'ocena zdjęcia i kroki ratunku',
            'studio' => 'Studio',
            'studioText' => 'model 3D drzewka ze zdjęcia do próbnego cięcia i gięcia',
        ],
        'risk' => [
            'eyebrow' => 'Ocena ryzyka',
            'title' => 'Co najbardziej szkodzi Twojemu drzewku?',
            'aside' => 'Wybierz gatunek, podłoże, sposób podlewania i stanowisko. Wynik to suma punktów za każdy z czterech czynników: szacunek do porównywania ustawień, a nie diagnoza.',
            'factors' => [
                'species' => 'Gatunek',
                'substrate' => 'Podłoże',
                'watering' => 'Podlewanie',
                'light' => 'Stanowisko',
            ],
            'options' => [
                'species' => [
                    'pinus-thunbergii' => ['title' => 'Sosna czarna'],
                    'ulmus-parvifolia' => ['title' => 'Wiąz drobnolistny'],
                    'ficus-retusa' => ['title' => 'Fikus'],
                ],
                'substrate' => [
                    'akadama' => ['title' => 'Sama akadama', 'hint' => 'Trzyma wodę, z czasem się kruszy'],
                    'akadama-kiryu' => ['title' => 'Akadama i kiryu (7:3)', 'hint' => 'Zrównoważony drenaż'],
                    'universal' => ['title' => 'Ziemia uniwersalna', 'hint' => 'Zbija się i dusi korzenie'],
                ],
                'watering' => [
                    'weekly' => 'Raz w tygodniu, według kalendarza',
                    'dry-top' => 'Gdy wierzchnia warstwa przeschnie',
                    'daily' => 'Codziennie',
                ],
                'light' => [
                    'south' => 'Jasne miejsce za szybą od południa',
                    'east' => 'Parapet od wschodu',
                    'terrace' => 'Taras w półcieniu',
                ],
            ],
            'result' => 'Wynik',
            'unit' => 'pkt na 100',
            'progressLabel' => 'Wynik oceny ryzyka w punktach',
            'noscript' => 'Bez JavaScriptu widzisz wynik dla ustawień domyślnych.',
            'submit' => 'Opisz objawy w Klinice',
            // Teksty dla home.js (atrybut data-risk-texts): poziomy, opisy czynników i zalecenia.
            'script' => [
                'levels' => [
                    'low' => 'Niskie ryzyko',
                    'mid' => 'Umiarkowane ryzyko',
                    'high' => 'Wysokie ryzyko',
                ],
                'points' => '{score} pkt',
                'stressLead' => 'Główne czynniki stresu: {notes}',
                'noStress' => 'Brak istotnych czynników stresu: ustawienia pielęgnacji są dobrze dobrane.',
                'actionLead' => 'Zalecana akcja: {action}',
                'actions' => [
                    'weekly' => ['title' => 'podlewaj, gdy drzewko potrzebuje', 'text' => 'Sprawdzaj wilgotność bambusowym patyczkiem. Podlewaj obficie tylko wtedy, gdy górny centymetr podłoża wyschnie.'],
                    'daily' => ['title' => 'ogranicz podlewanie', 'text' => 'Codzienne podlewanie zalewa korzenie. Podlewaj dopiero, gdy górny centymetr podłoża przeschnie, i opróżniaj podstawkę.'],
                    'universal' => ['title' => 'przesadź do mineralnego podłoża', 'text' => 'Wiosną przesadź drzewko do mieszanki akadama i kiryu (7:3). Korzenie dostaną tlen, a woda rozłoży się równomiernie.'],
                    'ok' => ['title' => 'utrzymuj obecną pielęgnację', 'text' => 'Ustawienia są dobre. Nadal sprawdzaj wilgotność patyczkiem i obserwuj jędrność igieł lub liści.'],
                ],
                'notes' => [
                    'species' => [
                        'pinus-thunbergii' => 'Sosna czarna źle znosi długo mokre podłoże i przesuszenie igieł.',
                        'ulmus-parvifolia' => 'Wiąz ma cienkie liście i szybko traci turgor w suchym powietrzu.',
                        'ficus-retusa' => 'Fikus dobrze znosi wahania wilgotności.',
                    ],
                    'substrate' => [
                        'akadama' => 'Czysta akadama szybko się kruszy i zbija, a przy tym szybko przesycha.',
                        'akadama-kiryu' => 'Mieszanka akadama i kiryu daje zrównoważony drenaż.',
                        'universal' => 'Ziemia uniwersalna zagęszcza się i dusi korzenie: to największy czynnik ryzyka.',
                    ],
                    'watering' => [
                        'weekly' => 'Podlewanie według sztywnego kalendarza raz w tygodniu grozi przesuszeniem.',
                        'dry-top' => 'Podlewanie po przeschnięciu wierzchniej warstwy to najlepsza praktyka.',
                        'daily' => 'Codzienne podlewanie grozi przelaniem i gniciem korzeni.',
                    ],
                    'light' => [
                        'south' => 'Szyba od południa nagrzewa donicę i przyspiesza parowanie.',
                        'east' => 'Parapet od wschodu daje łagodne poranne słońce.',
                        'terrace' => 'Taras zwiększa parowanie przez wiatr, ale daje dużo światła.',
                    ],
                ],
            ],
        ],
        'causes' => [
            'eyebrow' => 'Przyczyny',
            'title' => 'Dlaczego bonsai usychają w domu',
            'lead' => 'Drzewko rzadko ginie z dnia na dzień. Zwykle stoi za tym jeden z czterech błędów w pielęgnacji, a każdy zostawia inne ślady.',
            'symptom' => 'Objaw',
            'overwatering' => [
                'imageAlt' => 'Nasada pnia i korzenie klonu w płytkiej donicy z podłożem',
                'kicker' => 'Błąd, który najtrudniej zauważyć',
                'title' => 'Przelanie i gnicie korzeni',
                'text' => 'Korzenie w płytkiej donicy potrzebują tlenu tak samo jak wody. Woda stojąca w podstawce dusi drobne korzenie włośnikowe, które zaczynają gnić, a liście i igły brązowieją mimo mokrego podłoża.',
                'symptom' => 'wiotkie, brunatne liście przy wilgotnym podłożu',
            ],
            'drought' => [
                'title' => 'Przesuszenie bryły korzeniowej',
                'text' => 'Podłoże organiczne, które wyschnie na kamień, przestaje chłonąć wodę. Woda z konewki spływa po brzegach donicy, a środek bryły zostaje suchy.',
                'symptom' => 'kruche igły i liście zasychające na zielono',
            ],
            'pruning' => [
                'title' => 'Cięcie w złym terminie',
                'text' => 'Mocne cięcie wczesną wiosną u gatunków, które silnie krwawią sokiem (np. klon palmowy), osłabia drzewo i otwiera rany na infekcje grzybowe.',
                'symptom' => 'zamierające wierzchołki pędów',
            ],
            'wire' => [
                'title' => 'Drut zostawiony za długo',
                'text' => 'Drut aluminiowy lub miedziany, który zostaje na gałęzi w okresie przyrostu na grubość, wrasta w korę i przecina tkanki przewodzące wodę.',
                'symptom' => 'głębokie blizny po zwojach drutu',
            ],
        ],
        'rescue' => [
            'eyebrow' => 'Pierwsza pomoc',
            'title' => 'Drzewko więdnie? Zacznij od tych trzech kroków.',
            'lead' => 'Opadające pąki i zwiotczałe liście znaczą, że korzenie nie nadążają z dostarczaniem wody. Najwięcej możesz zrobić w ciągu pierwszej doby.',
            'link' => 'Nie wiesz, co się dzieje? Opisz objawy w Klinice',
            'bath' => [
                'title' => 'Kąpiel bryły korzeniowej',
                'text' => 'Zanurz donicę po krawędź w letniej (ok. 20°C), miękkiej wodzie na 20–30 minut, aż z podłoża przestaną wychodzić pęcherzyki powietrza.',
                'note' => 'Nie nawoź drzewka w stresie wodnym.',
            ],
            'cover' => [
                'title' => 'Osłona przed parowaniem',
                'text' => 'Drzewko liściaste przykryj przezroczystym, perforowanym workiem. Ograniczy to parowanie z liści i da korzeniom czas na odbudowę.',
                'note' => 'Najdłużej 5 dni, z wietrzeniem po 10 minut dziennie.',
            ],
            'shade' => [
                'title' => 'Cień i spokój',
                'text' => 'Odsuń drzewko od bezpośredniego słońca i przeciągów. Postaw je w jasnym, rozproszonym świetle, w stałej temperaturze 18–21°C.',
                'note' => 'Nie obracaj donicy, dopóki drzewko nie wypuści nowych pąków.',
            ],
        ],
        'styles' => [
            'eyebrow' => 'Style formowania',
            'title' => 'Trzy klasyczne kształty',
            'aside' => 'Każdy styl odwzorowuje drzewo z innego miejsca: z lasu, z otwartej łąki albo ze skalnego zbocza. W Studiu wypróbujesz formę na modelu własnego drzewka, zanim cokolwiek utniesz.',
            'difficulty' => 'Trudność:',
            'plan' => 'Zaplanuj {style} w Studio',
            'moyogi' => [
                'imageAlt' => 'Bonsai w stylu Moyogi, pień o łagodnych krzywiznach',
                'title' => 'Wyprostowany nieformalny',
                'text' => 'Pień wije się łagodnymi łukami, które maleją ku górze, a wierzchołek wraca dokładnie nad podstawę. Odwzorowuje drzewo z lasu, które szukało światła. Wybacza błędy, dlatego dobrze sprawdza się jako pierwszy styl.',
                'level' => 'średnia',
            ],
            'chokkan' => [
                'imageAlt' => 'Bonsai w stylu Chokkan, prosty pionowy pień',
                'title' => 'Wyprostowany formalny',
                'text' => 'Prosty pień zwęża się ku wierzchołkowi, jak drzewo na otwartej łące bez walki o światło. Wymaga równomiernego nebari, czyli korzeni rozchodzących się na wszystkie strony.',
                'level' => 'wysoka',
            ],
            'kengai' => [
                'imageAlt' => 'Bonsai w stylu Kengai, kaskada opadająca poniżej donicy',
                'title' => 'Kaskadowy',
                'text' => 'Pień opada poniżej dna donicy, jak drzewo przyciśnięte śniegiem i osuwającymi się skałami na górskim zboczu. Potrzebuje wysokiej donicy i starannego drutowania.',
                'level' => 'bardzo wysoka',
            ],
        ],
        'faq' => [
            'eyebrow' => 'Pytania',
            'title' => 'Zanim dodasz pierwsze drzewko',
            'lead' => 'Jak KOMOREBI planuje zabiegi, co robi skaner zdjęć, gdzie leżą Twoje dane i od czego zacząć z pierwszym bonsai.',
            'groups' => [
                [
                    'title' => 'Jak działa KOMOREBI',
                    'text' => 'Harmonogram, przypomnienia, skaner zdjęć, czujnik i Twoje dane.',
                    'items' => [
                        [
                            'question' => 'Skąd harmonogram wie, kiedy podlać drzewko?',
                            'answer' => 'Z wilgotności podłoża zapisanej na karcie drzewka. Zdrowe drzewko co 2 lub 3 dni dostaje zadanie: sprawdź podłoże patyczkiem i podlej, gdy górny centymetr przeschnie. Drzewko z niską wilgotnością dostaje kąpiel w wodzie codziennie, na początku listy. Iglaki mają zraszanie w poniedziałki, środy i soboty, a cała kolekcja nawożenie co 14 dni. Własne zabiegi dopisujesz sam, a każdy odhaczasz jednym kliknięciem.',
                        ],
                        [
                            'question' => 'Czy dostanę przypomnienie o podlewaniu?',
                            'answer' => 'Tak, w aplikacji. Dzwonek w nagłówku pokazuje drzewka z niską wilgotnością, liczbę zabiegów na dziś, kontrolę drutu i zbliżające się okna sezonowe dla gatunków. KOMOREBI nie wysyła przypomnień e-mailem ani powiadomień push.',
                        ],
                        [
                            'question' => 'Jak działa skaner zdjęć w Klinice?',
                            'answer' => 'Wgrywasz zdjęcie drzewka i możesz dopisać, co się z nim ostatnio działo (do 500 znaków). Model wizyjny odpowiada na stałe pytania o to, co widać na zdjęciu, a reguły wybierają przyczynę: przesuszenie, przelanie, szkodniki albo niedobór składników. Wynik ma podaną pewność i kroki, które jednym przyciskiem trafiają do harmonogramu. To podpowiedź, nie diagnoza.',
                        ],
                        [
                            'question' => 'Czy potrzebuję czujnika wilgotności?',
                            'answer' => 'Nie, harmonogram i Klinika działają bez niego. Czujnik to płytka ESP32 z pojemnościową sondą w donicy. Wysyła odczyt najwyżej co 30 sekund, a po kalibracji (suche podłoże 0%, mokre 100%) zastępuje wilgotność na karcie drzewka. Poniżej 25% drzewko dostaje status „Wymaga podlania”.',
                        ],
                        [
                            'question' => 'Czy KOMOREBI działa na telefonie i bez internetu?',
                            'answer' => 'Na telefonie tak: otwierasz stronę w przeglądarce i niczego nie instalujesz. Układ działa od 320 px szerokości ekranu, a na ekranach do 1024 px sekcje są w dolnym pasku. Bez internetu nie działa, bo dane są zapisane na koncie na serwerze, a nie w telefonie.',
                        ],
                        [
                            'question' => 'Kto widzi moje zdjęcia i notatki?',
                            'answer' => 'Tylko Ty. Drzewka, dziennik i skany są zapisane na Twoim koncie, a zdjęcia leżą w katalogu poza publiczną częścią serwera: plik dostaje tylko zalogowany właściciel. Do oceny w Klinice zdjęcie trafia do modelu wizyjnego w Ollamie, którą uruchamia administrator aplikacji: domyślnie na tym samym serwerze, a jeśli tak ustawi, na innym swoim komputerze. Hasło przechowujemy wyłącznie jako skrót Argon2id.',
                        ],
                    ],
                ],
                [
                    'title' => 'Pielęgnacja',
                    'text' => 'Od czego zacząć i co zrobić, gdy drzewko słabnie.',
                    'items' => [
                        [
                            'question' => 'Jak często podlewać bonsai?',
                            'answer' => 'Nie według kalendarza, tylko wtedy, gdy górny centymetr podłoża przeschnie. Wbij w podłoże bambusowy patyczek i wyjmij go po kilku minutach: ciemny i wilgotny znaczy, że na podlewanie jest za wcześnie. Podlewaj obficie, aż woda wypłynie otworami w dnie donicy, i nie zostawiaj jej w podstawce.',
                        ],
                        [
                            'question' => 'Od którego stylu zacząć formowanie bonsai?',
                            'answer' => 'Od Moyogi, czyli stylu wyprostowanego nieformalnego. Pień wije się łagodnymi łukami, więc pojedynczy błąd w cięciu łatwo ukryć. Chokkan, prosty pień, wymaga równomiernego nebari (korzeni rozchodzących się na wszystkie strony), a kaskadowy Kengai wysokiej donicy i starannego drutowania. W Studio rozpiszesz plan cięcia i drutowania dla wybranego stylu.',
                        ],
                        [
                            'question' => 'Bonsai zrzuca liście. Co zrobić najpierw?',
                            'answer' => 'Jesienią u gatunków liściastych to naturalne. W innej porze dotknij podłoża. Mokre przy brązowiejących liściach wskazuje na przelanie: przestań podlewać i wylej wodę z podstawki. Suche na całej głębokości wymaga kąpieli zanurzeniowej na 20 do 30 minut, opisanej w sekcji Pierwsza pomoc. Gdy objawy nie pasują do żadnego z tych przypadków, zrób zdjęcie drzewka w Klinice.',
                        ],
                    ],
                ],
            ],
        ],
        'cta' => [
            'register' => 'Załóż konto',
            'guestTitle' => 'Zobacz kartotekę, harmonogram i Klinikę w działaniu',
            'guestLead' => 'Jeden formularz i link aktywacyjny z e-maila. Po pierwszym logowaniu kolekcja ma przykładowe drzewka, więc harmonogram i Klinikę sprawdzisz od razu.',
            'haveAccount' => 'Mam już konto',
            'userTitle' => 'Sprawdź, co dziś czeka na Twoje drzewka',
            'userLead' => 'Harmonogram zbiera podlewanie, nawożenie i zabiegi formowania dla całej kolekcji.',
            'openSchedule' => 'Otwórz harmonogram',
        ],
    ],

    // Teksty dla JavaScriptu (blok JSON w <head>, Komorebi.t w app.js). Serwer też ich używa (np. js.validation.fix).
    'js' => [
        'network' => [
            'offline' => 'Brak połączenia z serwerem. Spróbuj ponownie.',
            'saveFailed' => 'Nie udało się zapisać.',
            'themeFailed' => 'Nie udało się zapisać motywu.',
        ],
        'password' => [
            'show' => 'Pokaż hasło',
            'hide' => 'Ukryj hasło',
        ],
        'validation' => [
            'required' => 'Uzupełnij to pole.',
            'minlength' => [
                'one' => 'Wpisz co najmniej {count} znak.',
                'few' => 'Wpisz co najmniej {count} znaki.',
                'many' => 'Wpisz co najmniej {count} znaków.',
            ],
            'maxlength' => [
                'one' => 'Wpisz najwyżej {count} znak.',
                'few' => 'Wpisz najwyżej {count} znaki.',
                'many' => 'Wpisz najwyżej {count} znaków.',
            ],
            'pattern' => 'Wpisana wartość ma niepoprawny format.',
            'email' => 'Podaj poprawny adres e-mail.',
            'number' => 'Wpisz liczbę całkowitą.',
            'min' => 'Wpisz liczbę nie mniejszą niż {min}.',
            'max' => 'Wpisz liczbę nie większą niż {max}.',
            'match' => 'Wartości nie są takie same.',
            'bad' => 'Wpisz poprawną wartość.',
            'notSent' => 'Formularz nie został wysłany.',
            'fix' => [
                'one' => 'Popraw jedno pole:',
                'few' => 'Popraw {count} pola:',
                'many' => 'Popraw {count} pól:',
            ],
            'counterUnit' => 'znaków',
        ],
        'strength' => [
            'label' => 'Siła hasła: {level}',
            'levels' => [
                'none' => 'brak',
                'weak' => 'Słabe',
                'medium' => 'Średnie',
                'strong' => 'Mocne',
            ],
            'criteria' => [
                'length' => 'Co najmniej 8 znaków',
                'cases' => 'Małe i wielkie litery',
                'digit' => 'Cyfra',
                'special' => 'Znak specjalny, np. ! ? # %',
            ],
            'met' => 'Spełnione: ',
            'missing' => 'Brakuje: ',
        ],
        'registerCheck' => [
            'login' => [
                'free' => 'Login wolny',
                'checking' => 'Sprawdzam, czy login jest wolny…',
                'taken' => 'Ten login jest już zajęty. Wybierz inny.',
            ],
            'email' => [
                'free' => 'Adres wolny',
                'checking' => 'Sprawdzam, czy adres jest wolny…',
                'taken' => 'Ten adres e-mail ma już konto.',
            ],
        ],
    ],
];
