<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\LoginAttemptRepository;
use App\Repository\MaintenanceRepository;

/**
 * Zadanie cykliczne uruchamiane przez CRON (`bin/cron.php`): sprząta wygasłe dane i raz dziennie wysyła
 * przypomnienie o drzewkach czekających na podlanie. Bezpieczne przy ponowieniu: przypomnienie jest najpierw
 * rezerwowane w `reminder_log` (klucz konto + dzień), a przy błędzie SMTP rezerwacja jest cofana.
 */
final class Maintenance
{
    private const LOGIN_ATTEMPTS_RETENTION = 24 * 60 * 60;

    /** @var callable(string): void */
    private $log;

    public function __construct(
        private readonly MaintenanceRepository $repository,
        private readonly LoginAttemptRepository $attempts,
        private readonly CollectionService $collection,
        private readonly Mailer $mailer,
        private readonly string $appUrl,
        callable $log,
    ) {
        $this->log = $log;
    }

    /**
     * @param list<string> $tasks `cleanup`, `reminders`
     */
    public function run(array $tasks, \DateTimeImmutable $now): bool
    {
        $runId = $this->repository->startRun();
        $summary = [];
        $ok = true;

        try {
            if (in_array('cleanup', $tasks, true)) {
                $summary[] = $this->cleanup();
            }
            if (in_array('reminders', $tasks, true)) {
                [$line, $remindersOk] = $this->reminders($now->format('Y-m-d'));
                $summary[] = $line;
                $ok = $remindersOk;
            }
        } catch (\Throwable $exception) {
            $ok = false;
            $summary[] = 'błąd: ' . $exception->getMessage();
            ($this->log)('BŁĄD ' . $exception::class . ': ' . $exception->getMessage());
        }

        $this->repository->finishRun($runId, $ok, implode('; ', $summary));
        ($this->log)(($ok ? 'OK ' : 'NIEPOWODZENIE ') . implode('; ', $summary));

        return $ok;
    }

    private function cleanup(): string
    {
        $verifications = $this->repository->purgeExpiredVerifications();
        $attempts = $this->attempts->purgeOlderThan(self::LOGIN_ATTEMPTS_RETENTION);

        return sprintf('sprzątanie: %d wygasłych linków, %d starych prób logowania', $verifications, $attempts);
    }

    /**
     * @return array{0: string, 1: bool}
     */
    private function reminders(string $today): array
    {
        $sent = 0;
        $failed = 0;

        foreach ($this->repository->usersToRemind($today) as $user) {
            $thirsty = array_values(array_filter(
                $this->collection->all($user['id']),
                static fn (array $tree): bool => $tree['action'] !== null && $tree['actionType'] === 'water',
            ));
            if ($thirsty === [] || !$this->repository->markReminded($user['id'], $today, count($thirsty))) {
                continue;
            }

            try {
                $this->mailer->send($user['email'], 'Drzewka czekają na podlanie | KOMOREBI', ...$this->message($user['name'], $thirsty));
                $sent++;
            } catch (MailerException $exception) {
                $this->repository->forgetReminder($user['id'], $today);
                $failed++;
                ($this->log)('Nie wysłano przypomnienia do konta ' . $user['id'] . ': ' . $exception->getMessage());
            }
        }

        return [sprintf('przypomnienia: %d wysłanych, %d nieudanych', $sent, $failed), $failed === 0];
    }

    /**
     * @param list<array<string, mixed>> $trees
     * @return array{0: string, 1: string} treść tekstowa i HTML
     */
    private function message(string $name, array $trees): array
    {
        $lines = array_map(static fn (array $tree): string => (string) $tree['name'] . ': ' . (string) $tree['statusLabel'], $trees);
        $url = $this->appUrl . '/collection';
        $text = "Cześć {$name},\n\nte drzewka czekają dziś na podlanie:\n- " . implode("\n- ", $lines)
            . "\n\nZapisz podlanie w kolekcji: {$url}\n\nKOMOREBI";

        $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $items = implode('', array_map(static fn (string $line): string => '<li>' . $e($line) . '</li>', $lines));
        $html = '<p>Cześć ' . $e($name) . ',</p><p>te drzewka czekają dziś na podlanie:</p><ul>' . $items . '</ul>'
            . '<p><a href="' . $e($url) . '">Zapisz podlanie w kolekcji</a></p><p>KOMOREBI</p>';

        return [$text, $html];
    }
}
