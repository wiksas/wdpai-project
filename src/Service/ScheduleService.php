<?php

declare(strict_types=1);

namespace App\Service;

use App\Support\PolishDate;
use DateInterval;
use DateTimeImmutable;

/**
 * Harmonogram zabiegów generowany z reguł (cykle podlewania, nawożenia, cięcia) dla dowolnej daty
 * oraz zadań dodanych przez użytkownika. Dane kalendarza sezonów (sekki) i okien zabiegowych są stałe.
 */
final class ScheduleService
{
    public const TYPE_WATER = 'water';
    public const TYPE_SHAPE = 'shape';
    public const TYPE_CARE = 'care';

    /** Kolory rodzajów zabiegów: nawadnianie / cięcie i formowanie / pielęgnacja. */
    public const TYPE_TONES = [self::TYPE_WATER => 'dark', self::TYPE_SHAPE => 'terra', self::TYPE_CARE => 'green'];

    /** Ikony rodzajów zabiegów (Material Symbols), te same w tygodniu, zadaniach i na liście najbliższych. */
    public const TYPE_ICONS = [self::TYPE_WATER => 'water_drop', self::TYPE_SHAPE => 'content_cut', self::TYPE_CARE => 'eco'];

    /** 24 sekki: [miesiąc, dzień rozpoczęcia, kanji, romaji, kategoria pory roku]; nazwy pór w katalogu `schedule.sekki`. */
    private const SEKKI = [
        [2, 4, '立春', 'Risshun', 'spring'],
        [2, 19, '雨水', 'Usui', 'spring'],
        [3, 6, '啓蟄', 'Keichitsu', 'spring'],
        [3, 21, '春分', 'Shunbun', 'spring'],
        [4, 5, '清明', 'Seimei', 'spring'],
        [4, 20, '穀雨', 'Kokuu', 'spring'],
        [5, 5, '立夏', 'Rikka', 'summer'],
        [5, 21, '小満', 'Shōman', 'summer'],
        [6, 6, '芒種', 'Bōshu', 'summer'],
        [6, 21, '夏至', 'Geshi', 'summer'],
        [7, 7, '小暑', 'Shōsho', 'summer'],
        [7, 23, '大暑', 'Taisho', 'summer'],
        [8, 7, '立秋', 'Risshū', 'autumn'],
        [8, 23, '処暑', 'Shosho', 'autumn'],
        [9, 8, '白露', 'Hakuro', 'autumn'],
        [9, 23, '秋分', 'Shūbun', 'autumn'],
        [10, 8, '寒露', 'Kanro', 'autumn'],
        [10, 23, '霜降', 'Sōkō', 'autumn'],
        [11, 7, '立冬', 'Rittō', 'winter'],
        [11, 22, '小雪', 'Shōsetsu', 'winter'],
        [12, 7, '大雪', 'Taisetsu', 'winter'],
        [12, 22, '冬至', 'Tōji', 'winter'],
        [1, 5, '小寒', 'Shōkan', 'winter'],
        [1, 20, '大寒', 'Daikan', 'winter'],
    ];

    /** Okna zabiegowe: [początek m-d, koniec m-d]; tytuł, gatunek i opis w katalogu `schedule.windows` (ten sam indeks). Okno może przechodzić przez Nowy Rok. */
    private const WINDOWS = [
        ['03-01', '04-10'],
        ['04-11', '05-09'],
        ['05-10', '06-05'],
        ['06-06', '08-19'],
        ['08-20', '10-24'],
        ['10-25', '11-30'],
        ['12-01', '02-28'],
    ];

    private readonly Translator $translator;

