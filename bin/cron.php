<?php

declare(strict_types=1);

/**
 * Zadanie cykliczne KOMOREBI (CLI). Harmonogram: docker/cron/crontab (usługa `cron` w docker-compose.yaml).
 *
 *   php bin/cron.php              sprzątanie i przypomnienia
 *   php bin/cron.php cleanup      tylko sprzątanie
 *   php bin/cron.php reminders    tylko przypomnienia o podlewaniu
 *
 * Wynik trafia na standardowe wyjście, do storage/logs/cron.log i do tabeli cron_runs. Kod wyjścia 1 = błąd.
 */

use App\Repository\Database;
use App\Repository\DemoTreeRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\MaintenanceRepository;
use App\Repository\SensorRepository;
use App\Repository\TreeRepository;
use App\Repository\UserStateRepository;
use App\Service\CollectionService;
use App\Service\Mailer;
use App\Service\Maintenance;
use App\Service\Translator;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

$allTasks = ['cleanup', 'reminders'];
$tasks = array_slice($argv, 1) ?: $allTasks;
if (array_diff($tasks, $allTasks) !== []) {
    fwrite(STDERR, 'Użycie: php bin/cron.php [' . implode('|', $allTasks) . ']' . PHP_EOL);
    exit(2);
}

$logDirectory = dirname(__DIR__) . '/storage/logs';
if (!is_dir($logDirectory)) {
    mkdir($logDirectory, 0775, true);
}
$log = static function (string $line) use ($logDirectory): void {
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL;
    echo $entry;
    file_put_contents($logDirectory . '/cron.log', $entry, FILE_APPEND | LOCK_EX);
};

try {
    $db = Database::connection();
    $maintenance = new Maintenance(
        new MaintenanceRepository($db),
        new LoginAttemptRepository($db),
        static fn (Translator $translator): CollectionService => new CollectionService(new DemoTreeRepository(), new TreeRepository(), new UserStateRepository(), new SensorRepository(), $translator),
        Mailer::fromEnv(),
        rtrim((string) (getenv('APP_URL') ?: 'http://localhost:8080'), '/'),
        $log,
    );
    $ok = $maintenance->run($tasks, new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw')));
} catch (Throwable $exception) {
    // Np. baza nie odpowiada: wpis w logu zamiast cichego końca (cron_runs też jest wtedy niedostępne).
    $log('BŁĄD ' . $exception::class . ': ' . $exception->getMessage());
    $ok = false;
}

exit($ok ? 0 : 1);
