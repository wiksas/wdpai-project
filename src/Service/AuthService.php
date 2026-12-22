<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\UserRepository;

/**
 * Logowanie i bieżący użytkownik.
 */
final class AuthService
{
    public const LOGIN_OK = 'ok';
    public const LOGIN_INVALID = 'invalid';
    public const LOGIN_UNVERIFIED = 'unverified';
    public const LOGIN_BLOCKED = 'blocked';

    /** Bezczynność, po której logowanie wygasa (2 h), i najdłuższy czas logowania mimo aktywności (12 h). */
    public const IDLE_TIMEOUT = 2 * 60 * 60;
    public const ABSOLUTE_LIFETIME = 12 * 60 * 60;

    private const SESSION_KEY = 'user_id';
    /** Znaczniki czasu w sesji (sekundy Unix): chwila zalogowania i ostatnie żądanie. */
    private const SIGNED_IN_AT_KEY = 'auth_signed_in_at';
    private const LAST_SEEN_AT_KEY = 'auth_last_seen_at';

    /** Argon2id: odporny na łamanie na GPU; starsze hashe (bcrypt) są przeliczane przy logowaniu. */
    private const HASH_ALGORITHM = PASSWORD_ARGON2ID;

    // Hash losowego ciągu: używany tylko po to, by wyrównać czas odpowiedzi dla nieistniejących kont.
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$aE16c2Y4ZDRXMTNDN0c3Wg$Q/0dR+oc+72HYi+WsxmSVa7ib40F8cBAEwuxKKdhKRY';

    /** Zapamiętany wynik currentUser() dla bieżącego żądania (jedno zapytanie zamiast kilku). */
    private ?array $current = null;
    private bool $resolved = false;

    public function __construct(
        private readonly UserRepository $users,
        private readonly Session $session,
        private readonly ?Translator $translator = null,
    ) {
    }

    /**
     * Zalogowany użytkownik w postaci bezpiecznej dla widoków (bez hasha hasła) albo null.
     * Rolę i blokadę czytamy z bazy przy każdym żądaniu: sesja trzyma tylko id konta.
     * Wygasłe logowanie (bezczynność, limit całkowity) oraz konto zablokowane lub usunięte kończą sesję.
     *
     * @return array{id: int, name: string, login: string, email: string, role: string, initials: string, avatar: ?string, label: string, isAdmin: bool}|null
     */
    public function currentUser(): ?array
    {
        if ($this->resolved) {
            return $this->current;
        }

        $id = $this->session->get(self::SESSION_KEY);
        if (!is_int($id)) {
            return $this->resolveAs(null);
        }

        $now = time();
        $signedInAt = $this->session->get(self::SIGNED_IN_AT_KEY);
        $lastSeenAt = $this->session->get(self::LAST_SEEN_AT_KEY);
        if (!is_int($signedInAt) || !is_int($lastSeenAt)
            || $now - $lastSeenAt > self::IDLE_TIMEOUT
            || $now - $signedInAt > self::ABSOLUTE_LIFETIME) {
            $this->logout();
            return $this->resolveAs(null);
        }

        $user = $this->users->findById($id);
        if ($user === null || $user->blocked) {
            $this->logout();
            return $this->resolveAs(null);
        }

        $this->session->set(self::LAST_SEEN_AT_KEY, $now);

        return $this->resolveAs($user->toView($this->translator));
    }

    /**
     * Sprawdza dane logowania; przy sukcesie otwiera sesję i przelicza hash starszego algorytmu.
     * LOGIN_BLOCKED i LOGIN_UNVERIFIED zwracamy dopiero po poprawnym haśle.
     *
     * @return self::LOGIN_* status logowania
     */
    public function attempt(string $login, string $password): string
    {
        $user = $this->users->findByLogin($login);

        // password_verify wykonujemy zawsze, żeby czas odpowiedzi nie zdradzał, czy konto istnieje.
        $valid = password_verify($password, $user?->passwordHash ?? self::DUMMY_HASH);

        if ($user === null || !$valid) {
            return self::LOGIN_INVALID;
        }

        if ($user->blocked) {
            return self::LOGIN_BLOCKED;
        }

        if (!$user->verified) {
            return self::LOGIN_UNVERIFIED;
        }

        $rehash = password_needs_rehash($user->passwordHash, self::HASH_ALGORITHM)
            ? password_hash($password, self::HASH_ALGORITHM)
            : null;
        $this->users->recordLogin($user->id, $rehash);
        $this->signIn($user->id);

        return self::LOGIN_OK;
    }

    /**
     * Zakłada konto z zahashowanym hasłem i niepotwierdzonym adresem (bez logowania).
     * Gdy login lub e-mail zajęto w międzyczasie, rzuca DuplicateUserException.
     *
     * @param list<string> $species
     */
    public function register(string $login, string $name, string $email, string $password, string $level, array $species): User
    {
        return $this->users->create($login, $name, $email, password_hash($password, self::HASH_ALGORITHM), $level, $species, ($this->translator ?? new Translator())->language());
    }

    public function emailTaken(string $email): bool
    {
        return $this->users->emailExists($email);
    }

    public function loginTaken(string $login): bool
    {
        return $this->users->loginExists($login);
    }

    /**
     * Nowy identyfikator sesji (ochrona przed fiksacją sesji), nowy token CSRF, id konta i znaczniki czasu logowania.
     */
    public function signIn(int $userId): void
    {
        $this->session->regenerate();
        $now = time();
        $this->session->set(self::SESSION_KEY, $userId);
        $this->session->set(self::SIGNED_IN_AT_KEY, $now);
        $this->session->set(self::LAST_SEEN_AT_KEY, $now);
        (new Csrf($this->session))->rotate();
        $this->resolved = false;
    }

    /** Zapisuje na koncie zalogowanego język wybrany w interfejsie, żeby e-maile przychodziły w tym samym; dla gościa nic nie robi. */
    public function rememberLanguage(string $language): void
    {
        $user = $this->currentUser();
        if ($user !== null) {
            $this->users->setLanguage($user['id'], $language);
        }
    }

    /**
     * Usuwa dane sesji z serwera i wygasza ciasteczko; stary identyfikator nie przywróci już logowania.
     */
    public function logout(): void
    {
        $this->session->destroy();
        $this->resolved = false;
    }

    private function resolveAs(?array $user): ?array
    {
        $this->resolved = true;

        return $this->current = $user;
    }
}