    public function __construct(private readonly CollectionService $collection, ?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    /**
     * Nazwy rodzajów zabiegów w języku interfejsu, w kolejności TYPE_TONES.
     *
     * @return array<string, string>
     */
    public function typeLabels(): array
    {
        $labels = [];
        foreach (array_keys(self::TYPE_TONES) as $type) {
            $labels[$type] = $this->translator->t('schedule.types.' . $type);
        }

        return $labels;
    }

    /** @param array<string, string|int|float> $params */
    private function t(string $key, array $params = []): string
    {
        return $this->translator->t('schedule.' . $key, $params);
    }

    /**
     * Zadania na wskazany dzień (reguły + własne), z oznaczeniem wykonania.
     *
     * @param array<string, mixed> $state stan użytkownika
     * @param list<array<string, mixed>>|null $trees wczytana już kolekcja, gdy pytamy o wiele dni naraz
     * @return list<array<string, mixed>>
     */
    public function tasksFor(int $userId, DateTimeImmutable $date, array $state, ?array $trees = null): array
    {
        $trees ??= $this->collection->all($userId);
        $today = PolishDate::today();
        $isToday = $date->format('Y-m-d') === $today->format('Y-m-d');
        $tasks = $this->generate($date, $trees, $isToday);

        foreach ($state['customTasks'] as $custom) {
            if (($custom['date'] ?? '') !== $date->format('Y-m-d')) {
                continue;
            }
            $tasks[] = [
                'key' => 'custom-' . $custom['id'],
                'type' => in_array($custom['type'] ?? '', array_keys(self::TYPE_TONES), true) ? $custom['type'] : self::TYPE_CARE,
                'urgent' => false,
                // Zadania zapisane bez godziny mają w stanie tekst „Cały dzień” (starsze wpisy i Klinika).
                'time' => preg_match('/^\d{2}:\d{2}$/', (string) ($custom['time'] ?? '')) === 1 ? (string) $custom['time'] : $this->t('time.all_day'),
                'title' => (string) $custom['title'],
                'text' => (string) ($custom['note'] ?? ''),
                'treeId' => isset($custom['treeId']) ? (int) $custom['treeId'] : null,
                'meta' => $this->t('rules.custom_meta'),
                'note' => '',
                'custom' => true,
                'sort' => 40,
            ];
        }

        usort($tasks, static fn (array $a, array $b): int => [$b['urgent'], $a['sort'], $a['title']] <=> [$a['urgent'], $b['sort'], $b['title']]);

        $done = $state['tasksDone'];
        $byId = array_column($trees, null, 'id');
        foreach ($tasks as &$task) {
            // Zdjęcie i wilgotność okazu; zadanie bez drzewka (albo z już usuniętym) pokazuje samą ikonę rodzaju.
            $task['image'] = $byId[$task['treeId']]['image'] ?? null;
            $task['moisture'] = $byId[$task['treeId']]['moisture'] ?? null;
            $task['thirsty'] = in_array($byId[$task['treeId']]['status'] ?? null, ['attention', 'critical'], true);
            $task['id'] = $date->format('Y-m-d') . ':' . $task['key'];
            $task['done'] = in_array($task['id'], $done, true);
            $task['date'] = $date->format('Y-m-d');
        }
        unset($task);

        return $tasks;
    }

    /**
     * Zadania jednego okazu na najbliższe dni (od dziś), pogrupowane po dniach; dni bez zadań są pomijane.
     *
     * @param array<string, mixed> $state
     * @return list<array{date: string, label: string, isToday: bool, tasks: list<array<string, mixed>>}>
     */
    public function forTree(int $userId, int $treeId, array $state, int $days = 7): array
    {
        $today = PolishDate::today();
        $trees = $this->collection->all($userId);
        $groups = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $today->add(new DateInterval('P' . $i . 'D'));
            $tasks = array_values(array_filter(
                $this->tasksFor($userId, $date, $state, $trees),
                static fn (array $task): bool => ($task['treeId'] ?? null) === $treeId,
            ));
            if ($tasks === []) {
                continue;
            }

            $groups[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $i === 0 ? $this->t('day.today') : ($i === 1 ? $this->t('day.tomorrow') : PolishDate::full($date)),
                'isToday' => $i === 0,
                'tasks' => $tasks,
            ];
        }

        return $groups;
    }

