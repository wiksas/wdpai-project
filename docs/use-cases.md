# Przypadki użycia

Aktorzy i wymagania opisuje [specification.md](specification.md), historyjki [user-stories.md](user-stories.md). Wersja do druku i prezentacji: [use-cases/komorebi-use-cases.pdf](use-cases/komorebi-use-cases.pdf), generowana z tego pliku (`node docs/use-cases/build.mjs`).

## Diagram

```mermaid
flowchart LR
    gosc([Gość])
    hodowca([Hodowca])
    admin([Administrator])
    poczta([Serwer poczty])
    model([Model Ollama])
    czujnik([Czujnik wilgotności])

    subgraph Konto
        UC01[UC-01 Rejestracja]
        UC02[UC-02 Potwierdzenie e-maila]
        UC03[UC-03 Ponowna wysyłka linku]
        UC04[UC-04 Logowanie]
        UC05[UC-05 Wylogowanie]
    end
    subgraph Aplikacja
        UC06[UC-06 Ocena ryzyka]
        UC07[UC-07 Przegląd i filtrowanie kolekcji]
        UC08[UC-08 Zabieg na okazie]
        UC09[UC-09 Zdjęcie okazu]
        UC10[UC-10 Wpis w dzienniku]
        UC11[UC-11 Formowanie modelu i plan]
        UC12[UC-12 Skan zdjęcia w Klinice]
        UC13[UC-13 Pytanie do konsultanta]
        UC14[UC-14 Zarządzanie harmonogramem]
        UC15[UC-15 Powiadomienia]
        UC16[UC-16 Zmiana motywu]
        UC17[UC-17 Zmiana języka]
        UC18[UC-18 Dodanie drzewka]
        UC19[UC-19 Edycja i usunięcie drzewka]
        UC20[UC-20 Karta i rok drzewka]
        UC21[UC-21 Podłączenie czujnika]
        UC22[UC-22 Odczyt z czujnika]
        UC25[UC-25 Edycja profilu]
        UC26[UC-26 Widoczność profilu]
        UC27[UC-27 Przeglądanie hodowców]
    end
    subgraph Administracja
        UC23[UC-23 Wyszukanie konta]
        UC24[UC-24 Rola, blokada, usunięcie]
    end

    gosc --> UC01 & UC02 & UC03 & UC04 & UC06 & UC16 & UC17
    hodowca --> UC05 & UC06 & UC07 & UC08 & UC09 & UC10 & UC11 & UC12 & UC13 & UC14 & UC15 & UC16 & UC17 & UC18 & UC19 & UC20 & UC21 & UC25 & UC26 & UC27
    admin --> UC23 & UC24
    czujnik --> UC22
    UC12 -. ocena zdjęcia .-> model
    UC13 -. odpowiedź .-> model
    UC01 -. wysyła link .-> poczta
    UC03 -. wysyła link .-> poczta
    UC11 -. dodaje zabieg .-> UC14
    UC13 -. protokół .-> UC14
```

## UC-01 Rejestracja konta

| | |
| --- | --- |
| Aktor | Gość |
| Historyjki | US-01 |
| Warunki początkowe | Gość nie jest zalogowany (zalogowany trafia do kolekcji). Baza danych działa. |
| Warunki końcowe | Konto istnieje w bazie jako niepotwierdzone; link aktywacyjny wysłany na podany adres. |

Przebieg główny:
1. Gość otwiera `/register`.
2. System pokazuje formularz rejestracji.
3. Gość wpisuje login, imię, e-mail, hasło i jego powtórzenie, wybiera poziom doświadczenia i (opcjonalnie) gatunki, zaznacza zgodę i wysyła formularz.
4. System sprawdza token CSRF i poprawność wszystkich pól (FR-01, FR-02).
5. System sprawdza, czy login i e-mail są wolne.
6. System zapisuje konto ze skrótem hasła Argon2id i wybranymi gatunkami w jednej transakcji.
7. System zapisuje skrót nowego tokenu i wysyła wiadomość z linkiem aktywacyjnym (UC-02).
8. System przekierowuje na `/verify-email` ze stanem „Sprawdź skrzynkę” i podanym adresem.

