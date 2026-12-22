-- Język e-maili konta. Interfejs czyta język z ciasteczka, ale przypomnienia wysyła CRON, który ciasteczka nie widzi.
-- Zapisują go rejestracja, logowanie i przełącznik języka. Polecenia są idempotentne.

ALTER TABLE users ADD COLUMN IF NOT EXISTS language VARCHAR(2) NOT NULL DEFAULT 'pl';

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'users_language_known') THEN
        ALTER TABLE users ADD CONSTRAINT users_language_known CHECK (language IN ('pl', 'en'));
    END IF;
END
$$;
