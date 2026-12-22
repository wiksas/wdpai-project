<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Model\Tree;
use App\Model\User;
use App\Repository\TreeRepository;
use App\Service\MediaStorage;
use App\Service\SecurityHeaders;
use App\Support\ImageMetadata;
use App\Support\PolishDate;

/**
 * Hodowcy, którzy pokazali swój profil (`users.is_public`), widoczni dla zalogowanych. Poza profilem nic o koncie:
 * bez loginu, e-maila, stanowisk drzewek i przykładowych okazów. Ukryty profil i nieistniejące konto dają to samo 404.
 */
class KeeperController extends AppController
{
    private const PER_PAGE = 24;

    // Obsługa trasy: GET /keepers?page=
    public function index(): void
    {
        $user = $this->requireLogin();
        $page = is_string($_GET['page'] ?? null) && preg_match('/^[1-9]\d{0,3}$/', $_GET['page']) === 1 ? (int) $_GET['page'] : 1;

        $keepers = $this->userRepository()->findPublic(self::PER_PAGE + 1, ($page - 1) * self::PER_PAGE);

        $this->render('keepers', [
            'pageTitle' => $this->t('profile.keepers.pageTitle'),
            'activeNav' => 'keepers',
            'keepers' => array_slice($keepers, 0, self::PER_PAGE),
            'currentYear' => (int) PolishDate::today()->format('Y'),
            'page' => $page,
            'hasNext' => count($keepers) > self::PER_PAGE,
            'isPublic' => $this->userRepository()->findById($user['id'])?->isPublic ?? false,
        ]);
    }

    // Obsługa trasy: GET /keepers/{id}
    public function show(string $id): void
    {
        $this->requireLogin();
        $keeper = $this->keeper($id);
        if ($keeper === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('errors.404.pageTitle'),
                'errorMessage' => $this->t('profile.keepers.notFound'),
            ]);

            return;
        }

        $trees = (new TreeRepository())->findAllForUser($keeper->id);
        usort($trees, static fn (Tree $a, Tree $b): int => $b->age <=> $a->age);

        $this->render('profile', [
            'pageTitle' => $this->t('profile.keepers.profileTitle', ['name' => $keeper->name]),
            'activeNav' => 'keepers',
            'profile' => $keeper,
            'isOwner' => false,
            'avatarUrl' => $keeper->avatar !== null ? '/keepers/' . $keeper->id . '/photo' : null,
            'years' => $keeper->yearsWithBonsai((int) PolishDate::today()->format('Y')),
            'trees' => array_map(function (Tree $tree) use ($keeper): array {
                $record = $tree->toRecord($this->translator());

                return ($tree->photoFile !== null ? ['image' => '/keepers/' . $keeper->id . '/trees/' . $tree->id . '/photo'] : []) + $record;
            }, $trees),
        ]);
    }

    // Obsługa trasy: GET /keepers/{id}/photo
    public function photo(string $id): void
    {
        $this->requireLogin();
        $keeper = $this->keeper($id);
        $this->sendPhoto($keeper, $keeper?->avatar);
    }

    // Obsługa trasy: GET /keepers/{id}/trees/{tree}/photo
    public function treePhoto(string $id, string $tree): void
    {
        $this->requireLogin();
        $keeper = $this->keeper($id);
        $this->sendPhoto($keeper, $keeper !== null && self::isId($tree) ? (new TreeRepository())->findForUser($keeper->id, (int) $tree)?->photoFile : null);
    }

    private function keeper(string $id): ?User
    {
        $user = self::isId($id) ? $this->userRepository()->findById((int) $id) : null;

        return $user !== null && $user->isPublic && $user->verified && !$user->blocked ? $user : null;
    }

    /** Dziewięć cyfr mieści się w kolumnie INTEGER, więc baza nie odrzuci zapytania. */
    private static function isId(string $value): bool
    {
        return preg_match('/^\d{1,9}$/', $value) === 1;
    }

    private function sendPhoto(?User $keeper, ?string $file): never
    {
        $storage = new MediaStorage();
        $path = $keeper !== null && $file !== null ? $storage->path($keeper->id, $file) : null;
        SecurityHeaders::sendMinimal(force: true);

        // Bez kopii w przeglądarce: po ukryciu profilu następne wyświetlenie zdjęcia musi zapytać serwer.
        $etag = '"' . hash('xxh128', $file . ($path !== null ? filemtime($path) : '')) . '"';
        header('Cache-Control: private, no-cache');
        if ($path !== null && ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            exit;
        }

        $bytes = $path !== null ? ImageMetadata::strip((string) file_get_contents($path)) : null;
        if ($bytes === null) {
            http_response_code(404);
            exit;
        }

        header('ETag: ' . $etag);
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $storage->mime((string) $file));
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }
}
