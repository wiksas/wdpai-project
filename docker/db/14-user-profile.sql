-- Profil hodowcy: skąd jest, opis, od którego roku prowadzi bonsai i zdjęcie (nazwa pliku w storage/uploads/{id}).
-- Pola są opcjonalne: pusty tekst albo NULL oznacza „nie podano”. Polecenia są idempotentne.

ALTER TABLE users ADD COLUMN IF NOT EXISTS location VARCHAR(60) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio VARCHAR(300) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN IF NOT EXISTS bonsai_since SMALLINT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(40) NULL;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'users_bonsai_since_range') THEN
        ALTER TABLE users ADD CONSTRAINT users_bonsai_since_range CHECK (bonsai_since BETWEEN 1950 AND 2100);
    END IF;
END
$$;
