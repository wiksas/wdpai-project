<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\MediaStorage;
use App\Service\StudioCatalog;
use App\Service\StudioModel;
use App\Support\PolishDate;

class StudioController extends AppController
{
    private const MAX_CUSTOM_TASKS = 100;
    private const MAX_STEPS = 20;
    private const MAX_PHOTOS = 12;

    // Obsługa trasy: /studio?tree=3&style=moyogi&species=pine (model drzewka z kolekcji, style, kalendarz zabiegów, drutowanie)
    public function index(): void
    {
        $user = $this->requireLogin();
        $catalog = new StudioCatalog($this->translator());
        $today = PolishDate::today();

        $trees = $this->collection()->all($user['id']);
        $models = $this->states()->get($user['id'])['studioModels'];
        $chosen = is_string($_GET['tree'] ?? null) && ctype_digit($_GET['tree']) ? (int) $_GET['tree'] : null;
        $tree = null;
        foreach ($trees as $item) {
            if ($item['id'] === $chosen) {
                $tree = $item;
            }
        }
        // Bez wyboru: drzewko ostatnio formowane, a przy pierwszej wizycie pierwsze z kolekcji.
        $saved = array_map(static fn (array $model): string => (string) ($model['savedAt'] ?? ''), $models);
        arsort($saved);
        $last = array_key_first($saved);
        foreach ($tree === null ? $trees : [] as $item) {
            if ($item['id'] === $last) {
                $tree = $item;
            }
        }
        $tree ??= $trees[0] ?? null;

        $species = $tree === null ? StudioCatalog::DEFAULT_SPECIES : $catalog->speciesFor($tree);
        $styleId = $catalog->normalizeStyle($_GET['style'] ?? ($tree === null ? null : strtolower((string) $tree['style'])));
        $speciesId = $catalog->normalizeSpecies($_GET['species'] ?? $species);

        $this->render('studio', [
            'pageTitle' => $this->t('studio.page_title'),
            'activeNav' => 'studio',
            'trees' => array_map(static fn (array $item): array => [
                'id' => $item['id'],
                'name' => $item['name'],
                'image' => $item['image'],
                'active' => $item['id'] === ($tree['id'] ?? null),
                'shaped' => isset($models[(string) $item['id']]),
            ], $trees),
            'tree' => $tree,
            'workshop' => $tree === null ? null : [
                'tree' => $tree['id'],
                'name' => $tree['name'],
                'style' => strtolower((string) $tree['style']),
                'category' => $tree['category'],
                'leaf' => $catalog->leafFor($tree),
                'months' => $catalog->months($species),
                'month' => (int) $today->format('n'),
                'photos' => $photos = $this->photos($user['id'], $tree),
                'sketches' => array_filter([$tree['image'] => $tree['sketch'] ?? null]),
                'saved' => $this->savedModel($models[(string) $tree['id']] ?? null, $photos),
            ],
            'styles' => $catalog->styles($styleId),
            'style' => $catalog->style($styleId),
            'speciesTabs' => $catalog->speciesTabs($speciesId),
            'calendar' => $catalog->calendar($speciesId, $today),
            'monthName' => PolishDate::month($today),
        ]);
    }

    // Obsługa trasy: POST /studio/trees/{id}/model, zapis modelu (JSON w polu `model`)
    public function save(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();
        $tree = $this->ownTree($user['id'], $id);

        $json = is_string($_POST['model'] ?? null) ? $_POST['model'] : '';
        $model = $json === '' || strlen($json) > StudioModel::MAX_BYTES ? null : StudioModel::normalize(json_decode($json, true, 8));
        if ($model === null || !in_array($model['photo'], $this->photos($user['id'], $tree), true)) {
            $this->respond($this->t('studio.messages.modelInvalid'), '/studio?tree=' . $tree['id'], [], false, 422);
        }

        $now = PolishDate::now()->format(DATE_ATOM);
        $this->states()->update($user['id'], static function (array $state) use ($tree, $model, $now): array {
            $state['studioModels'][(string) $tree['id']] = $model + ['savedAt' => $now];

            return $state;
        });

        $this->respond($this->t('studio.messages.modelSaved'), '/studio?tree=' . $tree['id']);
    }

