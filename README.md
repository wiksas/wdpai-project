# KOMOREBI: cyfrowy dziennik opiekuna bonsai

Aplikacja webowa (czysty PHP 8.3, MVC bez frameworka) pomagająca opiekunom bonsai monitorować kondycję drzewek, planować zabiegi formowania i reagować na objawy chorób. Kierunek wizualny i powody decyzji projektowych opisuje `DESIGN.md`. Historyjki użytkownika, specyfikacja i przypadki użycia są w katalogu [`docs/`](docs/README.md).

## Autorzy i zakres odpowiedzialności

| Autor | Zakres |
|---|---|
| Wiktor Sasnal (`wiksas`) | cały projekt: backend PHP (MVC, repozytoria, serwisy), baza PostgreSQL, interfejs (HTML, CSS, JS), Docker, dokumentacja |

## Opis problemu

Bonsai wymaga regularnych, ale różnych dla każdego gatunku zabiegów: podlewania zależnego od podłoża i pogody, cięcia i drutowania w wąskich oknach sezonu, szybkiej reakcji na objawy (przesuszenie, przelanie, szkodniki). Hobbyści prowadzą to w notesach i pamięci, więc zabiegi umykają, a objawy zauważa się za późno. KOMOREBI zbiera kolekcję w jednym miejscu: kartę każdego okazu z historią zdjęć i skanów, harmonogram zabiegów liczony z reguł gatunku, klinikę oceniającą zdjęcie i powiadomienia (w aplikacji i e-mailem) o drzewkach do podlania.

## Zrzuty ekranu

Desktop (1440×900, motyw jasny, konto demonstracyjne `hodowca`, panel administratora z konta `admin`):

| Strona główna | Kolekcja | Karta okazu |
| --- | --- | --- |
| ![Strona główna](docs/screenshots/desktop-home.png) | ![Kolekcja](docs/screenshots/desktop-collection.png) | ![Karta okazu Matsu](docs/screenshots/desktop-tree-card.png) |

| Harmonogram | Panel administratora |
| --- | --- |
| ![Harmonogram](docs/screenshots/desktop-schedule.png) | ![Konta hodowców](docs/screenshots/desktop-admin-users.png) |

Telefon (390×844, motyw jasny):

| Strona główna | Kolekcja | Karta okazu | Harmonogram | Administracja |
| --- | --- | --- | --- | --- |
| ![Strona główna](docs/screenshots/mobile-home.png) | ![Kolekcja](docs/screenshots/mobile-collection.png) | ![Karta okazu](docs/screenshots/mobile-tree-card.png) | ![Harmonogram](docs/screenshots/mobile-schedule.png) | ![Administracja](docs/screenshots/mobile-admin-users.png) |

## Architektura

Własne, lekkie MVC bez frameworka. Zależności idą tylko w dół: kontroler zna serwisy i repozytoria, repozytorium zna PDO i modele, widok dostaje gotowe dane.

```mermaid
flowchart TD
    B[Przeglądarka: HTML, CSS, JS fetch] --> N[nginx: pliki statyczne, nagłówki bezpieczeństwa, limit API]
    N --> F[public/index.php: sesja, CSP, trasy]
    F --> R[App\Routing: metoda HTTP + wzorzec, parametry ścieżki]
    R --> C[Kontrolery src/controllers: walidacja wejścia, uprawnienia, CSRF]
    C --> S[Serwisy src/Service: logika domeny, AuthService, CollectionService, Maintenance, Translator]
    C --> V[Widoki public/views: układy, komponenty, partiale]
    S --> P[Repozytoria src/Repository: SQL z parametrami]
    P --> M[Modele src/Model: User, Tree]
    P --> DB[(PostgreSQL)]
    S --> X[Mailpit / SMTP, Ollama, storage/uploads]
    CRON[bin/cron.php w usłudze cron] --> S
```

Przykładowy przepływ: `POST /collection/1/care` → `Routing` dopasowuje `collection/{id}/care` → `CollectionController::care('1')` sprawdza sesję (`requireLogin`), token CSRF i `ctype_digit` → `CollectionService::care()` zapisuje zabieg w `user_state` przez `UserStateRepository` (transakcja, `SELECT … FOR UPDATE`) → odpowiedź JSON dla `fetch` albo przekierowanie z komunikatem.

## Diagram ERD

