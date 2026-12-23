# AGENTS.md

Ten plik jest przewodnikiem dla agentow AI pracujacych w tym repozytorium. Przed wprowadzeniem zmian przeczytaj go razem z `README.md` i sprawdz aktualny stan kodu. Przy pracy nad wygladem przeczytaj tez `DESIGN.md` (kierunek wizualny, paleta, typografia, powody decyzji), a potem zasady antislop jako filtr. Nie zakladaj, ze opisana funkcja istnieje, dopoki nie potwierdzisz tego w plikach projektu.

## Cel projektu

To edukacyjna aplikacja webowa napisana w czystym PHP 8.3. Korzysta z lekkiej, samodzielnie zaimplementowanej architektury MVC, bez frameworka PHP. Aplikacja dziala w kontenerach Nginx i PHP-FPM uruchamianych przez Docker Compose.

Aktualnie aplikacja obsluguje:

- strone glowna pod `/` (publiczna),
- logowanie, rejestracje i wylogowanie pod `/login`, `/register` i `/logout` (konta demonstracyjne `admin` / `admin` z rola `admin` i `hodowca` / `hodowca` z rola `user`),
- panel administratora pod `/admin/users` (tylko rola `admin`): lista kont z wyszukiwaniem, zmiana roli, blokada i usuwanie konta, dziennik zmian (`admin_actions`),
- po zalogowaniu: panel kolekcji pod `/collection`, formularz wlasnego drzewka pod `/collection/new`, karte okazu pod `/collection/{id}` i edycje wlasnego okazu pod `/collection/{id}/edit` (przykladowe okazy 1-4 z `App\Repository\DemoTreeRepository`, wlasne w tabeli `trees` przez `TreeRepository`, ukryte przykladowe w stanie uzytkownika: `removedTrees`; `CollectionService::add()`/`update()`/`remove()`, limit `CAPACITY`), studio formowania z modelem 3D drzewka ze zdjecia pod `/studio`, klinike pod `/clinic` i harmonogram pod `/schedule`; gosc jest przekierowywany na `/login`,
- profil hodowcy pod `/profile` i jego edycja pod `/profile/edit` (`ProfileController`, walidacja `App\Service\ProfileInput`, kolumny `location`, `bio`, `bonsai_since`, `avatar` w `users` z `docker/db/14-user-profile.sql`); awatar w menu wstawia `components/avatar.html.php`,
- hodowcy pod `/keepers` i `/keepers/{id}` (`KeeperController`, widok `profile` z `$isOwner = false`): tylko konta z `users.is_public` (`docker/db/15-public-profile.sql`, domyslnie wylaczone), tylko dla zalogowanych. Nie dodawaj tam loginu, e-maila, stanowisk ani okazow przykladowych; cudze zdjecia wysylaj wylacznie przez `ImageMetadata::strip()`,
- motyw jasny/ciemny (przelacznik w naglowku i pasku gornym, `POST /theme`),
- odpowiedz 404 dla nieznanych tras i nieistniejacych okazow,
- pliki dla robotow `/robots.txt` i `/sitemap.xml` (`SeoController`, adresy z `APP_URL`) oraz sekcje „Pytania” (`/#pytania`) na stronie glownej z danymi strukturalnymi.

## Stack technologiczny

- PHP 8.3 z `declare(strict_types=1)`
- Composer i autoloading PSR-4
- Nginx jako serwer HTTP
- PHP-FPM do wykonywania kodu PHP
- Docker oraz Docker Compose
- HTML i CSS bez frameworka frontendowego; czysty JavaScript (bez bundlera) jako progresywne ulepszenie

## Struktura katalogow

```text
.
├── docker/
│   ├── nginx/                 # obraz i konfiguracja Nginx
│   └── php/                   # obraz PHP-FPM i rozszerzenia PHP
├── public/                    # jedyny publicznie dostepny katalog
│   ├── css/style.css          # globalne style: tokeny, komponenty, powloka aplikacji
│   ├── css/pages/             # style pojedynczych stron (selektory z prefiksem strony, np. `.home-`) i formularzy wspolnych dla kilku stron (schedule-add, tree-picker)
│   ├── images/                # zdjecia WebP (autorzy w stopce, zasady w DESIGN.md), app/ to ekrany aplikacji na strone glowna
│   ├── js/                    # czysty JavaScript: app.js (wspolny) + skrypty stron
│   ├── index.php              # front controller i definicje tras
│   └── views/                 # szablony HTML renderowane przez kontrolery
│       ├── layouts/           # uklady stron: app (po zalogowaniu), site (publiczne), auth (logowanie, rejestracja)
│       ├── components/        # wspolne elementy ukladu: head, foot, sidebar, topbar, bottom-nav, site-header, site-footer, brand, auth-panel, user-menu, theme-toggle, notifications
│       └── partials/          # fragmenty konkretnych stron: csrf, passport-*, clinic-scans, studio-workshop, studio-diagram, season-arc (droga slonca przez 24 pory: kolekcja i harmonogram), schedule-add (formularz zabiegu: harmonogram i karta okazu), tree-picker (wybor drzewka ze zdjecia: Klinika i formularz zabiegu)
├── src/
│   ├── controllers/           # kontrolery aplikacji
│   ├── Repository/            # repozytoria: Database (PDO), konta i stan uzytkownika w PostgreSQL, dane demonstracyjne okazow
│   ├── Service/               # serwisy: Session, Csrf, Flash, AuthService, MediaStorage, Collection/Schedule/Notification/Clinic/Studio…
│   ├── Support/               # klasy pomocnicze bez zaleznosci (PolishDate, BonsaiArt: rysunki drzewek w SVG ze specyfikacji)
│   └── Routing.php            # rejestracja i obsluga tras
├── storage/                   # dane uruchomieniowe poza `public/` (state/, uploads/ — w .gitignore)
├── DESIGN.md                  # kierunek wizualny i powody decyzji projektowych
├── composer.json              # konfiguracja autoloadingu
├── docker/db/                 # schemat (01-schema.sql) i migracje (02-…sql) wykonywane przy pierwszym starcie bazy
└── docker-compose.yaml        # uslugi `server`, `php`, `db` (PostgreSQL z wolumenem `pg-data`)
```

Nie umieszczaj logiki aplikacji ani danych wrazliwych w `public/`. Ten katalog jest document rootem Nginx i sluzy tylko jako punkt wejscia oraz miejsce na widoki i zasoby publiczne.

## Architektura MVC

Projekt stosuje uproszczony przeplyw MVC:

```text
przegladarka
    -> Nginx
    -> public/index.php
    -> Routing
    -> Controller
    -> Model / serwis (gdy zostanie dodany)
    -> View
    -> odpowiedz HTML
```

### Front Controller

