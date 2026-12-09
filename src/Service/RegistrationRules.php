<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Reguły loginu i adresu e-mail przy rejestracji: jedno źródło dla formularza (`AuthController::store()`)
 * i sprawdzania na żywo (`GET /api/register/check`), więc oba miejsca zwracają te same komunikaty.
 */
final class RegistrationRules
{
    public const LOGIN_TAKEN = 'Ten login jest już zajęty. Wybierz inny.';
    public const EMAIL_TAKEN = 'Konto z tym adresem e-mail już istnieje. Zaloguj się albo użyj innego adresu.';

    /** Login: zaczyna się literą, potem litery, cyfry, `.`, `_`, `-` (razem 3–30). Bez `@`, więc nie pomyli się z e-mailem. */
    private const LOGIN_PATTERN = '/^[a-z][a-z0-9._-]{2,29}$/';
    private const RESERVED_LOGINS = ['admin', 'administrator', 'root', 'komorebi', 'support', 'system'];
    private const LOGIN_INVALID = 'Login musi mieć 3–30 znaków: litery bez polskich znaków, cyfry, kropka, _ lub -, na początku litera.';
    private const EMAIL_MAX_LENGTH = 120;
    private const EMAIL_INVALID = 'Podaj poprawny adres e-mail.';

    public function __construct(private readonly AuthService $auth)
    {
    }

    /**
     * Login i e-mail są zapisywane małymi literami, bez otaczających spacji.
     */
    public static function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    /**
     * Ocena znormalizowanego loginu. `available` jest `null`, gdy login ma zły format (baza nie jest wtedy pytana);
     * `message` jest pusty, gdy login można zająć.
     *
     * @return array{valid: bool, available: ?bool, message: string}
     */
    public function checkLogin(string $login): array
    {
        if (preg_match(self::LOGIN_PATTERN, $login) !== 1) {
            return ['valid' => false, 'available' => null, 'message' => self::LOGIN_INVALID];
        }

        $available = !in_array($login, self::RESERVED_LOGINS, true) && !$this->auth->loginTaken($login);

        return ['valid' => true, 'available' => $available, 'message' => $available ? '' : self::LOGIN_TAKEN];
    }

    /**
     * Ocena znormalizowanego adresu e-mail, w tym samym kształcie co checkLogin().
     *
     * @return array{valid: bool, available: ?bool, message: string}
     */
    public function checkEmail(string $email): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > self::EMAIL_MAX_LENGTH) {
            return ['valid' => false, 'available' => null, 'message' => self::EMAIL_INVALID];
        }

        $available = !$this->auth->emailTaken($email);

        return ['valid' => true, 'available' => $available, 'message' => $available ? '' : self::EMAIL_TAKEN];
    }
}