```mermaid
erDiagram
    users ||--o{ user_species : "wybiera gatunki"
    users ||--o| user_state : "ma stan (JSONB)"
    users ||--o{ trees : "posiada"
    users ||--o{ sensors : "rejestruje"
    sensors ||--o{ sensor_readings : "wysyła"
    users ||--o{ email_verifications : "potwierdza e-mail"
    users ||--o{ reminder_log : "dostaje przypomnienia"
    users |o--o{ admin_actions : "wykonuje (admin_id, SET NULL)"
    users |o--o{ admin_actions : "dotyczy (target_id, SET NULL)"
    users {
        int id PK
        varchar login UK "lower(login) unikalny"
        varchar email UK "lower(email) unikalny"
        varchar name
        varchar password_hash "Argon2id"
        varchar role "user | admin"
        varchar level
        varchar language "pl | en"
        varchar location
        varchar bio
        smallint bonsai_since
        varchar avatar
        boolean is_public
        timestamptz email_verified_at
        timestamptz blocked_at
        timestamptz last_login_at
        timestamptz created_at
    }
    user_species {
        int user_id PK,FK
        varchar species PK
    }
    user_state {
        int user_id PK,FK
        jsonb state
        timestamptz updated_at
    }
    trees {
        int user_id PK,FK
        int id PK "od 100 w obrębie konta"
        varchar name
        varchar common_name
        varchar species
        varchar category "conifer | deciduous"
        varchar style
        varchar pot
        smallint age
        varchar photo_file "nazwa pliku, nie zawartość"
        numeric latitude
        numeric longitude
    }
    sensors {
        int id PK
        int user_id FK
        int tree_id
        varchar name
        char token_hash "SHA-256"
        int dry_raw
        int wet_raw
    }
    sensor_readings {
        int sensor_id PK,FK
        int raw
        timestamptz at PK
    }
    email_verifications {
        int id PK
        int user_id FK
        char token_hash UK "SHA-256"
        timestamptz expires_at
    }
    reminder_log {
        int user_id PK,FK
        date sent_on PK
        smallint trees
    }
    admin_actions {
        int id PK
        int admin_id FK
        int target_id FK
        varchar target_login
        varchar action "role | block | unblock | delete"
        timestamptz created_at
    }
    login_attempts {
        bigint id PK
        varchar login
        inet ip
        timestamptz attempted_at
    }
    cron_runs {
        int id PK
        timestamptz started_at
        boolean ok
        varchar summary
    }
```

Klucze obce do `users` mają `ON DELETE CASCADE` (dane konta znikają z kontem), poza `admin_actions`, gdzie `SET NULL` zachowuje historię zmian po usunięciu konta (login zostaje w `target_login`). `login_attempts` celowo nie ma klucza obcego: liczą się też próby na nieistniejące loginy. Widok `user_overview` łączy `users` z liczbą drzewek i czujników (`LEFT JOIN` z agregacją) dla panelu administratora; zmiany administratora i ich wpis w dzienniku idą w jednej transakcji z blokadą wierszy.

## Routing / endpointy

Router (`src/Routing.php`) rozróżnia metodę HTTP i dopasowuje wzorce z parametrami `{id}` (wyrażenie regularne `[a-zA-Z0-9_.-]+`); kontroler sam waliduje parametr (`ctype_digit`, `ctype_xdigit`) i zwraca 404 dla nieistniejącego lub cudzego obiektu, a API JSON 400 dla złego formatu. Przykłady: trasa statyczna `GET /schedule`, parametr ścieżki `GET /collection/{id}`, parametr zapytania `GET /collection?q=sosna&category=conifer`, `GET /studio?style=moyogi`. Pełna lista tras jest w `public/index.php`; najważniejsze opisuje tabela „Funkcje” poniżej, a endpointy JSON sekcja „API JSON (Fetch)”.

## Funkcje