`public/index.php` jest jedynym punktem wejscia aplikacji. Laduje autoloader Composera, startuje sesje, rejestruje trasy, przekazuje sciezke i metode HTTP do routera oraz uruchamia widok 404, gdy zadna trasa nie pasuje.

Nowe trasy dodawaj w tym pliku w postaci (nazwa kontrolera bez przestrzeni nazw, sciezka bez wiodacego `/`):

```php
Routing::get('example', 'ExampleController', 'index');
Routing::post('example', 'ExampleController', 'store');
```

### Router

`src/Routing.php` laczy metode HTTP i sciezke URL z publiczna metoda kontrolera (`App\Controllers\<Nazwa>`). Parametry zapisane jako `{name}` sa dopasowywane do znakow `a-zA-Z0-9_.-` i przekazywane do akcji kontrolera jako `string` — akcja musi sama zwalidowac typ (np. `ctype_digit`).

Przyklad: `collection/{id}` wywoluje `CollectionController::show(string $id)`.

Router obsluguje metody GET (`Routing::get()`) i POST (`Routing::post()`); trasa jest dopasowywana tylko dla swojej metody, a brak dopasowania daje 404. Nie dodawaj logiki biznesowej do routera.

### Controller

Kontrolery znajduja sie w `src/controllers/`, uzywaja przestrzeni nazw `App\Controllers` i dziedzicza po `AppController`. Ich zadaniem jest:

- odebranie i walidacja danych wejsciowych,
- wywolanie modelu lub serwisu,
- przygotowanie danych dla widoku,
- wybranie szablonu przez `$this->render()`.

Kontroler powinien byc cienki. Nie umieszczaj w nim rozbudowanych zapytan do bazy, HTML ani stylow.

### Model

Konta uzytkownikow sa w bazie PostgreSQL (usluga `db`): `App\Repository\Database` otwiera polaczenie PDO z danymi z `.env` (zmienne `POSTGRES_*`, `DB_HOST`, `DB_PORT` przekazane do kontenera `php`), a `App\Repository\UserRepository` i `UserStateRepository` wykonuja zapytania przygotowane (`prepare` + parametry, nigdy sklejanie SQL z danymi). Schemat lezy w `docker/db/01-schema.sql` (kolejne migracje w `02-…` … `06-…`); obraz postgres wykonuje je przy pierwszym starcie pustego wolumenu `pg-data`, a na istniejacej bazie mozna je uruchomic recznie (polecenia sa idempotentne). Przykladowe okazy 1-4 (`DemoTreeRepository`) sa demonstracyjne w kodzie. Drzewka dodane przez uzytkownika leza w tabeli `trees` (`docker/db/06-trees.sql`, klucz `(user_id, id)`, numer okazu od 100 w obrebie konta): `TreeRepository` robi na nich CRUD (`findAllForUser`, `findForUser`, `insert`, `update`, `delete`) i mapuje wiersze na model `App\Model\Tree` (`Tree::fromRow()`, `toRecord()` daje rekord karty okazu w ksztalcie okazow przykladowych). Okazy z dawnego pola `customTrees` w `user_state` `CollectionService` przenosi do `trees` przy pierwszym uzyciu konta, z tymi samymi numerami. Reszta stanu uzytkownika lezy w tabeli `user_state`. Nie udawaj, ze dane demonstracyjne pochodza z bazy. Zapytania SQL trzymaj w repozytoriach, nigdy w kontrolerze. Brak polaczenia z baza (`PDOException`) `public/index.php` zamienia na strone 503 (`AppController::serverError(503)`) albo JSON 503 dla `fetch`.

Konta `UserRepository` mapuje na model `App\Model\User` (`User::fromRow()`, pola tylko do odczytu, `verified`, `species`); `AuthService` i `EmailVerification` dzialaja na obiekcie, a do widokow trafia tylko `User::toView()` (tablica `$currentUser` bez hasha hasla).

