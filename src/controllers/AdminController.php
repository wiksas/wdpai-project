<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repository\AdminRepository;
use App\Repository\Database;
use App\Service\AdminActionException;
use App\Service\MediaStorage;
use App\Service\UserAdministration;
use App\Support\PolishDate;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Panel administratora: lista kont, zmiana roli, blokada i usuwanie. Każda akcja zaczyna się od requireAdmin()
 * (gość 401, zalogowany bez roli admin 403), a akcje POST także od requireCsrf().
 */
class AdminController extends AppController
{
    private const ROLE_FILTERS = ['all', 'user', 'admin'];
    private const MAX_SEARCH = 120;
    private const BACK = '/admin/users';

    private const ROLE_LABELS = ['user' => 'Użytkownik', 'admin' => 'Administrator'];
    private const STATUS_LABELS = ['active' => 'Aktywne', 'unverified' => 'Niepotwierdzone', 'blocked' => 'Zablokowane'];
    private const ACTION_LABELS = ['role' => 'Zmiana roli', 'block' => 'Blokada', 'unblock' => 'Odblokowanie', 'delete' => 'Usunięcie konta'];

    private ?AdminRepository $adminRepository = null;

    // Obsługa trasy: GET /admin/users?q=…&role=all|user|admin
    public function users(): void
    {
        $admin = $this->requireAdmin();

        $query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, self::MAX_SEARCH) : '';
        $role = is_string($_GET['role'] ?? null) && in_array($_GET['role'], self::ROLE_FILTERS, true) ? $_GET['role'] : 'all';

        $rows = $this->adminRepository()->overview($query !== '' ? $query : null, $role !== 'all' ? $role : null);

        $this->render('admin-users', [
            'pageTitle' => 'Administracja kont | KOMOREBI',
            'query' => $query,
            'roleFilter' => $role,
            'filtered' => $query !== '' || $role !== 'all',
            'accounts' => array_map(fn (array $row): array => $this->present($row, (int) $admin['id']), $rows),
            'actions' => array_map(fn (array $row): array => $this->presentAction($row), $this->adminRepository()->recentActions()),
        ]);
    }

    // Obsługa trasy: POST /admin/users/{id}/role, pole `role`: user|admin
    public function role(string $id): void
    {
        $admin = $this->requireAdmin();
        $this->requireCsrf();
        $targetId = $this->targetId($id);
        $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';

        try {
            $row = $this->administration()->changeRole((int) $admin['id'], $targetId, $role);
        } catch (AdminActionException $exception) {
            $this->respond($exception->getMessage(), self::BACK, [], false, $exception->status);
        }

        $message = $row['role'] === 'admin'
            ? 'Konto ' . $row['login'] . ' ma teraz rolę administratora.'
            : 'Konto ' . $row['login'] . ' ma teraz rolę użytkownika.';
        $this->respond($message, self::BACK, ['user' => $this->present($row, (int) $admin['id'])]);
    }

    // Obsługa trasy: POST /admin/users/{id}/block, pole `blocked`: 1 (zablokuj) albo 0 (odblokuj)
    public function block(string $id): void
    {
        $admin = $this->requireAdmin();
        $this->requireCsrf();
        $targetId = $this->targetId($id);
        $blocked = $_POST['blocked'] ?? null;
        if ($blocked !== '1' && $blocked !== '0') {
            $this->respond('Nieznana akcja. Odśwież stronę i spróbuj ponownie.', self::BACK, [], false, 422);
        }

        try {
            $row = $this->administration()->setBlocked((int) $admin['id'], $targetId, $blocked === '1');
        } catch (AdminActionException $exception) {
            $this->respond($exception->getMessage(), self::BACK, [], false, $exception->status);
        }

        $message = $blocked === '1'
            ? 'Konto ' . $row['login'] . ' zablokowane. Nie zaloguje się, dopóki go nie odblokujesz.'
            : 'Konto ' . $row['login'] . ' odblokowane.';
        $this->respond($message, self::BACK, ['user' => $this->present($row, (int) $admin['id'])]);
    }

    // Obsługa trasy: POST /admin/users/{id}/delete, usuń konto z drzewkami, czujnikami i zdjęciami
    public function destroy(string $id): void
    {
        $admin = $this->requireAdmin();
        $this->requireCsrf();
        $targetId = $this->targetId($id);

        try {
            $row = $this->administration()->delete((int) $admin['id'], $targetId);
        } catch (AdminActionException $exception) {
            $this->respond($exception->getMessage(), self::BACK, [], false, $exception->status);
        }

        $this->respond('Konto ' . $row['login'] . ' usunięte razem z drzewkami i zdjęciami.', self::BACK, ['user' => ['id' => $targetId, 'deleted' => true]]);
    }

    private function targetId(string $id): int
    {
        if (!ctype_digit($id) || strlen($id) > 9) {
            $this->abort(404, 'Nie ma takiego konta.');
        }

        return (int) $id;
    }

    private function adminRepository(): AdminRepository
    {
        return $this->adminRepository ??= new AdminRepository(Database::connection());
    }

    private function administration(): UserAdministration
    {
        return new UserAdministration($this->adminRepository(), new MediaStorage(), $this->states());
    }

    /**
     * Wiersz `user_overview` jako dane widoku i odpowiedzi JSON (te same klucze w obu miejscach).
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function present(array $row, int $selfId): array
    {
        $status = match (true) {
            $row['blocked_at'] !== null => 'blocked',
            !$row['verified'] => 'unverified',
            default => 'active',
        };

        return [
            'id' => (int) $row['id'],
            'login' => (string) $row['login'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'role' => (string) $row['role'],
            'roleLabel' => self::ROLE_LABELS[$row['role']] ?? (string) $row['role'],
            'status' => $status,
            'statusLabel' => self::STATUS_LABELS[$status],
            'blocked' => $status === 'blocked',
            'trees' => (int) $row['tree_count'],
            'sensors' => (int) $row['sensor_count'],
            'lastLogin' => $row['last_login_at'] !== null ? $this->formatDate((string) $row['last_login_at']) : 'Jeszcze nie',
            'isSelf' => (int) $row['id'] === $selfId,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function presentAction(array $row): array
    {
        $detail = (string) $row['detail'];
        if ($row['action'] === 'role') {
            $detail = strtr($detail, ['user' => 'użytkownik', 'admin' => 'administrator']);
        }

        return [
            'label' => self::ACTION_LABELS[$row['action']] ?? (string) $row['action'],
            'action' => (string) $row['action'],
            'detail' => $detail,
            'target' => (string) $row['target_login'],
            'admin' => $row['admin_login'] !== null ? (string) $row['admin_login'] : 'usunięte konto',
            'date' => $this->formatDate((string) $row['created_at']),
            'datetime' => (new DateTimeImmutable((string) $row['created_at']))->format(DATE_ATOM),
        ];
    }

    /** „4 maja 2026, 14:05” w strefie Europe/Warsaw. */
    private function formatDate(string $timestamp): string
    {
        $date = (new DateTimeImmutable($timestamp))->setTimezone(new DateTimeZone(PolishDate::TIMEZONE));

        return PolishDate::dayMonthYear($date) . ', ' . $date->format('H:i');
    }
}