| Obszar | Trasa | Dostęp | Co robi |
|---|---|---|---|
| Strona startowa | `/` | publiczny | Przewodnik: szybka ocena ryzyka, najczęstsze błędy, protokół pierwszej pomocy, style formowania, pytania o aplikację i pielęgnację (`/#pytania`) |
| Pliki dla robotów | `/robots.txt`, `/sitemap.xml` | publiczny | Reguły dla wyszukiwarek i botów AI oraz mapa witryny; adresy z `APP_URL`. Meta, adresy kanoniczne i dane strukturalne opisuje [`docs/seo.md`](docs/seo.md) |
| Logowanie | `/login` | gość | Logowanie loginem lub e-mailem, komunikaty o błędach |
| Rejestracja | `/register` | gość | Założenie konta hodowcy (walidacja, hasło hashowane); konto aktywuje link wysłany e-mailem |
| Potwierdzenie e-maila | `/verify-email` | wszyscy | „Sprawdź skrzynkę” po rejestracji, obsługa linku aktywacyjnego (24 h, jednorazowy), ponowna wysyłka (raz na minutę) |
| Wylogowanie | `POST /logout` | zalogowany | Menu konta w nagłówku; niszczy sesję i wygasza ciasteczko `KOMOREBI_SID` |
| Profil | `/profile`, `/profile/edit` | zalogowany | Portret ze słojami za lata z bonsai, skąd jest hodowca, opis, doświadczenie, gatunki i drzewka od najstarszego; edycja z podglądem zdjęcia. Domyślnie widzi go tylko właściciel. Login, e-mail i hasło nie są tu zmieniane |
| Hodowcy | `/keepers`, `/keepers/{id}` | zalogowany | Osoby, które włączyły „Pokaż mój profil innym hodowcom”, od najdłuższego stażu, i ich profile z własnymi drzewkami. Bez loginu, e-maila, stanowiska drzewek i zabiegów; zdjęcia są pokazywane bez metadanych (GPS). Ukryty profil daje 404 |
| Administracja | `/admin/users` | rola `admin` | Lista kont (`?q=` szukanie po loginie, imieniu i e-mailu, `?role=`), liczba drzewek i czujników z widoku `user_overview`, zmiana roli, blokada i odblokowanie, usuwanie konta z jego zdjęciami, dziennik ostatnich 20 zmian. Użytkownik bez roli dostaje 403, gość 401 lub przekierowanie na logowanie |
| Moja Kolekcja | `/collection` | zalogowany | Panel kolekcji: filtry (iglaste/liściaste/do podlania) i wyszukiwarka na żywo, podlewanie, dziennik obserwacji, nadchodzące zabiegi, przycisk „Dodaj drzewko” (maks. 12 okazów) |
| Nowe drzewko | `/collection/new` | zalogowany | Formularz własnego okazu: nazwa, gatunek, rodzaj, styl, wiek, donica i opcjonalne zdjęcie; błędy przy polach, działa bez JS |
| Karta okazu | `/collection/{id}` | zalogowany | Paszport drzewka: stan na dziś, podlanie z animowanym paskiem, rok drzewka z terminami zabiegów dla gatunku, harmonogram okazu na 7 dni z odhaczaniem i planowaniem własnych zabiegów na dowolny dzień, czujnik wilgotności, galeria zdjęć z pełną datą dodania w aplikacji, skan kondycji okazu (nowe lub zapisane zdjęcie, przyczyna, kroki z przyciskiem „Dodaj do harmonogramu”, postępy względem poprzedniego skanu), druk i udostępnianie, usuwanie z kolekcji z potwierdzeniem (404 dla nieznanego id) |
| Studio Formowania | `/studio` | zalogowany | Warsztat: model 3D wybranego drzewka z kolekcji zbudowany z jego zdjęcia (odczyt pnia, ulistnienia, donicy i kolorów w przeglądarce, z ręczną poprawką punktów), wyginanie gałęzi i pnia, skracanie, prześwietlanie, usuwanie, jin, wskazówki liczone z modelu, zapis na koncie i plan w harmonogramie w dobrym miesiącu gatunku. Niżej wiedza: 5 stylów klasycznych z rysunkami, kalendarz zabiegów 4 gatunków (`?style=`, `?species=`), kalkulator grubości drutu, wzorzec kąta owijania |
| Klinika | `/clinic` | zalogowany | Skaner zdjęcia: model wizyjny (Ollama) ogląda drzewko, rozpoznaje przesuszenie, przelanie, szkodniki lub niedobór składników, podaje pewność, co widać i co zrobić (kroki trafiają do harmonogramu); opis „co się ostatnio działo z drzewkiem” poprawia wybór przyczyny; skan można przypisać do okazu z kolekcji (trafia na jego kartę i jest porównywany z poprzednim skanem tego okazu); historia skanów, a po kliknięciu strona skanu (`/clinic/scans/{id}`) z wynikiem, zdjęciem z lupą, ponowną oceną tego samego zdjęcia i usuwaniem; konsultant (model z Ollama znający Twoją kolekcję i ostatni skan, rozmowa zapisuje się na koncie, awaryjnie baza porad); protokół ratunkowy, filtr archiwum |
| Harmonogram | `/schedule` | zalogowany | Tydzień ze strzałkami (animowane przesuwanie, gest przeciągnięcia, „Dziś”), zadania dnia z odhaczaniem, własne zabiegi z wyborem drzewka z kolekcji, okna sezonowe (sekki) |
| Powiadomienia | dzwonek w pasku górnym | zalogowany | Panel powiadomień liczonych z danych (podlewanie, zadania, okna sezonowe), oznaczanie jako przeczytane |
| Motyw jasny/ciemny | przycisk w nagłówku i pasku górnym | wszyscy | `data-theme` na `<html>`; wybór zapisany w `localStorage` (klucz `komorebi-theme`) i w ciasteczku `theme` (`POST /theme`, dla stron bez JS); pierwszy wybór zgodny z `prefers-color-scheme`. Krótki skrypt w `<head>` ustawia motyw przed narysowaniem strony (bez FOUC) |

Niezalogowany użytkownik wchodzący na stronę aplikacji jest przekierowywany na `/login`.

Strona startowa ma kalkulator ryzyka utraty turgoru liczony na żywo. Nawigacja, zapisy i filtry działają także bez JavaScriptu (formularze i linki z przeładowaniem); model drzewka i kalkulatory w Studio oraz kalkulator ryzyka wymagają JS. Każdy `POST` wymaga tokenu CSRF. Przejścia między stronami korzystają z View Transitions API.

## API JSON (Fetch)

Przeglądarka rozmawia z serwerem przez `fetch` bez przeładowania strony. Zapisy (`POST`) wysyłają formularz z tokenem CSRF w nagłówku `X-CSRF-Token` i dostają JSON `{ok, message, ...}`; odczyty to osobne endpointy `GET`:

| Endpoint | Kto | Odpowiedź | Statusy | Gdzie użyty |
|---|---|---|---|---|
| `GET /api/collection?q=&limit=` | zalogowany | `{ok, query, total, items: [{id, name, commonName, species, style, status, statusLabel, thirsty, url, photo}]}` | 200, 400, 401 | Wyszukiwarka w pasku górnym: podpowiedzi na żywo (ładowanie, brak wyników, błąd z ponowieniem, klawiatura) |
| `GET /api/collection/{id}` | zalogowany | `{ok, item, moisture}` | 200, 400, 401, 404 | Odczyt jednego okazu |
| `GET /api/register/check?login=&email=` | wszyscy | `{ok, login: {value, valid, available, message}, email: {...}}` | 200, 400, 429 | Rejestracja: „Login wolny” albo „Ten login jest już zajęty” przed wysłaniem formularza |
| `POST /collection/{id}/care`, `POST /schedule/tasks`, `POST /admin/users/{id}/role` i inne zapisy | zalogowany | `{ok, message, ...}` | 200, 401, 403, 404, 419, 422 | Podlewanie, zadania, panel administratora bez przeładowania |

Bez JavaScriptu te same funkcje działają przez zwykłe formularze i linki (`/collection?q=`).

## Konta demonstracyjne i role