Dla nowych klas zgodnych z mapowaniem `App\` w Composerze preferuj katalogi i nazwy klas o zgodnej wielkosci liter, np.:

```text
src/Model/Project.php          -> App\Model\Project
src/Repository/ProjectRepository.php -> App\Repository\ProjectRepository
```

Po dodaniu lub przeniesieniu klas odswiez autoloader poleceniem `composer dump-autoload`.

### View

Widoki znajduja sie w `public/views/` i maja nazwy `*.html.php`. `AppController::render()` przekazuje do nich dane jako zmienne przy uzyciu `extract(..., EXTR_SKIP)` oraz `$asset()` (adres pliku z wersja).

**Uklady:** widok zawiera tylko tresc strony. Na poczatku wybiera uklad i podaje jego dane: `$layout = 'app'|'site'|'auth'`, `$mainClass` (klasy `<main>`), `$pageStyles` (nazwy plikow z `css/pages` bez rozszerzenia) i `$pageScripts` (nazwy plikow z `js/`). `render()` zapisuje wyrenderowana tresc w `$content` i wstawia ja do `layouts/<uklad>.html.php`, ktory sklada `<head>`, panel boczny, pasek gorny, dolna nawigacje i skrypty z `components/`. Nie kopiuj `<!DOCTYPE>`, `<head>` ani panelu bocznego do nowego widoku. Zmienne dla komponentow (np. `$topbarBack`, `$activeNav` z podswietlona pozycja panelu bocznego i dolnej nawigacji) ustawiaj w widoku przed koncem poczatkowego bloku PHP. Kazdy widok strony musi ustawic `$layout`.

**Powloka mobilna (do 1024 px) jest wspolna dla `app` i `site`:** pasek gorny ze znakiem i nazwa KOMOREBI (podpis 木漏れ日 znika do 480 px, nazwa dopiero do 340 px), po prawej motyw, dzwonek i awatar (gosc: motyw i „Zaloguj sie”; „Zarejestruj sie” chowa sie do 600 px), a linki sekcji sa w `components/bottom-nav.html.php`. Uklad `site` chowa wtedy wiersz linkow naglowka i dodaje stopce zapas na dolna nawigacje. Reguly obu paskow sa wspolne w sekcji 16 `style.css`; zmieniajac jeden pasek, zmien tez drugi.

Widoki odpowiadaja za prezentacje. Dozwolone sa w nich proste instrukcje warunkowe i petle, ale nie logika biznesowa, dostep do bazy ani obsluga routingu.

Kazda wartosc pochodzaca od uzytkownika lub z bazy musi byc escapowana w kontekscie HTML:

```php
<?= $e($value) ?>
```

**SEO (szczegoly i checklisty: `docs/seo.md`):** `components/head.html.php` wstawia `<title>` z `pageTitle`, `meta description` z `pageDescription` i reguly dla robotow. Strona do indeksowania podaje w kontrolerze `canonicalPath` (np. `'/'`): dostaje `index, follow, max-snippet:-1`, `<link rel="canonical">` (`AppController::appUrl()` + sciezka) i Open Graph z `images/og-komorebi.png`. Bez `canonicalPath` strona ma `noindex` (aplikacja po zalogowaniu, logowanie, bledy). Nowa strona publiczna wymaga `canonicalPath` i wpisu w `SeoController::PUBLIC_PAGES` (mapa witryny). Widok moze ustawic `$structuredData` (tablica schema.org), ktora trafia do JSON-LD w `<head>`; pytania na stronie glownej sa w jednej tablicy `$faqGroups` w `home.html.php`, ktora zasila i sekcje, i `FAQPage`. Nie dodawaj `nosnippet`, `max-snippet:0` ani `Disallow` dla botow AI. Opisy pisz konkretami (co zrobi uzytkownik, liczby z kodu), nie przymiotnikami.

## Uwierzytelnianie

- Sesja jest startowana w `public/index.php`: ciasteczko `KOMOREBI_SID` (`HttpOnly`, `SameSite=Lax`, `Secure` przy HTTPS lub `APP_URL` z `https://`), `use_strict_mode`, tylko ciasteczka. Do `$_SESSION` siega wylacznie `App\Service\Session` (uzywana przez `AuthService`, `Csrf`, `Flash`); kontrolery i widoki korzystaja z tych serwisow.
- `AuthService::signIn()` regeneruje identyfikator sesji. Sesja wygasa po 2 h bezczynnosci albo 12 h od logowania (`IDLE_TIMEOUT`, `ABSOLUTE_LIFETIME`); `currentUser()` czyta role i blokade z bazy przy kazdym zadaniu, wiec zmiana roli lub blokada dziala od nastepnego zadania. Wylogowanie (`Session::destroy()`) czysci dane, niszczy sesje i wygasza ciasteczko; strony zalogowanego maja `Cache-Control: no-store`, wiec przycisk Wstecz nie pokazuje ich po wylogowaniu.
- `AppController::render()` dodaje do kazdego widoku zmienna `$currentUser` (`null` dla goscia; tablica `id`, `name`, `login`, `email`, `role`, `isAdmin`, `initials`, `label` — bez hasha hasla).
- Strony aplikacji (`/collection`, `/collection/{id}`, `/studio`, `/clinic`, `/schedule`) zaczynaja akcje od `$this->requireLogin()`: gosc przy `GET` trafia na `/login?next=…` (po zalogowaniu wraca pod ten adres, tylko sciezki wewnetrzne), przy innym zadaniu dostaje 401 (JSON 401 dla `fetch`). Nowy kontroler aplikacji musi robic to samo.
- **Role:** `user` i `admin` w `users.role` (`User::ROLE_USER`, `User::ROLE_ADMIN`). Akcje administratora zaczynaja sie od `$this->requireAdmin()` (gosc: jak wyzej, zalogowany bez roli: 403). Ukrycie linku w widoku nie jest zabezpieczeniem; sprawdza backend. Reguly panelu (`UserAdministration`): administrator nie zmienia roli, nie blokuje i nie usuwa wlasnego konta, ostatni aktywny administrator zostaje. Kazda zmiana i jej wpis w `admin_actions` zapisuja sie w jednej transakcji (`AdminRepository`), a lista kont czyta widok `user_overview` (`docker/db/08-admin-audit.sql`). Zablokowane konto (`users.blocked_at`, `docker/db/07-roles.sql`) nie zaloguje sie (`AuthService::LOGIN_BLOCKED`, 403 dopiero po poprawnym hasle).
- Logowanie, rejestracja i wylogowanie to `AuthController`: `GET/POST /login`, `GET/POST /register`, `POST /logout`. Walidacja wejscia (login, imie, e-mail, haslo 8–128 znakow, powtorzenie hasla, zgoda) zyje w kontrolerze; zapis i logowanie robi `AuthService` (`register()`, `attempt()`, `emailTaken()`, `loginTaken()`). Logowanie przyjmuje login albo e-mail.
- Login wybiera uzytkownik przy rejestracji: zapisany malymi literami, 3–30 znakow, zaczyna sie litera, potem litery, cyfry, `.`, `_`, `-` (`AuthController::LOGIN_PATTERN`, w bazie ograniczenie `users_login_format` z `docker/db/02-login-format.sql`). Bez `@`, wiec nie myli sie z e-mailem. Zarezerwowane loginy: `AuthController::RESERVED_LOGINS`. Gdy login lub e-mail zajmie ktos w trakcie rejestracji, `UserRepository::create()` rzuca `DuplicateUserException` z nazwa pola.
- Hasla hashuje wylacznie `AuthService` przez `password_hash(..., PASSWORD_ARGON2ID)`; w bazie jest tylko hash. Przy logowaniu `password_needs_rehash()` przelicza starsze hashe (np. bcrypt konta demonstracyjnego) i zapisuje `last_login_at`. Dla nieistniejacego konta `password_verify` liczy sie na atrapie, zeby czas odpowiedzi nie zdradzal, czy e-mail istnieje. Unikalnosc loginu i e-maila (bez wielkosci liter) pilnuje indeks w bazie, takze przy rownoczesnych rejestracjach.
- Konta demonstracyjne `admin` / `admin` (id 1, rola `admin`, `01-schema.sql`) i `hodowca` / `hodowca` (rola `user`, `07-roles.sql`) sa potwierdzone. Usun je przed wdrozeniem produkcyjnym.
- **Potwierdzenie e-maila:** rejestracja nie loguje. `AuthController::store()` zaklada konto z `email_verified_at = NULL`, `EmailVerification::send()` wysyla link (`Mailer`, SMTP do Mailpit) i przekierowuje na `/verify-email` („Sprawdz skrzynke”, adres w sesji pod `VerificationController::PENDING_EMAIL`). `GET /verify-email?token=…` potwierdza adres i przenosi na `/login?login=…`; `POST /verify-email/resend` wysyla nowy link (CSRF, raz na minute, ta sama odpowiedz bez wzgledu na istnienie konta). Token: 32 losowe bajty, w bazie tylko SHA-256 (`email_verifications`, migracja `docker/db/03-email-verification.sql`), wazny 24 h, potwierdza adres raz (kolejne klikniecie: `STATUS_ALREADY`, przekierowanie na logowanie; wiersz usuwa CRON po wygasnieciu). `AuthService::attempt()` zwraca `LOGIN_OK`/`LOGIN_INVALID`/`LOGIN_UNVERIFIED` (ten ostatni dopiero po poprawnym hasle). Blad SMTP (`MailerException`) nie blokuje rejestracji: komunikat i ponowna wysylka.
- Menu konta (`components/user-menu.html.php`) i przyciski „Zaloguj sie / Zarejestruj sie” w naglowku zalezą od `$currentUser`; nie wstawiaj do widokow zdjec ani danych „na sztywno” zalogowanego uzytkownika.

