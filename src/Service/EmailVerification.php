<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\EmailVerificationRepository;
use App\Repository\UserRepository;

/**
 * Potwierdzanie adresu e-mail: token (32 bajty) trafia do linku, w bazie leży tylko jego skrót SHA-256.
 * Link jest ważny 24 godziny i potwierdza adres raz: kolejne kliknięcie tylko prowadzi do logowania.
 * Ponowna wysyłka unieważnia poprzedni link i jest możliwa raz na minutę.
 */
final class EmailVerification
{
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_ALREADY = 'already';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_INVALID = 'invalid';

    private const TTL_SECONDS = 86400;
    private const RESEND_AFTER_SECONDS = 60;

    public function __construct(
        private readonly EmailVerificationRepository $tokens,
        private readonly UserRepository $users,
        private readonly Mailer $mailer,
        private readonly string $appUrl,
    ) {
    }

    /**
     * Tworzy nowy link i wysyła go na adres konta.
     *
     * @throws MailerException
     */
    public function send(User $user): void
    {
        $token = bin2hex(random_bytes(32));
        $this->tokens->replace($user->id, hash('sha256', $token), self::TTL_SECONDS);

        $link = rtrim($this->appUrl, '/') . '/verify-email?token=' . $token;
        $message = EmailTemplate::verification($user->name, $user->login, $link, new Translator($user->language));

        try {
            $this->mailer->send(
                $user->email,
                $message['subject'],
                $message['text'],
                $message['html'],
                EmailTemplate::INLINE_IMAGES,
            );
        } catch (MailerException $exception) {
            // Link, który nie dotarł, nie powinien blokować ponownej wysyłki limitem czasu.
            $this->tokens->deleteForUser($user->id);
            throw $exception;
        }
    }

    /**
     * Sprawdza token z linku i potwierdza adres.
     *
     * @return array{status: string, user: User|null}
     */
    public function verify(string $token): array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return ['status' => self::STATUS_INVALID, 'user' => null];
        }

        $record = $this->tokens->findByHash(hash('sha256', $token));
        $user = $record !== null ? $this->users->findById($record['userId']) : null;
        if ($record === null || $user === null) {
            return ['status' => self::STATUS_INVALID, 'user' => null];
        }

        // Token zostaje do wygaśnięcia (usuwa go CRON), żeby drugie kliknięcie w e-mailu nie pokazało błędu.
        if ($user->verified) {
            return ['status' => self::STATUS_ALREADY, 'user' => $user];
        }

        if ($record['expired']) {
            return ['status' => self::STATUS_EXPIRED, 'user' => $user];
        }

        $this->users->markEmailVerified($user->id);

        return ['status' => self::STATUS_VERIFIED, 'user' => $user];
    }

    /**
     * Ponowna wysyłka dla loginu lub adresu. Nic nie robi, gdy konto nie istnieje, jest już potwierdzone
     * albo poprzedni link wysłano przed chwilą: odpowiedź dla użytkownika jest zawsze taka sama.
     *
     * @throws MailerException
     */
    public function resend(string $loginOrEmail): void
    {
        $user = $this->users->findByLogin($loginOrEmail);
        if ($user === null || $user->verified) {
            return;
        }

        $since = $this->tokens->secondsSinceLast($user->id);
        if ($since !== null && $since < self::RESEND_AFTER_SECONDS) {
            return;
        }

        $this->send($user);
    }
}