| Login | Hasło | Rola | Co może |
|---|---|---|---|
| `admin` | `admin` | `admin` | Wszystko, co użytkownik, oraz panel `/admin/users`: role, blokady, usuwanie kont, dziennik zmian |
| `hodowca` | `hodowca` | `user` | Własna kolekcja, Klinika, Studio, Harmonogram; `/admin/users` zwraca 403 |

Konta są zapisywane w bazie PostgreSQL (usługa `db`, tabele `users` i `user_species`). Hasła przechowujemy wyłącznie jako skrót Argon2id (`password_hash`), e-mail i login są unikalne bez względu na wielkość liter. Rola jest w kolumnie `users.role` i backend sprawdza ją przy każdej akcji panelu (`AppController::requireAdmin()`), a nie tylko ukrywa link. Sesja: ciasteczko `KOMOREBI_SID` (`HttpOnly`, `SameSite=Lax`, `Secure` przy HTTPS), nowy identyfikator po zalogowaniu, wygaśnięcie po 2 h bezczynności lub 12 h od logowania, `Cache-Control: no-store` na stronach zalogowanego. Schemat (`docker/db/01-schema.sql`) i migracja `07-roles.sql` tworzą się automatycznie przy pierwszym starcie bazy razem z kontami demonstracyjnymi, które należy usunąć przed wdrożeniem produkcyjnym. Dane bazy leżą w wolumenie `pg-data`, więc przetrwają `docker compose down`. Przykładowe okazy 1-4 są demonstracyjne (`src/Repository/DemoTreeRepository.php`); drzewka dodane przez użytkownika są w tabeli `trees` (dodawanie, karta okazu, edycja pod `/collection/{id}/edit`, usuwanie).

## Security Bingo

Karta 5x5 z laboratorium 12: zaznaczone 25 z 25 pól. Pełne dowody (pliki, linie i komendy `curl` do pokazania każdego pola) są w [docs/security.md](docs/security.md).

| Pole | Jak | Dowód |
|---|---|---|
| Hashowanie haseł Argon2id | `password_hash(..., PASSWORD_ARGON2ID)`, rehash starszych hashy przy logowaniu | `src/Service/AuthService.php` (`HASH_ALGORITHM`, `register()`, `attempt()`) |
| Zapytania parametryzowane | PDO `prepare()` + parametry, `ATTR_EMULATE_PREPARES => false`, do SQL sklejane tylko stałe | `src/Repository/*`, `src/Repository/Database.php` |
| Walidacja wejścia po stronie serwera | reguły loginu, e-maila, hasła, identyfikatorów; JS tylko pomaga | `src/Service/RegistrationRules.php`, `AuthController::store()`, `ctype_digit` w kontrolerach |
| Kodowanie wyjścia (XSS) | `htmlspecialchars(ENT_QUOTES, 'UTF-8')` przy każdym `<?=`, `textContent` w JS | `public/views/**` (`$e`), `public/js/*` |
| CSRF | token sesji, pole `_csrf` lub nagłówek `X-CSRF-Token`, 419 bez tokenu | `src/Service/Csrf.php`, `AppController::requireCsrf()` |
| Ciasteczko HttpOnly, SameSite, Secure | `KOMOREBI_SID`, `use_strict_mode`, tylko ciasteczka | `public/index.php` (`session_set_cookie_params`) |
| Regeneracja ID sesji | `session_regenerate_id(true)` po logowaniu | `AuthService::signIn()`, `Session::regenerate()` |
| Wygasanie sesji | 2 h bezczynności, 12 h od logowania | `AuthService::IDLE_TIMEOUT`, `ABSOLUTE_LIFETIME`, `currentUser()` |
| Wylogowanie niszczy sesję | `POST /logout` z CSRF, `session_destroy()` i wygaszenie ciasteczka | `AuthController::logout()`, `Session::destroy()` |
| Autoryzacja po stronie serwera | gość 401 (lub przekierowanie), brak roli 403, dane filtrowane po `user_id` | `AppController::requireLogin()`, `requireAdmin()` |
| Role | `users.role` (`user`, `admin`) czytana z bazy przy każdym żądaniu | `docker/db/07-roles.sql`, `AdminController`, `UserAdministration` |
| Ochrona przed open redirect | tylko ścieżki wewnętrzne, bez `//` i nowych linii | `AppController::redirect()`, `AuthController::nextPath()` |
| Bezpieczny upload | 2 MB, lista rozszerzeń jpg/jpeg/png/webp, MIME z `finfo`, 6000 px, losowa nazwa, ścisły regex w `path()` | `src/Service/MediaStorage.php` (`validate()`, `store()`, `path()`) |
| Pliki poza `public/` | `storage/uploads/{userId}/`, serwowane tylko właścicielowi | `MediaStorage`, `MediaController::show()` |
| Limit prób logowania | 5 błędów na login lub e-mail w 15 min (100 na IP jako ochrona przed zalewem), potem 429 z `Retry-After` | `src/Service/LoginThrottle.php`, `LoginAttemptRepository`, `docker/db/09-login-attempts.sql` |
| Limit zapytań API | `/api/register/check`: 20 na sesję i 20/min na IP w nginx; czujnik co 30 s | `RegistrationApiController`, `docker/nginx/nginx.conf` (`limit_req`) |
| Nagłówki bezpieczeństwa i CSP | CSP z nonce na żądanie, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` | `src/Service/SecurityHeaders.php`, `docker/nginx/security-headers.conf` |
| Brak sekretów w repozytorium | `.env` ignorowany, w repo tylko `.env.example` | `.gitignore`, `.env.example` |
| Błędy bez szczegółów | `display_errors = Off`, wyjątek do logu, użytkownik widzi stronę 500/503 | `docker/php/security.ini`, `public/index.php` (`catch`) |
| Ochrona przed enumeracją kont | jeden komunikat logowania, `password_verify` na atrapie, ta sama odpowiedź ponownej wysyłki linku | `AuthService::attempt()` (`DUMMY_HASH`), `VerificationController::resend()` |
| Jednorazowe tokeny e-mail | 32 losowe bajty, w bazie SHA-256, 24 h, potwierdzają adres tylko raz | `src/Service/EmailVerification.php`, `docker/db/03-email-verification.sql` |
| Tokeny urządzeń jako skrót | token czujnika widoczny raz, w bazie SHA-256 | `src/Repository/SensorRepository.php`, `docker/db/05-sensors.sql` |
| Transakcje i blokady wierszy | `beginTransaction()` + `SELECT … FOR UPDATE` | `UserStateRepository`, `AdminRepository::mutate()`, `TreeRepository` |
| Dziennik zmian administratora | wpis w `admin_actions` w tej samej transakcji co zmiana | `docker/db/08-admin-audit.sql`, `AdminRepository` |
| `nosniff` i `no-store` | `X-Content-Type-Options: nosniff`, `Cache-Control: no-store` dla stron zalogowanego | `docker/nginx/security-headers.conf`, `AppController::preventCaching()`, `MediaController` |

## Uruchomienie

Na nowym urządzeniu potrzebne są tylko Git i Docker (Docker Desktop albo Docker Engine z Compose); PHP, Composer, PostgreSQL i Nginx działają w kontenerach.

```bash
git clone https://github.com/wiksas/wdpai-project.git
cd wdpai-project
docker compose up --build -d server php db mailpit cron
```

Aplikacja: `http://localhost:8080`, skrzynka z mailami aktywacyjnymi: `http://localhost:8025`. Baza przy pierwszym starcie sama wykonuje `docker/db/*.sql` i zakłada konto demonstracyjne. Podgląd bazy: pgAdmin (`docker compose up -d pgadmin-wdpai`, potem `http://localhost:5050`, `admin@example.com` / `admin`) albo `docker compose exec db psql -U wdpai_user -d wdpai_db`. Usługi są wymienione z nazwy, żeby nie pobierać Ollamy (kilka GB), gdy skaner nie jest potrzebny; samo `docker compose up -d` uruchamia wszystko, także na komputerze bez karty graficznej.