## Tlumaczenia (PL / EN)

- Cala aplikacja jest dwujezyczna (polski domyslny, angielski). Teksty stron publicznych, logowania i rejestracji, wspolnych elementow ukladu i stron bledow (401/403/404/419/500/503) leza w `lang/pl.php` i `lang/en.php`; teksty stron po zalogowaniu leza w katalogach obszarow `lang/pl/<obszar>.php` i `lang/en/<obszar>.php` (te same klucze w obu jezykach), dostepnych pod kluczem obszaru: `lang/en/collection.php` z `['card' => ['title' => …]]` to `collection.card.title`. Zagniezdzone tablice, klucz z kropkami.
- `App\Service\Translator`: `t($klucz, $parametry)` z miejscami `{nazwa}`, formy liczby mnogiej przez parametr `count` (po polsku `one`/`few`/`many`, po angielsku `one`/`other`), brakujacy klucz w EN bierze tekst polski, brakujacy wszedzie zwraca klucz i raz zapisuje go w logu. Kontroler: `$this->t('...')`. Widok: `$t('...')` zwraca tekst juz escapowany, `$translator->html('...', ['nazwa' => '<strong>…</strong>'])` wstawia gotowy (escapowany w widoku) HTML, `$translator->t()` daje surowy tekst (np. do JSON-LD), `$lang` to `pl`/`en`.
- Jezyk wybiera ciasteczko `lang` (`pl`/`en`, domyslnie `pl`, bez zgadywania z `Accept-Language`, bo strona ma jeden adres kanoniczny). Zapisuje je `LanguageController::update()` (`POST /lang`, pole `lang`, `_back`, CSRF) na rok; przelacznik `components/language-switch.html.php` dziala bez JS i jest w naglowku (tam, gdzie sie miesci), w stopce, na stronach logowania i w menu konta.
- E-maile (`EmailTemplate`, teksty w `lang/<jezyk>/email.php`) ida w jezyku konta `users.language` (`docker/db/13-user-language.sql`), bo CRON nie widzi ciasteczka. Zapisuja go rejestracja, `POST /lang` i logowanie z ciasteczkiem `lang` (`AuthService::rememberLanguage()`).
- Teksty dla JS sa w galezi `js` katalogu glownego i katalogow obszarow: `components/head.html.php` wypisuje je jako blok JSON `#komorebi-i18n`, a skrypty czytaja je przez `Komorebi.t('validation.required')` (galaz `js` z `lang/<jezyk>.php`) albo `Komorebi.t('<obszar>.klucz', {parametr})` (galaz `js` z `lang/<jezyk>/<obszar>.php`, np. `Komorebi.t('app.search.loading')`). Komunikaty pol formularza ida w atrybutach `data-msg*` renderowanych przez `$t()`. Teksty kalkulatora ryzyka na stronie glownej sa w atrybucie `data-risk-texts` (galaz `home.risk.script`).
- Serwisy z tekstami dla uzytkownika (`CollectionService`, `ScheduleService`, `NotificationService`, `AuthService` i inne) dostaja `Translator` jako opcjonalny parametr konstruktora (domyslnie polski, wiec testy dzialaja bez niego); `AppController` przekazuje im `$this->translator()`. Daty: konstruktor `AppController` wywoluje `PolishDate::useLanguage()` z jezykiem ciasteczka, wiec `dayName()`, `dayMonth()`, `full()`, `ago()`, `inDays()` mowia w jezyku interfejsu (EN: `May 4`, `Sunday, May 4`, `in 3 days`). Liczbe mnoga w tekstach bierz z katalogu (`$t('obszar.klucz', ['count' => $n])`), nie z wlasnych warunkow. Dane wpisane przez uzytkownika (nazwy, notatki, dziennik) nie sa tlumaczone; teksty zapisane juz w `user_state` (np. diagnozy skanow) zostaja w jezyku, w ktorym je zapisano.
- Nowy tekst: dodaj klucz do obu katalogow (`lang/pl…` i `lang/en…`), nie wpisuj tekstu w widoku, kontrolerze, serwisie ani skrypcie.

## Zabezpieczenia formularzy i stan uzytkownika

