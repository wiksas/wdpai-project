# Security Bingo: KOMOREBI

Karta 5x5 z laboratorium 12 (bezpieczeństwo aplikacji). Każde pole jest zaznaczone tylko wtedy, gdy zabezpieczenie działa w kodzie; poniżej karty jest dowód: plik, symbol (linia w chwili pisania) i sposób pokazania.

Komendy `curl` zakładają działające kontenery (`http://localhost:8080`) i konta demonstracyjne `hodowca` / `hodowca` oraz `admin` / `admin`. Sesję z tokenem CSRF przygotowuje:

```bash
rm -f cj.txt
tok=$(curl -s -c cj.txt -b cj.txt http://localhost:8080/login | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
curl -s -o /dev/null -w '%{http_code}\n' -c cj.txt -b cj.txt -d "_csrf=$tok&login=hodowca&password=hodowca" http://localhost:8080/login   # 303
tok=$(curl -s -c cj.txt -b cj.txt http://localhost:8080/collection | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"//')
```

## Karta

| | B | I | N | G | O |
|---|---|---|---|---|---|
| **1** | ✅ 1. Hashowanie haseł Argon2id | ✅ 2. Zapytania parametryzowane | ✅ 3. Walidacja wejścia po stronie serwera | ✅ 4. Kodowanie wyjścia (XSS) | ✅ 5. Tokeny CSRF |
| **2** | ✅ 6. Ciasteczko HttpOnly, SameSite, Secure | ✅ 7. Regeneracja ID sesji | ✅ 8. Wygasanie sesji | ✅ 9. Wylogowanie niszczy sesję | ✅ 10. Autoryzacja po stronie serwera (401/403) |
| **3** | ✅ 11. Role użytkowników | ✅ 12. Ochrona przed open redirect | ✅ 13. Bezpieczny upload | ✅ 14. Pliki użytkowników poza `public/` | ✅ 15. Limit prób logowania **(R)** |
| **4** | ✅ 16. Limit zapytań API | ✅ 17. Nagłówki bezpieczeństwa i CSP **(R)** | ✅ 18. Brak sekretów w repozytorium | ✅ 19. Błędy bez szczegółów dla użytkownika | ✅ 20. Ochrona przed enumeracją kont |
| **5** | ✅ 21. Jednorazowe tokeny e-mail (SHA-256) | ✅ 22. Tokeny urządzeń jako skrót | ✅ 23. Transakcje i blokady wierszy | ✅ 24. Dziennik zmian administratora | ✅ 25. `nosniff` i `no-store` |

Zaznaczone: 25 z 25 (wszystkie wiersze, kolumny i przekątne).

## Dowody

### 1. Hashowanie haseł Argon2id
- **Kod:** `src/Service/AuthService.php`: `HASH_ALGORITHM = PASSWORD_ARGON2ID` (l. 30), `register()` i `password_hash()` (l. 126), `attempt()` z `password_needs_rehash()` (l. 109-110) przelicza starsze hashe (bcrypt konta demonstracyjnego) przy logowaniu.
- **Pokaz:** `docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "select login, left(password_hash, 30) from users"'`: hasła zaczynają się od `$argon2id$`, nigdzie nie ma jawnego hasła.

### 2. Zapytania parametryzowane
- **Kod:** wszystkie zapytania w `src/Repository/*` idą przez `PDO::prepare()` z parametrami nazwanymi; `src/Repository/Database.php` l. 33 `ATTR_EMULATE_PREPARES => false` (prawdziwe prepared statements PostgreSQL). Jedyne fragmenty sklejane do SQL to stałe lub wartości z białej listy: `AdminRepository::overview()` (l. 48-50, warunki ze stałych tekstów, wartości jako parametry, `ESCAPE '!'` dla `ILIKE`), `AdminRepository::setBlocked()` (l. 99, `now()`/`NULL` z bool), `SensorRepository::calibrate()` (l. 137, kolumna `dry_raw`/`wet_raw` wybrana z dwóch stałych), `SensorRepository::forTree()` (l. 56, `LIMIT` z argumentu typu `int`), `LoginAttemptRepository::ageOfNthLatest()` (warunek ze stałej klasy).
- **Pokaz:** w panelu administratora wpisz w wyszukiwarkę `' OR 1=1 --` albo `%`: lista pokazuje „Żadne konto nie pasuje”, zapytanie nie zmienia znaczenia. `curl -s -b cj.txt "http://localhost:8080/api/collection?q=%27%20OR%201%3D1--" -H "X-Requested-With: fetch"` zwraca pustą listę.