Plik `.env` jest opcjonalny: `docker-compose.yaml` ma wartości domyślne dla wszystkich zmiennych (baza `wdpai_db`, użytkownik `wdpai_user`, hasło `wdpai_password`, porty 8080/5433/8025/5050). Żeby coś zmienić (np. zajęty port albo inne hasło), skopiuj wzór `cp .env.example .env` i popraw wartości; `.env` nie trafia do repozytorium. Hasło bazy działa tylko przy pierwszym starcie pustego wolumenu `pg-data`, później zmiana w `.env` wymaga `docker compose down -v` (usuwa dane). Zmieniając `APP_PORT`, zmień też `APP_URL`, bo inaczej linki w mailach poprowadzą pod stary port.

Autoloader Composera (`vendor/`) jest w repozytorium, więc po sklonowaniu nic nie trzeba instalować. Projekt nie ma zewnętrznych zależności, a autoloader to zwykłe PSR-4, więc nowe klasy w `src/` ładują się bez przebudowy. Po zmianie mapowania w `composer.json` wygeneruj go ponownie i zacommituj:

```bash
docker compose exec php composer dump-autoload
```

Jeśli wolumen bazy już istniał przed dodaniem schematu lub migracji, wykonaj pliki ręcznie w kolejności (są idempotentne):

```bash
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/01-schema.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/02-login-format.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/03-email-verification.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/04-user-state.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/05-sensors.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/06-trees.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/07-roles.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/08-admin-audit.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/09-login-attempts.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/10-tree-location.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/11-cron.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/12-sensor-readings-key.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/13-user-language.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/14-user-profile.sql
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/15-public-profile.sql
```

`02-login-format.sql` nadaje kontom założonym przed dodaniem pola „Login” login z części adresu e-mail przed `@` (przy kolizji z numerem na końcu) i dodaje regułę formatu loginu. `03-email-verification.sql` dodaje potwierdzanie adresu e-mail; istniejące wtedy konta uznaje za potwierdzone. `04-user-state.sql` tworzy tabelę `user_state`: cały stan konta (własne drzewka, zabiegi, skany, zdjęcia, dziennik, rozmowa z konsultantem) leży w bazie, więc przetrwa restart kontenerów. `05-sensors.sql` tworzy tabele `sensors` i `sensor_readings` (czujniki wilgotności i ich odczyty). Aplikacja sama zakłada tabele z migracji 04 i 05 oraz importuje stare pliki `storage/state/user-{id}.json` przy pierwszym użyciu konta. Zdjęcia zostają w `storage/uploads/`. Wolumen `pg-data` znika dopiero po `docker compose down -v`.

## Czujnik wilgotności