- **CSRF:** kazdy `POST` (w tym `fetch`) wymaga tokenu, z jednym wyjatkiem: `POST /api/sensor/readings` (patrz „Czujniki wilgotnosci”). Formularze HTML wstawiaja `<?php include __DIR__ . '/partials/csrf.html.php'; ?>` (pole `_csrf`), a `fetch` wysyla naglowek `X-CSRF-Token` (token jest w `<meta name="csrf-token">` z `components/head.html.php`). Kontroler na poczatku akcji `POST` wywoluje `$this->requireCsrf()` (brak/zly token = 419). Nowa akcja `POST` bez tego wywolania jest bledem.
- **CSP i naglowki:** `App\Service\SecurityHeaders` wysyla Content-Security-Policy z noncem losowanym przy kazdym zadaniu (`script-src 'self' 'nonce-…'`, bez `'unsafe-inline'` dla skryptow); widoki dostaja `$cspNonce`, a kazdy `<script>` inline (dzis tylko te w `components/head.html.php`: motyw, blok tekstow `#komorebi-i18n` i JSON-LD) musi miec `nonce="<?= $cspNonce ?>"`. Nie dodawaj atrybutow `on*=` ani skryptow inline bez nonce. Nowa domena ramek (np. mapa) trafia do `SecurityHeaders::FRAME_SOURCES`. Pozostale naglowki (nosniff, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, COOP) dodaje nginx z `docker/nginx/security-headers.conf` (dolaczany w kazdej lokalizacji z wlasnym `add_header`). PHP w kontenerze: `docker/php/security.ini` (`display_errors=Off`, bledy w `docker compose logs php`).
- **Limit logowania:** `App\Service\LoginThrottle` (tabela `login_attempts`, `docker/db/09-login-attempts.sql`): 5 nieudanych prob na login lub e-mail w 15 min daje 429 z `Retry-After` bez sprawdzania hasla; 100 prob z jednego IP to tylko ochrona przed zalewem (za Docker Desktop wszyscy klienci maja adres bramy). Udane logowanie czysci licznik. IP tylko z `REMOTE_ADDR`. Token CSRF zmienia sie przy logowaniu (`Csrf::rotate()`).
- **Security Bingo:** karta 5 x 5 z dowodami w `docs/security.md` i tabela w README (sekcja „Security Bingo”). Zmieniajac kod z dowodem, popraw tez numery linii w obu miejscach.
- **Sesja:** do `$_SESSION` siega wylacznie `App\Service\Session` (oraz przez nia `AuthService`, `Csrf`, `Flash`). Komunikaty jednorazowe: `Flash` (`$this->flash()`), wyswietlane jako toasty (`components/foot.html.php`).
- **Odpowiedzi dla JS i bez JS:** akcje zapisujace koncza sie `$this->respond($message, $redirect, $extra, $ok, $status)` — dla zadan `fetch` (`X-Requested-With: fetch`) zwraca JSON `{ok, message, …}`, w pozostalych przypadkach ustawia flash i przekierowuje (z ochrona przed open redirect). Dzieki temu kazda funkcja dziala takze bez JavaScriptu.
- **Stan uzytkownika** (odczytane powiadomienia, odhaczone zadania, wlasne zabiegi, wlasne i usuniete drzewka, podlewanie, dziennik, zdjecia, skany, rozmowa z konsultantem) zapisuje `App\Repository\UserStateRepository` na koncie, w tabeli `user_state` (JSONB, `docker/db/04-user-state.sql`, wiersz blokowany `FOR UPDATE` w transakcji), wiec przetrwa restart i przebudowe kontenerow (wolumen `pg-data`). Brak tabeli repozytorium zaklada samo; stary plik `storage/state/user-{id}.json` importuje przy pierwszym uzyciu konta i zmienia mu nazwe na `.migrated`. Nowe pole dodaj do `UserStateRepository::DEFAULTS`. Pliki zdjec zostaja w `storage/uploads/` (bind mount).
- **Czujniki wilgotnosci:** `SensorController` + `SensorRepository` (tabele `sensors`, `sensor_readings`, `docker/db/05-sensors.sql`; repozytorium zaklada tabele samo przez `Database::withMigration()`). Jeden czujnik na okaz; w bazie tylko skrot SHA-256 tokenu (`kmr_…`), token widac raz po wystawieniu (klucz sesji `sensor_token_{id}`). **Wyjatek od CSRF:** `POST /api/sensor/readings` uwierzytelnia token urzadzenia (nie sesja i nie CSRF), dlatego `public/index.php` nie startuje sesji dla sciezek `api/sensor/`; odczyty najwyzej co 30 s (429). W bazie leza wartosci surowe, procenty liczy `SensorRepository::percent()` z kalibracji (suche = 0%, mokre = 100%). `CollectionService::applySensor()` nadpisuje wilgotnosc i status okazu swiezym odczytem (do 12 h). Poradnik zakupowy i szkic ESP32: `docs/czujnik-wilgotnosci.md`.
- **Zdjecia:** wgrywa je `App\Service\MediaStorage` (kontrola MIME przez `finfo`, limit 2 MB i 6000 px, losowe nazwy) do `storage/uploads/{userId}/`. Pliki sa serwowane tylko wlascicielowi przez `GET /media/{name}` (`MediaController`); `storage/` nie jest publiczne.
- **Serwisy domenowe:** `CollectionService` (stan drzewek po zabiegach), `ScheduleService` (zadania generowane regulami + wlasne), `NotificationService` (powiadomienia liczone z danych, ID zawieraja date/status), `ClinicConsultant` (konsultant: model z Ollama, historia rozmowy i dane kolekcji; przy braku modelu odpowiada `ClinicKnowledge`, czyli baza porad dopasowywana po slowach kluczowych), `OllamaClient`, `StudioCatalog` (style i kalendarze gatunkow), `Support\PolishDate` (daty po polsku i angielsku).
- **Skaner zdjec (Klinika):** `App\Service\PlantVision` pokazuje zdjecie modelowi wizyjnemu w Ollama (`OLLAMA_URL`, `VISION_MODEL`) i zbiera odpowiedzi tak/nie na stale pytania; przyczyne (przesuszenie, przelanie, szkodniki…), powage, pewnosc i polskie zalecenia wyprowadza regula `diagnose()`, nie model. `POST /clinic/analyze` tylko ocenia (nic nie zapisuje), `POST /clinic/scans` zapisuje skan z ocena z formularza (`analysis`, normalizowana przez `PlantVision::normalize()`); bez JS ocene robi dopiero `scan()`. Przy `VisionException` JS wraca do analizy barwy z przegladarki. Nginx ma `fastcgi_read_timeout 180s` pod wolna analize. Historie skanow prowadzi `ScanHistory` (limit 30, usuwa pliki najstarszych).
- **Przypisanie skanu z Kliniki do okazu:** formularz skanera ma pole `tree` (lista okazow z kolekcji, domyslnie „Bez przypisania”). `ClinicController::scan()` sprawdza, czy okaz nalezy do uzytkownika (inaczej 422 i usuniecie wgranego pliku), zapisuje `treeId` w skanie i liczy `diagnosis.progress` wzgledem poprzedniego skanu tego okazu; skan widac wtedy na karcie okazu, a w historii Kliniki obok niego nazwe okazu. Bez JS po zapisie przekierowanie idzie na karte okazu. Przycisk „Dodaj kroki do harmonogramu” wysyla `tree` i `label` wybranego okazu.
- **Szczegoly skanu (`/clinic/scans/{id}`):** lista skanow w Klinice linkuje do strony skanu (`ClinicController::show()`, widok `clinic-scan.html.php`, JS `clinic-scan.js`): zdjecie z lupa (transformacja CSS, klik/przyciski/przeciaganie/klawiatura; bez JS link do pliku), wynik oceny z postepem i krokami, opis wlasciciela. `POST /clinic/scans/{id}/reassess` ocenia ponownie to samo zdjecie (nadpisuje `diagnosis`, `level`, `vitality`, `title`, `note`, ustawia `reassessedAt`, przelicza `progress` wzgledem wczesniejszego skanu okazu); `POST /clinic/scans/{id}/delete` usuwa skan i plik (zwykly POST z `<details>` jako potwierdzeniem, bez `confirm`). Id skanu to hex (`ctype_xdigit`), a skan jest szukany tylko w stanie zalogowanego uzytkownika.
- **Studio, warsztat (`/studio?tree={id}`):** model 3D okazu powstaje w przegladarce i jest podzielony na szesc skryptow ladowanych po kolei: `studio-vision.js` (odczyt punktow i kolorow z pikseli zdjecia, `toModel()`), `studio-scene.js` (WebGL 2 bez bibliotek: siatki, liscie i ziarna ziemi jako instancje, cien, rzutowanie i wybor galezi), `studio-bare.js` (drzewko bez lisci: maska drewna wzgledem tla wiersza i kolumny, najtansze drogi od nasady do czubkow, wynik `shoots` z promieniem i rodzicem; galaz modelu ma wtedy `line`, `parent`, `keep`, `tilt`, `spin`, a model `bare: true`), `studio-skin.js` (wyglad ze zdjecia: wyciete kepki lisci w miejscach ze zdjecia, kora i donica jako tekstury, zmierzona grubosc pnia i ksztalt donicy, udzial mchu; liczony przy kazdym otwarciu, nie zapisywany), `studio-tips.js` (czynnosci na modelu, plan jako roznica `base` i `now`, reguly wskazowek) i `studio-workshop.js` (obsluga strony). Czynnosc zwraca nowy model i nie zmienia poprzedniego (na tym stoi cofanie). `POST /studio/trees/{id}/model` zapisuje `studioModels[{id}]` w stanie uzytkownika po `StudioModel::normalize()` (tylko znane pola i liczby w granicach; zdjecie musi nalezec do okazu), a `POST /studio/trees/{id}/plan` dodaje kroki do harmonogramu w terminie z `StudioCatalog::nextDate()`. Okazy przykladowe maja reczne punkty `sketch` w `DemoTreeRepository`. Glebi nie widac na jednym zdjeciu, wiec interfejs mowi, ze tyl drzewka jest przyblizony; nie obiecuj wiecej.
- **Opis „co sie ostatnio dzialo z drzewkiem” (`note`):** pole tekstowe (do `PlantVision::MAX_NOTE` = 500 znakow, czyszczone przez `PlantVision::cleanNote()`) w skanerze Kliniki, na karcie okazu i przy ponownej ocenie. Model wizyjny dostaje tylko zdjecie. Opis wchodzi do `PlantVision::diagnose($answers, $note)`: waskie wzorce (`NOTE_SIGNALS`, zaprzeczenie „nie …” tuz przed trafieniem je wylacza) dodaja punkty przyczynom, rozstrzygaja niejasny wynik, zgodnosc ze zdjeciem podnosi pewnosc, a teksty „Z opisu: …” trafiaja do `diagnosis.noteHints` (pokazywane jako „Co dodal Twoj opis”). Zmiana opisu w skanerze ponownie ocenia wybrane zdjecie.
- **Skan okazu (karta `/collection/{id}`):** `POST /collection/{id}/scan` (nowe zdjecie `photo` albo zapisane `photo_id`) ocenia zdjecie, kopiuje plik do skanu (`MediaStorage::copy`, skan ma wlasny plik) i zapisuje skan z `treeId`, `photoAt` (data dodania zdjecia w aplikacji) i `diagnosis.progress` z `PlantVision::progress()` wzgledem poprzedniego skanu tego okazu. Postep liczy sie z roznicy wskaznika kondycji i objawow, bo bezposrednie porownanie dwoch zdjec przez model faworyzowalo drugie zdjecie (takze dla identycznych). Kroki ze skanu trafiaja do harmonogramu przez `POST /clinic/protocol` (`label` = nazwa okazu, `tree` = id okazu zapisane w zadaniu jako `treeId`, `scan` = id skanu, ktory dostaje `scheduled`). Karta okazu pokazuje harmonogram okazu na 7 dni (`ScheduleService::forTree()`: zadania z regul i wlasne z `treeId`), odhaczany przez `POST /schedule/tasks/done`, a pod nim wlasne zabiegi z pozniejszych dni (`isLater`). Formularz `partials/schedule-add.html.php` (karta: stale drzewko i pole daty; harmonogram: wybor drzewka, dzien z tygodnia) wysyla `POST /schedule/tasks` z opcjonalnym `tree`; okaz spoza kolekcji daje 422. Usuniecie okazu usuwa tez jego skany i pliki.

