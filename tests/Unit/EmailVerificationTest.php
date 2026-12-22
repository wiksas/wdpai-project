<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\EmailVerificationRepository;
use App\Repository\UserRepository;
use App\Service\EmailVerification;
use App\Service\Mailer;
use Tests\Support\FakePdo;
use Tests\TestCase;

/** Link z e-maila: pierwsze kliknięcie potwierdza adres, drugie nie jest błędem i niczego nie zmienia. */
final class EmailVerificationTest extends TestCase
{
    /** @return array{0: string, 1: bool} status i to, czy konto zostało zmienione */
    private static function verify(?string $verifiedAt, bool $expired, bool $known = true): array
    {
        $user = ['id' => 7, 'login' => 'jan.k', 'email' => 'jan@example.com', 'name' => 'Jan', 'password_hash' => '', 'role' => 'user',
            'level' => 'beginner', 'email_verified_at' => $verifiedAt, 'blocked_at' => null, 'language' => 'pl', 'location' => '', 'bio' => '',
            'bonsai_since' => null, 'avatar' => null, 'is_public' => false];
        $db = new FakePdo(static fn (string $sql): mixed => match (true) {
            str_contains($sql, 'FROM email_verifications') => $known ? ['user_id' => 7, 'expired' => $expired] : false,
            str_contains($sql, 'FROM users') => $user,
            default => [],
        });
        $service = new EmailVerification(new EmailVerificationRepository($db), new UserRepository($db), new Mailer('', 0, '', ''), '');
        $status = $service->verify(str_repeat('a', 64))['status'];

        return [$status, array_filter($db->queries, static fn (array $query): bool => str_starts_with($query['sql'], 'UPDATE users')) !== []];
    }

    public function testFirstClickConfirmsAndSecondIsNotAnError(): void
    {
        $this->assertSame([EmailVerification::STATUS_VERIFIED, true], self::verify(null, false));
        $this->assertSame([EmailVerification::STATUS_ALREADY, false], self::verify('2026-12-22', false));
        $this->assertSame([EmailVerification::STATUS_ALREADY, false], self::verify('2026-12-22', true));
    }

    public function testExpiredAndUnknownLinksDoNotConfirm(): void
    {
        $this->assertSame([EmailVerification::STATUS_EXPIRED, false], self::verify(null, true));
        $this->assertSame([EmailVerification::STATUS_INVALID, false], self::verify(null, false, known: false));
    }
}