Do okazu można dodać czujnik wilgotności podłoża (karta okazu, sekcja „Czujnik wilgotności”). Urządzenie wysyła surowy odczyt na `POST /api/sensor/readings` z tokenem, a po kalibracji (suche = 0%, mokre = 100%) świeży odczyt zastępuje wilgotność startową okazu i wpływa na status, listę zabiegów i powiadomienia. Co kupić, jak podłączyć ESP32 i szkic z kodem: `docs/czujnik-wilgotnosci.md`. Aplikację sprawdziłem na odczytach wysyłanych `curl`-em, nie na fizycznym czujniku.

## Skaner zdjęć i konsultant (Ollama)

Skaner używa modelu wizyjnego z usługi `ollama` (domyślnie `qwen2.5vl:7b`, zmiana przez `VISION_MODEL` w `.env`). Model odpowiada tylko „tak/nie” na pytania o to, co widać na zdjęciu; przyczynę i zalecenia wyprowadza z tych odpowiedzi reguła w `App\Service\PlantVision`. Wynik jest podpowiedzią, nie diagnozą. Przy pierwszym uruchomieniu pobierz model (ok. 6 GB):

```bash
docker compose up -d ollama
docker compose exec ollama ollama pull qwen2.5vl:7b
docker compose exec ollama ollama pull gemma3:4b
```

Bez dodatkowej konfiguracji Ollama liczy na procesorze, więc działa na każdym komputerze, ale analiza zdjęcia trwa znacznie dłużej (Nginx czeka na nią do 180 s, `fastcgi_read_timeout`). Na komputerze z kartą NVIDIA (sterownik i NVIDIA Container Toolkit; Docker Desktop na Windows ma go w WSL 2) dopisz do `.env`:

```bash
COMPOSE_PATH_SEPARATOR=:
COMPOSE_FILE=docker-compose.yaml:docker-compose.gpu.yaml
```

Wtedy każde `docker compose …` dołącza `docker-compose.gpu.yaml`, który rezerwuje GPU dla Ollamy (analiza trwa kilka sekund). Bez karty NVIDIA tych linii nie dodawaj: start kończy się błędem `nvidia-container-cli: initialization error`. Gdy Ollama nie działa lub brakuje modelu, skaner pokazuje samą analizę barwy z przeglądarki.

Konsultant w Klinice rozmawia innym modelem (`CHAT_MODEL`, domyślnie `gemma3:4b`, ok. 3 GB): zna kolekcję i ostatni skan użytkownika, pamięta rozmowę (zapis na koncie) i opiera się na poradach z `ClinicKnowledge`. Na karcie 8 GB oba modele nie mieszczą się naraz, więc przy przełączaniu między zdjęciem a rozmową pierwsza odpowiedź trwa kilkanaście sekund dłużej.

### Ollama na innym komputerze

Zapytania Kliniki (skaner i konsultant) mogą iść do Ollamy na innym komputerze, np. stacjonarnym z kartą graficzną, a laptop nie musi wtedy uruchamiać ani pobierać modeli. Na komputerze z Ollamą działa usługa `ollama` z tego repozytorium (`docker compose up -d ollama`, modele pobrane); port 11434 jest wystawiony na wszystkich interfejsach. Na laptopie dopisz do `.env` adres tego komputera i przeładuj kontener PHP:

```bash
OLLAMA_URL=http://100.73.95.84:11434
docker compose up -d php
```

Adres z Tailscale (`100.x.x.x`) działa także poza domem i tylko dla urządzeń z Twojej sieci Tailscale; adres z sieci lokalnej (np. `192.168.1.100`) tylko w tej samej sieci. Ollama nie ma uwierzytelniania, więc nie wystawiaj portu 11434 do internetu (przekierowanie portu na routerze): każdy mógłby używać Twojej karty. Komputer z Ollamą musi być włączony; gdy nie odpowiada, skaner pokazuje analizę barwy, a konsultant odpowiada z bazy porad.

## Poczta i potwierdzanie konta

Po rejestracji konto jest nieaktywne, dopóki użytkownik nie kliknie linku z e-maila; logowanie przed potwierdzeniem pokazuje komunikat i przycisk ponownej wysyłki. Link działa 24 godziny i potwierdza adres raz (kolejne kliknięcie tylko prowadzi do logowania), a w bazie (`email_verifications`) leży tylko skrót SHA-256 tokenu. Ponowna wysyłka unieważnia poprzedni link i nie zdradza, czy konto istnieje.

Wiadomości przychodzą po polsku albo po angielsku, w języku zapisanym na koncie (`users.language`). Ustawia go rejestracja, przełącznik języka i logowanie w przeglądarce, w której język był wybrany. Teksty są w `lang/pl/email.php` i `lang/en/email.php`.

Wygląd wiadomości (logo, kolory marki, wersja tekstowa) jest w `App\Service\EmailTemplate`, a wysyła je `App\Service\Mailer` przez SMTP. W Dockerze odbiera je Mailpit: nic nie wychodzi na zewnątrz, a skrzynka testowa jest pod `http://localhost:8025`. Konfiguracja w `.env` / `docker-compose.yaml`: `APP_URL` (adres w linkach), `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM`. Prawdziwy serwer pocztowy wymagałby dodania TLS i uwierzytelniania SMTP.

## Zadanie CRON i wysyłka e-mail

Usługa `cron` (ten sam obraz co `php`, busybox `crond`, strefa `Europe/Warsaw`) uruchamia `bin/cron.php` według `docker/cron/crontab`:

| Kiedy | Polecenie | Co robi |
|---|---|---|
| co godzinę (minuta 5) | `php /app/bin/cron.php cleanup` | usuwa wygasłe linki aktywacyjne (`email_verifications`) i próby logowania starsze niż doba (`login_attempts`) |
| codziennie 7:30 | `php /app/bin/cron.php reminders` | wysyła e-mail „Drzewka czekają na podlanie” do potwierdzonych, niezablokowanych kont z drzewkami do podlania |

Ponowne uruchomienie jest bezpieczne: przypomnienie najpierw rezerwuje wiersz `reminder_log (user_id, sent_on)`, więc jedno konto dostaje najwyżej jeden e-mail dziennie, a przy błędzie SMTP rezerwacja jest cofana i następne uruchomienie spróbuje ponownie. Każde uruchomienie zapisuje wynik w tabeli `cron_runs` i w `storage/logs/cron.log` (kod wyjścia 1 przy błędzie).

Jak przetestować bez czekania na harmonogram:

```bash
docker compose up -d cron
docker compose exec cron php /app/bin/cron.php          # sprzątanie i przypomnienia; wiadomości w Mailpit: http://localhost:8025
docker compose exec cron php /app/bin/cron.php reminders  # drugi raz tego samego dnia: 0 wysłanych
docker compose exec cron crontab -l                       # aktywny harmonogram
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "select * from cron_runs order by id desc limit 5"'
```

## Filmy i mapa stanowiska

- **Filmy w galerii okazu:** na karcie okazu „Dodaj zdjęcie lub film” przyjmuje też MP4 lub WebM do 20 MB (typ sprawdzany przez `finfo`, rozszerzenie z listy). `GET /media/{nazwa}` wysyła plik strumieniowo: obsługuje nagłówek `Range` (206 Partial Content, 416 poza plikiem), więc przewijanie filmu nie pobiera całości. Limity: `MediaStorage::MAX_VIDEO_BYTES`, `upload_max_filesize` w `docker/php/security.ini` i `client_max_body_size` w nginx.
- **Mapa stanowiska:** własny okaz może mieć opcjonalną lokalizację (szerokość i długość geograficzna zapisywane z dokładnością 3 miejsc po przecinku, czyli ok. 100 m; przycisk „Użyj mojej lokalizacji”). Karta okazu pokazuje wtedy mapę OpenStreetMap (ramka dozwolona w CSP przez `SecurityHeaders::FRAME_SOURCES`). Migracja: `docker/db/10-tree-location.sql`.

## Zmienne środowiskowe

Rozwój: `.env.example` (aplikacja działa też bez `.env`, wartości domyślne są w `docker-compose.yaml`). Produkcja: `.env.production.example`. Plik `.env` nie trafia do repozytorium.

| Zmienna | Rozwój | Produkcja | Znaczenie |
|---|---|---|---|
| `APP_PORT`, `POSTGRES_PORT`, `MAILPIT_PORT`, `PGADMIN_PORT` | 8080, 5433, 8025, 5050 | nieużywane (tylko 80/443) | porty na komputerze |
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | wdpai_db, wdpai_user, wdpai_password | wymagane | baza PostgreSQL |
| `APP_URL` | http://localhost:8080 | wymagane, `https://…` | linki w e-mailach, mapa witryny, ciasteczko `Secure` |
| `APP_DOMAIN` | nie | wymagane | domena certyfikatu (Caddy) |
| `MAIL_FROM` | no-reply@komorebi.local | wymagane | nadawca e-maili |
| `SMTP_RELAYHOST`, `SMTP_USERNAME`, `SMTP_PASSWORD` | nie (Mailpit) | wymagane | dostawca SMTP dla przekaźnika `smtp-relay` |
| `OLLAMA_URL`, `VISION_MODEL`, `CHAT_MODEL` | http://ollama:11434, qwen2.5vl:7b, gemma3:4b | opcjonalne | modele Kliniki |
| `PGADMIN_*` | admin@example.com / admin | nieużywane | pgAdmin |
| `COMPOSE_FILE` | opcjonalnie GPU | `docker-compose.yaml:docker-compose.prod.yaml` | pliki Compose bez `-f` |

## Import bazy i dane demonstracyjne

Plik [`database/komorebi.sql`](database/komorebi.sql) odtwarza schemat (tabele, klucze, ograniczenia, widok `user_overview`) i dane demonstracyjne: konta `admin` / `admin` (rola admin) i `hodowca` / `hodowca` (rola user) oraz jedno drzewko konta `hodowca` ze stanowiskiem. Hasła są jawne i służą tylko do pokazu; plik nie zawiera danych prawdziwych użytkowników ani sekretów.

```bash
# import do nowej, pustej bazy w kontenerze db
docker compose exec -T db sh -c 'createdb -U "$POSTGRES_USER" komorebi_demo'
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d komorebi_demo -v ON_ERROR_STOP=1' < database/komorebi.sql
# wygenerowanie pliku od nowa (jednorazowy kontener PostgreSQL 16, migracje docker/db/*.sql, sprawdzenie importu)
sh bin/export-db.sh
```

Przy zwykłym `docker compose up` baza zakłada się sama z `docker/db/*.sql` (te same konta demonstracyjne).

## Testy

Testy jednostkowe logiki backendu (bez bazy i sieci) uruchamia własny runner bez zależności zewnętrznych:

```bash
docker compose exec php php tests/run.php     # albo: docker compose exec php composer test
```