## JavaScript

Czysty JS bez bundlera i bibliotek, w `public/js/`, ladowany `defer` na koncu widoku (`<script src="<?= $asset('/js/x.js') ?>" defer>`). Zasady:

- **Progresywne ulepszenie:** nawigacja, zapisy danych i filtry musza dzialac bez JS (linki, formularze, `?query`); JS tylko przechwytuje je, by zrobic to bez przeladowania. Wyjatek: czysto klienckie kalkulatory i symulatory (model i kalkulatory w Studiu, kalkulator ryzyka na stronie glownej) pokazuja bez JS wartosci domyslne.
- `app.js` (ladowany wszedzie przez `components/foot.html.php`) udostepnia `window.Komorebi`: `request` (opcja `signal` dla `AbortController`; przerwane zadanie zwraca `aborted: true` bez toastu), `post`, `fetchDocument`, `swap`, `play`, `toast`, `sleep`, `reduceMotion`, `resizeImage`, `el` i `icon` (budowanie elementow), panel powiadomien. Skrypty stron (`schedule.js`, `collection.js`, `specimen.js`, `clinic.js`, `studio.js`, `studio-workshop.js`, `home.js`, `admin.js`) z niego korzystaja i nie powtarzaja logiki.
- **Walidacja formularzy:** `form-validation.js` obsluguje kazdy `form[data-validate]` (reguly z atrybutow HTML, `data-match`, komunikaty `data-msg-<regula>` takie same jak na serwerze, lista bledow z fokusem). Reguly asynchroniczne dodaje `Komorebi.validation.addRule(selector, fn)` (np. `register-check.js`: wolny login i e-mail). Serwer zawsze waliduje ponownie.
- **API JSON dla przegladarki (`GET`, bez CSRF, sesja):** `GET /api/collection?q=&limit=1..12` i `GET /api/collection/{id}` (`CollectionApiController`, wyszukiwanie przez `CollectionService::filter()`; 400 zly parametr, 401 gosc, 404 cudzy lub brak okazu), `GET /api/register/check?login=&email=` (`RegistrationApiController`, reguly z `App\Service\RegistrationRules` wspolne z `AuthController::store()`, 20 sprawdzen na minute na sesje, potem 429 z `Retry-After`). Odpowiedz zawsze `{ok, ...}` albo `{ok: false, message}`. Uzywa ich wyszukiwarka w pasku gornym (`search.js`: combobox ARIA, debounce, `AbortController`, stany ladowania, pustki i bledu z ponowieniem). Sesji nie startuje tylko `api/sensor/` (urzadzenia).
- Szanuj `prefers-reduced-motion` (`K.reduceMotion`); nie uzywaj `confirm`/`alert` (blokuja strone) — uzywaj toastow.
- Dane z serwera wstawiaj przez `textContent`, nie `innerHTML` (wyjatek: stale, wlasne stringi HTML).

## Konwencje implementacji