    /**
     * Tydzień (pon–ndz) zawierający podaną datę, z rodzajami zabiegów każdego dnia.
     *
     * @param array<string, mixed> $state
     * @return array{number: int, range: string, prev: string, next: string, days: list<array<string, mixed>>}
     */
    public function week(int $userId, DateTimeImmutable $selected, array $state): array
    {
        $monday = $selected->sub(new DateInterval('P' . ((int) $selected->format('N') - 1) . 'D'));
        $today = PolishDate::today()->format('Y-m-d');
        $trees = $this->collection->all($userId);
        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $monday->add(new DateInterval('P' . $i . 'D'));
            $tasks = $this->tasksFor($userId, $date, $state, $trees);
            $types = array_values(array_unique(array_column($tasks, 'type')));
            usort($types, static fn (string $a, string $b): int => array_search($a, array_keys(self::TYPE_TONES), true) <=> array_search($b, array_keys(self::TYPE_TONES), true));

            $days[] = [
                'date' => $date->format('Y-m-d'),
                'label' => PolishDate::dayShort($date),
                'name' => PolishDate::dayName($date),
                'day' => (int) $date->format('j'),
                'types' => $types,
                'total' => count($tasks),
                'open' => count(array_filter($tasks, static fn (array $t): bool => !$t['done'])),
                'isToday' => $date->format('Y-m-d') === $today,
                'isSelected' => $date->format('Y-m-d') === $selected->format('Y-m-d'),
            ];
        }

        $sunday = $monday->add(new DateInterval('P6D'));