Runner wypisuje wynik każdego testu i podsumowanie (100 testów, 416 asercji); kod wyjścia 1 oznacza niezaliczony test. Pokryte: reguły rejestracji, nagłówek Range przy strumieniowaniu, odmiana i parsowanie dat, modele User i Tree, diagnoza Kliniki (PlantVision), zabiegi drzewka w harmonogramie, polityka CSP, limit prób logowania i tokeny CSRF; każdy z przypadkami poprawnymi i niepoprawnymi. Szczegóły: [docs/tests.md](docs/tests.md).

## Raport WCAG

Audyt dostępności (WCAG 2.1 AA) z 2026-12-11: Lighthouse 13.8.0 (kategoria Accessibility) i axe-core 4.14.1 w Chrome 158, 10 stron (`/`, `/login`, `/register`, `/collection`, `/collection/1`, `/collection/new`, `/studio`, `/clinic`, `/schedule`, `/admin/users`) w motywie jasnym i ciemnym, na desktopie (1440×900) i telefonie (360 px), razem 40 przebiegów.

**Wynik:** przed poprawkami trzy strony miały 96–97 punktów (`/collection`, `/collection/1`, `/schedule`), a axe zgłosił 168 naruszeń; po poprawkach wszystkie 40 przebiegów ma **100 punktów i 0 naruszeń axe**. Przejście klawiaturą (Tab, Enter, Spacja, Escape, strzałki) na 5 stronach: każdy element ma widoczny fokus, menu i dzwonek zamykają się Escape, bez pułapki fokusu. Nie testowano z prawdziwym czytnikiem ekranu.

![Lighthouse i axe przed i po poprawkach](docs/screenshots/wcag-axe-summary.png)

Poprawione problemy:
- **Kontrast (1.4.3):** animacje odsłaniania przy przewijaniu zaczynały od przezroczystości, więc tekst pod zgięciem miał kontrast 1,2–4,4:1. Sekcje wjeżdżają teraz samym ruchem, bez rozjaśniania.
- **Nazwa zgodna z etykietą (2.5.3):** znak KOMOREBI i dni tygodnia w harmonogramie miały `aria-label` bez widocznego tekstu. Nazwa jest teraz ukrytym wizualnie tekstem w linku.
- **Unikalne punkty orientacyjne:** dwie nawigacje „Po zalogowaniu” na stronie głównej; nawigacja w treści ma własną nazwę.
- **Zagnieżdżone kontrolki (4.1.2):** rysunek w Studio (`role="img"`) ukrywał przyciski gałęzi przed czytnikiem; teraz jest grupą.
- **Pomijanie bloków (2.4.1):** link „Przejdź do treści” we wszystkich układach.
- **Widoczny fokus (2.4.7):** wyszukiwarka dostała ten sam pierścień fokusu co reszta kontrolek.

Pełny raport z tabelą wyników, checklistą klawiatury i znanymi brakami: [docs/wcag.md](docs/wcag.md).

## Tłumaczenia (PL / EN)

Cała aplikacja działa po polsku i po angielsku: strony publiczne, logowanie i rejestracja, strony po zalogowaniu (kolekcja, karta okazu, Klinika, Studio, harmonogram, powiadomienia, administracja), komunikaty i strony błędów. Dane wpisane przez użytkownika (nazwy drzewek, notatki, dziennik) nie są tłumaczone.

- Teksty leżą w katalogach, a nie w widokach i kontrolerach: `lang/pl.php` i `lang/en.php` (strony publiczne, wspólne elementy, błędy) oraz katalogi obszarów aplikacji `lang/pl/<obszar>.php` i `lang/en/<obszar>.php`, dostępne pod kluczem obszaru (np. `lang/en/collection.php` -> `collection.card.title`). Czyta je `App\Service\Translator` (parametry `{nazwa}`, liczba mnoga przez `count`; brakujący klucz w EN bierze tekst polski). Daty (`PolishDate`) też mówią w wybranym języku.
- Język wybiera przełącznik PL / EN (nagłówek, stopka, strony logowania, menu konta). Formularz `POST /lang` zapisuje ciasteczko `lang` na rok i działa bez JavaScriptu. Domyślny język to polski.
- Tłumaczone są także komunikaty walidacji i błędów: serwera (rejestracja, logowanie z limitem prób, `/api/register/check`, 419 CSRF, strony błędów) i przeglądarki (skrypty czytają gałąź `js` katalogów przez `Komorebi.t()`, a teksty obszarów przez `Komorebi.t('<obszar>.klucz')`).

## Deploy

Produkcja: `sh bin/deploy.sh` z plikiem `.env` na podstawie `.env.production.example`. Kod jest skopiowany do obrazów (bez montowania katalogu projektu), na zewnątrz działa tylko Caddy z automatycznym certyfikatem HTTPS, baza, Mailpit i pgAdmin nie mają opublikowanych portów, przesłane pliki są w wolumenie `app-storage`, a poczta idzie przez przekaźnik Postfix do dostawcy SMTP (`Mailer` aplikacji nie obsługuje TLS ani logowania SMTP). Skrypt najpierw startuje samą bazę i blokuje konta demonstracyjne, dopiero potem uruchamia całą aplikację. Ollama w produkcji jest wyłączona, włącza ją `COMPOSE_PROFILES=ai`. Instrukcja krok po kroku (darmowy serwer Oracle Cloud, zmienne, migracje, kopie zapasowe, aktualizacja): [docs/deploy.md](docs/deploy.md).

Adres publiczny: <https://komorebi-bonsai.duckdns.org> (konta demonstracyjne są tam zablokowane, działają tylko lokalnie).