- Zachowuj `declare(strict_types=1)` we wszystkich nowych plikach PHP.
- Uzywaj deklaracji typow parametrow, zwracanych wartosci i wlasciwosci.
- Nazwy klas zapisuj w `PascalCase`, a metod i zmiennych w `camelCase`.
- Nazwy techniczne w kodzie zapisuj po angielsku; tekst interfejsu moze byc po polsku.
- Jeden kontroler powinien obslugiwac jeden spojny obszar aplikacji.
- Dane przekazuj do widoku jawnie w tablicy drugiego argumentu `render()`.
- Nie tworz globalnego stanu i nie uzywaj `$_GET`, `$_POST` ani `$_SERVER` poza warstwa wejscia, jezeli dane mozna przekazac jako argument.
- Nie dodawaj frameworka ani duzej biblioteki bez wyraznej potrzeby i zgody uzytkownika.
- Sekrety umieszczaj w `.env`; nigdy nie commituj hasel, tokenow ani danych dostepowych.
- Nie edytuj `vendor/` recznie.
- Zachowuj zakres zadania i nie zmieniaj niezwiązanych plikow.

## Dodawanie nowej funkcji

Typowy porzadek prac:

1. Dodaj trase w `public/index.php`.
2. Dodaj albo rozszerz kontroler w `src/controllers/`.
3. Dodaj model, repozytorium lub serwis, jesli funkcja zawiera logike biznesowa albo dostep do danych.
4. Dodaj widok w `public/views/` i przekaz do niego tylko potrzebne dane.
5. Dodaj lub zmien style: wspolne komponenty i tokeny w `public/css/style.css`, style konkretnej strony w `public/css/pages/<strona>.css` (podawane w widoku przez `$pageStyles`). Kolory tylko przez tokeny (patrz „Motyw jasny i ciemny”) i sprawdz wynik w obu motywach.
6. Sprawdz poprawna trase, dane wejsciowe, HTML oraz zachowanie dla bledow i 404.

### Animacje sterowane przewijaniem

Animacje przy przewijaniu (Scroll-driven Animations) sa w czystym CSS — bez JavaScriptu. Wspolne klatki kluczowe i tokeny sa w sekcji 17 `public/css/style.css`: wejscia `--sd-reveal` (z dolu), `--sd-reveal-left` / `--sd-reveal-right` (z boku), `--sd-draw` (linie, os Y) oraz zakresy `--sd-range`, `--sd-range-2`, `--sd-range-3`. W `.app` (aplikacja po zalogowaniu) `--sd-rise`, `--sd-side` i zakresy sa mniejsze. **Parallax:** `--sd-layer` przesuwa warstwe od (`--sd-x0`, `--sd-y0`) do (`--sd-x1`, `--sd-y1`) — warstwy tla (pseudo-elementy sekcji z `overflow: clip`) dostaja rozne predkosci i kierunki, a dla sekcji nizej na stronie uzywaj nazwanej osi (`view-timeline: --nazwa block`) i `animation-range: cover`; `--sd-pan` przesuwa zdjecie wewnatrz ramki z `overflow: clip`. Nie uzywaj `overflow: hidden` na przodkach animowanych elementow — tworzy kontener przewijania. Globalnie dzialaja tez pasek postepu strony, cien naglowka, karty i stopka; paski wartosci nie rosna przy przewijaniu, bo pokazuja dane. Wsuwanie z prawej wlaczaj tylko w ukladzie dwukolumnowym (`@media (min-width: 1025px)`), zeby nie wywolac poziomego przewijania na mobile. Elementy konkretnej strony dopisuj na koncu jej pliku `public/css/pages/<strona>.css`. Zawsze ustawiaj pelna trojke `animation` + `animation-timeline` + `animation-range` (skrot `animation` zeruje os czasu):

```css
@media (prefers-reduced-motion: no-preference) {
    @supports (animation-timeline: view()) {
        .x-card {
            animation: var(--sd-reveal);
            animation-timeline: view();
            animation-range: var(--sd-range);
        }
    }
}
```

Na stronach z wersja do druku (karta okazu) pisz `@media screen and (prefers-reduced-motion: no-preference)`, bo wydruk lapie animacje przewijania w polowie. Zawsze zachowuj obie ochrony (`prefers-reduced-motion` i `@supports`), zeby tresc byla widoczna w przegladarkach bez obslugi. Nie animuj elementow, ktore maja wlasny `transform` (np. stan `:active`), bo koncowa klatka `transform: none` go nadpisze.

Odslanianie (`--sd-range`) trwa na odcinku ok. 40% wysokosci okna i konczy sie, gdy gorna krawedz elementu dojedzie do ~60% od gory (`cover 0% cover 40vh`; w `.app` 22vh) — dzieki temu ruch jest widoczny, a nie ukryty tuz przy dolnej krawedzi. Elementy na samym koncu strony nie maja jak wjechac tak wysoko, wiec: tresc aplikacji ma zapas przewijania (`.app-content` `padding-bottom` w sekcji 17), stopka uzywa bezpiecznego zakresu `entry 0% entry 100%`, a po zmianie ukladu sprawdz w przegladarce (przewin na sam dol), czy zaden element nie zostal polprzezroczysty lub z niedopelnionym paskiem, oraz czy `animation.timeline.source` kazdej animacji to okno (`document.scrollingElement`) — `overflow: hidden/auto` na przodku przejmuje os czasu.

Przejscia miedzy stronami to View Transitions API w trybie MPA (sekcja 20 `style.css`: `@view-transition { navigation: auto; }`). Stale elementy ukladu (`.app-sidebar`, `.app-topbar`, `.bottom-nav`, `.site-header`) maja `view-transition-name` i zostaja w miejscu, a tresc plynnie zanika i wjezdza. Nowy staly element ukladu dostaje wlasna nazwe; przegladarki bez wsparcia po prostu pomijaja blok.

`public/js/page-transitions.js` (w `<head>`, bez `defer`, bo `pagereveal` przychodzi przed pierwszym renderem) dodaje do tego trzy rzeczy: (1) wspolne zdjecie: elementy z tym samym `data-vt` (`tree-{id}`, `scan-{id}`, `tree-new` w formularzu) na liscie i na karcie dostaja na czas przejscia nazwe `vt-photo`, wiec miniatura rosnie w duze zdjecie i wraca; (2) kierunek: typy przejscia `next`/`prev` (kolejnosc w menu) i `in`/`out` (glebokosc adresu) ustawiaja `--vt-x`/`--vt-y`; (3) zmiana jezyka (sekcja 22 `style.css`, `html[data-lang-switch]`): cala strona odslania sie w strone ruchu suwaka, a przewiniecie wraca do tego samego bloku. Aktywna pozycja menu ma nazwe `vt-nav` i przesuwa sie sama. Nowa strona szczegolow ze zdjeciem: dodaj `data-vt` po obu stronach i adres w `photoKey()`.

