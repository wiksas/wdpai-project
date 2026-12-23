# Specyfikacja systemu KOMOREBI

## 1. Cel i zakres

KOMOREBI to edukacyjna aplikacja webowa dla opiekunów drzewek bonsai. Pozwala prowadzić kolekcję (stan, zabiegi, zdjęcia, dziennik), planować zabiegi w harmonogramie, sprawdzać zasady formowania w Studiu i reagować na objawy w Klinice. Strona główna jest publiczna, reszta wymaga konta z potwierdzonym adresem e-mail.

Poza zakresem: płatności, sklep, odzyskiwanie hasła. Skan w Klinice jest podpowiedzią, nie diagnozą.

## 2. Aktorzy

| Aktor | Opis |
| --- | --- |
| Gość | Osoba niezalogowana: strona główna, logowanie, rejestracja, potwierdzanie e-maila, przełącznik motywu |
| Hodowca | Zalogowany użytkownik z potwierdzonym adresem: wszystkie moduły aplikacji, własne dane oraz profile, które inni hodowcy pokazali |
| Administrator | Konto z rolą `admin`: uprawnienia hodowcy oraz panel kont `/admin/users` |
| Serwer poczty | System zewnętrzny SMTP; w środowisku Docker Mailpit, który przechwytuje wiadomości |
| Baza danych | PostgreSQL przechowujący konta, drzewka, stan użytkownika, odczyty czujników i dziennik administratora |
| Model Ollama | Model wizyjny (skan zdjęcia) i językowy (konsultant); bez niego działa analiza barwy i baza wiedzy |
| Czujnik wilgotności | Urządzenie wysyłające odczyty podłoża z własnym tokenem |

## 3. Wymagania funkcjonalne

### Konto i dostęp

| ID | Wymaganie |
| --- | --- |
| FR-01 | Rejestracja konta: login, imię (2–60 znaków), e-mail (do 120 znaków), hasło (8–128 znaków) z powtórzeniem, poziom doświadczenia (`beginner`, `enthusiast`, `master`), gatunki (`pinus`, `acer`, `juniperus`, `ficus`, `ulmus`, opcjonalnie), wymagana zgoda. Walidacja po stronie serwera, błędy przy polach i lista błędów na górze formularza. |
| FR-02 | Login: wzorzec `^[a-z][a-z0-9._-]{2,29}$`, zapis małymi literami, unikalność bez względu na wielkość liter (indeks w bazie), zarezerwowane: `admin`, `administrator`, `root`, `komorebi`, `support`, `system`. E-mail unikalny bez względu na wielkość liter. Równoczesna rejestracja tym samym loginem lub e-mailem zgłasza błąd przy właściwym polu. |
| FR-03 | Hasła przechowywane wyłącznie jako skrót Argon2id. Starsze skróty (bcrypt) są przeliczane przy logowaniu. |
| FR-04 | Potwierdzenie adresu e-mail: nowe konto jest nieaktywne do kliknięcia linku z wiadomości. Link ważny 24 h, jednorazowy; ponowna wysyłka unieważnia poprzedni link i jest możliwa raz na minutę. Błąd serwera poczty nie przerywa rejestracji. |
| FR-05 | Logowanie loginem lub e-mailem (bez względu na wielkość liter). Konto niepotwierdzone lub zablokowane nie loguje się. Po 5 nieudanych próbach w 15 minut odpowiedź 429 z `Retry-After`. Po zalogowaniu nowy identyfikator sesji i zapis czasu logowania. |
| FR-06 | Strony aplikacji wymagają zalogowania (przekierowanie na `/login`, JSON 401 dla `fetch`). Wylogowanie czyści sesję. |

### Moduły aplikacji