        return [
            'number' => (int) $selected->format('W'),
            'range' => PolishDate::dayMonth($monday) . ' – ' . PolishDate::dayMonth($sunday),
            'prev' => $monday->sub(new DateInterval('P7D'))->format('Y-m-d'),
            'next' => $monday->add(new DateInterval('P7D'))->format('Y-m-d'),
            'days' => $days,
        ];
    }

    /**
     * Najbliższe zabiegi w ciągu 14 dni od dziś (bez podlewania). Najpierw formowanie, nawożenie i własne
     * zabiegi, a rutynowe zraszanie tylko jako uzupełnienie (raz na drzewko), żeby nie zalewało listy.
     * Wybrane zabiegi są ułożone od najbliższego.
     *
     * @param array<string, mixed> $state
     * @return list<array<string, mixed>>
     */
    public function upcoming(int $userId, array $state, int $limit = 3): array
    {
        $today = PolishDate::today();
        $trees = $this->collection->all($userId);
        $main = [];
        $routine = [];
        $seen = [];

        for ($i = 1; $i <= 14; $i++) {
            $date = $today->add(new DateInterval('P' . $i . 'D'));
            foreach ($this->tasksFor($userId, $date, $state, $trees) as $task) {
                if ($task['type'] === self::TYPE_WATER || isset($seen[$task['key']])) {
                    continue;
                }
                $seen[$task['key']] = true;

                $event = [
                    'type' => $task['type'],
                    'image' => $task['image'],
                    'title' => $task['title'],
                    'text' => $task['meta'],
                    'in' => PolishDate::inDays($i),
                    'date' => PolishDate::dayMonth($date),
                    'iso' => $date->format('Y-m-d'),
                ];

                if (str_starts_with($task['key'], 'mist-')) {
                    $routine[] = $event;
                } else {
                    $main[] = $event;
                }
            }
        }

        $events = array_slice([...$main, ...$routine], 0, $limit);
        usort($events, static fn (array $a, array $b): int => $a['iso'] <=> $b['iso']);

        return $events;
    }

    /**
     * Bieżąca pora roku wg 24 sekki.
     *
     * @return array<string, mixed>
     */
    public function sekki(DateTimeImmutable $date): array
    {
        $year = (int) $date->format('Y');
        $starts = [];

        foreach (self::SEKKI as $index => $entry) {
            // Sekki 23–24 (styczeń) należą do poprzedniego „roku sekki”, więc sprawdzamy trzy kolejne lata.
            foreach ([$year - 1, $year, $year + 1] as $candidateYear) {
                $start = DateTimeImmutable::createFromFormat('!Y-n-j', $candidateYear . '-' . $entry[0] . '-' . $entry[1], $date->getTimezone());
                $starts[] = ['start' => $start, 'index' => $index];
            }
        }

        usort($starts, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);

        $current = null;
        $next = null;
        foreach ($starts as $position => $item) {
            if ($item['start'] <= $date) {
                $current = $item;
                $next = $starts[$position + 1] ?? null;
            }
        }

        $entry = self::SEKKI[$current['index']];
        $following = self::SEKKI[($current['index'] + 1) % 24];
        $length = max(1, (int) $current['start']->diff($next['start'])->days);
        $dayNumber = (int) $current['start']->diff($date)->days + 1;

        return [
            'number' => $current['index'] + 1,
            'kanji' => $entry[2],
            'romaji' => $entry[3],
            'name' => $this->t('sekki.' . $current['index']),
            'blurb' => $this->t('season_blurbs.' . $entry[4]),
            'month' => PolishDate::month($date) . ' ' . $date->format('Y'),
            'dayNumber' => $dayNumber,
            'length' => $length,
            'progress' => ($current['index'] + min(1, ($dayNumber - 1) / $length)) / 24,
            'next' => $following[3],
        ];
    }

    /**
     * Aktualne (lub najbliższe) okno zabiegowe.
     *
     * @return array<string, mixed>
     */
    public function window(DateTimeImmutable $date): array
    {
        $best = null;

        foreach (self::WINDOWS as $index => [$from, $to]) {
            foreach ([-1, 0, 1] as $shift) {
                $year = (int) $date->format('Y') + $shift;
                $start = DateTimeImmutable::createFromFormat('!Y-m-d', $year . '-' . $from, $date->getTimezone());
                $endYear = $to < $from ? $year + 1 : $year;
                $end = DateTimeImmutable::createFromFormat('!Y-m-d', $endYear . '-' . $to, $date->getTimezone());

                if ($start <= $date && $date <= $end) {
                    $days = (int) $date->diff($end)->days;

                    return [
                        'key' => $from,
                        'state' => 'open',
                        'days' => $days,
                        'title' => $this->t('windows.' . $index . '.title'),
                        'species' => $this->t('windows.' . $index . '.species'),
                        'text' => $this->t('window.ends', ['date' => PolishDate::dayMonth($end), 'text' => $this->t('windows.' . $index . '.text')]),
                    ];
                }

                if ($start > $date && ($best === null || $start < $best['start'])) {
                    $best = ['start' => $start, 'index' => $index, 'from' => $from];
                }
            }
        }

        $days = (int) $date->diff($best['start'])->days;

        return [
            'key' => $best['from'],
            'state' => 'soon',
            'days' => $days,
            'title' => $this->t('windows.' . $best['index'] . '.title'),
            'species' => $this->t('windows.' . $best['index'] . '.species'),
            'text' => $this->t('window.opens', ['date' => PolishDate::dayMonth($best['start']), 'text' => $this->t('windows.' . $best['index'] . '.text')]),
        ];
    }

    /**
     * @return array{title: string, text: string, eyebrow: string}
     */
    public function tip(DateTimeImmutable $date): array
    {
        return [
            'title' => $this->t('tip.title', ['month' => $this->translator->language() === 'pl' ? mb_strtolower(PolishDate::monthLocative($date)) : PolishDate::month($date)]),
            'text' => $this->t('tips.' . $date->format('n')),
            'eyebrow' => $this->t('tip.eyebrow'),
        ];
    }

    /**
     * Zadania wynikające z reguł pielęgnacji.
     *
     * @param list<array<string, mixed>> $trees drzewka po nałożeniu stanu
     * @return list<array<string, mixed>>
     */
    private function generate(DateTimeImmutable $date, array $trees, bool $isToday): array
    {
        $tasks = [];
        $dayIndex = (int) floor($date->getTimestamp() / 86400);
        $weekday = (int) $date->format('N');
        $dayOfMonth = (int) $date->format('j');

        foreach ($trees as $tree) {
            $thirsty = in_array($tree['status'], ['attention', 'critical'], true);
            $interval = $thirsty ? 1 : 2 + ((int) $tree['id'] % 2);

            if ((($dayIndex + (int) $tree['id']) % $interval) === 0 || ($isToday && $thirsty)) {
                $tasks[] = [
                    'key' => 'water-' . $tree['id'],
                    'type' => self::TYPE_WATER,
                    'urgent' => $isToday && $thirsty,
                    'time' => $isToday && $thirsty ? $this->t('time.before_noon') : ((int) $tree['id'] % 2 === 0 ? $this->t('time.afternoon') : $this->t('time.evening')),
                    'title' => $this->t('rules.water.title', ['name' => $tree['name'], 'common' => $tree['commonName']]),
                    'text' => match ($tree['status']) {
                        'critical' => $this->t('rules.water.critical'),
                        'attention' => $this->t('rules.water.attention'),
                        default => $this->t('rules.water.default'),
                    },
                    'treeId' => $tree['id'],
                    'meta' => $tree['species'] . ' #' . sprintf('%02d', $tree['id']) . ' • ' . $tree['ageLabel'],
                    'note' => $this->t('rules.water.note', ['value' => $tree['moisture']]),
                    'sort' => $thirsty ? 5 : 20 + (int) $tree['id'],
                ];
            }

            if ($tree['actionType'] === 'adjust' && $weekday === 5) {
                $tasks[] = [
                    'key' => 'wire-' . $tree['id'],
                    'type' => self::TYPE_SHAPE,
                    'urgent' => false,
                    'time' => $this->t('time.afternoon'),
                    'title' => $this->t('rules.wire.title', ['name' => $tree['name']]),
                    'text' => $this->t('rules.wire.text'),
                    'treeId' => $tree['id'],
                    'meta' => $tree['species'] . ' • ' . $this->t('rules.wire.meta'),
                    'note' => '',
                    'sort' => 15,
                ];
            }

            if ($tree['id'] === 1 && ($dayOfMonth === 15 || $dayOfMonth === 16)) {
                $tasks[] = [
                    'key' => 'candles-' . $tree['id'],
                    'type' => self::TYPE_SHAPE,
                    'urgent' => false,
                    'time' => $this->t('time.morning'),
                    'title' => $this->t('rules.candles.title', ['name' => $tree['name']]),
                    'text' => $this->t('rules.candles.text'),
                    'treeId' => $tree['id'],
                    'meta' => $tree['species'] . ' • Mekiri',
                    'note' => $this->t('rules.candles.note'),
                    'sort' => 12,
                ];
            }

            if ($tree['category'] === 'deciduous' && $dayOfMonth === 12) {
                $tasks[] = [
                    'key' => 'defoliation-' . $tree['id'],
                    'type' => self::TYPE_SHAPE,
                    'urgent' => false,
                    'time' => $this->t('time.early_morning'),
                    'title' => $this->t('rules.defoliation.title', ['name' => $tree['name']]),
                    'text' => $this->t('rules.defoliation.text'),
                    'treeId' => $tree['id'],
                    'meta' => $tree['species'] . ' • ' . $this->t('rules.defoliation.meta'),
                    'note' => $this->t('rules.defoliation.note'),
                    'sort' => 13,
                ];
            }

            if ($tree['category'] === 'conifer' && in_array($weekday, [1, 3, 6], true)) {
                $tasks[] = [
                    'key' => 'mist-' . $tree['id'],
                    'type' => self::TYPE_CARE,
                    'urgent' => false,
                    'time' => $this->t('time.morning'),
                    'title' => $this->t('rules.mist.title', ['name' => $tree['name']]),
                    'text' => $this->t('rules.mist.text'),
                    'treeId' => $tree['id'],
                    'meta' => $tree['species'] . ' • ' . $this->t('rules.mist.meta'),
                    'note' => $this->t('rules.mist.note'),
                    'sort' => 30 + (int) $tree['id'],
                ];
            }
        }

        if ($dayIndex % 14 === 3) {
            $tasks[] = [
                'key' => 'feed',
                'type' => self::TYPE_CARE,
                'urgent' => false,
                'time' => $this->t('time.forenoon'),
                'title' => $this->t('rules.feed.title'),
                'text' => $this->t('rules.feed.text'),
                'treeId' => null,
                'meta' => $this->t('rules.feed.meta'),
                'note' => '',
                'sort' => 18,
            ];
        }

        return $tasks;
    }
}