**Tokeny ruchu** (sekcja 1 `style.css`): `--ease-out` (wejscie, wyjscie), `--ease-in-out` (przesuniecie po ekranie), `--ease-drawer` (suwaki), `--press` (do `transition: transform`), `--transition` (kolory). Nie wpisuj wlasnych `cubic-bezier`. Paski `.progress__bar` i `.passport-meter__bar` biora wartosc z `--value` i przesuwaja sie przez `translate`, nie `width`. `K.play(el, 'fx-in')` pokazuje podmieniony fragment. Ruch na `:hover` tylko w `@media (hover: hover) and (pointer: fine)`.

### Motyw jasny i ciemny

- Kolory w `:root` (sekcja 1 `public/css/style.css`) maja dwie warstwy: palete `--p-*` (kazda barwa raz, np. `--p-sumi` to tekst dnia i tlo nocy) i role `--c-*` w postaci `light-dark(jasny, ciemny)`, ktore biora barwy z palety. Komponenty uzywaja tylko rol. `:root` ma `color-scheme: light dark`, wiec bez wyboru obowiazuje motyw systemu; `<html data-theme="light|dark">` wymusza motyw. Nie wpisuj literalow kolorow w CSS stron (wyjatek: bialy tekst i przyciemnienie na zdjeciu); nowy kolor dodaj jako role z obiema wartosciami, najlepiej z istniejacej palety.
- `--c-primary` w ciemnym motywie staje sie jasna szalwia (z `--c-on-primary` ciemnym), wiec ciemna sekcja, ktora ma zostac ciemna w obu motywach, uzywa `--c-band`, `--c-band-raised`, `--c-on-band`, `--c-on-band-variant`. Tekst na terakocie: `--c-on-tertiary`.
- Wybor zapisuje `ThemeController::update()` (`POST /theme`, pole `theme`: `light`/`dark`/`system`, CSRF): `light`/`dark` trafia do ciasteczka `theme` na rok, `system` usuwa ciasteczko i strona znow podaza za ustawieniem komputera. `AppController::render()` przekazuje do widokow `$theme` (`light`/`dark`/`system`) i `$currentPath`; kazdy uklad ustawia `<html lang="<?= $lang ?>" data-theme="...">` (jezyk z „Tlumaczenia”), a `components/head.html.php` meta `color-scheme`.
- Przelacznik to `components/theme-toggle.html.php` (formularz z `_back`, dziala bez JS). `app.js` przechwytuje go, liczy motyw widoczny teraz (takze systemowy) i zmienia `data-theme` bez przeladowania. `switchTheme()` ustawia na czas zmiany `<html data-theme-switch="dawn|dusk">` i animuje obraz strony z View Transitions (sekcja 21 `style.css`: maska swiatla i `clip-path` o tym samym promieniu; nie usuwaj `clip-path`, bo sama maska blyskala na telefonie biela); bez wsparcia i przy `prefers-reduced-motion` motyw zmienia sie od razu. Gdy nowy motyw jest taki sam jak systemowy, wysyla `system` zamiast go zapisywac, wiec drugie klikniecie przywraca sledzenie systemu (takze zmian na zywo). Nowy uklad ze stronami bez panelu aplikacji (jak `auth`) musi zawierac ten komponent.
- Wybor trafia tez do `localStorage` (klucz `komorebi-theme`: `light`/`dark`, `system` usuwa klucz). Jedyny skrypt inline w `head.html.php` (przed arkuszami, przygotowany pod nonce CSP) dodaje klase `js` i naklada motyw z `localStorage` przed pierwszym renderem, ale tylko gdy serwer nie wyslal wyboru (`data-theme="system"`). Gdy serwer wyslal `light`/`dark` inny niz zapisany, ciasteczko jest nowszym wyborem (np. `POST /theme` zanim wczytal sie `app.js`) i skrypt nadpisuje nim `localStorage`. Ciasteczko zostaje dla renderowania bez JS. `app.js` slucha zdarzenia `storage`, wiec inne karty zmieniaja motyw na zywo.

## Uruchamianie projektu

```bash
docker compose up --build -d
```

Aplikacja jest domyslnie dostepna pod `http://localhost:8080`. Port mozna zmienic przez zmienna `APP_PORT`.

Przydatne polecenia:

```bash
docker compose ps
docker compose logs -f
docker compose exec php php -l src/Routing.php
docker compose exec php composer dump-autoload
docker compose down
```

Autoloader Composera (`vendor/`) jest w repozytorium (projekt nie ma zewnetrznych zaleznosci), wiec po sklonowaniu nie trzeba nic instalowac. To zwykle PSR-4: nowe klasy w `src/` laduja sie bez przebudowy. Po zmianie mapowania w `composer.json` uruchom `docker compose exec php composer dump-autoload` i zacommituj zmiany w `vendor/`.

## Weryfikacja zmian

Testy jednostkowe (bez bazy i sieci) leza w `tests/Unit/*Test.php`, uruchamia je wlasny runner `tests/run.php` (`docker compose exec php php tests/run.php`, opis w `docs/tests.md`); nowa logike backendu pokrywaj testem z przypadkiem poprawnym i blednym. Raport dostepnosci (Lighthouse, axe) jest w `docs/wcag.md`: animacje odslaniania tylko przesuwaja tresc (bez zanikania, ktore obnizalo kontrast), a uklady maja link „Przejdz do tresci” do `<main id="main-content">`. Narzedzia do formatowania nie ma. Po zmianie:

- uruchom `php -l` dla kazdego zmienionego pliku PHP i `tests/run.php`,
- sprawdz `composer dump-autoload`, jezeli zmieniales klasy lub namespace,
- uruchom kontenery i sprawdz zmienione endpointy,
- sprawdz przypadek poprawny, bledne dane oraz nieistniejaca trase,
- upewnij sie, ze logi `docker compose logs` nie zawieraja nowych bledow,
- nie twierdz, ze testy przeszly, jezeli ich faktycznie nie uruchomiono.

## Zasady dla agentow AI

- Najpierw przeczytaj pliki bezposrednio zwiazane z zadaniem i potwierdz aktualna implementacje.
- Przed edycja sprawdz `git status`; zachowaj zmiany uzytkownika i nie cofaj ich.
- Wprowadzaj najmniejsza spojna zmiane realizujaca wymaganie.
- Utrzymuj rozdzial odpowiedzialnosci MVC.
- Nie rozszerzaj zakresu zadania o refaktoryzacje, migracje lub nowe zaleznosci bez uzasadnienia.
- Jesli wymaganie jest niejednoznaczne, wybierz rozwiazanie zgodne z istniejacymi wzorcami; pytaj tylko wtedy, gdy wybor istotnie zmieni zachowanie aplikacji.
- Po zakonczeniu opisz zmienione pliki oraz wykonana weryfikacje.