Scenariusze alternatywne:
- 4a. Pole niepoprawne (np. hasła różne, login z polskimi znakami): system zwraca formularz (422) z listą błędów na górze, oznaczonymi polami i zachowanymi danymi bez haseł; powrót do kroku 3.
- 5a. Login lub e-mail zajęty albo login zarezerwowany: błąd przy właściwym polu; powrót do kroku 3.
- 6a. Ktoś zajął login lub e-mail między krokiem 5 a 6: unikalny indeks w bazie odrzuca zapis, system pokazuje błąd przy właściwym polu; powrót do kroku 3.
- 7a. Serwer poczty nie odpowiada: konto zostaje, link jest usuwany, system przechodzi do kroku 8 z komunikatem o błędzie wysyłki; gość może użyć UC-03.

Wyjątki:
- Brak lub zły token CSRF: odpowiedź 419.
- Baza danych nie działa: strona 503.

## UC-02 Potwierdzenie adresu e-mail

| | |
| --- | --- |
| Aktor | Gość (właściciel skrzynki) |
| Historyjki | US-02 |
| Warunki początkowe | Konto niepotwierdzone, wiadomość z linkiem w skrzynce. |
| Warunki końcowe | Adres potwierdzony (`email_verified_at`). |

Przebieg główny:
1. Użytkownik otwiera wiadomość i klika „Potwierdź adres e-mail”.
2. System liczy skrót SHA-256 tokenu z adresu i znajduje pasujący link.
3. System sprawdza, że link nie wygasł.
4. System oznacza adres jako potwierdzony.
5. System przekierowuje na `/login?login=…` z komunikatem „Adres e-mail potwierdzony”.

Scenariusze alternatywne:
- 2a. Token w złym formacie, nieznany albo zastąpiony nowszym: strona „Link nie działa” (404) z formularzem ponownej wysyłki.
- 2b. Adres jest już potwierdzony (drugie kliknięcie): przekierowanie na logowanie z komunikatem „Ten adres jest już potwierdzony”.
- 3a. Link wygasł (ponad 24 h): strona „Link wygasł” (410) z przyciskiem wysłania nowego linku na adres konta (UC-03).

## UC-03 Ponowna wysyłka linku aktywacyjnego

| | |
| --- | --- |
| Aktor | Gość |
| Historyjki | US-03 |
| Warunki początkowe | Brak. |
| Warunki końcowe | Gdy konto istnieje, jest niepotwierdzone i minęła minuta od ostatniej wysyłki: nowy link wysłany, poprzedni nieważny. |

Przebieg główny:
1. Gość wybiera ponowną wysyłkę: na stronie „Sprawdź skrzynkę”, „Link wygasł”, „Link nie działa” albo po nieudanym logowaniu na niepotwierdzone konto.
2. Gość podaje login lub e-mail (albo jest on wstawiony automatycznie) i wysyła formularz.
3. System sprawdza token CSRF i szuka konta.
4. System tworzy nowy link (usuwając poprzednie) i wysyła wiadomość.
5. System pokazuje komunikat „Jeśli konto czeka na potwierdzenie, wysłaliśmy nowy link”.

Scenariusze alternatywne:
- 3a. Konto nie istnieje, jest już potwierdzone albo od ostatniej wysyłki nie minęła minuta: system nic nie wysyła i przechodzi do kroku 5 z tym samym komunikatem.
- 4a. Serwer poczty nie odpowiada: komunikat o błędzie, link nie zostaje zapisany.

## UC-04 Logowanie

| | |
| --- | --- |
| Aktor | Gość |
| Historyjki | US-04, US-06 |
| Warunki początkowe | Gość ma konto. |
| Warunki końcowe | Sesja zalogowanego użytkownika z nowym identyfikatorem; zapisany czas logowania. |

