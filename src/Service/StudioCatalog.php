<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

/**
 * Katalog wiedzy Studio Formowania: klasyczne style drzewek i kalendarze zabiegów dla gatunków.
 * Dane są kuratorowane (statyczne); wybór stylu/gatunku i bieżący miesiąc decydują o widoku.
 */
final class StudioCatalog
{
    public const DEFAULT_STYLE = 'moyogi';
    public const DEFAULT_SPECIES = 'pine';
    /** Czynności planu formowania: cięcie, uszczykiwanie i przerzedzanie, drutowanie, martwe drewno, zmiana kąta przy przesadzaniu. */
    public const OPERATIONS = ['prune', 'refine', 'wire', 'jin', 'repot'];
    /** Wiersz kalendarza gatunku (`SPECIES.rows`) dla każdej czynności. */
    private const OPERATION_ROWS = ['prune' => 0, 'refine' => 1, 'wire' => 3, 'jin' => 0, 'repot' => 2];
    private const PINE_REPOT_MONTHS = [3, 4];

    private readonly Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    /** Gałęzie do usunięcia (imi-eda), wspólne dla wszystkich stylów; opisy w katalogu `studio.catalog.errors` (ten sam indeks). */
    private const ERRORS = [
        ['term' => 'Kuruma-eda', 'kanji' => '車枝'],
        ['term' => 'Kannuki-eda', 'kanji' => '閂枝'],
        ['term' => 'Kaeru-mata', 'kanji' => '蛙股'],
    ];

