# Wdrożenie KOMOREBI na serwer VPS

Instrukcja uruchomienia aplikacji w produkcji na własnym serwerze (VPS z Linuksem) przez Docker Compose. Konfiguracja produkcyjna to nakładka `docker-compose.prod.yaml` na `docker-compose.yaml`.

Publiczny adres aplikacji: **(do uzupełnienia przez właściciela po wdrożeniu)**.

## Co zmienia konfiguracja produkcyjna

| Element | Rozwój (`docker-compose.yaml`) | Produkcja (`+ docker-compose.prod.yaml`) |
| --- | --- | --- |
| Kod PHP i pliki publiczne | katalog projektu zamontowany w kontenerach | skopiowane do obrazów (`docker/php/Dockerfile.prod`, `docker/nginx/Dockerfile.prod`), OPcache bez sprawdzania dat plików |
| HTTPS | brak (`http://localhost:8080`) | Caddy (`docker/caddy/Caddyfile`): certyfikat Let's Encrypt, przekierowanie HTTP na HTTPS, nagłówek HSTS |
| Porty na zewnątrz | aplikacja, PostgreSQL, Mailpit, pgAdmin, Ollama | tylko 80 i 443 (Caddy) |
| Adres klienta | adres połączenia | nginx odczytuje `X-Forwarded-For` tylko od Caddy: oba są w osobnej sieci `edge` (podsieć `172.31.250.0/24`), której ufa `docker/nginx/real-ip.conf`, więc limity logowania liczą prawdziwe adresy |
| Poczta | Mailpit przechwytuje wiadomości | przekaźnik `smtp-relay` (Postfix) wysyła je przez dostawcę SMTP |
| Pliki użytkowników | `storage/` w katalogu projektu | nazwany wolumen `app-storage` (zdjęcia i filmy w `uploads/`, log zadań w `logs/`) |
| Sekrety | wartości domyślne z `.env.example` | wymagane zmienne (`${VAR:?}`): bez nich `docker compose` przerywa start |
| Mailpit, pgAdmin | uruchomione | wyłączone (profil `dev`) |
| Restart | brak | `restart: unless-stopped` dla wszystkich usług |

## Wymagania

- VPS z Linuksem, min. 2 GB RAM (Klinika z modelami Ollamy na procesorze potrzebuje ok. 8 GB RAM; bez niej reszta aplikacji działa),
- Docker Engine z Docker Compose w wersji 2.24.4 lub nowszej (`docker compose version`; nakładka używa znaczników `!reset` i `!override`), git,
- domena z rekordem DNS A (i AAAA przy IPv6) wskazującym na adres serwera,
- otwarte porty 80 i 443 (np. `ufw allow 80,443/tcp && ufw allow 443/udp`),
- konto u dostawcy poczty z dostępem SMTP (np. Brevo, Mailgun, Amazon SES) i zweryfikowaną domeną nadawcy (SPF, DKIM).

## Pierwsze uruchomienie

Migracje tworzą konta demonstracyjne `admin` / `admin` i `hodowca` / `hodowca` z jawnymi hasłami. Dlatego najpierw startuje sama baza, konta zostają zablokowane, a dopiero potem aplikacja staje się dostępna publicznie:

```bash
git clone <adres-repozytorium> komorebi
cd komorebi
cp .env.production.example .env
nano .env                      # uzupełnij wartości (tabela niżej)

# 1. Tylko baza: pierwszy start pustego wolumenu `pg-data` wykonuje migracje docker/db/*.sql w kolejności nazw.
docker compose up -d db        # COMPOSE_FILE z .env dołącza docker-compose.prod.yaml
until docker compose exec -T db sh -c 'pg_isready -q -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"'; do sleep 2; done

# 2. Blokada kont demonstracyjnych (zablokowane konto nie zaloguje się, a jego sesje są odrzucane).
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1' <<'SQL'
UPDATE users SET blocked_at = now() WHERE login IN ('admin', 'hodowca');
SQL

# 3. Cała aplikacja.
docker compose up -d --build
docker compose ps
docker compose logs -f caddy   # pierwszy certyfikat pojawia się po kilku sekundach
```