Przebieg główny:
1. Gość otwiera `/login` i podaje login lub e-mail oraz hasło.
2. System sprawdza token CSRF i szuka konta (bez względu na wielkość liter).
3. System weryfikuje hasło.
4. System sprawdza, że adres e-mail jest potwierdzony, a konto nie jest zablokowane.
5. System zapisuje czas logowania (i przelicza starszy skrót hasła na Argon2id), zmienia identyfikator sesji i przekierowuje do `/collection`.

Scenariusze alternatywne:
- 1a. Puste pole: komunikat „Podaj login lub adres e-mail oraz hasło” (401).
- 1b. Gość otworzył prywatną stronę bez logowania: system kieruje go na logowanie, a w kroku 5 wraca na tę stronę.
- 2a / 3a. Konto nie istnieje lub hasło błędne: komunikat „Nieprawidłowy login lub hasło” (401); czas odpowiedzi nie zależy od istnienia konta.
- 2b. Było już 5 nieudanych prób w 15 minut: system nie sprawdza hasła i podaje, kiedy spróbować ponownie (429).
- 4a. Adres niepotwierdzony: komunikat „Najpierw potwierdź adres e-mail” i przycisk ponownej wysyłki (UC-03); brak sesji.
- 4b. Konto zablokowane przez administratora: komunikat o blokadzie (403); brak sesji.

## UC-05 Wylogowanie

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-05 |
| Warunki końcowe | Sesja wyczyszczona; strony aplikacji przekierowują na `/login`. |

Przebieg główny:
1. Hodowca otwiera menu konta i wybiera „Wyloguj się”.
2. System sprawdza token CSRF, niszczy sesję, wygasza jej ciasteczko i przekierowuje na stronę główną.

Scenariusze alternatywne:
- 1a. Minęły 2 godziny bezczynności albo 12 godzin od logowania: sesja wygasa sama.

## UC-06 Szybka ocena ryzyka

| | |
| --- | --- |
| Aktor | Gość lub hodowca |
| Historyjki | US-08, US-09 |

Przebieg główny:
1. Użytkownik otwiera stronę główną i przewija do oceny ryzyka.
2. Użytkownik wybiera gatunek, podłoże, częstotliwość podlewania i ekspozycję na światło.
3. Przeglądarka po każdej zmianie przelicza wskaźnik ryzyka i pokazuje poziom, główne czynniki i zalecaną akcję.
4. Użytkownik czyta niżej przyczyny usychania, kroki pierwszej pomocy i style formowania.
5. Użytkownik przechodzi do Kliniki, aby opisać objawy.

Scenariusze alternatywne:
- 3a. JavaScript wyłączony: widoczny jest wynik domyślny, a formularz prowadzi do Kliniki.

## UC-07 Przegląd i filtrowanie kolekcji

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-10, US-11 |

Przebieg główny:
1. Hodowca otwiera `/collection`.
2. System pokazuje drzewka wymagające zabiegu (najpilniejsze wyróżnione), listę wszystkich okazów, najbliższe zabiegi i dziennik.
3. Hodowca wybiera filtr (iglaste, liściaste, wymagające uwagi) albo wpisuje nazwę.
4. System filtruje listę (z JS bez przeładowania, bez JS przez parametry adresu).
5. Hodowca otwiera kartę okazu `/collection/{id}`.

Scenariusze alternatywne:
- 4a. Brak wyników: komunikat „Żaden okaz nie pasuje” i powrót do pełnej listy.
- 5a. Nieznany identyfikator okazu: strona 404.

## UC-08 Zabieg na okazie

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-12 |
| Warunki końcowe | Stan drzewka, podsumowanie kolekcji, zadania i powiadomienia zaktualizowane. |

