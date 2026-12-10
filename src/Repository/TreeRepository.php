<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Tree;

/**
 * CRUD drzewek użytkownika w tabeli `trees` (`docker/db/06-trees.sql`, stanowisko: `10-tree-location.sql`);
 * wiersze mapuje na obiekty `Tree`.
 * Każde zapytanie jest zawężone do konta (`user_id`), więc nie da się odczytać ani zmienić cudzego okazu.
 */
final class TreeRepository
{
    public const FIRST_ID = 100;

    private readonly string $migrationFile;

    public function __construct()
    {
        $this->migrationFile = dirname(__DIR__, 2) . '/docker/db/06-trees.sql';
    }

    /**
     * @return list<Tree>
     */
    public function findAllForUser(int $userId): array
    {
        return Database::withMigration($this->migrationFile, static function () use ($userId): array {
            $statement = Database::connection()->prepare('SELECT * FROM trees WHERE user_id = :user ORDER BY id');
            $statement->execute(['user' => $userId]);

            return array_map(Tree::fromRow(...), $statement->fetchAll());
        });
    }

    public function findForUser(int $userId, int $id): ?Tree
    {
        return Database::withMigration($this->migrationFile, static function () use ($userId, $id): ?Tree {
            $statement = Database::connection()->prepare('SELECT * FROM trees WHERE user_id = :user AND id = :id');
            $statement->execute(['user' => $userId, 'id' => $id]);
            $row = $statement->fetch();

            return $row === false ? null : Tree::fromRow($row);
        });
    }

    /**
     * Zapisuje nowy okaz. Bez `id` dostaje kolejny numer w koncie (od 100); blokada wiersza konta chroni przed
     * dwoma okazami o tym samym numerze przy równoczesnych zapisach. Z `id` (import ze starego stanu) istniejący
     * numer zostaje bez zmian.
     */
    public function insert(Tree $tree): Tree
    {
        return Database::withMigration($this->migrationFile, function () use ($tree): Tree {
            $db = Database::connection();
            $db->beginTransaction();
            try {
                $db->prepare('SELECT 1 FROM users WHERE id = :user FOR UPDATE')->execute(['user' => $tree->userId]);

                $id = $tree->id;
                if ($id === null) {
                    $next = $db->prepare('SELECT COALESCE(MAX(id), :before) + 1 FROM trees WHERE user_id = :user');
                    $next->execute(['before' => self::FIRST_ID - 1, 'user' => $tree->userId]);
                    $id = (int) $next->fetchColumn();
                }

                $statement = $db->prepare(
                    'INSERT INTO trees (user_id, id, name, common_name, species, category, style, pot, age, photo_file, latitude, longitude, created_at)
                     VALUES (:user, :id, :name, :common_name, :species, :category, :style, :pot, :age, :photo_file, :latitude, :longitude, :created_at)
                     ON CONFLICT (user_id, id) DO NOTHING
                     RETURNING *'
                );
                $statement->execute(['user' => $tree->userId, 'id' => $id, ...$this->columns($tree),
                    'created_at' => $tree->createdAt->format(DATE_ATOM)]);
                $row = $statement->fetch();
                $db->commit();
            } catch (\Throwable $exception) {
                $db->rollBack();
                throw $exception;
            }

            return $row === false ? $this->findForUser($tree->userId, $id) ?? $tree : Tree::fromRow($row);
        });
    }

    /**
     * @return bool false, gdy okazu nie ma (np. usunięty w innej karcie)
     */
    public function update(Tree $tree): bool
    {
        return Database::withMigration($this->migrationFile, function () use ($tree): bool {
            $statement = Database::connection()->prepare(
                'UPDATE trees SET name = :name, common_name = :common_name, species = :species, category = :category,
                        style = :style, pot = :pot, age = :age, photo_file = :photo_file, latitude = :latitude,
                        longitude = :longitude, updated_at = now()
                 WHERE user_id = :user AND id = :id'
            );
            $statement->execute(['user' => $tree->userId, 'id' => $tree->id, ...$this->columns($tree)]);

            return $statement->rowCount() === 1;
        });
    }

    public function delete(int $userId, int $id): bool
    {
        return Database::withMigration($this->migrationFile, static function () use ($userId, $id): bool {
            $statement = Database::connection()->prepare('DELETE FROM trees WHERE user_id = :user AND id = :id');
            $statement->execute(['user' => $userId, 'id' => $id]);

            return $statement->rowCount() === 1;
        });
    }

    /**
     * @return array<string, int|float|string|null>
     */
    private function columns(Tree $tree): array
    {
        return [
            'name' => $tree->name,
            'common_name' => $tree->commonName,
            'species' => $tree->species,
            'category' => $tree->category,
            'style' => $tree->style,
            'pot' => $tree->pot,
            'age' => $tree->age,
            'photo_file' => $tree->photoFile,
            'latitude' => $tree->latitude,
            'longitude' => $tree->longitude,
        ];
    }
}
