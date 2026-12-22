<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Model\Tree;
use App\Repository\SensorRepository;
use App\Service\CollectionService;
use App\Service\MediaStorage;
use App\Service\PlantVision;
use App\Service\ScanHistory;
use App\Service\StudioCatalog;
use App\Service\VisionException;
use App\Support\PolishDate;

class CollectionController extends AppController
{
    private const MAX_JOURNAL_ENTRIES = 200;
    private const MAX_PHOTOS = 60;

    // Obsługa trasy: GET /collection?category=&status=&q=, panel kolekcji
    public function index(): void
    {
        $user = $this->requireLogin();
        $state = $this->states()->get($user['id']);

        $all = $this->collection()->all($user['id']);
        $criteria = [
            'category' => $this->allowed($_GET['category'] ?? '', ['conifer', 'deciduous']),
            'status' => $this->allowed($_GET['status'] ?? '', ['attention']),
            'q' => mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 60),
        ];
        $trees = $this->collection()->filter($all, $criteria);

        $this->render('collection', [
            'pageTitle' => $this->t('collection.pageTitle'),
            'activeNav' => 'collection',
            'trees' => $trees,
            'treeCount' => count($all),
            'counts' => $this->collection()->counts($all),
            'dueTrees' => $this->collection()->needingCare($all),
            // Zdjęcie na spokojny dzień: codziennie następne drzewko z kolekcji.
            'restTree' => $all === [] ? null : array_values($all)[(int) PolishDate::today()->format('z') % count($all)],
            'doneToday' => count(array_filter($all, static fn (array $t): bool => $t['done'] !== null)),
            'upcoming' => $this->schedule()->upcoming($user['id'], $state, 5),
            'sekki' => $this->schedule()->sekki(PolishDate::today()),
            'criteria' => $criteria,
            'journal' => array_slice(array_reverse($state['journal']), 0, 4),
            'tasksToday' => count(array_filter(
                $this->schedule()->tasksFor($user['id'], PolishDate::today(), $state),
                static fn (array $t): bool => !$t['done'],
            )),
        ]);
    }

    // Obsługa trasy: GET /collection/{id}, karta okazu
    public function show(string $id): void
    {
        $user = $this->requireLogin();
        $tree = ctype_digit($id) ? $this->collection()->find($user['id'], (int) $id) : null;

        if ($tree === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('collection.messages.notFoundTitle'),
                'errorMessage' => $this->t('collection.messages.notFound'),
            ]);
            return;
        }

        $state = $this->states()->get($user['id']);
        $treeScans = array_values(array_reverse(array_filter(
            $state['scans'],
            static fn (array $scan): bool => (int) ($scan['treeId'] ?? 0) === $tree['id'],
        )));

        $catalog = new StudioCatalog($this->translator());

        $this->render('specimen', [
            'pageTitle' => $this->t('collection.specimen.pageTitle', ['name' => $tree['name']]),
            'activeNav' => 'collection',
            'tree' => $tree,
            'treeScans' => $treeScans,
            'treeSchedule' => $this->schedule()->forTree($user['id'], $tree['id'], $state),
            'year' => $catalog->calendar($catalog->speciesFor($tree), PolishDate::today()),
            'sensor' => (new SensorRepository())->forTree($user['id'], $tree['id']),
            'sensorToken' => $this->session()->pull('sensor_token_' . $tree['id']),
            'sensorEndpoint' => (str_starts_with($this->appUrl(), 'https://') ? $this->appUrl() : 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')) . '/api/sensor/readings',
            'photos' => array_values(array_reverse(array_filter(
                $state['photos'],
                static fn (array $photo): bool => (int) ($photo['treeId'] ?? 0) === $tree['id'],
            ))),
        ]);
    }

    // Obsługa trasy: POST /collection/{id}/care, zarejestruj podlanie (water) lub korektę drutu (adjust)
    public function care(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $type = (string) ($_POST['type'] ?? '');
        $tree = ctype_digit($id) ? $this->collection()->care($user['id'], (int) $id, $type) : null;

        if ($tree === null) {
            $this->respond($this->t('collection.messages.careFailed'), '/collection', [], false, 422);
        }

        $message = $this->t($type === 'water' ? 'collection.messages.watered' : 'collection.messages.adjusted', ['name' => $tree['name']]);

        $this->respond($message, '/collection/' . $tree['id'], [
            'tree' => [
                'id' => $tree['id'],
                'moisture' => $tree['moisture'],
                'moistureLabel' => $tree['moistureLabel'],
                'status' => $tree['status'],
                'statusLabel' => $tree['statusLabel'],
                'lastWatering' => $tree['lastWatering'],
            ],
            'summary' => $this->collection()->summary($user['id']),
            'unread' => $this->notifications()->forUser($user['id'])['unread'],
            'reload' => true,
        ]);
    }

    // Obsługa trasy: POST /journal, dodaj wpis do szybkiego dziennika obserwacji
    public function journal(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $text = trim((string) ($_POST['text'] ?? ''));
        if (mb_strlen($text) < 3 || mb_strlen($text) > 500) {
            $this->respond($this->t('collection.messages.journalLength'), '/collection', [], false, 422);
        }

        $entry = [
            'id' => bin2hex(random_bytes(6)),
            'text' => $text,
            'at' => PolishDate::now()->getTimestamp(),
        ];

        $this->states()->update($user['id'], static function (array $state) use ($entry): array {
            $state['journal'][] = $entry;
            $state['journal'] = array_slice($state['journal'], -self::MAX_JOURNAL_ENTRIES);

            return $state;
        });

        $this->respond($this->t('collection.messages.journalSaved'), '/collection', [
            'entry' => ['text' => $text, 'when' => $this->t('collection.index.when', ['day' => $this->t('collection.index.today'), 'time' => PolishDate::now()->format('H:i')])],
        ]);
    }

    // Obsługa trasy: POST /collection/{id}/photos, dodaj zdjęcie okazu (multipart, pole `photo`)
    public function addPhoto(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $tree = ctype_digit($id) ? $this->collection()->find($user['id'], (int) $id) : null;
        if ($tree === null) {
            $this->respond($this->t('collection.messages.treeMissing'), '/collection', [], false, 404);
        }

        $back = '/collection/' . $tree['id'];
        $existing = $this->states()->get($user['id'])['photos'];
        if (count($existing) >= self::MAX_PHOTOS) {
            $this->respond($this->t('collection.messages.photoLimit'), $back, [], false, 422);
        }

        $storage = $this->media();
        try {
            $file = $storage->store($user['id'], $_FILES['photo'] ?? [], allowVideo: true);
        } catch (\InvalidArgumentException $exception) {
            $this->respond($exception->getMessage(), $back, [], false, 422);
        }

        $entry = $this->savePhoto($user['id'], $tree['id'], $file, PolishDate::now()->getTimestamp(), mb_substr(trim((string) ($_POST['caption'] ?? '')), 0, 80));

        $this->respond($this->t(MediaStorage::isVideo($file) ? 'collection.messages.videoAdded' : 'collection.messages.photoAdded', ['name' => $tree['name']]), $back, ['photo' => ['id' => $entry['id'], 'url' => '/media/' . $file]]);
    }

    // Obsługa trasy: POST /collection/{id}/photos/delete, usuń własne zdjęcie okazu
    public function deletePhoto(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $photoId = (string) ($_POST['photo'] ?? '');
        $back = '/collection/' . (ctype_digit($id) ? $id : '');
        $file = null;

        $this->states()->update($user['id'], static function (array $state) use ($photoId, $id, &$file): array {
            $state['photos'] = array_values(array_filter($state['photos'], static function (array $photo) use ($photoId, $id, &$file): bool {
                if (($photo['id'] ?? '') === $photoId && (string) ($photo['treeId'] ?? '') === $id) {
                    $file = (string) $photo['file'];

                    return false;
                }

                return true;
            }));

            return $state;
        });

        if ($file === null) {
            $this->respond($this->t('collection.messages.photoMissing'), $back, [], false, 404);
        }

        ($this->media())->delete($user['id'], $file);
        $this->respond($this->t(MediaStorage::isVideo($file) ? 'collection.messages.videoDeleted' : 'collection.messages.photoDeleted'), $back);
    }

    // Obsługa trasy: POST /collection/{id}/scan, skan kondycji okazu: nowe zdjęcie (`photo`) albo zapisane (`photo_id`)
    public function scan(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $tree = ctype_digit($id) ? $this->collection()->find($user['id'], (int) $id) : null;
        if ($tree === null) {
            $this->respond($this->t('collection.messages.treeMissing'), '/collection', [], false, 404);
        }

        $back = '/collection/' . $tree['id'] . '#passport-scan';
        $state = $this->states()->get($user['id']);
        $storage = $this->media();
        $now = PolishDate::now()->getTimestamp();

        $photoId = is_string($_POST['photo_id'] ?? null) ? $_POST['photo_id'] : '';
        if ($photoId !== '') {
            $photo = null;
            foreach ($state['photos'] as $candidate) {
                if (($candidate['id'] ?? '') === $photoId && (int) ($candidate['treeId'] ?? 0) === $tree['id']) {
                    $photo = $candidate;
                }
            }
            if ($photo === null) {
                $this->respond($this->t('collection.messages.photoMissing'), $back, [], false, 404);
            }
            if (MediaStorage::isVideo((string) $photo['file'])) {
                $this->respond($this->t('collection.messages.scanVideo'), $back, [], false, 422);
            }
            $source = (string) $photo['file'];
            $photoAt = (int) ($photo['at'] ?? $now);
        } else {
            if (count($state['photos']) >= self::MAX_PHOTOS) {
                $this->respond($this->t('collection.messages.photoLimit'), $back, [], false, 422);
            }
            try {
                $source = $storage->store($user['id'], $_FILES['photo'] ?? []);
            } catch (\InvalidArgumentException $exception) {
                $this->respond($exception->getMessage(), $back, [], false, 422);
            }
            $photoAt = $now;
            $this->savePhoto($user['id'], $tree['id'], $source, $now);
        }

        $path = (string) $storage->path($user['id'], $source);
        $note = PlantVision::cleanNote($_POST['note'] ?? '');
        try {
            $analysis = PlantVision::fromEnvironment($this->translator())->analyze($path, 'leaves', $note);
        } catch (VisionException) {
            $this->respond($this->t('clinic.modelUnavailable') . ($photoId === '' ? ' ' . $this->t('collection.messages.scanPhotoKept') : ''), $back, [], false, 503);
        }

        // Poprzedni skan tego okazu: punkt odniesienia dla postępów.
        $previous = null;
        foreach (array_reverse($state['scans']) as $candidate) {
            if ((int) ($candidate['treeId'] ?? 0) === $tree['id'] && ($candidate['diagnosis']['plantVisible'] ?? false) === true) {
                $previous = $candidate;
                break;
            }
        }
        $diagnosis = $analysis;
        if ($analysis['plantVisible'] && $previous !== null) {
            $diagnosis['progress'] = PlantVision::progress($previous['diagnosis'], $analysis, (int) ($previous['photoAt'] ?? $previous['at']), $this->translator());
        }

        $copy = $storage->copy($user['id'], $source);
        if ($copy === null) {
            throw new \RuntimeException('Nie można skopiować zdjęcia do historii skanów.');
        }

        $scan = [
            'id' => bin2hex(random_bytes(6)),
            'treeId' => $tree['id'],
            'file' => $copy,
            'part' => 'leaves',
            'level' => $analysis['plantVisible'] ? $analysis['condition'] : 'watch',
            'vitality' => $analysis['plantVisible'] ? $analysis['vitality'] : 0,
            'title' => $analysis['plantVisible'] ? PlantVision::causeLabel($analysis['cause'], $this->translator()) : $this->t('clinic.flash.noPlantTitle'),
            'diagnosis' => $diagnosis,
            'at' => $now,
            'photoAt' => $photoAt,
            'note' => $note,
        ];
        (new ScanHistory($this->states(), $storage))->add($user['id'], $scan);

        $this->respond($this->t('collection.messages.scanned', ['name' => $tree['name']]), $back, ['scan' => $scan['id']]);
    }

    /**
     * @return array<string, mixed> zapisany wpis
     */
    private function savePhoto(int $userId, int $treeId, string $file, int $at, string $caption = ''): array
    {
        $entry = ['id' => bin2hex(random_bytes(6)), 'treeId' => $treeId, 'file' => $file, 'caption' => $caption, 'at' => $at];
        $this->states()->update($userId, static function (array $state) use ($entry): array {
            $state['photos'][] = $entry;

            return $state;
        });

        return $entry;
    }

    // Obsługa trasy: GET /collection/new, formularz dodawania własnego drzewka
    public function create(): void
    {
        $user = $this->requireLogin();
        if (count($this->collection()->all($user['id'])) >= CollectionService::CAPACITY) {
            $this->flash('error', $this->t('collection.messages.full', ['capacity' => CollectionService::CAPACITY]));
            $this->redirect('/collection');
        }

        $this->renderTreeForm([], ['name' => '', 'commonName' => '', 'species' => '', 'category' => 'conifer', 'style' => 'Moyogi', 'pot' => '', 'age' => '', 'latitude' => '', 'longitude' => ''], null);
    }

    // Obsługa trasy: POST /collection, dodaj własne drzewko (multipart, opcjonalne pole `photo`)
    public function store(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        [$data, $photo, $errors, $old] = $this->treeInput($user['id']);
        if ($errors !== []) {
            http_response_code(422);
            $this->renderTreeForm($errors, $old, null);

            return;
        }

        $tree = $this->collection()->add($user['id'], $data, $photo);
        if ($tree === null) {
            if ($photo !== null) {
                ($this->media())->delete($user['id'], $photo);
            }
            $this->flash('error', $this->t('collection.messages.full', ['capacity' => CollectionService::CAPACITY]));
            $this->redirect('/collection');
        }

        $this->flash('success', $this->t('collection.messages.added', ['name' => $tree['name']]));
        $this->redirect('/collection/' . $tree['id']);
    }

    // Obsługa trasy: GET /collection/{id}/edit, formularz edycji własnego drzewka (przykładowych nie da się edytować)
    public function edit(string $id): void
    {
        $user = $this->requireLogin();
        $tree = ctype_digit($id) ? $this->collection()->editable($user['id'], (int) $id) : null;
        if ($tree === null) {
            $this->treeNotFound();

            return;
        }

        $this->renderTreeForm([], [
            'name' => $tree->name,
            'commonName' => $tree->commonName,
            'species' => $tree->species,
            'category' => $tree->category,
            'style' => $tree->style,
            'pot' => $tree->pot,
            'age' => (string) $tree->age,
            'latitude' => $tree->latitude !== null ? self::coordinate($tree->latitude) : '',
            'longitude' => $tree->longitude !== null ? self::coordinate($tree->longitude) : '',
        ], $tree);
    }

    /** Współrzędna do pola formularza bez notacji wykładniczej (`(string) 0.00005` dałoby `5.0E-5`). */
    private static function coordinate(float $value): string
    {
        return rtrim(rtrim(sprintf('%.5F', $value), '0'), '.');
    }

    // Obsługa trasy: POST /collection/{id}/edit, zapisz zmiany własnego drzewka (multipart, opcjonalne nowe `photo`)
    public function update(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $tree = ctype_digit($id) ? $this->collection()->editable($user['id'], (int) $id) : null;
        if ($tree === null) {
            $this->treeNotFound();

            return;
        }

        [$data, $photo, $errors, $old] = $this->treeInput($user['id']);
        if ($errors !== []) {
            http_response_code(422);
            $this->renderTreeForm($errors, $old, $tree);

            return;
        }

        $storage = $this->media();
        $updated = $this->collection()->update($user['id'], (int) $tree->id, $data, $photo);
        if ($updated === null) {
            if ($photo !== null) {
                $storage->delete($user['id'], $photo);
            }
            $this->flash('error', $this->t('collection.messages.gone'));
            $this->redirect('/collection');
        }

        if ($updated['oldPhoto'] !== null) {
            $storage->delete($user['id'], $updated['oldPhoto']);
        }

        $this->flash('success', $this->t('collection.messages.saved', ['name' => $updated['tree']['name']]));
        $this->redirect('/collection/' . $tree->id);
    }

    // Obsługa trasy: POST /collection/{id}/delete, usuń okaz z kolekcji użytkownika (wraz ze zdjęciami i zabiegami)
    public function destroy(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $removed = ctype_digit($id) ? $this->collection()->remove($user['id'], (int) $id) : null;
        if ($removed === null) {
            $this->respond($this->t('collection.messages.removeMissing'), '/collection', [], false, 404);
        }

        $storage = $this->media();
        foreach ($removed['files'] as $file) {
            $storage->delete($user['id'], $file);
        }

        $this->flash('success', $this->t('collection.messages.removed', ['name' => $removed['tree']['name']]));
        $this->redirect('/collection');
    }

    /**
     * Dane formularza drzewka (dodawanie i edycja): walidacja pól i opcjonalne zdjęcie (zapisywane tylko przy
     * poprawnych polach). Stanowisko to obie współrzędne albo żadna; zapisujemy je z dokładnością do 5 miejsc.
     *
     * @return array{0: array{name: string, commonName: string, species: string, category: string, style: string, pot: string, age: int, latitude: ?float, longitude: ?float}, 1: ?string, 2: array<string, string>, 3: array<string, string>}
     */
    private function treeInput(int $userId): array
    {
        $old = [];
        foreach (['name', 'commonName', 'species', 'category', 'style', 'pot', 'age', 'latitude', 'longitude'] as $field) {
            $old[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
        }

        $errors = [];
        $length = static fn (string $value): int => mb_strlen($value);
        if ($length($old['name']) < 1 || $length($old['name']) > 40) {
            $errors['name'] = $this->t('collection.errors.name');
        }
        if ($length($old['commonName']) < 2 || $length($old['commonName']) > 60) {
            $errors['commonName'] = $this->t('collection.errors.commonName');
        }
        if ($length($old['species']) > 60) {
            $errors['species'] = $this->t('collection.errors.species');
        }
        if (!in_array($old['category'], Tree::CATEGORIES, true)) {
            $errors['category'] = $this->t('collection.errors.category');
        }
        if (!in_array($old['style'], Tree::STYLES, true)) {
            $errors['style'] = $this->t('collection.errors.style');
        }
        if ($length($old['pot']) > 40) {
            $errors['pot'] = $this->t('collection.errors.pot');
        }
        if (!ctype_digit($old['age']) || (int) $old['age'] < 1 || (int) $old['age'] > 500) {
            $errors['age'] = $this->t('collection.errors.age');
        }

        // Współrzędne w stopniach dziesiętnych; przecinek (polski zapis) traktujemy jak kropkę.
        $coordinates = ['latitude' => null, 'longitude' => null];
        $bounds = [
            'latitude' => [90, $this->t('collection.errors.latitude')],
            'longitude' => [180, $this->t('collection.errors.longitude')],
        ];
        foreach ($bounds as $field => [$limit, $message]) {
            $value = str_replace(',', '.', $old[$field]);
            if ($value === '') {
                continue;
            }
            if (preg_match('/^[+-]?\d{1,3}(?:\.\d+)?$/', $value) !== 1 || abs((float) $value) > $limit) {
                $errors[$field] = $message;
                continue;
            }
            // 3 miejsca po przecinku (ok. 100 m): mapa pokazuje okolicę, nie dokładny adres.
            $coordinates[$field] = round((float) $value, 3);
        }
        if ($old['latitude'] === '' && $old['longitude'] !== '') {
            $errors['latitude'] = $this->t('collection.errors.latitudeMissing');
        } elseif ($old['longitude'] === '' && $old['latitude'] !== '') {
            $errors['longitude'] = $this->t('collection.errors.longitudeMissing');
        }

        $photo = null;
        if ($errors === [] && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $photo = ($this->media())->store($userId, $_FILES['photo']);
            } catch (\InvalidArgumentException $exception) {
                $errors['photo'] = $exception->getMessage();
            }
        }

        $data = [
            'name' => $old['name'],
            'commonName' => $old['commonName'],
            'species' => $old['species'],
            'category' => $old['category'],
            'style' => $old['style'],
            'pot' => $old['pot'],
            'age' => (int) $old['age'],
            'latitude' => $coordinates['latitude'],
            'longitude' => $coordinates['longitude'],
        ];

        return [$data, $photo, $errors, $old];
    }

    private function treeNotFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => $this->t('collection.messages.notFoundTitle'),
            'errorMessage' => $this->t('collection.messages.notFoundEditable'),
        ]);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderTreeForm(array $errors, array $old, ?Tree $tree): void
    {
        $this->render('tree-new', [
            'pageTitle' => $tree === null ? $this->t('collection.form.pageTitleNew') : $this->t('collection.form.pageTitleEdit', ['name' => $tree->name]),
            'activeNav' => 'collection',
            'errors' => $errors,
            'old' => $old,
            'styles' => Tree::styles($this->translator()),
            'editTree' => $tree === null ? null : ['id' => (int) $tree->id, 'name' => $tree->name, 'image' => $tree->toRecord($this->translator())['image']],
        ]);
    }

    private function media(): MediaStorage
    {
        return new MediaStorage(translator: $this->translator());
    }

    /**
     * @param list<string> $allowed
     */
    private function allowed(mixed $value, array $allowed): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : '';
    }
}