Przebieg główny:
1. Hodowca wybiera „Zapisz podlanie” albo „Zapisz korektę drutu” w kolekcji lub na karcie okazu.
2. System sprawdza token CSRF i rodzaj zabiegu, zapisuje go w stanie użytkownika.
3. System zwraca nową wilgotność, stan i podsumowanie; strona aktualizuje się bez przeładowania i pokazuje komunikat.

Scenariusze alternatywne:
- 2a. Nieznany okaz lub rodzaj zabiegu: komunikat błędu (422).
- 3a. JavaScript wyłączony: przekierowanie z komunikatem flash.

## UC-09 Dodanie i usunięcie zdjęcia lub filmu

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-14 |

Przebieg główny:
1. Hodowca na karcie okazu wybiera „Dodaj zdjęcie lub film” i wskazuje plik.
2. Przeglądarka zmniejsza duże zdjęcie i wysyła je.
3. System sprawdza typ po zawartości, rozmiar i wymiary, zapisuje plik pod losową nazwą w `storage/uploads/{id}/`.
4. Zdjęcie lub film pojawia się w galerii karty.
5. Hodowca może usunąć plik; system usuwa wpis i plik.

Scenariusze alternatywne:
- 3a. Zły typ, za duży plik lub wymiary: komunikat błędu, nic nie jest zapisywane.
- 3b. Konto ma już 60 plików: komunikat „Osiągnięto limit zdjęć”.
- Inny użytkownik próbuje otworzyć `/media/{name}`: 404.

## UC-10 Wpis w dzienniku

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-13 |

Przebieg główny:
1. Hodowca wpisuje notatkę w panelu „Dziennik obserwacji” i zapisuje.
2. System sprawdza długość (3–500 znaków) i dopisuje wpis (przechowuje najnowsze 200).
3. Wpis pojawia się na górze dziennika.

Scenariusze alternatywne:
- 2a. Za krótki lub za długi wpis: komunikat błędu (422).

## UC-11 Formowanie modelu drzewka i plan w harmonogramie

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-15, US-16, US-17, US-18 |

Przebieg główny:
1. Hodowca otwiera `/studio` i wybiera drzewko z kolekcji.
2. Przeglądarka odczytuje ze zdjęcia pień, skupiska ulistnienia, donicę i kolory, po czym pokazuje model 3D.
3. Hodowca wygina, skraca lub usuwa gałęzie; system przelicza ulistnienie, środek korony, wskazówki i plan oraz zapisuje model.
4. Hodowca wybiera „Dodaj plan do harmonogramu”.
5. System zapisuje kroki jako zabiegi „cięcie i formowanie” okazu, każdy w najbliższym dobrym miesiącu gatunku.

Scenariusze alternatywne:
- 1a. Kolekcja jest pusta: prośba o dodanie drzewka.
- 2a. Zdjęcie jest nieczytelne: otwiera się edytor, w którym hodowca przesuwa punkty na drzewko.
- 2b. Brak WebGL 2 lub JavaScriptu: komunikat; style, kalendarz i drutowanie działają.
- 3a. Usunięto ponad 1/3 ulistnienia: ostrzeżenie o rozłożeniu cięć na dwa sezony.
- 5a. Kroki są już w harmonogramie: komunikat bez powielania zadań.
- 5b. Limit 100 własnych zabiegów: komunikat błędu.

## UC-12 Skan zdjęcia w Klinice

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-19, US-29 |

Przebieg główny:
1. Hodowca otwiera `/clinic`, wybiera część drzewa i wskazuje zdjęcie.
2. System pokazuje zdjęcie modelowi wizyjnemu i z jego odpowiedzi oraz opisu hodowcy wyprowadza przyczynę.
3. System pokazuje przyczynę, pewność, objawy i kroki; to podpowiedź, nie diagnoza.
4. Hodowca zapisuje skan; system zapisuje zdjęcie i wynik w historii.