    /**
     * Style klasyczne. Kolory diagramu są rolami (`leaf`, `leaf-light`, `apex`, `apex-light`, `back`),
     * a CSS zamienia je na tokeny motywu.
     *
     * @var array<string, array<string, mixed>>
     */
    private const STYLES = [
        'chokkan' => [
            'kanji' => '直幹', 'name' => 'Chokkan',
            'diagram' => [
                'pot' => ['kind' => 'shallow', 'x' => 260, 'y' => 394, 'w' => 210, 'h' => 36],
                'trunk' => ['pts' => [[260, 396], [257, 330], [263, 220], [260, 98]], 'w0' => 36, 'w1' => 6, 'flare' => 16],
                'branches' => [
                    ['pts' => [[259, 334], [222, 326], [176, 336], [132, 346]], 'w0' => 9, 'w1' => 2.5],
                    ['pts' => [[261, 284], [304, 274], [346, 284], [388, 292]], 'w0' => 8, 'w1' => 2.3],
                    ['pts' => [[259, 226], [232, 216], [206, 220], [182, 228]], 'w0' => 7, 'w1' => 2],
                    ['pts' => [[260, 176], [288, 168], [312, 172], [336, 178]], 'w0' => 6, 'w1' => 2],
                    ['pts' => [[259, 132], [246, 126], [234, 128], [222, 134]], 'w0' => 5, 'w1' => 1.8],
                ],
                'pads' => [
                    ['cx' => 118, 'cy' => 350, 'rx' => 68, 'ry' => 25, 'rot' => -2, 'branch' => 0],
                    ['cx' => 404, 'cy' => 296, 'rx' => 64, 'ry' => 23, 'rot' => 3, 'branch' => 1],
                    ['cx' => 172, 'cy' => 232, 'rx' => 50, 'ry' => 18, 'rot' => -3, 'branch' => 2],
                    ['cx' => 350, 'cy' => 182, 'rx' => 44, 'ry' => 16, 'rot' => 4, 'branch' => 3],
                    ['cx' => 206, 'cy' => 136, 'rx' => 36, 'ry' => 14, 'rot' => -4, 'branch' => 4],
                    ['cx' => 260, 'cy' => 86, 'rx' => 46, 'ry' => 26, 'rot' => 0, 'tone' => 'apex'],
                ],
                'triangle' => [[260, 64], [112, 356], [412, 300]],
                'axis' => [260, 60, 396],
                'marks' => [[260, 86], [292, 402], [190, 338]],
                'angle' => '90°',
            ],
        ],
        'moyogi' => [
            'kanji' => '模様木', 'name' => 'Moyogi',
            'diagram' => [
                'pot' => ['kind' => 'shallow', 'x' => 260, 'y' => 394, 'w' => 210, 'h' => 36],
                'trunk' => ['pts' => [[256, 398], [255, 366], [206, 356], [212, 320], [218, 288], [262, 276], [278, 240], [292, 208], [286, 190], [264, 170], [250, 154], [252, 122], [258, 100]], 'w0' => 38, 'w1' => 6, 'flare' => 18],
                'branches' => [
                    ['pts' => [[212, 326], [180, 326], [150, 342], [118, 354]], 'w0' => 9, 'w1' => 2.5],
                    ['pts' => [[286, 238], [326, 226], [364, 238], [398, 250]], 'w0' => 8, 'w1' => 2.3],
                    ['pts' => [[268, 190], [294, 176], [316, 172], [336, 170]], 'w0' => 5, 'w1' => 1.8, 'back' => true],
                    ['pts' => [[252, 146], [228, 136], [206, 138], [186, 146]], 'w0' => 5, 'w1' => 1.8],
                ],
                'pads' => [
                    ['cx' => 104, 'cy' => 358, 'rx' => 62, 'ry' => 23, 'rot' => -3, 'branch' => 0],
                    ['cx' => 412, 'cy' => 254, 'rx' => 60, 'ry' => 22, 'rot' => 3, 'branch' => 1],
                    ['cx' => 346, 'cy' => 170, 'rx' => 42, 'ry' => 15, 'rot' => 2, 'tone' => 'back', 'branch' => 2],
                    ['cx' => 172, 'cy' => 150, 'rx' => 38, 'ry' => 15, 'rot' => -3, 'branch' => 3],
                    ['cx' => 258, 'cy' => 88, 'rx' => 44, 'ry' => 25, 'rot' => 0, 'tone' => 'apex'],
                ],
                'triangle' => [[258, 64], [108, 372], [410, 262]],
                'axis' => [258, 60, 396],
                'marks' => [[258, 88], [290, 402], [150, 344]],
                'angle' => '82°',
            ],
        ],
        'shakan' => [
            'kanji' => '斜幹', 'name' => 'Shakan',
            'diagram' => [
                'pot' => ['kind' => 'shallow', 'x' => 235, 'y' => 394, 'w' => 210, 'h' => 36],
                'trunk' => ['pts' => [[210, 396], [214, 362], [248, 318], [284, 274], [312, 240], [330, 202], [346, 148], [350, 128], [351, 110], [350, 100]], 'w0' => 38, 'w1' => 6, 'flare' => 18],
                'branches' => [
                    ['pts' => [[234, 342], [198, 334], [158, 344], [120, 356]], 'w0' => 9, 'w1' => 2.5],
                    ['pts' => [[302, 258], [344, 248], [384, 254], [418, 264]], 'w0' => 8, 'w1' => 2.3],
                    ['pts' => [[332, 188], [304, 178], [276, 180], [252, 188]], 'w0' => 6, 'w1' => 2],
                ],
                'pads' => [
                    ['cx' => 106, 'cy' => 360, 'rx' => 62, 'ry' => 23, 'rot' => -3, 'branch' => 0],
                    ['cx' => 430, 'cy' => 268, 'rx' => 56, 'ry' => 20, 'rot' => 4, 'branch' => 1],
                    ['cx' => 238, 'cy' => 192, 'rx' => 40, 'ry' => 15, 'rot' => -3, 'branch' => 2],
                    ['cx' => 350, 'cy' => 90, 'rx' => 44, 'ry' => 25, 'rot' => 0, 'tone' => 'apex'],
                ],
                'triangle' => [[350, 64], [104, 360], [430, 260]],
                'axis' => [210, 60, 396],
                'marks' => [[350, 90], [176, 404], [168, 344]],
                'angle' => '68°',
            ],
        ],
        'kengai' => [
            'kanji' => '懸崖', 'name' => 'Kengai',
            'diagram' => [
                'pot' => ['kind' => 'cascade', 'x' => 214, 'y' => 142, 'w' => 118, 'h' => 124],
                'stand' => ['x' => 214, 'w' => 154, 'top' => 266, 'floor' => 436],
                'trunk' => ['pts' => [[214, 146], [208, 112], [226, 86], [262, 80], [312, 72], [346, 104], [338, 150], [332, 192], [306, 214], [314, 254], [320, 284], [346, 312], [338, 350], [332, 376], [332, 396], [336, 412]], 'w0' => 32, 'w1' => 6, 'flare' => 14],
                'branches' => [
                    ['pts' => [[238, 84], [212, 66], [178, 68], [142, 82]], 'w0' => 8, 'w1' => 2.3],
                    ['pts' => [[336, 196], [368, 198], [398, 208], [426, 222]], 'w0' => 7, 'w1' => 2],
                    ['pts' => [[320, 292], [296, 302], [274, 312], [252, 322]], 'w0' => 6, 'w1' => 2],
                ],
                'pads' => [
                    ['cx' => 130, 'cy' => 86, 'rx' => 58, 'ry' => 20, 'rot' => -4, 'branch' => 0],
                    ['cx' => 440, 'cy' => 226, 'rx' => 46, 'ry' => 18, 'rot' => 6, 'branch' => 1],
                    ['cx' => 240, 'cy' => 328, 'rx' => 38, 'ry' => 15, 'rot' => -6, 'branch' => 2],
                    ['cx' => 336, 'cy' => 420, 'rx' => 40, 'ry' => 24, 'rot' => 0, 'tone' => 'apex'],
                ],
                'triangle' => [[130, 70], [446, 222], [336, 444]],
                'axis' => [214, 60, 436],
                'marks' => [[336, 420], [232, 146], [186, 68]],
                'angle' => '135°',
            ],
        ],
        'fukinagashi' => [
            'kanji' => '吹流し', 'name' => 'Fukinagashi',
            'diagram' => [
                'pot' => ['kind' => 'shallow', 'x' => 205, 'y' => 394, 'w' => 210, 'h' => 36],
                'trunk' => ['pts' => [[172, 396], [170, 352], [190, 308], [226, 276], [262, 248], [308, 230], [358, 216], [370, 212], [378, 208], [388, 204]], 'w0' => 38, 'w1' => 6, 'flare' => 18],
                'branches' => [
                    ['pts' => [[198, 332], [256, 324], [316, 330], [376, 344]], 'w0' => 9, 'w1' => 2.5],
                    ['pts' => [[254, 262], [312, 250], [372, 256], [432, 270]], 'w0' => 8, 'w1' => 2.3],
                ],
                'pads' => [
                    ['cx' => 396, 'cy' => 350, 'rx' => 70, 'ry' => 20, 'rot' => 7, 'branch' => 0],
                    ['cx' => 448, 'cy' => 274, 'rx' => 56, 'ry' => 18, 'rot' => 8, 'branch' => 1],
                    ['cx' => 400, 'cy' => 194, 'rx' => 54, 'ry' => 23, 'rot' => -10, 'tone' => 'apex'],
                ],
                'triangle' => [[400, 166], [176, 344], [458, 268]],
                'axis' => [172, 150, 396],
                'marks' => [[400, 194], [146, 404], [300, 330]],
                'angle' => '55°',
            ],
        ],
    ];

