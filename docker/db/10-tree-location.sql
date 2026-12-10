-- Stanowisko własnego drzewka (balkon, ogród): współrzędne w stopniach, opcjonalne, ale tylko obie naraz.
-- Pięć miejsc po przecinku to ok. 1 m; formularz z przyciskiem lokalizacji zaokrągla do trzech (ok. 100 m).
-- Polecenia są idempotentne.

ALTER TABLE trees ADD COLUMN IF NOT EXISTS latitude NUMERIC(8, 5) NULL;
ALTER TABLE trees ADD COLUMN IF NOT EXISTS longitude NUMERIC(8, 5) NULL;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'trees_latitude_range') THEN
        ALTER TABLE trees ADD CONSTRAINT trees_latitude_range CHECK (latitude BETWEEN -90 AND 90);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'trees_longitude_range') THEN
        ALTER TABLE trees ADD CONSTRAINT trees_longitude_range CHECK (longitude BETWEEN -180 AND 180);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'trees_location_pair') THEN
        ALTER TABLE trees ADD CONSTRAINT trees_location_pair CHECK ((latitude IS NULL) = (longitude IS NULL));
    END IF;
END
$$;
