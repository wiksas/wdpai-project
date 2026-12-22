<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Zapytania zadania cyklicznego: sprzątanie wygasłych danych, dziennik przypomnień i uruchomień.
 */
final class MaintenanceRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /** Linki aktywacyjne po terminie ważności; zwraca liczbę usuniętych. */
    public function purgeExpiredVerifications(): int
    {
        return $this->db->exec('DELETE FROM email_verifications WHERE expires_at < now()') ?: 0;
    }

    /**
     * Aktywne konta z potwierdzonym adresem, które dziś nie dostały jeszcze przypomnienia.
     *
     * @return list<array{id: int, name: string, email: string, language: string}>
     */
    public function usersToRemind(string $today): array
    {
        $statement = $this->db->prepare(
            'SELECT u.id, u.name, u.email, u.language FROM users u
             LEFT JOIN reminder_log r ON r.user_id = u.id AND r.sent_on = :today
             WHERE u.email_verified_at IS NOT NULL AND u.blocked_at IS NULL AND r.user_id IS NULL
             ORDER BY u.id',
        );
        $statement->execute(['today' => $today]);

        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'email' => (string) $row['email'], 'language' => (string) $row['language']],
            $statement->fetchAll(),
        );
    }

    /**
     * Zapisuje wysłane przypomnienie; false, gdy inny proces zdążył je zapisać dziś wcześniej.
     */
    public function markReminded(int $userId, string $today, int $trees): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO reminder_log (user_id, sent_on, trees) VALUES (:id, :today, :trees) ON CONFLICT DO NOTHING',
        );
        $statement->execute(['id' => $userId, 'today' => $today, 'trees' => $trees]);

        return $statement->rowCount() === 1;
    }

    public function forgetReminder(int $userId, string $today): void
    {
        $statement = $this->db->prepare('DELETE FROM reminder_log WHERE user_id = :id AND sent_on = :today');
        $statement->execute(['id' => $userId, 'today' => $today]);
    }

    public function startRun(): int
    {
        return (int) $this->db->query('INSERT INTO cron_runs DEFAULT VALUES RETURNING id')->fetchColumn();
    }

    public function finishRun(int $id, bool $ok, string $summary): void
    {
        $statement = $this->db->prepare('UPDATE cron_runs SET finished_at = now(), ok = :ok, summary = :summary WHERE id = :id');
        $statement->execute(['id' => $id, 'ok' => $ok ? 'true' : 'false', 'summary' => mb_substr($summary, 0, 255)]);
    }
}
