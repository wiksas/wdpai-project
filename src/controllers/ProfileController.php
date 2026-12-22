<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Model\User;
use App\Service\MediaStorage;
use App\Service\ProfileInput;
use App\Support\PolishDate;

/**
 * Własny profil i jego edycja; login, e-mail i hasło nie są tu zmieniane. Innym pokazuje go KeeperController.
 */
class ProfileController extends AppController
{
    // Obsługa trasy: GET /profile
    public function show(): void
    {
        $profile = $this->profile();

        $trees = $this->collection()->all($profile->id);
        // Rekord okazu ma wiek tylko w opisie („24 lata”); rzutowanie bierze liczbę z początku.
        usort($trees, static fn (array $a, array $b): int => (int) $b['ageLabel'] <=> (int) $a['ageLabel']);

        $this->render('profile', [
            'pageTitle' => $this->t('profile.pageTitle'),
            'profile' => $profile,
            'isOwner' => true,
            'avatarUrl' => $profile->avatar !== null ? '/media/' . $profile->avatar : null,
            'years' => $profile->yearsWithBonsai(self::currentYear()),
            'trees' => $trees,
        ]);
    }

    // Obsługa trasy: GET /profile/edit
    public function edit(): void
    {
        $profile = $this->profile();

        $this->renderForm($profile, [
            'name' => $profile->name,
            'location' => $profile->location,
            'bio' => $profile->bio,
            'since' => (string) $profile->bonsaiSince,
            'level' => $profile->level,
            'species' => $profile->species,
            'isPublic' => $profile->isPublic,
        ]);
    }

    // Obsługa trasy: POST /profile/edit (multipart, opcjonalne `photo`; `remove_photo` usuwa obecne zdjęcie)
    public function update(): void
    {
        $profile = $this->profile();
        $this->requireCsrf();

        ['data' => $data, 'errors' => $errors, 'since' => $since] = ProfileInput::parse($_POST, $this->translator(), self::currentYear());

        $storage = new MediaStorage(translator: $this->translator());
        $photo = null;
        if ($errors === [] && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $photo = $storage->store($profile->id, $_FILES['photo']);
            } catch (\InvalidArgumentException $exception) {
                $errors['photo'] = $exception->getMessage();
            }
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderForm($profile, ['since' => $since] + $data, $errors);

            return;
        }

        // Nowe zdjęcie ma pierwszeństwo przed zaznaczonym usunięciem starego.
        $avatar = $photo ?? (($_POST['remove_photo'] ?? '') === '1' ? null : $profile->avatar);
        $this->userRepository()->updateProfile($profile->id, $data, $avatar);
        if ($profile->avatar !== null && $profile->avatar !== $avatar) {
            $storage->delete($profile->id, $profile->avatar);
        }

        $this->flash('success', $this->t('profile.saved'));
        $this->redirect('/profile');
    }

    private function profile(): User
    {
        // Konto usunięte między sprawdzeniem sesji a tym odczytem: jak wylogowany.
        return $this->userRepository()->findById($this->requireLogin()['id']) ?? $this->redirect('/login');
    }

    private static function currentYear(): int
    {
        return (int) PolishDate::today()->format('Y');
    }

    /**
     * @param array{name: string, location: string, bio: string, since: string, level: string, species: list<string>, isPublic: bool} $old
     * @param array<string, string> $errors
     */
    private function renderForm(User $profile, array $old, array $errors = []): void
    {
        $this->render('profile-edit', [
            'pageTitle' => $this->t('profile.edit.pageTitle'),
            'old' => $old,
            'errors' => $errors,
            'hasPhoto' => $profile->avatar !== null,
            'maxYear' => self::currentYear(),
        ]);
    }
}