| ID | Wymaganie |
| --- | --- |
| FR-07 | Strona główna: kalkulator ryzyka uschnięcia (gatunek, podłoże, podlewanie, światło) liczony w przeglądarce, przyczyny usychania, protokół pierwszej pomocy, style formowania. |
| FR-08 | Kolekcja: lista okazów z wilgotnością, stanem i ostatnim podlaniem; sekcja drzewek wymagających zabiegu; filtry `category` (`conifer`, `deciduous`), `status=attention` (wymagające uwagi) i wyszukiwanie `q` (do 60 znaków); stan pusty przy braku wyników; podpowiedzi wyszukiwarki w górnym pasku (`GET /api/collection`). |
| FR-09 | Zabiegi na okazie: podlanie (`water`) i korekta drutu (`adjust`) aktualizują stan drzewka, podsumowanie kolekcji i powiadomienia. |
| FR-10 | Dziennik obserwacji: wpis 3–500 znaków, maksymalnie 200 wpisów. |
| FR-11 | Zdjęcia i filmy okazu: JPEG, PNG lub WebP do 2 MB i 6000 px, MP4 lub WebM do 20 MB, maksymalnie 60 na konto; usuwanie; dostęp przez `GET /media/{name}` tylko dla właściciela. Zdjęcie profilowe i główne zdjęcie drzewka widzą też inni, gdy właściciel pokaże profil (FR-27). |
| FR-12 | Studio: pięć stylów klasycznych z rysunkiem i opisem (`?style=`), kalendarz zabiegów dla czterech gatunków (`?species=`) z bieżącym miesiącem i wskazówką sezonową, druk kalendarza. |
| FR-13 | Studio: kalkulator grubości drutu (aluminium 1/3, miedź 1/4 średnicy gałęzi) i wzorzec kąta owijania (zakres 15–75°, poprawny 30–55°). |
| FR-14 | Studio: model 3D własnego drzewka; wybór okazu z kolekcji (`?tree=`) i zdjęcia; przeglądarka odczytuje ze zdjęcia pień, skupiska ulistnienia, donicę i kolory, użytkownik może poprawić punkty; model 3D (WebGL 2) można obracać i formować: wyginanie gałęzi i pnia, skracanie, prześwietlanie, usuwanie, jin, pochylenie, cofanie. Drzewko bez liści jest rozpoznawane samo (albo po zaznaczeniu w edytorze) i ma osobno każdą gałązkę, do 56. Wskazówki liczone z geometrii modelu, stylu i kalendarza gatunku; ostrzeżenie powyżej 1/3 usuniętego ulistnienia. Model zapisuje się na koncie, a kroki planu trafiają do harmonogramu w najbliższym dobrym miesiącu gatunku. |
| FR-15 | Klinika: skan zdjęcia (część drzewa: liście, kora, korzenie, drutowanie). Model wizyjny odpowiada na stałe pytania tak/nie, a reguła wyprowadza przyczynę, pewność i kroki; opis właściciela do 500 znaków. Bez modelu analiza barwy w przeglądarce. Skan można przypisać do okazu (postęp względem poprzedniego), ocenić ponownie i usunąć; historia ostatnich 30 skanów. |
| FR-16 | Klinika: konsultant i protokół ratunkowy. Konsultant (pytanie 3–300 znaków) odpowiada modelem językowym z historią rozmowy, danymi kolekcji i poradami z bazy wiedzy; bez modelu sama baza wiedzy. Wilgotność w danych dotyczy podłoża, nie powietrza. Dodanie protokołu ratunkowego (3 kroki) do harmonogramu. |
| FR-17 | Harmonogram: tydzień dla dowolnej daty (`?date=YYYY-MM-DD`), zadania z reguł i własne, odhaczanie, własne zabiegi (nazwa 3–80, opis do 240 znaków, rodzaj `water`/`shape`/`care`, opcjonalnie drzewko z kolekcji, do 100 na konto), usuwanie własnych, pora sekki i okna sezonowe. |
| FR-18 | Powiadomienia: liczone z danych kolekcji i harmonogramu, licznik nieprzeczytanych, oznaczanie jednego lub wszystkich jako przeczytane. |
| FR-19 | Obsługa błędów: 404 dla nieznanych tras i okazów, 419 dla błędnego tokenu CSRF, 422 dla błędnych danych, 503 gdy baza nie odpowiada; dla `fetch` odpowiedź JSON `{ok, message}`. |
| FR-20 | Motyw jasny i ciemny: domyślnie zgodny z systemem; przełącznik zapisuje motyw inny niż systemowy w ciasteczku `theme` na rok, powrót do motywu systemowego usuwa ciasteczko. |
| FR-21 | Własne okazy: dodanie, edycja i usunięcie (nazwa, wiek, gatunek, rodzaj, styl, opcjonalnie donica, położenie, zdjęcie), do 12 okazów w kolekcji. Usunięcie okazu usuwa jego zdjęcia i skany. |
| FR-22 | Czujnik wilgotności: jeden na okaz, token pokazywany raz (w bazie skrót SHA-256), odczyty najwyżej co 30 s, kalibracja dwupunktowa. Odczyt do 12 h zastępuje wilgotność okazu; próg uwagi 40%, krytyczny 25%. |
| FR-23 | Panel administratora: lista kont z wyszukiwaniem i filtrem roli, zmiana roli, blokada, usunięcie konta z danymi, dziennik zmian. Nie można zmienić własnego konta ani usunąć ostatniego aktywnego administratora. |
| FR-24 | Język polski (domyślny) i angielski: teksty, komunikaty i daty; wybór w ciasteczku `lang` na rok. |
| FR-25 | Karta okazu: stan na dziś, rok drzewka z kalendarza gatunku, zadania na 7 dni z odhaczaniem, planowanie własnego zabiegu na dowolny dzień, historia zabiegów, skan z postępem, wydruk. |
| FR-26 | Własny profil (`/profile`, `/profile/edit`): imię (2–60 znaków), zdjęcie do 2 MB, miejsce (do 60), rok początku z bonsai (od 1950 do bieżącego), opis (do 300), poziom i gatunki; drzewka od najstarszego. Login, e-mail i hasło bez zmian. |
| FR-27 | Widoczność profilu i lista hodowców (`/keepers`, `/keepers/{id}`): domyślnie ukryty, zgoda w formularzu profilu; tylko dla zalogowanych, 24 osoby na stronie, od najdłuższego stażu. Bez loginu, e-maila, stanowisk, zabiegów i przykładowych okazów; zdjęcia bez metadanych. Profil ukryty, konto zablokowane i nieistniejące dają 404. |