Bez linii `COMPOSE_FILE` w `.env` każde polecenie wymaga obu plików, np.:

```bash
docker compose -f docker-compose.yaml -f docker-compose.prod.yaml up -d --build
```

Klinika korzysta z modeli Ollamy; pobierz je raz po starcie (albo ustaw `OLLAMA_URL` na zewnętrzny serwer Ollamy):

```bash
docker compose exec ollama ollama pull qwen2.5vl:7b
docker compose exec ollama ollama pull gemma3:4b
```

### Własne konto administratora

1. Zarejestruj własne konto w aplikacji i potwierdź adres e-mail.
2. Nadaj mu rolę administratora i usuń zablokowane konta demonstracyjne:

```bash
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1' <<'SQL'
UPDATE users SET role = 'admin' WHERE login = 'twoj_login';
DELETE FROM users WHERE login IN ('admin', 'hodowca');
SQL
```

## Zmienne środowiskowe

Plik `.env` na serwerze (wzór: `.env.production.example`). Nie trafia do repozytorium (`.gitignore`) ani do obrazów (`.dockerignore`).

| Zmienna | Wymagana | Przykład | Znaczenie |
| --- | --- | --- | --- |
| `APP_DOMAIN` | tak | `komorebi.example.com` | domena, dla której Caddy pobiera certyfikat |
| `APP_URL` | tak | `https://komorebi.example.com` | publiczny adres z `https://`: linki w e-mailach, mapa witryny, ciasteczko sesji tylko przez HTTPS |
| `POSTGRES_DB` | tak | `komorebi` | nazwa bazy |
| `POSTGRES_USER` | tak | `komorebi` | użytkownik bazy |
| `POSTGRES_PASSWORD` | tak | wynik `openssl rand -base64 24` | hasło bazy |
| `SMTP_RELAYHOST` | tak | `[smtp-relay.brevo.com]:587` | serwer SMTP dostawcy poczty |
| `SMTP_USERNAME` | tak | login SMTP od dostawcy | logowanie przekaźnika do dostawcy |
| `SMTP_PASSWORD` | tak | klucz SMTP od dostawcy | hasło przekaźnika |
| `MAIL_FROM` | tak | `no-reply@komorebi.example.com` | nadawca e-maili, w domenie zweryfikowanej u dostawcy |
| `MAIL_FROM_NAME` | nie | `KOMOREBI` | nazwa nadawcy |
| `MAIL_HOST`, `MAIL_PORT` | nie | `smtp-relay`, `587` | serwer, z którym łączy się PHP; zmieniaj tylko przy własnym przekaźniku |
| `OLLAMA_URL` | nie | `http://ollama:11434` | serwer modeli Kliniki |
| `VISION_MODEL`, `CHAT_MODEL` | nie | `qwen2.5vl:7b`, `gemma3:4b` | modele skanera zdjęć i konsultanta |
| `COMPOSE_FILE` | nie | `docker-compose.yaml:docker-compose.prod.yaml` | pliki Compose używane bez `-f` |

### Poczta: dlaczego przekaźnik

`App\Service\Mailer` to prosty klient SMTP bez szyfrowania TLS i bez logowania (AUTH). Dostawcy poczty wymagają obu, więc PHP wysyła wiadomość do usługi `smtp-relay` w sieci Dockera (bez logowania, port niedostępny z zewnątrz), a Postfix przekazuje ją dalej z logowaniem i obowiązkowym TLS (`POSTFIX_smtp_tls_security_level: encrypt`). Kolejka wiadomości jest w wolumenie `smtp-spool`, więc wiadomość czekająca na dostawcę przetrwa restart. Stan wysyłki: `docker compose logs smtp-relay`.

### HTTPS przez innego dostawcę