### 3. Walidacja wejścia po stronie serwera
- **Kod:** `src/Service/RegistrationRules.php` (`LOGIN_PATTERN` l. 15, e-mail `FILTER_VALIDATE_EMAIL` l. 65), `src/controllers/AuthController.php::store()` (imię 2-60 znaków l. 123, hasło 8-128 znaków l. 132), identyfikatory z adresu przez `ctype_digit`/`ctype_xdigit` (np. `CollectionController::show()` l. 56), `PlantVision::cleanNote()` (limit 500 znaków), w bazie ograniczenie `users_login_format` (`docker/db/02-login-format.sql`). Walidacja w JS (`form-validation.js`) jest tylko wygodą; serwer sprawdza zawsze.
- **Pokaz:** `curl -s -c cj2.txt http://localhost:8080/register` po token, potem POST z `login=A&email=zly&password=123`: strona wraca z listą błędów (bez JS, z wyłączoną walidacją przeglądarki).

### 4. Kodowanie wyjścia (XSS)
- **Kod:** każde `<?=` w `public/views/**` wypisuje dane przez `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` (pomocnicze `$e`, `$escape`, `$layoutHtml`, `$notifEscape`, `$scanEscape`, `$headText`, a teksty z katalogu tłumaczeń `$t()`, który escapuje tekst razem z parametrami; `$translator->html()` escapuje tekst katalogu i wstawia tylko HTML złożony w widoku z escapowanych części) albo wartości liczbowe `(int)` i stałe z widoku. Adresy w `href`/`src` są wewnętrzne: `/media/` + nazwa pliku z `MediaStorage`, `/collection/{int}`, stałe ścieżki `/images/…`. JSON-LD i blok tekstów dla JS (`#komorebi-i18n`) w `components/head.html.php` mają `JSON_HEX_TAG | JSON_HEX_AMP`. W JS dane z serwera trafiają do DOM przez `textContent`; `innerHTML` dostaje tylko stałe szablony (`app.js` toast, `clinic.js`, `collection.js`, `studio.js`) albo HTML już wyrenderowany i zakodowany przez serwer (`schedule.js` l. 95, `Komorebi.swap`).
- **Pokaz:** dodaj drzewko o nazwie `<img src=x onerror=alert(1)>` (`/collection/new`): na karcie i w kolekcji widać dosłowny tekst, w źródle strony `&lt;img src=x onerror=alert(1)&gt;`. Dodatkowo CSP (pole 17) blokuje skrypty inline bez nonce.

### 5. Tokeny CSRF
- **Kod:** `src/Service/Csrf.php` (`token()` 32 losowe bajty, `isValid()` z `hash_equals` l. 32), `AppController::requireCsrf()` (l. 183) na początku każdej akcji POST (pole `_csrf` z `public/views/partials/csrf.html.php` albo nagłówek `X-CSRF-Token` dla `fetch`). Jedyny wyjątek: `POST /api/sensor/readings`, uwierzytelniany tokenem urządzenia, bez sesji.
- **Pokaz:** `curl -s -o /dev/null -w '%{http_code}\n' -b cj.txt -X POST http://localhost:8080/logout` zwraca `419`; z `-d "_csrf=$tok"` zwraca `303`.

### 6. Ciasteczko sesji HttpOnly, SameSite, Secure
- **Kod:** `public/index.php` l. 23-36: `session.use_strict_mode`, `use_only_cookies`, `use_trans_sid=0`, nazwa `KOMOREBI_SID`, `session_set_cookie_params` z `httponly => true`, `samesite => 'Lax'`, `secure => $https` (HTTPS lub `APP_URL` z `https://`).
- **Pokaz:** `curl -sI http://localhost:8080/login | grep -i set-cookie` → `KOMOREBI_SID=…; path=/; HttpOnly; SameSite=Lax` (na HTTPS także `secure`). W DevTools: `document.cookie` nie pokazuje `KOMOREBI_SID`.

### 7. Regeneracja ID sesji
- **Kod:** `AuthService::signIn()` → `Session::regenerate()` (`src/Service/AuthService.php` l. 144, `src/Service/Session.php` l. 43, `session_regenerate_id(true)`), dzięki `use_strict_mode` serwer nie przyjmuje identyfikatora podrzuconego przez napastnika (session fixation).
- **Pokaz:** zanotuj `KOMOREBI_SID` z `GET /login` (plik `cj.txt`), zaloguj się, porównaj: po logowaniu wartość jest inna.