## 4. Wymagania niefunkcjonalne

| ID | Kategoria | Wymaganie |
| --- | --- | --- |
| NFR-01 | Bezpieczeństwo | Każde żądanie `POST` wymaga tokenu CSRF (pole `_csrf` lub nagłówek `X-CSRF-Token`). |
| NFR-02 | Bezpieczeństwo | Zapytania SQL wyłącznie przygotowane (parametry), dane wyjściowe w HTML escapowane `htmlspecialchars`. |
| NFR-03 | Bezpieczeństwo | Ciasteczko sesji `HttpOnly`, `SameSite=Lax`; zmiana identyfikatora sesji po zalogowaniu. Logowanie nie zdradza, czy konto istnieje (stały czas weryfikacji hasła, wspólny komunikat). |
| NFR-04 | Bezpieczeństwo | W bazie tylko skróty: hasła (Argon2id) i tokeny aktywacyjne (SHA-256). Dane dostępowe w `.env`, poza repozytorium. |
| NFR-05 | Bezpieczeństwo | Pliki użytkowników w `storage/` (poza katalogiem publicznym); typ zdjęcia sprawdzany po zawartości (`finfo`), losowe nazwy plików, przekierowania tylko wewnątrz aplikacji. |
| NFR-06 | Dostępność | Kontrast tekstu WCAG AA w obu motywach, widoczny fokus, obsługa klawiaturą, etykiety pól, cele dotyku min. 44 px na telefonie, `prefers-reduced-motion` wyłącza zbędny ruch. |
| NFR-07 | Responsywność | Układ od 390 px do szerokiego ekranu bez poziomego przewijania; na telefonie dolna nawigacja zamiast panelu bocznego. |
| NFR-08 | Progresywne ulepszanie | Nawigacja, zapisy i filtry działają bez JavaScriptu; JavaScript dodaje zapis bez przeładowania. Kalkulatory i symulatory bez JS pokazują wartości domyślne. |
| NFR-09 | Utrzymanie | PHP 8.3 bez frameworka, architektura MVC, `declare(strict_types=1)`, autoloading PSR-4; kolory wyłącznie przez tokeny CSS. |
| NFR-10 | Niezawodność | Brak połączenia z bazą daje stronę 503 zamiast błędu PHP; zapis stanu użytkownika w transakcji z blokadą wiersza (`FOR UPDATE`). |
| NFR-11 | Widoczność | Strony publiczne (`/`, `/register`) mają opis, adres kanoniczny z `APP_URL`, Open Graph i `max-snippet:-1`; pozostałe `noindex`. `robots.txt` wpuszcza wyszukiwarki i boty AI, `sitemap.xml` wymienia strony publiczne. Strona główna ma dane strukturalne (`WebSite`, `WebApplication`, `FAQPage`). Opis w `docs/seo.md`. |