Gdy TLS kończy się wcześniej (Cloudflare Tunnel, load balancer dostawcy, Caddy lub nginx zainstalowany na hoście), usługę `caddy` można pominąć i opublikować nginx tylko lokalnie, np. dopisując w `docker-compose.prod.yaml` przy `server`: `ports: !override ["127.0.0.1:8080:80"]`. Proxy musi przekazywać nagłówek `X-Forwarded-For`, a `APP_URL` nadal zaczyna się od `https://`. Takie proxy łączy się z nginx spoza sieci `edge`, więc jego adres (widoczny w `docker compose logs server` jako adres każdego żądania) trzeba dopisać w `docker/nginx/real-ip.conf` jako kolejne `set_real_ip_from` i przebudować obraz; bez tego limity logowania traktują wszystkich użytkowników jak jeden adres.

## Migracje bazy

- Pusta baza: wszystkie pliki `docker/db/*.sql` wykonują się same przy pierwszym starcie kontenera `db`.
- Istniejąca baza: PostgreSQL nie wykonuje ich ponownie. Po aktualizacji z nowym plikiem migracji wykonaj tylko ten plik:

```bash
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1' < docker/db/12-nowa-migracja.sql
```

Migracje są idempotentne, ale `01-schema.sql` i `07-roles.sql` dodają konta demonstracyjne, gdy ich brakuje, więc nie uruchamiaj ponownie wszystkich plików na bazie produkcyjnej. Część repozytoriów (`trees`, `sensors`, `user_state`, `admin_actions`, `login_attempts`) sama wykonuje swoją migrację, gdy tabeli brakuje (`Database::withMigration`), dlatego pliki SQL są też w obrazie PHP.

## Kopie zapasowe

Baza (format zwykłego SQL, kompresja gzip):

```bash
mkdir -p ~/backups
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner --no-privileges' \
  | gzip > ~/backups/komorebi-$(date +%F).sql.gz
```

Zdjęcia i filmy użytkowników (wolumen `app-storage`):

```bash
docker compose exec -T php tar czf - -C /app/storage uploads > ~/backups/uploads-$(date +%F).tar.gz
```

Codzienna kopia o 3:00 (`crontab -e` na serwerze, ścieżka do katalogu projektu):

```cron
0 3 * * * cd /home/deploy/komorebi && docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner --no-privileges' | gzip > /home/deploy/backups/komorebi-$(date +\%F).sql.gz
```

Odtworzenie kopii (np. na nowym serwerze). Baza jest tworzona od nowa, więc PHP i cron muszą być zatrzymane (otwarte połączenia blokują `dropdb`):

```bash
docker compose stop php cron
docker compose exec -T db sh -c 'dropdb -U "$POSTGRES_USER" "$POSTGRES_DB" && createdb -U "$POSTGRES_USER" "$POSTGRES_DB"'
gunzip -c ~/backups/komorebi-2026-12-11.sql.gz | docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1'
docker compose start php cron
docker compose exec -T php sh -c 'tar xzf - -C /app/storage && chown -R www-data:www-data /app/storage/uploads' < ~/backups/uploads-2026-12-11.tar.gz
```

Kopie trzymaj poza serwerem (np. `rsync` na inny komputer): zawierają dane osobowe użytkowników.

## Aktualizacja

```bash
cd komorebi
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner --no-privileges' | gzip > ~/backups/przed-aktualizacja-$(date +%F).sql.gz
git pull
# nowe pliki w docker/db/? wykonaj je (sekcja „Migracje bazy”)
docker compose up -d --build
docker image prune -f
```

`--build` przebudowuje obrazy PHP i nginx z nowym kodem; wolumeny (`pg-data`, `app-storage`, certyfikaty Caddy) zostają.

## Diagnostyka

- stan usług: `docker compose ps`,
- błędy PHP: `docker compose logs php` (PHP nie pokazuje błędów w przeglądarce),
- zadania cykliczne: `docker compose logs cron` i `docker compose exec php cat /app/storage/logs/cron.log`,
- certyfikat i ruch HTTP: `docker compose logs caddy`.
