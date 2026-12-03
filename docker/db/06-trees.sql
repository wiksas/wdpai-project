-- Drzewka dodane przez użytkownika (przykładowe okazy 1-4 są w kodzie: DemoTreeRepository).
-- Numer okazu jest liczony w obrębie konta od 100, bo zabiegi, zdjęcia, skany i czujniki wskazują okaz po tym numerze.
-- Polecenia są idempotentne.

CREATE TABLE IF NOT EXISTS trees (
    user_id     INTEGER     NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    id          INTEGER     NOT NULL CHECK (id >= 100),
    name        VARCHAR(40) NOT NULL,
    common_name VARCHAR(60) NOT NULL,
    species     VARCHAR(60) NOT NULL DEFAULT '',
    category    VARCHAR(10) NOT NULL CHECK (category IN ('conifer', 'deciduous')),
    style       VARCHAR(20) NOT NULL,
    pot         VARCHAR(40) NOT NULL DEFAULT '',
    age         SMALLINT    NOT NULL CHECK (age BETWEEN 1 AND 500),
    photo_file  VARCHAR(80),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (user_id, id)
);