    /**
     * Kalendarze gatunków. Komórki wykresu: `best` (najlepszy termin) albo `possible` (możliwy, ostrożnie).
     *
     * @var array<string, array<string, mixed>>
     */
    private const SPECIES = [
        'pine' => [
            'latin' => 'Pinus densiflora', 'jaName' => 'Akamatsu', 'jaKanji' => '赤松',
            'rows' => [
                ['cells' => [0 => 'best', 1 => 'best', 9 => 'best', 10 => 'possible', 11 => 'best']],
                ['cells' => [4 => 'possible', 5 => 'best', 6 => 'best', 9 => 'possible']],
                ['cells' => [9 => 'best', 10 => 'best']],
                ['cells' => [0 => 'best', 1 => 'best', 2 => 'possible', 9 => 'best', 10 => 'best', 11 => 'best']],
            ],
            'seasons' => [
                'winter' => ['urgent' => false],
                'spring' => ['urgent' => false],
                'summer' => ['urgent' => false],
                'autumn' => ['urgent' => false],
            ],
        ],
        'maple' => [
            'latin' => 'Acer palmatum', 'jaName' => 'Iroha-momiji', 'jaKanji' => 'いろは紅葉',
            'rows' => [
                ['cells' => [0 => 'best', 1 => 'best', 10 => 'possible', 11 => 'best']],
                ['cells' => [4 => 'possible', 5 => 'best']],
                ['cells' => [2 => 'best', 3 => 'best']],
                ['cells' => [4 => 'best', 5 => 'best', 6 => 'best', 7 => 'best', 8 => 'best']],
            ],
            'seasons' => [
                'winter' => ['urgent' => false],
                'spring' => ['urgent' => true],
                'summer' => ['urgent' => false],
                'autumn' => ['urgent' => false],
            ],
        ],
        'juniper' => [
            'latin' => 'Juniperus chinensis', 'jaName' => 'Shimpaku', 'jaKanji' => '真柏',
            'rows' => [
                ['cells' => [3 => 'best', 4 => 'best', 5 => 'best', 6 => 'best', 7 => 'best']],
                ['cells' => [4 => 'possible', 5 => 'best', 6 => 'best', 7 => 'best', 8 => 'best']],
                ['cells' => [2 => 'best', 3 => 'best']],
                ['cells' => [0 => 'best', 1 => 'best', 2 => 'possible', 8 => 'best', 9 => 'best', 10 => 'best', 11 => 'best']],
            ],
            'seasons' => [
                'winter' => ['urgent' => false],
                'spring' => ['urgent' => false],
                'summer' => ['urgent' => false],
                'autumn' => ['urgent' => false],
            ],
        ],
        'azalea' => [
            'latin' => 'Rhododendron indicum', 'jaName' => 'Satsuki', 'jaKanji' => '皐月',
            'rows' => [
                ['cells' => [5 => 'best', 6 => 'best']],
                ['cells' => [4 => 'possible', 5 => 'best']],
                ['cells' => [5 => 'best', 6 => 'best']],
                ['cells' => [0 => 'best', 1 => 'possible', 9 => 'best', 10 => 'best', 11 => 'best']],
            ],
            'seasons' => [
                'winter' => ['urgent' => false],
                'spring' => ['urgent' => false],
                'summer' => ['urgent' => true],
                'autumn' => ['urgent' => false],
            ],
        ],
    ];