Scenariusze alternatywne:
- 1a. Hodowca wybiera drzewko z kolekcji: skan trafia na jego kartę z postępem względem poprzedniego.
- 2a. Na zdjęciu brak roślinności: prośba o zbliżenie na liście lub igły.
- 2b. Model nie odpowiada: przeglądarka ocenia barwę pikseli (zieleń, żółć, brąz).
- 4a. Historia ma już 30 skanów: najstarszy skan i jego zdjęcie są usuwane, nowy zostaje zapisany.
- Ograniczony ruch (`prefers-reduced-motion`): bez animacji skanowania.

## UC-13 Pytanie do konsultanta i protokół ratunkowy

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-20, US-21 |

Przebieg główny:
1. Hodowca wpisuje pytanie (3–300 znaków) albo wybiera gotowe.
2. System przekazuje modelowi językowemu pytanie, historię rozmowy, pasujące porady z bazy wiedzy i dane drzewka, o którym mowa.
3. Odpowiedź pojawia się w rozmowie.
4. Opcjonalnie hodowca wybiera „Dodaj 3 kroki do harmonogramu”; system zapisuje kroki protokołu jako własne zabiegi na dziś.

Scenariusze alternatywne:
- 1a. Pytanie za krótkie lub za długie: komunikat błędu (422).
- 2a. Model nie odpowiada: porada pochodzi z bazy wiedzy po słowach kluczowych, a bez dopasowania konsultant podsuwa tematy.

## UC-14 Zarządzanie harmonogramem

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-22, US-23 |

Przebieg główny:
1. Hodowca otwiera `/schedule`; system pokazuje bieżący tydzień, porę sekki, zadania na dziś i okna sezonowe.
2. Hodowca przechodzi do innego dnia lub tygodnia (strzałki, gest, „Dziś”, parametr `?date=`).
3. Hodowca odhacza wykonane zadanie; system zapisuje stan.
4. Hodowca dodaje własny zabieg (drzewko z kolekcji, nazwa, opis, godzina, rodzaj).
5. Hodowca usuwa własny zabieg.

Scenariusze alternatywne:
- 1a. Dzień bez zadań: informacja i przycisk dodania zabiegu.
- 3a / 5a. Nieznane zadanie: komunikat błędu (404).
- 4a. Niepoprawne dane lub limit 100 zabiegów: komunikat błędu (422).

## UC-15 Powiadomienia

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-24 |

Przebieg główny:
1. Hodowca widzi licznik nieprzeczytanych na dzwonku w górnym pasku.
2. Hodowca otwiera panel; system pobiera aktualną listę (`GET /notifications`).
3. Hodowca oznacza jedno powiadomienie albo wszystkie jako przeczytane; licznik się zmniejsza.
4. Hodowca zamyka panel klawiszem Escape lub kliknięciem poza nim.

## UC-16 Zmiana motywu

| | |
| --- | --- |
| Aktor | Gość lub hodowca |
| Historyjki | US-07 |

Przebieg główny:
1. Strona ładuje się w motywie systemu (brak ciasteczka `theme`).
2. Użytkownik klika przełącznik motywu.
3. Strona zmienia motyw bez przeładowania i zapisuje wybór (`POST /theme`) w ciasteczku na rok.
4. Ponowne kliknięcie przywraca motyw systemu i usuwa ciasteczko.

Scenariusze alternatywne:
- 3a. JavaScript wyłączony: formularz wysyła wybór i wraca na tę samą stronę.
- 3b. Zapis się nie powiódł: motyw wraca do poprzedniego, komunikat błędu.

## UC-17 Zmiana języka

| | |
| --- | --- |
| Aktor | Gość lub hodowca |
| Historyjki | US-25 |
| Warunki końcowe | Wybór zapisany w ciasteczku `lang` na rok. |

Przebieg główny:
1. Strona ładuje się po polsku (brak ciasteczka `lang`).
2. Użytkownik wybiera EN w nagłówku, stopce albo menu konta.
3. System zapisuje wybór i wraca na tę samą stronę.
4. Strona pokazuje teksty, komunikaty i daty po angielsku.

