<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\User;
use Tests\TestCase;

final class UserTest extends TestCase
{
    private const HASH = '$2y$10$abcdefghijklmnopqrstuuSecretHashValue1234567890abcd';

    /**
     * @param array<string, mixed> $overrides
     */
    private static function user(array $overrides = []): User
    {
        return User::fromRow($overrides + [
            'id' => '7',
            'login' => 'jan.kowalski',
            'email' => 'jan@example.com',
            'name' => 'Jan Kowalski',
            'password_hash' => self::HASH,
            'role' => User::ROLE_USER,
            'level' => 'enthusiast',
            'email_verified_at' => '2026-05-04 10:00:00',
            'blocked_at' => null,
            'language' => 'en',
            'location' => 'Kraków',
            'bio' => '',
            'bonsai_since' => '2018',
            'avatar' => null,
            'is_public' => false,
        ], ['Klon palmowy', 'Sosna drobnokwiatowa']);
    }

    public function testFromRowMapsDatabaseRow(): void
    {
        $user = self::user();

        $this->assertSame(7, $user->id);
        $this->assertSame('jan.kowalski', $user->login);
        $this->assertSame('jan@example.com', $user->email);
        $this->assertSame(self::HASH, $user->passwordHash);
        $this->assertTrue($user->verified);
        $this->assertFalse($user->blocked);
        $this->assertSame('en', $user->language);
        $this->assertSame(['Klon palmowy', 'Sosna drobnokwiatowa'], $user->species);
    }

    public function testFromRowReadsMissingTimestampsAsFlags(): void
    {
        $user = self::user(['email_verified_at' => null, 'blocked_at' => '2026-06-01 12:00:00']);

        $this->assertFalse($user->verified);
        $this->assertTrue($user->blocked);
    }

    public function testYearsWithBonsai(): void
    {
        $this->assertSame(8, self::user()->yearsWithBonsai(2026));
        $this->assertSame(0, self::user(['bonsai_since' => 2026])->yearsWithBonsai(2026));
        $this->assertNull(self::user(['bonsai_since' => null])->yearsWithBonsai(2026));
    }

    public function testToViewGivesAvatarAddress(): void
    {
        $this->assertNull(self::user()->toView()['avatar']);
        $this->assertSame('/media/abc.jpg', self::user(['avatar' => 'abc.jpg'])->toView()['avatar']);
    }

    public function testIsAdminOnlyForAdminRole(): void
    {
        $this->assertTrue(self::user(['role' => User::ROLE_ADMIN])->isAdmin());
        $this->assertFalse(self::user(['role' => User::ROLE_USER])->isAdmin());
        $this->assertFalse(self::user(['role' => 'Admin'])->isAdmin(), 'rola z wielkiej litery to nie admin');
    }

    public function testInitialsFromFirstTwoWords(): void
    {
        $this->assertSame('JK', self::user(['name' => 'Jan Kowalski'])->initials());
        $this->assertSame('ŁM', self::user(['name' => '  łucja   maria nowak '])->initials());
        $this->assertSame('O', self::user(['name' => 'Ola'])->initials());
    }

    public function testInitialsFallbackForEmptyName(): void
    {
        $this->assertSame('?', self::user(['name' => ''])->initials());
        $this->assertSame('?', self::user(['name' => "  \t "])->initials());
    }

    public function testToViewDoesNotExposePasswordHash(): void
    {
        $view = self::user(['role' => User::ROLE_ADMIN])->toView();

        $this->assertArrayNotHasKey('passwordHash', $view);
        $this->assertArrayNotHasKey('password_hash', $view);
        $this->assertNotContains(self::HASH, $view);
        $this->assertSame(7, $view['id']);
        $this->assertSame('JK', $view['initials']);
        $this->assertTrue($view['isAdmin']);
    }
}
