<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\RegistrationRules;
use App\Service\Session;
use Tests\Support\FakePdo;
use Tests\TestCase;

/**
 * Reguły rejestracji. Zajętość loginu i e-maila sprawdza UserRepository na FakePdo: w „bazie” są tylko
 * login `zajety` i adres `zajety@example.com`.
 */
final class RegistrationRulesTest extends TestCase
{
    private FakePdo $db;
    private RegistrationRules $rules;

    public function setUp(): void
    {
        $this->db = new FakePdo(static function (string $sql, array $params): mixed {
            $value = $params['login'] ?? $params['email'] ?? null;

            return in_array($value, ['zajety', 'zajety@example.com'], true) ? 1 : false;
        });
        $this->rules = new RegistrationRules(new AuthService(new UserRepository($this->db), new Session()));
    }

    public function testNormalizeTrimsAndLowercases(): void
    {
        $this->assertSame('jan.kowalski', RegistrationRules::normalize('  Jan.Kowalski '));
        $this->assertSame('łucja@example.com', RegistrationRules::normalize("\tŁUCJA@Example.COM\n"));
        $this->assertSame('', RegistrationRules::normalize('   '));
    }

    public function testFreeLoginWithValidFormatIsAvailable(): void
    {
        foreach (['abc', 'jan.kowalski', 'ola_2', 'a-b', 'a' . str_repeat('x', 29)] as $login) {
            $this->assertSame(['valid' => true, 'available' => true, 'message' => ''], $this->rules->checkLogin($login), $login);
        }
    }

    public function testTakenLoginIsValidButUnavailable(): void
    {
        $result = $this->rules->checkLogin('zajety');

        $this->assertTrue($result['valid']);
        $this->assertFalse($result['available']);
        $this->assertNotSame('', $result['message']);
    }

    public function testReservedLoginIsUnavailableWithoutQuery(): void
    {
        foreach (['admin', 'root', 'komorebi'] as $login) {
            $result = $this->rules->checkLogin($login);
            $this->assertTrue($result['valid'], $login);
            $this->assertFalse($result['available'], $login);
        }
        $this->assertSame([], $this->db->queries);
    }

    public function testMalformedLoginIsRejectedWithoutQuery(): void
    {
        $invalid = ['ab', '1abc', '_jan', 'jan@example.com', 'jan kowalski', 'łukasz', 'Jan', 'a' . str_repeat('x', 30), ''];
        foreach ($invalid as $login) {
            $result = $this->rules->checkLogin($login);
            $this->assertFalse($result['valid'], $login);
            $this->assertNull($result['available'], $login);
            $this->assertNotSame('', $result['message'], $login);
        }
        $this->assertSame([], $this->db->queries, 'zły format nie pyta bazy');
    }

    public function testFreeEmailIsAvailable(): void
    {
        $this->assertSame(['valid' => true, 'available' => true, 'message' => ''], $this->rules->checkEmail('jan@example.com'));
        $this->assertSame('jan@example.com', $this->db->queries[0]['params']['email']);
    }

    public function testTakenEmailIsUnavailable(): void
    {
        $result = $this->rules->checkEmail('zajety@example.com');

        $this->assertTrue($result['valid']);
        $this->assertFalse($result['available']);
        $this->assertNotSame('', $result['message']);
    }

    public function testMalformedOrTooLongEmailIsRejectedWithoutQuery(): void
    {
        $tooLong = str_repeat('a', 109) . '@example.com';
        foreach (['', 'jan', 'jan@', '@example.com', 'jan kowalski@example.com', $tooLong] as $email) {
            $result = $this->rules->checkEmail($email);
            $this->assertFalse($result['valid'], $email);
            $this->assertNull($result['available'], $email);
        }
        $this->assertSame([], $this->db->queries);
    }
}