### 8. Wygasanie sesji
- **Kod:** `AuthService::IDLE_TIMEOUT` (2 h bezczynności, l. 21) i `ABSOLUTE_LIFETIME` (12 h od logowania, l. 22), sprawdzane w `currentUser()` (l. 67-68), które czyta rolę i blokadę z bazy przy każdym żądaniu.
- **Pokaz:** ustaw w kodzie `IDLE_TIMEOUT = 10`, zaloguj się, odczekaj 11 s i odśwież `/collection`: przekierowanie na `/login?next=…`.

### 9. Wylogowanie niszczy sesję
- **Kod:** `AuthController::logout()` (POST z CSRF, l. 179), `AuthService::logout()` (l. 156), `Session::destroy()` (`src/Service/Session.php` l. 58-77: czyści `$_SESSION`, `session_destroy()`, wygasza ciasteczko).
- **Pokaz:** zachowaj stare ciasteczko, wyloguj się, wyślij je ponownie: `curl -s -o /dev/null -w '%{http_code}\n' -b cj.txt http://localhost:8080/collection` → `303` na `/login`.

### 10. Autoryzacja po stronie serwera (401/403)
- **Kod:** `AppController::requireLogin()` (l. 137: gość GET → `/login?next=`, `fetch` → JSON 401, inny POST → 401) i `requireAdmin()` (l. 160: zalogowany bez roli → 403). Dane są zawsze filtrowane po `user_id` zalogowanego (cudzy okaz = 404, `MediaController::show()` szuka pliku tylko w katalogu właściciela).
- **Pokaz:** `curl -s -o /dev/null -w '%{http_code}\n' -X POST -H "X-Requested-With: fetch" http://localhost:8080/collection/1/care` → `401`; jako `hodowca`: `curl -s -o /dev/null -w '%{http_code}\n' -b cj.txt http://localhost:8080/admin/users` → `403`.

### 11. Role użytkowników
- **Kod:** `users.role` (`user`/`admin`, `docker/db/07-roles.sql`), `User::ROLE_ADMIN`, `AdminController` (każda akcja zaczyna się od `requireAdmin()`, l. 35, 55, 75, 98), reguły `UserAdministration` (brak zmiany własnej roli, ostatni aktywny administrator zostaje). Rola jest czytana z bazy przy każdym żądaniu, więc odebranie roli działa od razu.
- **Pokaz:** zaloguj się jako `admin`, otwórz `/admin/users`, odbierz rolę innemu administratorowi; jego następne żądanie do `/admin/users` kończy się 403.

### 12. Ochrona przed open redirect
- **Kod:** `AppController::redirect()` (l. 275-283) przyjmuje tylko ścieżki zaczynające się od `/`, odrzuca `//…` i znaki nowej linii (bez wstrzykiwania nagłówków); używa jej także `respond()` (pole `_back`) i parametr `next` logowania.
- **Pokaz:** `curl -s -o /dev/null -w '%{redirect_url}\n' -c cj3.txt -b cj3.txt -d "_csrf=<token>&login=hodowca&password=hodowca&next=//evil.example" http://localhost:8080/login` → przekierowanie wewnątrz aplikacji, nie na `evil.example`.

### 13. Bezpieczny upload
- **Kod:** `src/Service/MediaStorage.php`: limit `MAX_BYTES` 2 MB (l. 14), rozszerzenie oryginalnej nazwy z listy `ALLOWED_EXTENSIONS` (jpg, jpeg, png, webp, bez wielkości liter, l. 16 i 144-147), prawdziwy typ z `finfo` (l. 150) oraz `getimagesize()` i limit `MAX_SIDE` 6000 px, zapisane rozszerzenie wynika z MIME (`TYPES`), nazwa losowa `bin2hex(random_bytes(12))` (l. 50), `path()` przyjmuje tylko nazwę zgodną z `/^[a-f0-9]{24}\.(jpg|png|webp)$/` (l. 63), więc `../` jest niemożliwe. W bazie i stanie użytkownika zapisana jest sama nazwa pliku (`trees.photo_file`, `user_state` pola `file`).
- **Pokaz:** PNG przemianowany na `evil.php`: `curl -s -b cj.txt -H "X-Requested-With: fetch" -H "X-CSRF-Token: $tok" -F "photo=@evil.php;type=image/png" http://localhost:8080/collection/1/photos` → `422 {"ok":false,"message":"Dozwolone są tylko zdjęcia JPG, PNG lub WebP."}`; plik tekstowy nazwany `x.jpg` daje ten sam komunikat (finfo); `curl -s -o /dev/null -w '%{http_code}\n' -b cj.txt "http://localhost:8080/media/..%2F..%2F.env"` → `400`/`404`.

