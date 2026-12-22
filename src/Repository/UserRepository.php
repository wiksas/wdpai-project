<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use PDO;
use PDOException;

/**
 * Konta użytkowników (`users`, `user_species`); wiersze mapuje na model `User`.
 * Hash hasła nie opuszcza repozytorium i AuthService: widoki dostają User::toView().
 */
final class UserRepository
{
    private const UNIQUE_VIOLATION = '23505';

    private const COLUMNS = 'id, login, email, name, password_hash, role, level, email_verified_at, blocked_at, language, location, bio, bonsai_since, avatar, is_public';

    public function __construct(private readonly PDO $db)
    {
    }

    public function findById(int $id): ?User
    {
        $statement = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $this->hydrate($statement->fetch());
    }

    /**
     * Konta, które pokazują profil, od najdłuższego stażu z bonsai, z liczbą własnych drzewek (bez przykładowych).
     * Lista nie pokazuje gatunków, więc `species` jest puste.
     *
     * @return list<array{user: User, trees: int}>
     */
    public function findPublic(int $limit, int $offset): array
    {
        $statement = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ', (SELECT count(*) FROM trees WHERE trees.user_id = users.id) AS tree_count
             FROM users
             WHERE is_public AND blocked_at IS NULL AND email_verified_at IS NOT NULL
             ORDER BY bonsai_since NULLS LAST, id
             LIMIT :limit OFFSET :offset',
        );
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            static fn (array $row): array => ['user' => User::fromRow($row, []), 'trees' => (int) $row['tree_count']],
            $statement->fetchAll(),
        );
    }

    /**
     * Szuka po loginie lub adresie e-mail (bez rozróżniania wielkości liter).
     */
    public function findByLogin(string $login): ?User
    {
        $needle = mb_strtolower(trim($login));
        if ($needle === '') {
            return null;
        }

        $statement = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM users WHERE lower(login) = :login OR lower(email) = :email LIMIT 1');
        $statement->execute(['login' => $needle, 'email' => $needle]);

        return $this->hydrate($statement->fetch());
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM users WHERE lower(email) = :email');
        $statement->execute(['email' => mb_strtolower(trim($email))]);

        return $statement->fetchColumn() !== false;
    }

    public function loginExists(string $login): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM users WHERE lower(login) = :login');
        $statement->execute(['login' => mb_strtolower(trim($login))]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Zakłada konto z gatunkami w jednej transakcji.
     * Gdy login lub e-mail zajęto w międzyczasie, rzuca DuplicateUserException z nazwą pola.
     *
     * @param list<string> $species
     */
    public function create(string $login, string $name, string $email, string $passwordHash, string $level, array $species, string $language): User
    {
        $this->db->beginTransaction();

        try {
            $statement = $this->db->prepare(
                'INSERT INTO users (login, email, name, password_hash, level, language) VALUES (:login, :email, :name, :hash, :level, :language) RETURNING id',
            );
            $statement->execute(['login' => $login, 'email' => $email, 'name' => $name, 'hash' => $passwordHash, 'level' => $level, 'language' => $language]);
            $id = (int) $statement->fetchColumn();

            $this->insertSpecies($id, $species);
            $this->db->commit();
        } catch (PDOException $exception) {
            $this->db->rollBack();
            if ($exception->getCode() === self::UNIQUE_VIOLATION) {
                // Komunikat PostgreSQL zawiera nazwę naruszonego indeksu (users_login_lower_key / users_email_lower_key).
                throw new DuplicateUserException(str_contains($exception->getMessage(), 'users_login_lower_key') ? 'login' : 'email');
            }

            throw $exception;
        }

        return $this->findById($id) ?? throw new \LogicException('Konto ' . $id . ' zniknęło tuż po zapisie.');
    }

    /**
     * Zapisuje profil i zastępuje listę gatunków w jednej transakcji.
     *
     * @param array{name: string, location: string, bio: string, bonsaiSince: ?int, level: string, species: list<string>, isPublic: bool} $data
     */
    public function updateProfile(int $id, array $data, ?string $avatar): void
    {
        $this->db->beginTransaction();

        try {
            $statement = $this->db->prepare(
                'UPDATE users SET name = :name, location = :location, bio = :bio, bonsai_since = :since, level = :level, avatar = :avatar, is_public = :public WHERE id = :id',
            );
            $statement->execute([
                'id' => $id,
                'name' => $data['name'],
                'location' => $data['location'],
                'bio' => $data['bio'],
                'since' => $data['bonsaiSince'],
                'level' => $data['level'],
                'avatar' => $avatar,
                'public' => $data['isPublic'] ? 'true' : 'false',
            ]);

            $this->db->prepare('DELETE FROM user_species WHERE user_id = :id')->execute(['id' => $id]);
            $this->insertSpecies($id, $data['species']);
            $this->db->commit();
        } catch (PDOException $exception) {
            $this->db->rollBack();

            throw $exception;
        }
    }

    /**
     * @param list<string> $species
     */
    private function insertSpecies(int $id, array $species): void
    {
        $statement = $this->db->prepare('INSERT INTO user_species (user_id, species) VALUES (:id, :species)');
        foreach (array_unique($species) as $item) {
            $statement->execute(['id' => $id, 'species' => $item]);
        }
    }

    /** Po udanym logowaniu: czas logowania i (opcjonalnie) hash przeliczony silniejszym algorytmem. */
    public function recordLogin(int $id, ?string $newPasswordHash = null): void
    {
        if ($newPasswordHash !== null) {
            $statement = $this->db->prepare('UPDATE users SET last_login_at = now(), password_hash = :hash WHERE id = :id');
            $statement->execute(['id' => $id, 'hash' => $newPasswordHash]);

            return;
        }

        $statement = $this->db->prepare('UPDATE users SET last_login_at = now() WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /** Język, w którym konto dostaje e-maile. */
    public function setLanguage(int $id, string $language): void
    {
        $statement = $this->db->prepare('UPDATE users SET language = :language WHERE id = :id AND language <> :current');
        $statement->execute(['id' => $id, 'language' => $language, 'current' => $language]);
    }

    /** Potwierdza adres e-mail (link z wiadomości). Nie nadpisuje daty wcześniejszego potwierdzenia. */
    public function markEmailVerified(int $id): void
    {
        $statement = $this->db->prepare('UPDATE users SET email_verified_at = now() WHERE id = :id AND email_verified_at IS NULL');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed>|false $row
     */
    private function hydrate(array|false $row): ?User
    {
        if ($row === false) {
            return null;
        }

        $statement = $this->db->prepare('SELECT species FROM user_species WHERE user_id = :id ORDER BY species');
        $statement->execute(['id' => $row['id']]);

        return User::fromRow($row, $statement->fetchAll(PDO::FETCH_COLUMN));
    }
}