    /**
     * Kalendarz dla okazu z kolekcji: gatunek wprost albo najbliższy zachowaniem (świerk jak sosna, cis jak jałowiec, wiąz jak klon).
     *
     * @param array<string, mixed> $tree
     */
    public function speciesFor(array $tree): string
    {
        $name = mb_strtolower($tree['species'] . ' ' . ($tree['commonName'] ?? ''));

        return match (true) {
            preg_match('/pinus|picea|cedrus|abies|sosna|świerk|pine|spruce/u', $name) === 1 => 'pine',
            preg_match('/rhododendron|azal|różanecznik/u', $name) === 1 => 'azalea',
            ($tree['category'] ?? '') === 'conifer' => 'juniper',
            default => 'maple',
        };
    }

    /**
     * Rodzaj ulistnienia w modelu 3D: igły, łuski, liście albo liście klapowane.
     *
     * @param array<string, mixed> $tree
     */
    public function leafFor(array $tree): string
    {
        $name = mb_strtolower($tree['species'] . ' ' . ($tree['commonName'] ?? ''));

        return match (true) {
            preg_match('/pinus|picea|cedrus|abies|larix|sosna|świerk|modrzew|pine|spruce|larch/u', $name) === 1 => 'pine',
            preg_match('/acer|klon|maple/u', $name) === 1 => 'maple',
            ($tree['category'] ?? '') === 'conifer' => 'scale',
            default => 'broad',
        };
    }