    // Obsługa trasy: POST /studio/trees/{id}/plan, kroki planu trafiają do harmonogramu w najbliższym dobrym miesiącu gatunku
    public function plan(string $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();
        $tree = $this->ownTree($user['id'], $id);
        $back = '/studio?tree=' . $tree['id'];

        $steps = [];
        $ops = (array) ($_POST['op'] ?? []);
        foreach (array_slice((array) ($_POST['step'] ?? []), 0, self::MAX_STEPS, true) as $index => $text) {
            $text = is_string($text) ? mb_substr(trim($text), 0, 90) : '';
            $op = $ops[$index] ?? null;
            if (mb_strlen($text) >= 3 && is_string($op) && in_array($op, StudioCatalog::OPERATIONS, true)) {
                $steps[] = ['op' => $op, 'text' => $text];
            }
        }
        if ($steps === []) {
            $this->respond($this->t('studio.messages.planEmpty'), $back, [], false, 422);
        }

        $catalog = new StudioCatalog($this->translator());
        $species = $catalog->speciesFor($tree);
        $today = PolishDate::today();
        $note = $this->t('studio.messages.planNote');
        $added = 0;
        $full = false;
        $this->states()->update($user['id'], static function (array $state) use ($steps, $tree, $catalog, $species, $today, $note, &$added, &$full): array {
            foreach ($steps as $step) {
                $title = mb_substr($tree['name'] . ': ' . $step['text'], 0, 120);
                // Ten sam krok dodany drugi raz (np. po małej zmianie modelu) nie powiela zadania.
                if (in_array($title, array_column($state['customTasks'], 'title'), true)) {
                    continue;
                }
                if (count($state['customTasks']) >= self::MAX_CUSTOM_TASKS) {
                    $full = true;
                    break;
                }
                $state['customTasks'][] = [
                    'id' => bin2hex(random_bytes(6)),
                    'title' => $title,
                    'note' => $note,
                    'time' => 'Cały dzień',
                    'type' => 'shape',
                    'date' => $catalog->nextDate($species, $step['op'], $today)->format('Y-m-d'),
                    'treeId' => $tree['id'],
                ];
                $added++;
            }

            return $state;
        });

        if ($added === 0) {
            $this->respond($this->t($full ? 'schedule.messages.limit' : 'studio.messages.planDuplicate'), $back, [], !$full, $full ? 422 : 200);
        }
        $this->respond($this->t('studio.messages.planAdded', ['count' => $added]), $back, ['added' => $added]);
    }

    /** @return array<string, mixed> */
    private function ownTree(int $userId, string $id): array
    {
        $tree = ctype_digit($id) ? $this->collection()->find($userId, (int) $id) : null;
        if ($tree === null) {
            $this->respond($this->t('studio.messages.treeMissing'), '/studio', [], false, 404);
        }

        return $tree;
    }

    /**
     * Zdjęcia, z których można zbudować model: główne zdjęcie okazu i najnowsze z jego galerii (bez filmów).
     *
     * @param array<string, mixed> $tree
     * @return list<string>
     */
    private function photos(int $userId, array $tree): array
    {
        $photos = [$tree['image']];
        foreach (array_reverse($this->states()->get($userId)['photos']) as $photo) {
            if ((int) ($photo['treeId'] ?? 0) === $tree['id'] && !MediaStorage::isVideo((string) $photo['file'])) {
                $photos[] = '/media/' . $photo['file'];
            }
        }

        return array_slice(array_values(array_unique($photos)), 0, self::MAX_PHOTOS);
    }

    /**
     * Model z usuniętego zdjęcia nie ma już tła do porównania, więc Studio zaczyna od nowa.
     *
     * @param list<string> $photos
     * @return array<string, mixed>|null
     */
    private function savedModel(mixed $model, array $photos): ?array
    {
        return is_array($model) && in_array($model['photo'] ?? null, $photos, true) ? $model : null;
    }
}