Scenariusze alternatywne:
- 3a. Nieznany język w żądaniu: komunikat błędu (422), język zostaje bez zmian.
- 4a. Nazwy drzewek, notatki i zapisane wyniki skanów zostają w języku, w którym powstały.

## UC-18 Dodanie własnego drzewka

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-26 |
| Warunki początkowe | W kolekcji jest mniej niż 12 drzewek. |
| Warunki końcowe | Drzewko zapisane na koncie, ma kartę i zadania w harmonogramie. |

Przebieg główny:
1. Hodowca wybiera „Dodaj drzewko” w kolekcji.
2. System pokazuje formularz.
3. Hodowca podaje nazwę, wiek, gatunek, rodzaj i styl, a opcjonalnie nazwę łacińską, donicę, stanowisko i zdjęcie.
4. System sprawdza token CSRF, pola i zdjęcie.
5. System zapisuje drzewko i otwiera jego kartę z komunikatem „Dodano do kolekcji”.

Scenariusze alternatywne:
- 1a. Kolekcja ma już 12 drzewek: komunikat „Kolekcja jest pełna” zamiast formularza.
- 3a. Hodowca używa „Użyj mojej lokalizacji”: przeglądarka pyta o zgodę i wpisuje współrzędne.
- 4a. Błędne pole albo tylko jedna współrzędna: formularz (422) z błędami przy polach i zachowanymi danymi; powrót do kroku 3.

## UC-19 Edycja i usunięcie drzewka

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-26 |
| Warunki początkowe | Drzewko jest w kolekcji hodowcy. |

Przebieg główny:
1. Hodowca na karcie drzewka wybiera „Edytuj dane okazu”.
2. System pokazuje formularz z zapisanymi danymi.
3. Hodowca zmienia dane i zapisuje.
4. System sprawdza dane, zapisuje je i wraca na kartę z komunikatem „Zapisano zmiany”.

Scenariusze alternatywne:
- 1a. Hodowca wybiera „Usuń z kolekcji” i potwierdza: system usuwa drzewko, jego zdjęcia, skany, model i czujnik, a potem wraca do kolekcji.
- 1b. Drzewko jest przykładowe: nie ma edycji, a usunięcie ukrywa je na tym koncie.
- 4a. Hodowca wgrał nowe zdjęcie: system zastępuje nim poprzednie i usuwa stary plik.
- 4b. Błędne pole: formularz (422) z błędami przy polach; powrót do kroku 3.

## UC-20 Karta i rok drzewka

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-27 |

Przebieg główny:
1. Hodowca otwiera kartę drzewka z kolekcji, wyszukiwarki albo zadania.
2. System pokazuje zdjęcie, wilgotność podłoża, stan na dziś i historię zabiegów.
3. System pokazuje rok drzewka: miesiące każdego zabiegu z kalendarza gatunku i wskazówkę na bieżący miesiąc.
4. System pokazuje zadania tego drzewka na 7 dni.
5. Hodowca odhacza zadanie; system zapisuje je też w harmonogramie (UC-14).
6. Hodowca planuje własny zabieg na wybrany dzień; system pokazuje go na karcie i w harmonogramie.

Scenariusze alternatywne:
- 1a. Drzewko nie istnieje albo należy do kogoś innego: strona 404.
- 3a. Gatunek nie ma własnego kalendarza: karta używa kalendarza podobnego gatunku i podaje jego nazwę.
- 4a. Brak zadań na 7 dni: karta mówi o tym i wskazuje, skąd wziąć kroki.
- 5a. Hodowca drukuje kartę przyciskiem w jej nagłówku.
- 6a. Pusta nazwa albo miniony dzień: komunikat przy polu.

## UC-21 Podłączenie czujnika wilgotności

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-28 |
| Warunki początkowe | Hodowca ma urządzenie z czujnikiem i dostępem do sieci. |
| Warunki końcowe | Czujnik przypisany do drzewka i skalibrowany. |

