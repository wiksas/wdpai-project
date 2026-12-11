<?php

declare(strict_types=1);

namespace App\Repository;

use App\Service\AdminActionException;
use App\Service\Translator;
use PDO;
use Throwable;

/**
 * Konta z perspektywy administratora: lista z widoku `user_overview` i zmiany kont zapisywane razem z wpisem
 * w dzienniku `admin_actions` (jedna transakcja: zmiana bez wpisu albo wpis bez zmiany nie mogą się zdarzyć).
 * Odczyty konta przy logowaniu zostają w UserRepository.
 */
final class AdminRepository
{
    private const MIGRATION = __DIR__ . '/../../docker/db/08-admin-audit.sql';

    private const COLUMNS = 'id, login, name, email, role, level, verified, blocked_at, created_at, last_login_at, tree_count, sensor_count';

    public function __construct(private readonly PDO $db, private readonly Translator $translator = new Translator())
    {
    }

    /**
     * Konta posortowane po loginie. `$search` szuka w loginie, imieniu i e-mailu (znaki `%` i `_` traktowane dosłownie).
     *
     * @return list<array<string, mixed>>
     */
    public function overview(?string $search, ?string $role): array
    {
        $where = [];
        $params = [];

        if ($search !== null && $search !== '') {
            // Znak ucieczki `!` zamiast `\`: parser PDO traktuje `\'` w SQL jako cytat i gubi parametry.
            $where[] = "(login ILIKE :login ESCAPE '!' OR name ILIKE :name ESCAPE '!' OR email ILIKE :email ESCAPE '!')";
            $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $params += ['login' => $pattern, 'name' => $pattern, 'email' => $pattern];
        }

        if ($role !== null) {
            $where[] = 'role = :role';
            $params['role'] = $role;
        }

        $sql = 'SELECT ' . self::COLUMNS . ' FROM user_overview'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY lower(login)';

        return Database::withMigration(self::MIGRATION, function () use ($sql, $params): array {
            $statement = $this->db->prepare($sql);
            $statement->execute($params);

            return $statement->fetchAll();
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        return Database::withMigration(self::MIGRATION, function () use ($id): ?array {
            $statement = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM user_overview WHERE id = :id');
            $statement->execute(['id' => $id]);
            $row = $statement->fetch();

            return $row === false ? null : $row;
        });
    }

    /**
     * Zmiany kont. `$check` dostaje zablokowany wiersz celu (`login`, `role`, `blocked`) i id aktywnych administratorów
     * (też zablokowane do końca transakcji), więc reguły serwisu działają na danych, których nikt w tej chwili nie zmieni;
     * rzucony w nim wyjątek wycofuje transakcję.
     *
     * @param callable(array<string, mixed>, list<int>): void $check
     * @return array<string, mixed> wiersz celu sprzed zmiany
     */
    public function setRole(int $adminId, int $targetId, string $role, callable $check): array
    {
        return $this->mutate($adminId, $targetId, 'role', $check, static function (PDO $db, array $target) use ($targetId, $role): string {
            $statement = $db->prepare('UPDATE users SET role = :role WHERE id = :id');
            $statement->execute(['role' => $role, 'id' => $targetId]);

            return $target['role'] . ' na ' . $role;
        });
    }

    /**
     * @param callable(array<string, mixed>, list<int>): void $check
     * @return array<string, mixed> wiersz celu sprzed zmiany
     */
    public function setBlocked(int $adminId, int $targetId, bool $blocked, callable $check): array
    {
        return $this->mutate($adminId, $targetId, $blocked ? 'block' : 'unblock', $check, static function (PDO $db) use ($targetId, $blocked): string {
            $statement = $db->prepare('UPDATE users SET blocked_at = ' . ($blocked ? 'now()' : 'NULL') . ' WHERE id = :id');
            $statement->execute(['id' => $targetId]);

            return '';
        });
    }

    /**
     * Usuwa konto; drzewka, stan, czujniki i weryfikacje znikają przez ON DELETE CASCADE.
     *
     * @param callable(array<string, mixed>, list<int>): void $check
     * @return array<string, mixed> wiersz celu sprzed usunięcia
     */
    public function delete(int $adminId, int $targetId, callable $check): array
    {
        return $this->mutate($adminId, $targetId, 'delete', $check, static function (PDO $db) use ($targetId): string {
            $statement = $db->prepare('DELETE FROM users WHERE id = :id');
            $statement->execute(['id' => $targetId]);

            return '';
        });
    }

    /**
     * Ostatnie wpisy dziennika: login administratora jest aktualny (LEFT JOIN, null po usunięciu jego konta),
     * login celu to kopia z chwili akcji.
     *
     * @return list<array<string, mixed>>
     */
    public function recentActions(int $limit = 20): array
    {
        return Database::withMigration(self::MIGRATION, function () use ($limit): array {
            $statement = $this->db->prepare(
                'SELECT a.id, a.action, a.detail, a.target_id, a.target_login, a.created_at, u.login AS admin_login
                 FROM admin_actions a
                 LEFT JOIN users u ON u.id = a.admin_id
                 ORDER BY a.created_at DESC, a.id DESC
                 LIMIT :limit'
            );
            $statement->bindValue('limit', $limit, PDO::PARAM_INT);
            $statement->execute();

            return $statement->fetchAll();
        });
    }

    /**
     * W jednej transakcji: blokuje aktywnych administratorów (zawsze w kolejności id, bez zakleszczeń) i wiersz celu,
     * sprawdza reguły, wykonuje zmianę i zapisuje wpis w dzienniku. Dwie równoczesne degradacje czekają na siebie,
     * a druga widzi już wynik pierwszej.
     *
     * @param callable(array<string, mixed>, list<int>): void $check
     * @param callable(PDO, array<string, mixed>): string $change zwraca `detail` wpisu
     * @return array<string, mixed>
     */
    private function mutate(int $adminId, int $targetId, string $action, callable $check, callable $change): array
    {
        return Database::withMigration(self::MIGRATION, function () use ($adminId, $targetId, $action, $check, $change): array {
            $this->db->beginTransaction();
            try {
                $admins = $this->db->prepare("SELECT id FROM users WHERE role = 'admin' AND blocked_at IS NULL ORDER BY id FOR UPDATE");
                $admins->execute();
                $activeAdmins = array_map('intval', $admins->fetchAll(PDO::FETCH_COLUMN));

                $statement = $this->db->prepare('SELECT login, role, blocked_at IS NOT NULL AS blocked FROM users WHERE id = :id FOR UPDATE');
                $statement->execute(['id' => $targetId]);
                $target = $statement->fetch();
                if ($target === false) {
                    throw new AdminActionException($this->translator->t('admin.messages.accountGone'), 404);
                }

                $check($target, $activeAdmins);
                $detail = $change($this->db, $target);

                $log = $this->db->prepare(
                    'INSERT INTO admin_actions (admin_id, target_id, target_login, action, detail)
                     VALUES (:admin, :target, :login, :action, :detail)'
                );
                // Po usunięciu konta target_id byłby kluczem do nieistniejącego wiersza: zostaje sam login.
                $log->execute([
                    'admin' => $adminId,
                    'target' => $action === 'delete' ? null : $targetId,
                    'login' => $target['login'],
                    'action' => $action,
                    'detail' => mb_substr($detail, 0, 120),
                ]);

                $this->db->commit();

                return $target;
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $exception;
            }
        });
    }
}
