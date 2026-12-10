-- Klucz główny odczytów czujnika: jeden odczyt na czujnik i chwilę (wcześniej tabela nie miała PK). Idempotentne.
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'sensor_readings_pkey') THEN
        DELETE FROM sensor_readings a USING sensor_readings b
        WHERE a.ctid < b.ctid AND a.sensor_id = b.sensor_id AND a.at = b.at;
        ALTER TABLE sensor_readings ADD CONSTRAINT sensor_readings_pkey PRIMARY KEY (sensor_id, at);
    END IF;
END
$$;