Przebieg główny:
1. Hodowca na karcie drzewka wybiera „Dodaj czujnik” i opcjonalnie wpisuje jego nazwę.
2. System tworzy token, zapisuje tylko jego skrót i pokazuje token jeden raz.
3. Hodowca wpisuje token i adres aplikacji w urządzeniu.
4. Urządzenie wysyła pierwszy odczyt (UC-22).
5. Przy suchym podłożu hodowca wybiera „Ostatni odczyt = suche (0%)”.
6. Po podlaniu hodowca wybiera „Ostatni odczyt = mokre (100%)”.
7. System przelicza odczyty na procenty z obu punktów.

Scenariusze alternatywne:
- 3a. Hodowca zgubił token: wystawia nowy, a poprzedni przestaje działać.
- 5a. Nie ma jeszcze żadnego odczytu: komunikat błędu (422).
- 7a. Hodowca usuwa czujnik: system kasuje odczyty, a drzewko wraca do wilgotności startowej.

## UC-22 Odczyt z czujnika

| | |
| --- | --- |
| Aktor | Czujnik wilgotności |
| Historyjki | US-28 |
| Warunki początkowe | Czujnik ma ważny token (UC-21). |
| Warunki końcowe | Odczyt zapisany; karta, pilne zabiegi i powiadomienia liczą się z niego. |

Przebieg główny:
1. Urządzenie wysyła token i surową wartość na `/api/sensor/readings`.
2. System sprawdza token, wartość i odstęp od poprzedniego odczytu.
3. System zapisuje odczyt i odsyła wilgotność w procentach.
4. Przez 12 godzin odczyt zastępuje wilgotność startową drzewka.

Scenariusze alternatywne:
- 2a. Brak tokenu albo zły token: odpowiedź 401.
- 2b. Wartość nie jest liczbą całkowitą od 0 do 65535: odpowiedź 422.
- 2c. Od poprzedniego odczytu nie minęło 30 sekund: odpowiedź 429.
- 3a. Czujnik nie jest skalibrowany: odczyt jest zapisany, ale bez procentów.
- 4a. Wilgotność poniżej 40%: drzewko trafia do pilnych, a poniżej 25% ma stan krytyczny.

## UC-23 Wyszukanie konta

| | |
| --- | --- |
| Aktor | Administrator |
| Historyjki | US-30 |
| Warunki początkowe | Zalogowane konto ma rolę `admin`. |

Przebieg główny:
1. Administrator wybiera „Administracja” w panelu bocznym.
2. System pokazuje konta z rolą, stanem, liczbą drzewek i ostatnim logowaniem oraz 20 ostatnich wpisów dziennika.
3. Administrator wpisuje login, imię albo e-mail i opcjonalnie wybiera rolę.
4. System pokazuje pasujące konta.

Scenariusze alternatywne:
- 1a. Gość otwiera adres panelu: system kieruje go na logowanie.
- 1b. Hodowca otwiera adres panelu: odmowa dostępu (403).
- 4a. Żadne konto nie pasuje: komunikat i przycisk „Wyczyść filtr”.

## UC-24 Zmiana roli, blokada i usunięcie konta

| | |
| --- | --- |
| Aktor | Administrator |
| Historyjki | US-31 |
| Warunki początkowe | Administrator znalazł konto (UC-23). |
| Warunki końcowe | Zmiana i wpis w dzienniku zapisane razem, w jednej transakcji. |

Przebieg główny:
1. Administrator wybiera przy koncie zmianę roli, blokadę albo odblokowanie.
2. System sprawdza rolę administratora, token CSRF i reguły ochrony kont.
3. System zapisuje zmianę i wpis w dzienniku: kto, kiedy, co i na którym koncie.
4. Zmiana działa od następnego żądania tej osoby, także w trwającej sesji.

