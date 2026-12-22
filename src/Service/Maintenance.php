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

    /**
     * @param \Closure(Translator): CollectionService $collectionFor kolekcja z opisami w języku odbiorcy
     * @param callable(string): void $log
     */
    public function __construct(
        private readonly MaintenanceRepository $repository,
        private readonly LoginAttemptRepository $attempts,
        private readonly \Closure $collectionFor,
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

        $collections = [];

        foreach ($this->repository->usersToRemind($today) as $user) {
            $translator = new Translator($user['language']);
            $collection = $collections[$translator->language()] ??= ($this->collectionFor)($translator);
            $thirsty = array_values(array_filter(
                $collection->all($user['id']),
                static fn (array $tree): bool => $tree['action'] !== null && $tree['actionType'] === 'water',
            ));
            if ($thirsty === [] || !$this->repository->markReminded($user['id'], $today, count($thirsty))) {
                continue;
            }

            try {
                $message = EmailTemplate::watering($user['name'], $thirsty, $this->appUrl, $translator);
                $this->mailer->send($user['email'], $message['subject'], $message['text'], $message['html'], EmailTemplate::INLINE_IMAGES);
                $sent++;
            } catch (MailerException $exception) {
                $this->repository->forgetReminder($user['id'], $today);
                $failed++;
                ($this->log)('Nie wysłano przypomnienia do konta ' . $user['id'] . ': ' . $exception->getMessage());
            }
        }

        return [sprintf('przypomnienia: %d wysłanych, %d nieudanych', $sent, $failed), $failed === 0];
    }
}
