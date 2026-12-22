#!/bin/sh
# Wdrożenie i aktualizacja na serwerze: sh bin/deploy.sh (opis: docs/deploy.md). Można uruchamiać wielokrotnie.
# Najpierw startuje sama baza i blokuje konta demonstracyjne z jawnymi hasłami, dopiero potem aplikacja jest publiczna.
set -eu
cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
    echo "Brak pliku .env. Wykonaj: cp .env.production.example .env i uzupełnij wartości." >&2
    exit 1
fi

# Zawsze konfiguracja produkcyjna, także gdy .env nie ma linii COMPOSE_FILE.
export COMPOSE_PATH_SEPARATOR=:
export COMPOSE_FILE=docker-compose.yaml:docker-compose.prod.yaml

docker compose build
docker compose up -d db

# -h 127.0.0.1: w trakcie migracji pierwszego startu baza słucha tylko na gnieździe, więc czekamy na jej koniec.
tries=0
until docker compose exec -T db sh -c 'pg_isready -q -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"'; do
    tries=$((tries + 1))
    if [ "$tries" -ge 60 ]; then
        echo "Baza nie wystartowała w 2 minuty. Sprawdź: docker compose logs db" >&2
        exit 1
    fi
    sleep 2
done

# Warunek na e-mail, żeby nie zablokować prawdziwego konta, które później zajmie login `hodowca`.
docker compose exec -T db sh -c 'psql -q -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1' <<'SQL'
UPDATE users SET blocked_at = now()
WHERE blocked_at IS NULL
  AND (login, email) IN (('admin', 'admin@komorebi.pl'), ('hodowca', 'hodowca@komorebi.pl'));
SQL

# --renew-anon-volumes: obraz smtp-relay trzyma /etc/postfix w anonimowym wolumenie, więc bez tego zostaje stare hasło SMTP z .env.
docker compose up -d --renew-anon-volumes
docker compose ps
