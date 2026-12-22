<?php

declare(strict_types=1);

namespace App\Model;

use App\Service\Translator;

/**
 * Konto użytkownika: wiersz tabeli `users` z gatunkami z `user_species`. Hash hasła nie opuszcza modelu,
 * repozytorium i `AuthService`: widoki dostają `toView()`.
 */
final class User
{
    /** Role z kolumny `users.role` (ograniczenie CHECK w bazie). */
    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    public const LEVELS = ['beginner', 'enthusiast', 'master'];
    /** Gatunki do wyboru przy rejestracji i w profilu (ograniczenie CHECK w `user_species`). */
    public const SPECIES = ['pinus', 'acer', 'juniperus', 'ficus', 'ulmus'];

    /**
     * @param list<string> $species
     */
    public function __construct(
        public readonly int $id,
        public readonly string $login,
        public readonly string $email,
        public readonly string $name,
        public readonly string $passwordHash,
        public readonly string $role,
        public readonly string $level,
        public readonly bool $verified,
        public readonly bool $blocked,
        public readonly array $species,
        /** Język e-maili (`users.language`); interfejs czyta język z ciasteczka. */
        public readonly string $language,
        public readonly string $location,
        public readonly string $bio,
        public readonly ?int $bonsaiSince,
        /** Nazwa pliku w katalogu zdjęć konta. */
        public readonly ?string $avatar,
        /** Zgoda na pokazanie profilu innym zalogowanym hodowcom. */
        public readonly bool $isPublic,
    ) {
    }

    /**
     * @param array<string, mixed> $row wiersz z `users`
     * @param list<string> $species
     */
    public static function fromRow(array $row, array $species): self
    {
        return new self(
            id: (int) $row['id'],
            login: (string) $row['login'],
            email: (string) $row['email'],
            name: (string) $row['name'],
            passwordHash: (string) $row['password_hash'],
            role: (string) $row['role'],
            level: (string) $row['level'],
            verified: $row['email_verified_at'] !== null,
            blocked: $row['blocked_at'] !== null,
            species: $species,
            language: (string) $row['language'],
            location: (string) $row['location'],
            bio: (string) $row['bio'],
            bonsaiSince: $row['bonsai_since'] !== null ? (int) $row['bonsai_since'] : null,
            avatar: $row['avatar'],
            isPublic: (bool) $row['is_public'],
        );
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Pełne lata z bonsai (0 w pierwszym roku) albo null, gdy rok nie jest podany. */
    public function yearsWithBonsai(int $currentYear): ?int
    {
        return $this->bonsaiSince === null ? null : max(0, $currentYear - $this->bonsaiSince);
    }

    /** Do dwóch pierwszych liter imienia i nazwiska (awatar), „?” dla pustego imienia. */
    public function initials(): string
    {
        $initials = '';
        foreach (array_slice(preg_split('/\s+/u', trim($this->name)) ?: [], 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    /** Bez tłumacza etykieta jest po polsku. */
    public function label(?Translator $translator = null): string
    {
        $translator ??= new Translator();
        if ($this->isAdmin()) {
            return $translator->t('admin.roles.admin');
        }

        return $translator->t('admin.levels.' . (in_array($this->level, self::LEVELS, true) ? $this->level : 'default'));
    }

    /**
     * Dane bezpieczne dla widoków (`$currentUser`): bez hasha hasła.
     *
     * @return array{id: int, name: string, login: string, email: string, role: string, initials: string, avatar: ?string, label: string, isAdmin: bool} `avatar` to adres zdjęcia
     */
    public function toView(?Translator $translator = null): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'login' => $this->login,
            'email' => $this->email,
            'role' => $this->role,
            'initials' => $this->initials(),
            'avatar' => $this->avatar !== null ? '/media/' . $this->avatar : null,
            'label' => $this->label($translator),
            'isAdmin' => $this->isAdmin(),
        ];
    }
}
