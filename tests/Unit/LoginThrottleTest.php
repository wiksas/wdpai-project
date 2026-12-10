<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\LoginAttemptRepository;
use App\Service\LoginThrottle;
use Tests\Support\FakePdo;
use Tests\TestCase;

/**
 * Wyliczanie czasu blokady. Repozytorium dostaje FakePdo: zwraca wiek (w sekundach) `n`-tej od końca próby
 * dla loginu i dla adresu IP, tak jak zapytanie w PostgreSQL.
 */
final class LoginThrottleTest extends TestCase
{
    private const IP = '192.168.1.5';

    private FakePdo $db;

    private function throttle(?int $loginAge, ?int $ipAge): LoginThrottle
    {
        $this->db = new FakePdo(static function (string $sql) use ($loginAge, $ipAge): mixed {
            $age = str_contains($sql, 'inet') ? $ipAge : $loginAge;

            return $age === null ? false : (string) $age . '.734';
        });

        return new LoginThrottle(new LoginAttemptRepository($this->db));
    }

    public function testBelowLimitCanTryAgain(): void
    {
        $this->assertNull($this->throttle(null, null)->check('jan', self::IP));
    }

    public function testLoginLimitWaitsUntilOldestAttemptLeavesWindow(): void
    {
        $this->assertSame(LoginThrottle::WINDOW - 100, $this->throttle(100, null)->check('jan', self::IP));
        $this->assertSame(1, $this->throttle(LoginThrottle::WINDOW - 1, null)->check('jan', self::IP));
        $this->assertSame(1, $this->throttle(LoginThrottle::WINDOW, null)->check('jan', self::IP), 'zawsze co najmniej 1 s');
    }

    public function testLongerOfLoginAndIpLimitWins(): void
    {
        $this->assertSame(800, $this->throttle(600, 100)->check('jan', self::IP));
        $this->assertSame(800, $this->throttle(100, 600)->check('jan', self::IP));
        $this->assertSame(300, $this->throttle(null, 600)->check('jan', self::IP), 'sam limit na IP');
    }

    public function testQueriesUseNormalizedLoginAndLimits(): void
    {
        $this->throttle(null, null)->check('  Jan.KOWALSKI ', self::IP);

        [$login, $ip] = $this->db->queries;
        $this->assertSame('jan.kowalski', $login['params']['value']);
        $this->assertSame(LoginThrottle::MAX_PER_LOGIN - 1, $login['params']['skip']);
        $this->assertSame(LoginThrottle::WINDOW, $login['params']['window']);
        $this->assertSame(self::IP, $ip['params']['value']);
        $this->assertSame(LoginThrottle::MAX_PER_IP - 1, $ip['params']['skip']);
    }

    public function testClientIpAcceptsOnlyValidAddress(): void
    {
        $previous = $_SERVER['REMOTE_ADDR'] ?? null;
        try {
            $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
            $this->assertSame('203.0.113.7', LoginThrottle::clientIp());
            $_SERVER['REMOTE_ADDR'] = '::1';
            $this->assertSame('::1', LoginThrottle::clientIp());
            $_SERVER['REMOTE_ADDR'] = '999.1.1.1';
            $this->assertSame('0.0.0.0', LoginThrottle::clientIp());
            unset($_SERVER['REMOTE_ADDR']);
            $this->assertSame('0.0.0.0', LoginThrottle::clientIp());
        } finally {
            if ($previous !== null) {
                $_SERVER['REMOTE_ADDR'] = $previous;
            }
        }
    }
}