## 5. Model danych

### Baza PostgreSQL

```mermaid
erDiagram
    users ||--o{ user_species : "wybrane gatunki"
    users ||--o{ email_verifications : "linki aktywacyjne"
    users {
        int id PK
        varchar login "unikalny lower(), format CHECK"
        varchar email "unikalny lower()"
        varchar name
        varchar password_hash "Argon2id"
        varchar role "user | admin"
        varchar level "beginner | enthusiast | master"
        timestamptz created_at
        timestamptz last_login_at
        timestamptz email_verified_at "NULL = niepotwierdzony"
        varchar language "język e-maili: pl | en"
        varchar location "skąd, opcjonalnie"
        varchar bio "opis, do 300 znaków"
        smallint bonsai_since "rok, opcjonalnie"
        varchar avatar "plik w storage/uploads"
        boolean is_public "zgoda na pokazanie profilu"
    }
    user_species {
        int user_id FK
        varchar species "pinus | acer | juniperus | ficus | ulmus"
    }
    email_verifications {
        int id PK
        int user_id FK
        char token_hash "SHA-256, unikalny"
        timestamptz expires_at
        timestamptz created_at
    }
```

Schemat i migracje: `docker/db/01-schema.sql`, `02-login-format.sql`, `03-email-verification.sql` (idempotentne, wykonywane przy pierwszym starcie bazy).

### Pozostałe dane

| Dane | Miejsce | Uwagi |
| --- | --- | --- |
| Okazy przykładowe | `src/Repository/DemoTreeRepository.php` | Cztery okazy demonstracyjne w kodzie |
| Okazy własne | tabela `trees` | Dodane przez hodowcę, numery od 100 w obrębie konta |
| Czujniki i odczyty | tabele `sensors`, `sensor_readings` | Wartości surowe, procenty liczone z kalibracji |
| Dziennik administratora | tabela `admin_actions` | Zostaje po usunięciu konta |
| Stan użytkownika | tabela `user_state` (JSONB) | Podlewanie, dziennik, zdjęcia, skany, własne i wykonane zadania, przeczytane powiadomienia |
| Zdjęcia i skany | `storage/uploads/{id}/` | Dostęp przez `GET /media/{name}` tylko dla właściciela |
| Motyw | ciasteczko `theme` | `light` lub `dark`; brak ciasteczka oznacza motyw systemu |

