<?php

declare(strict_types=1);

// Autoloader aplikacji (App\ -> src/) i klas testowych (Tests\ -> tests/). Testy nie łączą się z bazą ani siecią.
require __DIR__ . '/../vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Tests\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen('Tests\\'))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

error_reporting(E_ALL);
date_default_timezone_set('Europe/Warsaw');

// Ostrzeżenie lub przestarzałe wywołanie w testowanym kodzie kończy test błędem, zamiast przejść niezauważone.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
