<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;

/**
 * Dane formularza profilu: czyści tekst i sprawdza pola. Zdjęcie obsługuje MediaStorage.
 */
final class ProfileInput
{
    public const MAX_LOCATION = 60;
    public const MAX_BIO = 300;
    public const MIN_YEAR = 1950;

    /**
     * @param array<string, mixed> $post
     * @return array{data: array{name: string, location: string, bio: string, bonsaiSince: ?int, level: string, species: list<string>, isPublic: bool}, errors: array<string, string>, since: string} `since` to wpisany rok, także błędny (wraca do formularza)
     */
    public static function parse(array $post, Translator $translator, int $currentYear): array
    {
        $line = static fn (string $field): string => trim((string) preg_replace('/\s+/u', ' ', self::text($post[$field] ?? '')));
        $name = $line('name');
        $location = $line('location');
        $since = $line('since');
        // Opis zachowuje podział na akapity, ale nie więcej niż jeden pusty wiersz z rzędu.
        $bio = trim((string) preg_replace('/\n{3,}/', "\n\n", str_replace(["\r\n", "\r"], "\n", self::text($post['bio'] ?? ''))));
        $level = is_string($post['level'] ?? null) ? $post['level'] : '';
        $species = array_filter((array) ($post['species'] ?? []), is_string(...));

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors['name'] = $translator->t('validation.name');
        }
        if (mb_strlen($location) > self::MAX_LOCATION) {
            $errors['location'] = $translator->t('profile.errors.location');
        }
        if ($since !== '' && (preg_match('/^\d{4}$/', $since) !== 1 || (int) $since < self::MIN_YEAR || (int) $since > $currentYear)) {
            $errors['since'] = $translator->t('profile.errors.since', ['min' => self::MIN_YEAR, 'max' => $currentYear]);
        }
        if (mb_strlen($bio) > self::MAX_BIO) {
            $errors['bio'] = $translator->t('profile.errors.bio');
        }
        if (!in_array($level, User::LEVELS, true)) {
            $errors['level'] = $translator->t('profile.errors.level');
        }

        return [
            'data' => [
                'name' => $name,
                'location' => $location,
                'bio' => $bio,
                'bonsaiSince' => $since === '' || isset($errors['since']) ? null : (int) $since,
                'level' => $level,
                'species' => array_values(array_intersect(User::SPECIES, $species)),
                'isPublic' => ($post['public'] ?? '') === '1',
            ],
            'errors' => $errors,
            'since' => $since,
        ];
    }

    /** Poprawny UTF-8 bez znaków sterujących (poza tabulatorem i końcem wiersza), bo PostgreSQL odrzuca takie bajty. */
    private static function text(mixed $value): string
    {
        return is_string($value) ? (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', mb_scrub($value, 'UTF-8')) : '';
    }
}