Scenariusze alternatywne:
- 1a. Administrator wybiera „Usuń” i potwierdza ostrzeżenie: system usuwa konto z drzewkami, czujnikami i zdjęciami; wpis w dzienniku zostaje.
- 2a. Konto należy do tego administratora: akcje są nieaktywne, a wysłane żądanie dostaje odmowę (409).
- 2b. To ostatni aktywny administrator: odmowa (409), konto zostaje bez zmian.
- 2c. Konto ma już tę rolę lub stan, bo ktoś zmienił je wcześniej: komunikat (409).

## UC-25 Edycja profilu

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-32 |
| Warunki początkowe | Hodowca jest zalogowany. |
| Warunki końcowe | Nowe dane i zdjęcie zapisane na koncie, poprzednie zdjęcie usunięte. |

Przebieg główny:
1. Hodowca otwiera swój profil z menu konta.
2. System pokazuje dane, słoje za lata z bonsai i drzewka od najstarszego oraz podpowiada, czego jeszcze brakuje.
3. Hodowca wybiera „Edytuj profil”, zmienia dane i opcjonalnie wskazuje zdjęcie.
4. System sprawdza token CSRF, pola i zdjęcie.
5. System zapisuje profil i pokazuje go z komunikatem „Profil zapisany”.

Scenariusze alternatywne:
- 3a. Hodowca zaznacza „Usuń obecne zdjęcie”: po zapisie zamiast zdjęcia widać inicjały.
- 4a. Pole niepoprawne, np. rok z przyszłości albo opis ponad 300 znaków: formularz wraca z listą błędów i wpisanymi danymi (422); powrót do kroku 3.
- 4b. Plik nie jest zdjęciem JPG, PNG lub WebP albo ma ponad 2 MB: błąd przy zdjęciu (422), poprzednie zostaje.

## UC-26 Zmiana widoczności profilu

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-33 |
| Warunki początkowe | Hodowca jest zalogowany. Nowy profil jest ukryty. |
| Warunki końcowe | Profil jest na liście hodowców albo z niej zniknął. |

Przebieg główny:
1. Hodowca wybiera „Pokaż go innym” na swoim profilu albo „Pokaż mój profil” na liście hodowców.
2. System otwiera formularz przy polu zgody i wymienia, co zobaczą inni, a co zostaje prywatne.
3. Hodowca zaznacza „Pokaż mój profil innym hodowcom” i zapisuje profil.
4. System dodaje profil do listy hodowców.
5. Hodowca wybiera „Zobacz, co widzą” i ogląda profil tak jak inni.

Scenariusze alternatywne:
- 3a. Hodowca odznacza zgodę: profil znika z listy, a jego adres i zdjęcia od razu dają 404.
- 4a. Administrator zablokuje konto (UC-24): profil znika z listy do czasu odblokowania.

## UC-27 Przeglądanie hodowców

| | |
| --- | --- |
| Aktor | Hodowca |
| Historyjki | US-34 |
| Warunki początkowe | Hodowca jest zalogowany; własny profil może mieć ukryty. |

Przebieg główny:
1. Hodowca wybiera „Hodowcy” w panelu bocznym albo w menu konta.
2. System pokazuje osoby, które zgodziły się pokazać profil, od najdłuższego stażu.
3. Hodowca wybiera osobę.
4. System pokazuje jej profil i własne drzewka od najstarszego, ze zdjęciami bez metadanych.

Scenariusze alternatywne:
- 1a. Gość otwiera adres listy lub profilu: system kieruje go na logowanie.
- 2a. Nikt nie pokazał profilu: lista mówi o tym.
- 2b. Osób jest więcej niż 24: przyciski prowadzą do następnej i poprzedniej strony.
- 4a. Profil został w międzyczasie ukryty albo konto zablokowano lub usunięto: strona 404 z tym samym komunikatem.
- 4b. Osoba nie dodała własnych drzewek: profil mówi o tym i nie pokazuje przykładowych.
