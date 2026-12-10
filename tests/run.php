<?php

declare(strict_types=1);

/**
 * Runner testów jednostkowych bez zależności: `php tests/run.php [fragment nazwy klasy]`.
 * Wykonuje publiczne metody `test…` z klas `tests/Unit/*Test.php`, każdą na nowym obiekcie.
 * Kod wyjścia 1, gdy którykolwiek test nie przejdzie (albo nie znaleziono testów).
 */

use Tests\AssertionFailed;
use Tests\TestCase;

require __DIR__ . '/bootstrap.php';

$filter = $argv[1] ?? '';
$files = glob(__DIR__ . '/Unit/*Test.php') ?: [];
sort($files);

$total = 0;
$failed = 0;
$assertions = 0;
$started = microtime(true);

foreach ($files as $file) {
    $class = 'Tests\\Unit\\' . basename($file, '.php');
    if ($filter !== '' && stripos($class, $filter) === false) {
        continue;
    }

    require_once $file;
    $reflection = new ReflectionClass($class);
    if ($reflection->isAbstract() || !$reflection->isSubclassOf(TestCase::class)) {
        continue;
    }

    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (!str_starts_with($method->getName(), 'test') || $method->getDeclaringClass()->getName() !== $class) {
            continue;
        }

        $total++;
        $name = $reflection->getShortName() . '::' . $method->getName();
        /** @var TestCase $test */
        $test = $reflection->newInstance();
        $status = 'PASS';
        $detail = '';

        try {
            $test->setUp();
            try {
                $method->invoke($test);
            } finally {
                $test->tearDown();
            }
        } catch (AssertionFailed $failure) {
            $status = 'FAIL';
            $detail = $failure->getMessage();
        } catch (Throwable $error) {
            $status = 'ERROR';
            $detail = $error::class . ': ' . $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')';
        }

        $assertions += $test->assertionCount();
        if ($status === 'PASS' && $test->assertionCount() === 0) {
            $status = 'FAIL';
            $detail = 'Test nie sprawdził żadnej asercji';
        }
        if ($status !== 'PASS') {
            $failed++;
        }

        echo str_pad($status, 6), $name, PHP_EOL;
        if ($detail !== '') {
            echo '      ', $detail, PHP_EOL;
        }
    }
}

printf(
    "%sTesty: %d, zaliczone: %d, niezaliczone: %d, asercje: %d (%.2f s)%s",
    PHP_EOL,
    $total,
    $total - $failed,
    $failed,
    $assertions,
    microtime(true) - $started,
    PHP_EOL,
);

if ($total === 0) {
    echo 'Nie znaleziono testów.', PHP_EOL;
    exit(1);
}

exit($failed > 0 ? 1 : 0);