    /**
     * Miesiące (1–12) dobre na każdą czynność planu, z wierszy kalendarza gatunku.
     *
     * @return array<string, list<int>>
     */
    public function months(string $speciesId): array
    {
        $speciesId = $this->normalizeSpecies($speciesId);
        $months = [];
        foreach (self::OPERATION_ROWS as $operation => $row) {
            // Trzeci wiersz sosny to przerzedzanie igieł, a nie przesadzanie.
            $row = $speciesId === 'pine' && $operation === 'refine' ? 2 : $row;
            $cells = self::SPECIES[$speciesId]['rows'][$row]['cells'];
            $months[$operation] = $speciesId === 'pine' && $operation === 'repot'
                ? self::PINE_REPOT_MONTHS
                : array_map(static fn (int $month): int => $month + 1, array_keys($cells, 'best', true));
        }

        return $months;
    }

    /** Najbliższy dobry termin czynności: dziś, gdy trwa dobry miesiąc, w innym razie pierwszy dzień następnego. */
    public function nextDate(string $speciesId, string $operation, DateTimeImmutable $today): DateTimeImmutable
    {
        $months = $this->months($speciesId)[$operation] ?? [];
        for ($ahead = 0; $ahead < 12; $ahead++) {
            $date = $ahead === 0 ? $today : $today->modify('first day of +' . $ahead . ' month');
            if (in_array((int) $date->format('n'), $months, true)) {
                return $date;
            }
        }

        return $today;
    }

    /** @return list<array<string, mixed>> */
    public function styles(string $activeId): array
    {
        $list = [];
        foreach (self::STYLES as $id => $style) {
            $list[] = ['id' => $id, 'active' => $id === $activeId] + $style + $this->translator->group('studio.catalog.styles.' . $id);
        }

        return $list;
    }

    /** @return array<string, mixed> */
    public function style(string $id): array
    {
        $id = isset(self::STYLES[$id]) ? $id : self::DEFAULT_STYLE;
        $text = $this->translator->group('studio.catalog.styles.' . $id);
        $labels = $this->translator->group('studio.catalog.metric_labels');
        $notes = $this->translator->group('studio.catalog.errors');

        $metrics = [];
        foreach ($text['metrics'] as $index => $value) {
            $metrics[] = ['label' => $labels[$index], 'value' => $value];
        }

        $errors = [];
        foreach (self::ERRORS as $index => $error) {
            $errors[] = $error + ['text' => $notes[$index]];
        }

        return ['id' => $id, 'errors' => $errors, 'metrics' => $metrics] + $text + self::STYLES[$id];
    }

    public function normalizeStyle(mixed $id): string
    {
        return is_string($id) && isset(self::STYLES[$id]) ? $id : self::DEFAULT_STYLE;
    }

    public function normalizeSpecies(mixed $id): string
    {
        return is_string($id) && isset(self::SPECIES[$id]) ? $id : self::DEFAULT_SPECIES;
    }

    /** @return list<array{id: string, tab: string, active: bool}> */
    public function speciesTabs(string $activeId): array
    {
        $tabs = [];
        foreach (array_keys(self::SPECIES) as $id) {
            $tabs[] = ['id' => $id, 'tab' => $this->translator->t('studio.catalog.species.' . $id . '.title'), 'active' => $id === $activeId];
        }

        return $tabs;
    }

    /**
     * Kalendarz gatunku dla bieżącego miesiąca: wiersze wykresu, stan sezonu i wskazówka.
     *
     * @return array<string, mixed>
     */
    public function calendar(string $speciesId, DateTimeImmutable $today): array
    {
        $speciesId = $this->normalizeSpecies($speciesId);
        $species = self::SPECIES[$speciesId];
        $text = $this->translator->group('studio.catalog.species.' . $speciesId);
        $month = (int) $today->format('n') - 1;
        $season = match (true) {
            in_array($month, [11, 0, 1], true) => 'winter',
            in_array($month, [2, 3, 4], true) => 'spring',
            in_array($month, [5, 6, 7], true) => 'summer',
            default => 'autumn',
        };

        $rows = [];
        foreach ($species['rows'] as $index => $row) {
            $rows[] = $text['rows'][$index] + $row;
        }

        return [
            'id' => $speciesId,
            'title' => $text['title'],
            'latin' => $species['latin'],
            'jaName' => $species['jaName'],
            'jaKanji' => $species['jaKanji'],
            'subtitle' => $text['subtitle'],
            'rows' => $rows,
            'currentMonth' => $month,
            'season' => $text['seasons'][$season] + $species['seasons'][$season],
        ];
    }
}
