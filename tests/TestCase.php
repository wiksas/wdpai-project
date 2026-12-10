<?php

declare(strict_types=1);

namespace Tests;

use Throwable;

/**
 * Baza testów jednostkowych uruchamianych przez `tests/run.php` (bez PHPUnit: projekt nie ma zależności zewnętrznych).
 * Każda metoda `test…` dostaje nowy obiekt klasy testowej, więc testy nie dzielą stanu.
 */
abstract class TestCase
{
    private int $assertions = 0;

    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }

    public function assertionCount(): int
    {
        return $this->assertions;
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->check($expected === $actual, $message, 'Oczekiwano ' . self::export($expected) . ', jest ' . self::export($actual));
    }

    protected function assertNotSame(mixed $unexpected, mixed $actual, string $message = ''): void
    {
        $this->check($unexpected !== $actual, $message, 'Wartość nie powinna być równa ' . self::export($unexpected));
    }

    protected function assertTrue(mixed $actual, string $message = ''): void
    {
        $this->assertSame(true, $actual, $message);
    }

    protected function assertFalse(mixed $actual, string $message = ''): void
    {
        $this->assertSame(false, $actual, $message);
    }

    protected function assertNull(mixed $actual, string $message = ''): void
    {
        $this->assertSame(null, $actual, $message);
    }

    protected function assertMatches(string $pattern, string $actual, string $message = ''): void
    {
        $this->check(preg_match($pattern, $actual) === 1, $message, self::export($actual) . ' nie pasuje do ' . $pattern);
    }

    protected function assertStringContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->check(str_contains($haystack, $needle), $message, self::export($haystack) . ' nie zawiera ' . self::export($needle));
    }

    protected function assertStringNotContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->check(!str_contains($haystack, $needle), $message, self::export($haystack) . ' zawiera ' . self::export($needle));
    }

    /**
     * @param array<mixed> $array
     */
    protected function assertContains(mixed $needle, array $array, string $message = ''): void
    {
        $this->check(in_array($needle, $array, true), $message, self::export($array) . ' nie zawiera ' . self::export($needle));
    }

    /**
     * @param array<mixed> $array
     */
    protected function assertNotContains(mixed $needle, array $array, string $message = ''): void
    {
        $this->check(!in_array($needle, $array, true), $message, self::export($array) . ' zawiera ' . self::export($needle));
    }

    /**
     * @param array<mixed> $array
     */
    protected function assertArrayNotHasKey(string|int $key, array $array, string $message = ''): void
    {
        $this->check(!array_key_exists($key, $array), $message, 'Tablica ma klucz ' . self::export($key));
    }

    /**
     * @param class-string<Throwable> $class
     */
    protected function assertThrows(string $class, callable $operation, string $message = ''): void
    {
        try {
            $operation();
        } catch (Throwable $exception) {
            $this->check($exception instanceof $class, $message, 'Oczekiwano ' . $class . ', rzucono ' . $exception::class);
            return;
        }

        $this->check(false, $message, 'Oczekiwano wyjątku ' . $class . ', nic nie rzucono');
    }

    private function check(bool $passed, string $message, string $detail): void
    {
        $this->assertions++;
        if (!$passed) {
            throw new AssertionFailed($message !== '' ? $message . ': ' . $detail : $detail);
        }
    }

    private static function export(mixed $value): string
    {
        $text = var_export($value, true);
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return mb_strlen($text) > 200 ? mb_substr($text, 0, 200) . '…' : $text;
    }
}
