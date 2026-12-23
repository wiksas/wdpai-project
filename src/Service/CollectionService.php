<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Tree;
use App\Repository\DemoTreeRepository;
use App\Repository\SensorRepository;
use App\Repository\TreeRepository;
use App\Repository\UserStateRepository;
use App\Support\PolishDate;
use DateTimeImmutable;

/**
 * Kolekcja drzewek użytkownika: okazy przykładowe (`DemoTreeRepository`) i własne (tabela `trees`, `TreeRepository`)
 * nałożone na zapisany stan (podlania i korekty z bieżącego dnia), filtry, statystyki i rejestrowanie zabiegów.
 */
final class CollectionService
{
    public const CAPACITY = 12;

    /** Wilgotność bryły po podlaniu. */
    private const WATERED_MOISTURE = 88;

    /** Odczyt starszy niż 12 godzin przestaje wpływać na stan okazu (czujnik mógł się rozładować). */
    private const SENSOR_FRESH_SECONDS = 12 * 3600;
    private const SENSOR_OK = 40;
    private const SENSOR_CRITICAL = 25;

    public function __construct(
        private readonly DemoTreeRepository $demoTrees,
        private readonly TreeRepository $trees,
        private readonly UserStateRepository $states,
        private readonly SensorRepository $sensors,
        private readonly Translator $translator = new Translator(),
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(int $userId): array
    {
        $state = $this->states->get($userId);
        $now = PolishDate::now();

        $sensors = $this->sensors->latestForUser($userId);

        return array_map(fn (array $tree): array => $this->applyState($tree, $state, $now, $sensors[$tree['id']] ?? null), $this->owned($userId, $state));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $userId, int $id): ?array
    {
        $state = $this->states->get($userId);
        $tree = $this->ownedById($userId, $state, $id);

        return $tree === null ? null : $this->applyState($tree, $state, PolishDate::now(), $this->sensors->latestForUser($userId)[$id] ?? null);
    }

    /**
     * @param list<array<string, mixed>> $trees
     * @param array{category?: string, status?: string, q?: string} $criteria
     * @return list<array<string, mixed>>
     */
    public function filter(array $trees, array $criteria): array
    {
        $category = $criteria['category'] ?? '';
        $status = $criteria['status'] ?? '';
        $query = mb_strtolower(trim($criteria['q'] ?? ''));

        return array_values(array_filter($trees, static function (array $tree) use ($category, $status, $query): bool {
            if ($category !== '' && $tree['category'] !== $category) {
                return false;
            }

            if ($status === 'attention' && !in_array($tree['status'], ['attention', 'critical'], true)) {
                return false;
            }

            if ($query === '') {
                return true;
            }

            $haystack = mb_strtolower(implode(' ', [
                $tree['name'], $tree['kanji'], $tree['species'], $tree['commonName'],
                $tree['style'], $tree['styleDescription'], $tree['pot'],
            ]));

            return str_contains($haystack, $query);
        }));
    }

    /**
     * Liczniki do zakładek filtrów.
     *
     * @param list<array<string, mixed>> $trees
     * @return array{all: int, conifer: int, deciduous: int, attention: int}
     */
    public function counts(array $trees): array
    {
        return [
            'all' => count($trees),
            'conifer' => count(array_filter($trees, static fn (array $t): bool => $t['category'] === 'conifer')),
            'deciduous' => count(array_filter($trees, static fn (array $t): bool => $t['category'] === 'deciduous')),
            'attention' => count(array_filter($trees, static fn (array $t): bool => in_array($t['status'], ['attention', 'critical'], true))),
        ];
    }

    /**
     * Drzewka z zabiegiem do wykonania, od najpilniejszego (krytyczne, wymagające uwagi, formowanie).
     *
     * @param list<array<string, mixed>> $trees
     * @return list<array<string, mixed>>
     */
    public function needingCare(array $trees): array
    {
        $rank = ['critical' => 0, 'attention' => 1];
        $due = array_values(array_filter($trees, static fn (array $t): bool => $t['action'] !== null));
        usort($due, static fn (array $a, array $b): int => ($rank[$a['status']] ?? 2) <=> ($rank[$b['status']] ?? 2));

        return $due;
    }

    /**
     * Podsumowanie do panelu bocznego.
     *
     * @return array{total: int, thirsty: int, health: int}
     */
    public function summary(int $userId): array
    {
        $trees = $this->all($userId);
        $critical = count(array_filter($trees, static fn (array $t): bool => $t['status'] === 'critical'));
        $attention = count(array_filter($trees, static fn (array $t): bool => $t['status'] === 'attention'));

        return [
            'total' => count($trees),
            'thirsty' => $critical + $attention,
            'health' => max(0, 100 - 7 * $critical - 4 * $attention),
        ];
    }

    /**
     * Rejestruje zabieg przy drzewku (`water` lub `adjust`). Zwraca zaktualizowane drzewko albo null,
     * gdy drzewko nie istnieje lub zabieg nie jest dla niego dostępny.
     *
     * @return array<string, mixed>|null
     */
    public function care(int $userId, int $treeId, string $type): ?array
    {
        $tree = $this->ownedById($userId, $this->states->get($userId), $treeId);
        if ($tree === null || !in_array($type, ['water', 'adjust'], true)) {
            return null;
        }

        if ($type === 'adjust' && $tree['care'] === null) {
            return null;
        }

        $timestamp = PolishDate::now()->getTimestamp();
        $state = $this->states->update($userId, static function (array $state) use ($treeId, $type, $timestamp): array {
            $state['care'][(string) $treeId][$type] = $timestamp;

            return $state;
        });

        return $this->applyState($tree, $state, PolishDate::now(), $this->sensors->latestForUser($userId)[$treeId] ?? null);
    }

    /**
     * Dodaje własny okaz użytkownika. Zwraca go albo null, gdy kolekcja jest pełna.
     *
     * @param array{name: string, commonName: string, species: string, category: string, style: string, pot: string, age: int} $data
     * @return array<string, mixed>|null
     */
    public function add(int $userId, array $data, ?string $photoFile): ?array
    {
        if (count($this->owned($userId, $this->states->get($userId))) >= self::CAPACITY) {
            return null;
        }

        $draft = new Tree(null, $userId, '', '', '', '', '', '', 1, null);
        $created = $this->trees->insert($draft->withDetails($data, $photoFile));

        return $this->find($userId, (int) $created->id);
    }

    /**
     * Zmienia dane własnego okazu. Nowe zdjęcie zastępuje poprzednie (zwracane w `oldPhoto` do skasowania).
     * Null, gdy okazu nie ma albo jest przykładowy (tych nie da się edytować).
     *
     * @param array{name: string, commonName: string, species: string, category: string, style: string, pot: string, age: int} $data
     * @return array{tree: array<string, mixed>, oldPhoto: ?string}|null
     */
    public function update(int $userId, int $treeId, array $data, ?string $photoFile): ?array
    {
        $tree = $this->editable($userId, $treeId);
        if ($tree === null || !$this->trees->update($tree->withDetails($data, $photoFile))) {
            return null;
        }

        return [
            'tree' => (array) $this->find($userId, $treeId),
            'oldPhoto' => $photoFile !== null ? $tree->photoFile : null,
        ];
    }

    /**
     * Własny okaz do formularza edycji albo null (brak okazu lub okaz przykładowy).
     */
    public function editable(int $userId, int $treeId): ?Tree
    {
        $this->importLegacy($userId, $this->states->get($userId));

        return $this->trees->findForUser($userId, $treeId);
    }

    /**
     * Usuwa okaz z kolekcji użytkownika razem z jego zabiegami i zdjęciami. Przykładowe okazy są tylko ukrywane
     * (dla innych kont zostają). Zwraca usunięty okaz i pliki zdjęć do skasowania albo null, gdy okazu nie ma.
     *
     * @return array{tree: array<string, mixed>, files: list<string>}|null
     */
    public function remove(int $userId, int $treeId): ?array
    {
        $tree = $this->ownedById($userId, $this->states->get($userId), $treeId);
        if ($tree === null) {
            return null;
        }

        $custom = !empty($tree['editable']);
        if ($custom && !$this->trees->delete($userId, $treeId)) {
            return null;
        }

        $files = is_string($tree['photoFile'] ?? null) ? [$tree['photoFile']] : [];
        $this->states->update($userId, static function (array $state) use ($treeId, $custom, &$files): array {
            foreach ([...$state['photos'], ...$state['scans']] as $item) {
                if ((int) ($item['treeId'] ?? 0) === $treeId && is_string($item['file'] ?? null) && $item['file'] !== '') {
                    $files[] = $item['file'];
                }
            }

            if (!$custom) {
                $state['removedTrees'][] = $treeId;
            }
            unset($state['care'][(string) $treeId], $state['studioModels'][(string) $treeId]);
            $state['photos'] = array_values(array_filter($state['photos'], static fn (array $photo): bool => (int) ($photo['treeId'] ?? 0) !== $treeId));
            $state['scans'] = array_values(array_filter($state['scans'], static fn (array $scan): bool => (int) ($scan['treeId'] ?? 0) !== $treeId));

            return self::detachTasks($state, $treeId);
        });

        $this->sensors->delete($userId, $treeId);

        return ['tree' => $tree, 'files' => $files];
    }

    /**
     * Odłącza zabiegi od usuwanego okazu: własne zostają w harmonogramie bez przypisania, a odhaczenia zadań z reguł znikają.
     * Numer okazu może wrócić (`TreeRepository::insert()` nadaje najwyższy + 1), więc nowe drzewko przejęłoby je po poprzednim.
     *
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    public static function detachTasks(array $state, int $treeId): array
    {
        foreach ($state['customTasks'] as $index => $task) {
            if (isset($task['treeId']) && (int) $task['treeId'] === $treeId) {
                $state['customTasks'][$index]['treeId'] = null;
            }
        }

        // Id zadania z reguły to `data:reguła-numer` (ScheduleService), np. `2026-05-04:water-101`.
        $state['tasksDone'] = array_values(array_filter(
            $state['tasksDone'],
            static fn (string $id): bool => preg_match('/:[a-z]+-' . $treeId . '$/D', $id) !== 1,
        ));

        return $state;
    }

    /**
     * Okazy użytkownika: przykładowe bez ukrytych oraz własne z bazy.
     *
     * @param array<string, mixed> $state
     * @return list<array<string, mixed>>
     */
    private function owned(int $userId, array $state): array
    {
        $this->importLegacy($userId, $state);
        $demo = array_filter($this->demoTrees->findAll($this->translator), static fn (array $tree): bool => !in_array($tree['id'], $state['removedTrees'], true));

        return [...array_values($demo), ...array_map(fn (Tree $tree): array => $tree->toRecord($this->translator), $this->trees->findAllForUser($userId))];
    }

    /**
     * Przenosi do tabeli `trees` okazy zapisane wcześniej w stanie użytkownika (`customTrees`), z tymi samymi
     * numerami, więc zabiegi, zdjęcia i skany dalej do nich pasują.
     *
     * @param array<string, mixed> $state
     */
    private function importLegacy(int $userId, array $state): void
    {
        if ($state['customTrees'] === []) {
            return;
        }

        foreach ($state['customTrees'] as $legacy) {
            $this->trees->insert(new Tree(
                id: (int) $legacy['id'],
                userId: $userId,
                name: (string) $legacy['name'],
                commonName: (string) $legacy['commonName'],
                species: $legacy['species'] === 'gatunek nieokreślony' ? '' : (string) $legacy['species'],
                category: (string) $legacy['category'],
                style: (string) $legacy['style'],
                pot: $legacy['pot'] === 'nieokreślona' ? '' : (string) $legacy['pot'],
                age: max(1, min(500, (int) $legacy['ageLabel'])),
                photoFile: is_string($legacy['photoFile'] ?? null) ? $legacy['photoFile'] : null,
                createdAt: new DateTimeImmutable((int) ($legacy['inCollectionSince'] ?? date('Y')) . '-01-01'),
            ));
        }

        $this->states->update($userId, static function (array $state): array {
            $state['customTrees'] = [];

            return $state;
        });
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>|null
     */
    private function ownedById(int $userId, array $state, int $id): ?array
    {
        foreach ($this->owned($userId, $state) as $tree) {
            if ($tree['id'] === $id) {
                return $tree;
            }
        }

        return null;
    }

    /**
     * Nakłada na drzewko zabiegi zapisane „dzisiaj” (kolejnego dnia stan wraca do bazowego).
     *
     * @param array<string, mixed> $tree
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private function applyState(array $tree, array $state, DateTimeImmutable $now, ?array $sensor): array
    {
        $tree['done'] = null;
        $care = $state['care'][(string) $tree['id']] ?? [];

        $wateredAt = $this->todayTimestamp($care['water'] ?? null, $now);
        if ($wateredAt !== null) {
            $tree['lastWatering'] = $this->t('state.wateredToday', ['time' => $wateredAt->format('H:i')]);
            $tree['done'] = 'water';
            $tree['moisture'] = max((int) $tree['moisture'], self::WATERED_MOISTURE);
            $tree['moistureLabel'] = $this->t('state.moisture.optimal');
            $tree['vitality'] = [
                'label' => $tree['vitality']['label'],
                'value' => $this->t('state.vitalityNormal'),
                'description' => $this->t('state.wateredText'),
            ];

            // Drzewko, dla którego podlanie było „akcją”, wraca do pełni zdrowia i traci alert.
            if ($tree['actionType'] === 'water') {
                $tree['status'] = 'ideal';
                $tree['statusLabel'] = $this->t('state.ideal');
                $tree['alert'] = null;
                $tree['action'] = null;
            }
        }

        $adjustedAt = $this->todayTimestamp($care['adjust'] ?? null, $now);
        if ($adjustedAt !== null && $tree['actionType'] === 'adjust') {
            $tree['care'] = null;
            $tree['action'] = null;
            $tree['done'] = 'adjust';
            $tree['status'] = 'ideal';
            $tree['statusLabel'] = $this->t('state.adjusted');
        }
        if ($sensor !== null && $sensor['percent'] !== null && $now->getTimestamp() - $sensor['at'] <= self::SENSOR_FRESH_SECONDS) {
            $tree = $this->applySensor($tree, $sensor['percent'], $sensor);
        }

        return $tree;
    }

    /**
     * Odczyt z czujnika zastępuje wartość demonstracyjną: wilgotność, etykietę i (poza okazami do formowania) status
     * z alertem, więc niska wilgotność trafia też do listy „Wymaga zabiegu”, powiadomień i harmonogramu.
     *
     * @param array<string, mixed> $tree
     * @param array{raw: int, percent: ?int, at: int} $sensor
     * @return array<string, mixed>
     */
    private function applySensor(array $tree, int $percent, array $sensor): array
    {
        $tree['sensor'] = $sensor;
        $tree['moisture'] = $percent;
        $tree['moistureLabel'] = $this->t('state.moisture.' . ($percent >= self::SENSOR_OK ? 'optimal' : ($percent >= self::SENSOR_CRITICAL ? 'low' : 'critical')));

        if ($tree['status'] === 'shaping') {
            return $tree;
        }

        if ($percent < self::SENSOR_OK) {
            $critical = $percent < self::SENSOR_CRITICAL;
            $tree['status'] = $critical ? 'critical' : 'attention';
            $tree['statusLabel'] = $this->t($critical ? 'state.needsWater' : 'state.needsAction');
            $tree['alert'] = [
                'title' => $this->t($critical ? 'state.sensorDryTitle' : 'state.sensorLowTitle'),
                'text' => $this->t($critical ? 'state.sensorDryText' : 'state.sensorLowText', ['percent' => $percent]),
            ];
            $tree['action'] = $this->t('state.logWater');
            $tree['actionType'] = 'water';
        } elseif ($tree['actionType'] === 'water') {
            $tree['status'] = 'ideal';
            $tree['statusLabel'] = $this->t('state.ideal');
            $tree['vitality'] = [
                'label' => $tree['vitality']['label'],
                'value' => $this->t('state.vitalityNormal'),
                'description' => $this->t('state.sensorOkText'),
            ];
            $tree['alert'] = null;
            $tree['action'] = null;
        }

        return $tree;
    }

    /**
     * @param array<string, string|int> $params
     */
    private function t(string $key, array $params = []): string
    {
        return $this->translator->t('collection.' . $key, $params);
    }

    private function todayTimestamp(mixed $timestamp, DateTimeImmutable $now): ?DateTimeImmutable
    {
        if (!is_int($timestamp)) {
            return null;
        }

        $moment = $now->setTimestamp($timestamp);

        return $moment->format('Y-m-d') === $now->format('Y-m-d') ? $moment : null;
    }
}
