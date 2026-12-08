-- Role i blokada kont. Rola jest w users.role ('user' albo 'admin', ograniczenie z 01-schema.sql).
-- users.blocked_at: NULL = konto aktywne; data = administrator zablokował konto (logowanie i sesja odrzucone).
-- Konto demonstracyjne z rolą użytkownika, żeby obie role dało się pokazać na osobnych kontach.
-- Idempotentne.

ALTER TABLE users ADD COLUMN IF NOT EXISTS blocked_at TIMESTAMPTZ;

-- hodowca / hodowca (rola user, adres potwierdzony). Usuń przed wdrożeniem produkcyjnym.
INSERT INTO users (login, email, name, password_hash, role, level, email_verified_at)
SELECT 'hodowca', 'hodowca@komorebi.pl', 'Konto demo',
       '$argon2id$v=19$m=65536,t=4,p=1$NXZQVm80MmdldFVxZVIuRw$veNqt0btMgbYanvr0oK4CxEUorlpxQIaauAG8Obc3bw',
       'user', 'enthusiast', now()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE lower(login) = 'hodowca' OR lower(email) = 'hodowca@komorebi.pl');

INSERT INTO user_species (user_id, species)
SELECT id, 'juniperus' FROM users WHERE lower(login) = 'hodowca'
ON CONFLICT DO NOTHING;
