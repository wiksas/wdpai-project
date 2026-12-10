#!/usr/bin/env sh
# Eksport bazy KOMOREBI do database/komorebi.sql: schemat i wyłącznie dane demonstracyjne.
#
#   sh bin/export-db.sh
#
# Skrypt nie czyta bazy z docker compose (są w niej prawdziwe konta). Stawia jednorazowy kontener PostgreSQL
# w tej samej wersji co docker/db/Dockerfile, wykonuje na nim migracje docker/db/*.sql w kolejności nazw,
# dopisuje przykładowe drzewko konta hodowca, robi pg_dump, a na koniec sprawdza import
# pliku do drugiej pustej bazy i wypisuje liczbę wierszy w tabelach. Oba kontenery są usuwane (--rm).
# Wymaga tylko Dockera; działa w Linuksie, macOS i Git Bash w Windows.

set -eu

cd "$(dirname "$0")/.."

OUTPUT=database/komorebi.sql
# Plik może zaczynać się znacznikiem BOM, więc FROM nie musi stać na początku linii.
IMAGE=$(sed -n 's/^.*FROM[[:space:]]*//p' docker/db/Dockerfile | head -n 1 | tr -d '\r')
SOURCE=komorebi-export-src-$$
TARGET=komorebi-export-check-$$
DB=komorebi
DB_USER=komorebi

cleanup() {
    docker rm -f "$SOURCE" "$TARGET" >/dev/null 2>&1 || true
}
trap cleanup EXIT INT TERM

start() {
    # Hasło istnieje tylko w jednorazowym kontenerze bez opublikowanych portów.
    docker run -d --rm --name "$1" \
        -e POSTGRES_DB="$DB" -e POSTGRES_USER="$DB_USER" -e POSTGRES_PASSWORD=throwaway \
        "$IMAGE" >/dev/null
    # Po TCP odpowiada dopiero właściwy serwer (tymczasowy serwer z inicjalizacji słucha tylko na gnieździe).
    tries=0
    until docker exec "$1" pg_isready -q -h 127.0.0.1 -U "$DB_USER" -d "$DB"; do
        tries=$((tries + 1))
        [ "$tries" -lt 60 ] || { echo "PostgreSQL w $1 nie wystartował." >&2; exit 1; }
        sleep 1
    done
}

psql_in() {
    docker exec -i "$1" psql -q -v ON_ERROR_STOP=1 -U "$DB_USER" -d "$DB" >/dev/null
}

echo "Obraz: $IMAGE"
start "$SOURCE"

for file in docker/db/[0-9]*.sql; do
    echo "Migracja: $file"
    psql_in "$SOURCE" < "$file"
done

# Dane do pokazania aplikacji: własne drzewko konta hodowca ze stanowiskiem (współrzędne w Krakowie).
psql_in "$SOURCE" <<'SQL'
INSERT INTO trees (user_id, id, name, common_name, species, category, style, pot, age, latitude, longitude)
SELECT id, 100, 'Sosna z balkonu', 'Sosna czarna', 'Pinus nigra', 'conifer', 'Moyogi', 'Ceramiczna, owalna', 12,
       50.06143, 19.93658
FROM users WHERE login = 'hodowca'
ON CONFLICT DO NOTHING;
SQL

mkdir -p database
{
    printf '%s\n' \
        '-- KOMOREBI: schemat bazy i dane demonstracyjne (PostgreSQL 16).' \
        "-- Wygenerowano: $(date -u '+%Y-%m-%d %H:%M UTC') skryptem bin/export-db.sh z migracji docker/db/*.sql." \
        '--' \
        '-- Import do PUSTEJ bazy:' \
        '--   psql -U <użytkownik> -d <baza> -v ON_ERROR_STOP=1 < database/komorebi.sql' \
        '-- W Dockerze baza z docker-compose.yaml ma już schemat z migracji, więc import idzie do nowej, pustej bazy:' \
        "--   docker compose exec -T db sh -c 'createdb -U \"\$POSTGRES_USER\" komorebi_demo'" \
        "--   docker compose exec -T db sh -c 'psql -U \"\$POSTGRES_USER\" -d komorebi_demo -v ON_ERROR_STOP=1' < database/komorebi.sql" \
        '--' \
        '-- Zawiera tylko konta demonstracyjne: admin / admin (rola admin) i hodowca / hodowca (rola user).' \
        '-- Hasła są jawne, więc te konta trzeba usunąć albo zmienić im hasła przed udostępnieniem aplikacji publicznie.' \
        '-- Brak danych osobowych prawdziwych użytkowników i brak sekretów.' \
        ''
    # \restrict / \unrestrict (pg_dump 16.10+) blokują metapolecenia przy imporcie, ale starszy psql ich nie zna.
    docker exec "$SOURCE" pg_dump --no-owner --no-privileges -U "$DB_USER" -d "$DB" | grep -v '^\\\(un\)\{0,1\}restrict '
} | tr -d '\r' > "$OUTPUT"

echo "Zapisano $OUTPUT. Sprawdzam import do pustej bazy..."
start "$TARGET"
psql_in "$TARGET" < "$OUTPUT"

docker exec "$TARGET" psql -U "$DB_USER" -d "$DB" -c "
SELECT 'users' AS tabela, COUNT(*) AS wiersze FROM users
UNION ALL SELECT 'user_species', COUNT(*) FROM user_species
UNION ALL SELECT 'trees', COUNT(*) FROM trees
UNION ALL SELECT 'admin_actions', COUNT(*) FROM admin_actions
UNION ALL SELECT 'user_overview (widok)', COUNT(*) FROM user_overview
UNION ALL SELECT 'user_state', COUNT(*) FROM user_state
UNION ALL SELECT 'sensors', COUNT(*) FROM sensors
UNION ALL SELECT 'login_attempts', COUNT(*) FROM login_attempts
UNION ALL SELECT 'cron_runs', COUNT(*) FROM cron_runs;"
docker exec "$TARGET" psql -U "$DB_USER" -d "$DB" -c "SELECT id, login, email, role FROM users ORDER BY id;"