## 6. Interfejs HTTP

| Metoda | Ścieżka | Dostęp | Opis |
| --- | --- | --- | --- |
| GET | `/` | wszyscy | Strona główna |
| GET | `/robots.txt`, `/sitemap.xml` | wszyscy | Reguły dla robotów i mapa witryny (adresy z `APP_URL`) |
| GET, POST | `/login` | gość | Formularz i logowanie (`?login=` wpisuje login) |
| GET, POST | `/register` | gość | Formularz i rejestracja |
| POST | `/logout` | zalogowany | Wylogowanie |
| GET | `/verify-email` | wszyscy | „Sprawdź skrzynkę” lub obsługa `?token=` |
| POST | `/verify-email/resend` | wszyscy | Ponowna wysyłka linku (`identifier`) |
| GET | `/profile` | zalogowany | Własny profil |
| GET, POST | `/profile/edit` | zalogowany | Edycja profilu (multipart: `name`, `location`, `since`, `bio`, `level`, `species[]`, `photo`, `remove_photo`, `public`) |
| GET | `/keepers` | zalogowany | Hodowcy z włączonym profilem (`page`) |
| GET | `/keepers/{id}`, `/keepers/{id}/photo`, `/keepers/{id}/trees/{tree}/photo` | zalogowany | Pokazany profil i jego zdjęcia bez metadanych; ukryty: 404 |
| GET | `/collection` | zalogowany | Kolekcja (`category`, `status`, `q`) |
| GET | `/collection/{id}` | zalogowany | Karta okazu |
| POST | `/collection/{id}/care` | zalogowany | Podlanie lub korekta drutu (`type`) |
| POST | `/collection/{id}/photos` | zalogowany | Dodanie zdjęcia |
| POST | `/collection/{id}/photos/delete` | zalogowany | Usunięcie zdjęcia |
| POST | `/journal` | zalogowany | Wpis w dzienniku |
| GET | `/media/{name}` | właściciel | Plik zdjęcia |
| GET | `/studio` | zalogowany | Studio (`tree`, `style`, `species`) |
| POST | `/studio/trees/{id}/model`, `/studio/trees/{id}/plan` | właściciel okazu | Zapis modelu (JSON), kroki planu do harmonogramu |
| GET | `/clinic` | zalogowany | Klinika (`species`) |
| POST | `/clinic/scans`, `/clinic/ask`, `/clinic/protocol` | zalogowany | Skan, pytanie, protokół do harmonogramu |
| GET | `/schedule` | zalogowany | Harmonogram (`date`) |
| POST | `/schedule/tasks`, `/schedule/tasks/done`, `/schedule/tasks/delete` | zalogowany | Dodanie, odhaczenie, usunięcie zabiegu |
| GET | `/notifications` | zalogowany | Fragment HTML panelu powiadomień |
| POST | `/notifications/read` | zalogowany | Oznaczenie jako przeczytane (`id` lub wszystkie) |
| POST | `/theme` | wszyscy | Zmiana motywu (`light`, `dark`, `system`) |

Akcje `POST` odpowiadają JSON-em dla `fetch` (`X-Requested-With: fetch`), a dla zwykłego formularza komunikatem flash i przekierowaniem.

## 7. Środowisko i ograniczenia

- Uruchomienie: `docker compose up --build -d server php db mailpit`; aplikacja pod `http://localhost:8080`, skrzynka testowa pod `http://localhost:8025`.
- Klient SMTP nie obsługuje TLS ani uwierzytelniania: wysyłka do prawdziwych skrzynek wymaga ich dodania.
- Cztery przykładowe okazy są demonstracyjne; hodowca może je ukryć i dodać własne.
- Konto `admin` / `admin` służy do demonstracji i musi zostać usunięte przed wdrożeniem produkcyjnym.
- Brak odzyskiwania hasła i zmiany danych konta.
