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

    /** Godzina własnego zabiegu: 00:00–23:59. */
    public const TIME_PATTERN = '/^(?:[01]\d|2[0-3]):[0-5]\d$/D';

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

    public function __construct(private readonly CollectionService $collection, private readonly Translator $translator = new Translator())
    {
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
        $byId = array_column($trees, null, 'id');

        foreach ($state['customTasks'] as $custom) {
            if (($custom['date'] ?? '') !== $date->format('Y-m-d')) {
                continue;
            }
            $treeId = isset($custom['treeId']) ? (int) $custom['treeId'] : null;
            $tasks[] = [
                'key' => 'custom-' . $custom['id'],
                'type' => in_array($custom['type'] ?? '', array_keys(self::TYPE_TONES), true) ? $custom['type'] : self::TYPE_CARE,
                'urgent' => false,
                // Zadania zapisane bez godziny mają w stanie tekst „Cały dzień” (starsze wpisy i Klinika).
                'time' => preg_match(self::TIME_PATTERN, (string) ($custom['time'] ?? '')) === 1 ? (string) $custom['time'] : $this->t('time.all_day'),
                'title' => (string) $custom['title'],
                'text' => (string) ($custom['note'] ?? ''),
                'treeId' => $treeId,
                'meta' => isset($byId[$treeId]) ? $this->t('rules.custom_meta_tree', ['name' => $byId[$treeId]['name']]) : $this->t('rules.custom_meta'),
                'note' => '',
                'custom' => true,
                'sort' => 40,
            ];
        }

        // Własne zabiegi mają wspólny `sort`, więc układa je godzina; „Cały dzień” (litery po cyfrach) idzie za godzinami.
        usort($tasks, static fn (array $a, array $b): int => [$b['urgent'], $a['sort'], $a['time'], $a['title']] <=> [$a['urgent'], $b['sort'], $b['time'], $b['title']]);

        $done = $state['tasksDone'];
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
     * Za nimi (`isLater`) idą same własne zabiegi z późniejszych dni: przesadzanie zaplanowane na wiosnę też widać na karcie.
     *
     * @param array<string, mixed> $state
     * @param list<array<string, mixed>>|null $trees wczytana już kolekcja
     * @return list<array{date: string, label: string, isToday: bool, isLater: bool, tasks: list<array<string, mixed>>}>
     */
    public function forTree(int $userId, int $treeId, array $state, int $days = 7, ?array $trees = null): array
    {
        $today = PolishDate::today();
        $trees ??= $this->collection->all($userId);
        $groups = [];

        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $dates[] = $today->add(new DateInterval('P' . $i . 'D'));
        }
        $weekEnd = $dates[$days - 1]->format('Y-m-d');
        $later = [];
        foreach ($state['customTasks'] as $custom) {
            $date = PolishDate::parse((string) ($custom['date'] ?? ''));
            if ($date !== null && $date->format('Y-m-d') > $weekEnd && (int) ($custom['treeId'] ?? 0) === $treeId) {
                $later[$date->format('Y-m-d')] = $date;
            }
        }
        ksort($later);

        foreach ([...$dates, ...array_values($later)] as $i => $date) {
            $isLater = $i >= $days;
            $tasks = array_values(array_filter(
                $this->tasksFor($userId, $date, $state, $trees),
                static fn (array $task): bool => ($task['treeId'] ?? null) === $treeId && (!$isLater || !empty($task['custom'])),
            ));
            if ($tasks === []) {
                continue;
            }

            $groups[] = [
                'date' => $date->format('Y-m-d'),
                'label' => match (true) {
                    $i === 0 => $this->t('day.today'),
                    $i === 1 => $this->t('day.tomorrow'),
                    $isLater => PolishDate::dayMonthYear($date),
                    default => PolishDate::full($date),
                },
                'isToday' => $i === 0,
                'isLater' => $isLater,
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

            $days[] = [
                'date' => $date->format('Y-m-d'),
                'label' => PolishDate::dayShort($date),
                'name' => PolishDate::dayName($date),
                'day' => (int) $date->format('j'),
                'types' => array_values(array_intersect(array_keys(self::TYPE_TONES), array_column($tasks, 'type'))),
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
     * Wybrane zabiegi są ułożone od najbliższego. Odhaczone z góry są pomijane, więc cykliczny pokazuje następny termin.
     *
     * @param array<string, mixed> $state
     * @param list<array<string, mixed>>|null $trees wczytana już kolekcja
     * @return list<array<string, mixed>>
     */
    public function upcoming(int $userId, array $state, int $limit = 3, ?array $trees = null): array
    {
        $today = PolishDate::today();
        $trees ??= $this->collection->all($userId);
        $main = [];
        $routine = [];
        $seen = [];

        for ($i = 1; $i <= 14; $i++) {
            $date = $today->add(new DateInterval('P' . $i . 'D'));
            foreach ($this->tasksFor($userId, $date, $state, $trees) as $task) {
                if ($task['type'] === self::TYPE_WATER || $task['done'] || isset($seen[$task['key']])) {
                    continue;
                }
                $seen[$task['key']] = true;

                $event = [
                    'type' => $task['type'],
                    'image' => $task['image'],
                    'title' => $task['title'],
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
                    return $this->describeWindow($index, true, $date, $end);
                }

                if ($start > $date && ($best === null || $start < $best['start'])) {
                    $best = ['start' => $start, 'index' => $index];
                }
            }
        }

        return $this->describeWindow($best['index'], false, $date, $best['start']);
    }

    /**
     * @param DateTimeImmutable $limit koniec otwartego okna albo początek najbliższego
     * @return array<string, mixed>
     */
    private function describeWindow(int $index, bool $open, DateTimeImmutable $date, DateTimeImmutable $limit): array
    {
        return [
            'key' => self::WINDOWS[$index][0],
            'state' => $open ? 'open' : 'soon',
            'days' => (int) $date->diff($limit)->days,
            'title' => $this->t('windows.' . $index . '.title'),
            'species' => $this->t('windows.' . $index . '.species'),
            'text' => $this->t($open ? 'window.ends' : 'window.opens', ['date' => PolishDate::dayMonth($limit), 'text' => $this->t('windows.' . $index . '.text')]),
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
                $tasks[] = $this->treeTask($tree, 'wire', self::TYPE_SHAPE, 'time.afternoon', $this->t('rules.wire.meta'), '', 15);
            }

            if ($tree['id'] === 1 && ($dayOfMonth === 15 || $dayOfMonth === 16)) {
                $tasks[] = $this->treeTask($tree, 'candles', self::TYPE_SHAPE, 'time.morning', 'Mekiri', $this->t('rules.candles.note'), 12);
            }

            if ($tree['category'] === 'deciduous' && $dayOfMonth === 12) {
                $tasks[] = $this->treeTask($tree, 'defoliation', self::TYPE_SHAPE, 'time.early_morning', $this->t('rules.defoliation.meta'), $this->t('rules.defoliation.note'), 13);
            }

            if ($tree['category'] === 'conifer' && in_array($weekday, [1, 3, 6], true)) {
                $tasks[] = $this->treeTask($tree, 'mist', self::TYPE_CARE, 'time.morning', $this->t('rules.mist.meta'), $this->t('rules.mist.note'), 30 + (int) $tree['id']);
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

    /**
     * Niepilny zabieg jednego okazu; tytuł i opis z katalogu `schedule.rules.<reguła>`.
     *
     * @param array<string, mixed> $tree
     * @return array<string, mixed>
     */
    private function treeTask(array $tree, string $rule, string $type, string $timeKey, string $meta, string $note, int $sort): array
    {
        return [
            'key' => $rule . '-' . $tree['id'],
            'type' => $type,
            'urgent' => false,
            'time' => $this->t($timeKey),
            'title' => $this->t('rules.' . $rule . '.title', ['name' => $tree['name']]),
            'text' => $this->t('rules.' . $rule . '.text'),
            'treeId' => $tree['id'],
            'meta' => $tree['species'] . ' • ' . $meta,
            'note' => $note,
            'sort' => $sort,
        ];
    }
}
