-- Zgoda na pokazanie profilu innym zalogowanym hodowcom (/keepers). Domyślnie nikt nie jest widoczny.
-- Polecenia są idempotentne.

ALTER TABLE users ADD COLUMN IF NOT EXISTS is_public BOOLEAN NOT NULL DEFAULT false;