### 14. Pliki użytkowników poza `public/`
- **Kod:** zdjęcia w `storage/uploads/{userId}/` (`MediaStorage::__construct`), root nginx to `/app/public` (`docker/nginx/nginx.conf` l. 8), serwuje je tylko `MediaController::show()` po `requireLogin()` z `Cache-Control: private, no-cache` i `nosniff`.
- **Pokaz:** adres `/media/<nazwa>.jpg` bez ciasteczka sesji: `303` na logowanie; zalogowany jako inne konto: `404`. Ścieżka `/storage/uploads/…` nie istnieje w serwerze WWW.

### 15. Limit prób logowania **(R)**
- **Kod:** `src/Service/LoginThrottle.php` (`MAX_PER_LOGIN = 5` na login lub e-mail, `MAX_PER_IP = 100` jako zgrubna ochrona przed zalewem, `WINDOW = 15 * 60`; za Docker Desktop wszyscy klienci mają adres bramy sieci, dlatego limit na IP jest wysoki), `src/Repository/LoginAttemptRepository.php`, migracja `docker/db/09-login-attempts.sql`, użycie w `AuthController::authenticate()` (l. 54-86: 429 z `Retry-After` przed sprawdzeniem hasła, `recordFailure()` po błędzie, `clear()` po sukcesie).
- **Pokaz:** 6 razy `curl -s -o /dev/null -w '%{http_code}\n' -c cj4.txt -b cj4.txt -d "_csrf=<token>&login=hodowca&password=zle" http://localhost:8080/login`: piąta odpowiedź to jeszcze błąd hasła, szósta `429` z nagłówkiem `Retry-After` i polskim komunikatem.

### 16. Limit zapytań API
- **Kod:** `RegistrationApiController` (`RATE_LIMIT = 20` sprawdzeń na sesję, l. 15 i 71-73, 429 z `Retry-After`), dodatkowo nginx per IP: `limit_req_zone … zone=regcheck rate=20r/m` (`docker/nginx/nginx.conf` l. 2, 29-30); czujniki: odczyt najwyżej co 30 s (`SensorController`, 429).
- **Pokaz:** `for i in $(seq 35); do curl -s -o /dev/null -w '%{http_code} ' "http://localhost:8080/api/register/check?login=test$i"; done` → po serii `200` pojawia się `429`.

### 17. Nagłówki bezpieczeństwa i CSP **(R)**
- **Kod:** `src/Service/SecurityHeaders.php`: `nonce()` (16 losowych bajtów na żądanie), `send()` z polityką `default-src 'self'; script-src 'self' 'nonce-…'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'`, `sendMinimal()` dla odpowiedzi bez HTML (`public/index.php` l. 41-45, `AppController::json()` wymusza ją dla każdej odpowiedzi JSON, `AppController::render()`/`renderPartial()` dla HTML); `docker/nginx/security-headers.conf`: `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`; `server_tokens off`, `expose_php = Off` (`docker/php/security.ini`).
- **Pokaz:** `curl -sI http://localhost:8080/login | grep -iE "content-security|x-frame|x-content|referrer"`; nonce zmienia się przy każdym żądaniu.

### 18. Brak sekretów w repozytorium
- **Kod:** `.gitignore` ignoruje `.env` i `storage/*`; w repozytorium jest tylko `.env.example` z wartościami deweloperskimi; połączenie z bazą bierze dane z env (`Database::env()`).
- **Pokaz:** `git check-ignore -v .env` → `.gitignore:1:.env`; `git ls-files | grep -E "^\.env$"` nic nie zwraca.

### 19. Błędy bez szczegółów dla użytkownika
- **Kod:** `docker/php/security.ini` (`display_errors = Off`, `log_errors = On`), `public/index.php` l. 111-141: `PDOException` → strona 503, każdy inny wyjątek → `error_log()` i strona 500 / JSON `{"ok":false,"message":"Wystąpił błąd serwera…"}` (`AppController::serverError()`, `databaseUnavailable()`).
- **Pokaz:** `docker compose stop db`, otwórz `/collection`: czytelna strona „Baza danych chwilowo nie odpowiada” bez stosu wywołań i SQL; szczegóły tylko w `docker compose logs php`. Potem `docker compose start db`.

### 20. Ochrona przed enumeracją kont
- **Kod:** jeden komunikat „Nieprawidłowy login lub hasło.” (klucz `auth.login.invalid` w `lang/*.php`) dla nieistniejącego konta i złego hasła (`AuthController::authenticate()` l. 65-67); `password_verify()` liczony zawsze, także na atrapie `DUMMY_HASH` (`AuthService::attempt()` l. 94-95), więc czas odpowiedzi nie zdradza konta; `LOGIN_BLOCKED`/`LOGIN_UNVERIFIED` dopiero po poprawnym haśle; 429 limitu logowania wygląda tak samo dla istniejących i nieistniejących loginów; `POST /verify-email/resend` daje tę samą odpowiedź bez względu na istnienie konta (`VerificationController::resend()` l. 51). Ograniczenie: rejestracja i `/api/register/check` z natury mówią, czy login lub e-mail są zajęte; to sprawdzanie ma limit na sesję i na IP (pole 16).
- **Pokaz:** logowanie `nieistnieje`/`x` i `hodowca`/`x`: identyczny komunikat i zbliżony czas (`curl -w '%{time_total}'`).

