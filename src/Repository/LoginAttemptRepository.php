<?php

declare(strict_types=1);

namespace App\Repository;

use DateInterval;
use DateTimeImmutable;
use PDO;

/**
 * Nieudane próby logowania (`login_attempts`, `docker/db/09-login-attempts.sql`).
 * Tabelę zakłada samo repozytorium, gdy baza jest sprzed migracji.
 */
final class LoginAttemptRepository
{
    private const MIGRATION = __DIR__ . '/../../docker/db/09-login-attempts.sql';

    public function __construct(private readonly PDO $db)
    {
    }

    public function record(string $login, string $ip): void
    {
        Database::withMigration(self::MIGRATION, function () use ($login, $ip): void {
            $statement = $this->db->prepare('INSERT INTO login_attempts (login, ip) VALUES (:login, CAST(:ip AS inet))');
            $statement->execute(['login' => $login, 'ip' => $ip]);
        });
    }

    /**
     * Ile sekund temu była `$limit`-ta od końca próba dla tego loginu w oknie `$window` s (null: mniej prób).
     */
    public function ageOfNthLatestForLogin(string $login, int $limit, int $window): ?int
    {
        return $this->ageOfNthLatest('login = :value', $login, $limit, $window);
    }

    /** Jak ageOfNthLatestForLogin(), ale dla adresu IP. */
    public function ageOfNthLatestForIp(string $ip, int $limit, int $window): ?int
    {
        return $this->ageOfNthLatest('ip = CAST(:value AS inet)', $ip, $limit, $window);
    }

    public function deleteForLogin(string $login): void
    {
        Database::withMigration(self::MIGRATION, function () use ($login): void {
            $statement = $this->db->prepare('DELETE FROM login_attempts WHERE login = :login');
            $statement->execute(['login' => $login]);
        });
    }

    /**
     * Usuwa próby starsze niż podany wiek (sekundy albo DateInterval); zwraca liczbę usuniętych wierszy.
     * Wywołuje to LoginThrottle przy okazji zapisu, a docelowo zadanie CRON.
     */
    public function purgeOlderThan(DateInterval|int $age): int
    {
        $seconds = $age instanceof DateInterval
            ? (new DateTimeImmutable('@0'))->add($age)->getTimestamp()
            : $age;

        return Database::withMigration(self::MIGRATION, function () use ($seconds): int {
            $statement = $this->db->prepare('DELETE FROM login_attempts WHERE attempted_at < now() - make_interval(secs => :age)');
            $statement->execute(['age' => max(0, $seconds)]);

            return $statement->rowCount();
        });
    }

    /** `$condition` to stały fragment SQL z tej klasy, wartość idzie zawsze jako parametr. */
    private function ageOfNthLatest(string $condition, string $value, int $limit, int $window): ?int
    {
        return Database::withMigration(self::MIGRATION, function () use ($condition, $value, $limit, $window): ?int {
            $statement = $this->db->prepare(
                "SELECT EXTRACT(EPOCH FROM now() - attempted_at) FROM login_attempts
                 WHERE {$condition} AND attempted_at > now() - make_interval(secs => :window)
                 ORDER BY attempted_at DESC OFFSET :skip LIMIT 1",
            );
            $statement->bindValue('value', $value);
            $statement->bindValue('window', $window, PDO::PARAM_INT);
            $statement->bindValue('skip', max(0, $limit - 1), PDO::PARAM_INT);
            $statement->execute();
            $age = $statement->fetchColumn();

            return $age === false || $age === null ? null : (int) floor((float) $age);
        });
    }
}