### 21. Jednorazowe tokeny e-mail (SHA-256)
- **Kod:** `EmailVerification::send()` (32 losowe bajty, w bazie `hash('sha256', $token)`, `src/Service/EmailVerification.php` l. 40), `verify()` szuka po skrócie (l. 69), token ważny 24 h i usuwany po użyciu; tabela `email_verifications.token_hash` (`docker/db/03-email-verification.sql` l. 22).
- **Pokaz:** zarejestruj konto, otwórz link z Mailpit (`http://localhost:8025`), otwórz go drugi raz: strona „Link nie działa”. W bazie `select token_hash from email_verifications` widać tylko 64-znakowe skróty.

### 22. Tokeny urządzeń jako skrót
- **Kod:** `SensorRepository` zapisuje i porównuje `hash('sha256', $token)` (l. 114, 159), kolumna `sensors.token_hash` (`docker/db/05-sensors.sql` l. 9); token `kmr_…` widać tylko raz po wystawieniu.
- **Pokaz:** wystaw czujnik na karcie okazu, potem `select token_hash from sensors`: brak jawnego tokenu.

### 23. Transakcje i blokady wierszy
- **Kod:** `UserStateRepository` (l. 67-74: `beginTransaction()` + `SELECT … FOR UPDATE` stanu użytkownika), `AdminRepository::mutate()` (l. 157-163: blokada aktywnych administratorów w kolejności id i wiersza celu), `TreeRepository` (l. 57-59), `UserRepository::create()` (l. 73), `EmailVerificationRepository::replace()` (l. 22).
- **Pokaz:** dwie równoczesne degradacje ostatnich dwóch administratorów (dwie karty panelu): druga dostaje komunikat, że ostatni aktywny administrator musi zostać.

### 24. Dziennik zmian administratora
- **Kod:** tabela `admin_actions` (`docker/db/08-admin-audit.sql` l. 7), wpis zapisywany w tej samej transakcji co zmiana (`AdminRepository::mutate()`), lista w panelu (`AdminRepository::recentActions()`, widok `admin-users.html.php`).
- **Pokaz:** jako `admin` zablokuj i odblokuj `hodowca`; sekcja dziennika w `/admin/users` pokazuje oba wpisy z autorem i czasem.

### 25. `nosniff` i `no-store`
- **Kod:** `X-Content-Type-Options: nosniff` w `docker/nginx/security-headers.conf` i w `MediaController::show()`; `AppController::preventCaching()` (l. 176-177: `Cache-Control: no-store, private`, `Pragma: no-cache`) dla stron zalogowanego.
- **Pokaz:** `curl -sI -b cj.txt http://localhost:8080/collection | grep -iE "cache-control|x-content-type"`; po wylogowaniu przycisk Wstecz nie pokazuje kolekcji z pamięci przeglądarki.

## Wyniki audytu (laboratorium 12)

| Obszar | Miejsce | Wynik |
|---|---|---|
| XSS, widoki | wszystkie `<?=` w `public/views/**` | brak surowego wypisania danych użytkownika lub bazy; surowe są tylko liczby `(int)`, stałe z widoków (np. przewodnik w `clinic.html.php`, linki menu) i HTML złożony z już zakodowanych części (`$fieldError`, `$term`, `$loginHidden`, `BonsaiArt::tree()`) |
| XSS, adresy | `href`/`src`/`action` z danymi | tylko adresy wewnętrzne: `/media/{nazwa z MediaStorage}`, `/collection/{int}`, stałe `/images/…`, `href` powiadomień budowane w `NotificationService` |
| XSS, JS | `innerHTML` w `public/js` | stałe szablony albo HTML zakodowany przez serwer (`schedule.js` l. 95); dane serwera przez `textContent` |
| SQL injection | `src/Repository/**` | wszystkie wartości jako parametry; sklejane są tylko stałe i identyfikatory z białej listy (pole 2) |
| Upload | `MediaStorage::validate()` | dodano sprawdzanie rozszerzenia oryginalnej nazwy (`ALLOWED_EXTENSIONS`) obok finfo |
