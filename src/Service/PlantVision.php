<?php

declare(strict_types=1);

namespace App\Service;

use App\Support\PolishDate;

/**
 * Ocena kondycji drzewka ze zdjęcia. Model wizyjny w Ollama (usługa `ollama`) odpowiada tylko „tak/nie” na konkretne
 * pytania o to, co widać (barwa, struktura liści, podłoże, nalot…). Przyczynę (przesuszenie, przelanie, szkodniki…)
 * wyciąga z tych odpowiedzi reguła w `diagnose()`, więc wynik da się wyjaśnić, a teksty pochodzą z katalogu `clinic.vision` w języku interfejsu.
 *
 * @phpstan-type Analysis array{
 *     plantVisible: bool,
 *     condition: string,
 *     vitality: int,
 *     cause: string,
 *     confidence: string,
 *     summary: string,
 *     observations: list<string>,
 *     actions: list<string>,
 *     verify: string,
 *     noteHints: list<string>
 * }
 */
final class PlantVision
{
    /** Klucze przyczyn (z polskimi nazwami); teksty w języku interfejsu daje causeLabel(). */
    public const CAUSES = [
        'healthy' => 'Brak widocznych problemów',
        'underwatering' => 'Podejrzenie przesuszenia',
        'overwatering' => 'Podejrzenie przelania',
        'pests_or_disease' => 'Podejrzenie szkodników lub choroby',
        'light_or_heat' => 'Podejrzenie poparzenia słońcem lub upału',
        'nutrients' => 'Podejrzenie niedoboru składników',
        'unclear' => 'Przyczyna niejasna',
    ];

    public const CONDITIONS = ['good', 'watch', 'warning', 'critical'];
    /** Klucze pewności (z polskimi nazwami); teksty w języku interfejsu daje confidenceLabel(). */
    public const CONFIDENCE = ['low' => 'niska', 'medium' => 'średnia', 'high' => 'wysoka'];
    public const MAX_NOTE = 500;

    private const FOCUS = [
        'leaves' => 'the foliage or needles',
        'bark' => 'the trunk and bark',
        'roots' => 'the soil surface and the roots',
        'wiring' => 'the wire on the branches and the bark under it',
    ];

    /**
     * Pytania do modelu w stałej kolejności (numer pytania = pozycja + 1). `blurry` i `plant` nie liczą się do przyczyn.
     */
    private const QUESTIONS = [
        'plant' => 'Is the main subject a plant, tree or bonsai (a close-up of its leaves counts)?',
        'yellow' => 'Do many leaves or needles look yellow?',
        'pale' => 'Are the leaves pale or washed out compared with a healthy green?',
        'brown' => 'Do many leaves or needles look brown or burnt?',
        'crisp' => 'Do leaves look dry, brittle, papery or shrivelled?',
        'limp' => 'Do leaves look limp, drooping or soft?',
        'mushy' => 'Are there black or dark brown soft, mushy parts?',
        'tips' => 'Does yellowing or browning start at the tips or edges of needles and leaves?',
        'inner' => 'Does it start on the older inner or lower leaves?',
        'drop' => 'Has the plant lost many leaves, or are branches bare?',
        'soilDry' => 'Is soil visible and light coloured, dry or cracked?',
        'soilWet' => 'Is soil visible and dark, soaked, or covered with moss or mould?',
        'trunkRot' => 'Is the base of the trunk dark, soft or rotting?',
        'coating' => 'Is there a white, grey or rusty powdery coating, or ringed spots, on the leaves?',
        'insects' => 'Are there insects, webbing or sticky scale bumps?',
        'oneSide' => 'Is the damage only on the side facing the light or sun?',
        'blurry' => 'Is the photo too blurry, dark or distant to judge the leaves?',
    ];

    /**
     * Odpowiedź „tak” na pytanie: punkty dla przyczyn (p) i waga uszkodzenia (s); opis jest w katalogu `clinic.vision.signals.<klucz>`.
     *
     * @var array<string, array{p: array<string, int>, s: int}>
     */
    private const SIGNALS = [
        'yellow' => ['p' => ['overwatering' => 1, 'nutrients' => 1], 's' => 2],
        'pale' => ['p' => ['nutrients' => 2], 's' => 1],
        'brown' => ['p' => ['underwatering' => 1], 's' => 3],
        'crisp' => ['p' => ['underwatering' => 3], 's' => 2],
        'limp' => ['p' => ['overwatering' => 2, 'underwatering' => 1], 's' => 2],
        'mushy' => ['p' => ['overwatering' => 3], 's' => 3],
        'tips' => ['p' => ['underwatering' => 1], 's' => 1],
        'inner' => ['p' => ['overwatering' => 2], 's' => 1],
        'drop' => ['p' => [], 's' => 2],
        'soilDry' => ['p' => ['underwatering' => 3], 's' => 1],
        'soilWet' => ['p' => ['overwatering' => 3], 's' => 1],
        'trunkRot' => ['p' => ['overwatering' => 3], 's' => 2],
        'coating' => ['p' => ['pests_or_disease' => 4], 's' => 2],
        'insects' => ['p' => ['pests_or_disease' => 4], 's' => 2],
        'oneSide' => ['p' => ['light_or_heat' => 3], 's' => 2],
    ];

    /**
     * Wskazówki z opisu właściciela (po polsku albo po angielsku): wzorzec, punkty dla przyczyn, klucz tekstu
     * w `clinic.vision.note` i klucz zalecenia. Wzorce są celowo wąskie; zaprzeczenie tuż przed trafieniem
     * („nie przelewam”, "I didn't overwater") je wyłącza.
     */
    private const NOTE_SIGNALS = [
        ['/nie podlewa\w*|zapomnia\w+ (?:o )?podla\w+|dawno nie podla\w*|wyschn\w+|przeschn\w+|bardzo suche|suche podłoże|forgot (?:to )?water\w*|forgotten to water|underwater\w*|(?:haven\'t|hasn\'t|have not|has not|didn\'t|did not|not) (?:been )?water\w*|dried out|dry soil|bone dry|very dry/u', ['underwatering' => 2], 'underwatering', null],
        ['/przel[ae]\w+|zala\w+|zalewa\w*|stoi w wodzie|(?:codziennie|bardzo często|często) podlewa\w*|podlewa\w* (?:codziennie|bardzo często|często|co dzień)|mokre podłoże|stale mokre|overwater\w*|over-water\w*|waterlogged|(?:standing|sitting|sits|stands) in water|water\w* (?:it )?(?:every day|daily|too often|too much|a lot)|(?:every day|daily) water\w*|soggy|wet soil|always wet|constantly wet/u', ['overwatering' => 2], 'overwatering', null],
        ['/szkodnik\w*|mszyc\w*|przędzior\w*|pajęczyn\w*|tarczni\w*|mączni\w*|owad\w*|pleśń|pleśni\w*|grzyb\w*|pests?\b|aphids?|spider mites?|mites?\b|webbing|scale insects?|mildew|insects?|mould\w*|mold\w*|fung\w*/u', ['pests_or_disease' => 2], 'pests', null],
        ['/słońc\w*|poparz\w*|upał\w*|nasłonecznion\w*|\bsun\w*|scorch\w*|heatwave|heat wave|\bhot\b/u', ['light_or_heat' => 2], 'sun', null],
        ['/(?:nie )?nawo[zż]\w*|chloroz\w*|fertili[sz]\w*|\bfed\b|feeding|chlorosis/u', ['nutrients' => 1], 'feeding', null],
        ['/przesadz\w*|repot\w*/u', [], 'repotted', 'repottedAction'],
        ['/przestawi\w+|przenios\w+|nowe miejsce|zmian\w+ miejsca|\bmoved\b|new (?:spot|place|location)|change of (?:location|place)/u', [], 'moved', null],
        ['/mróz\w*|przymrozk\w*|zimn\w+ noc\w*|frost\w*|freez\w*|cold nights?/u', [], 'frost', null],
    ];

    /** Zaprzeczenie tuż przed trafieniem (najwyżej jedno słowo przerwy) wyłącza wskazówkę. */
    private const NEGATION = '/(?:\bnie|\bnot|\bnever|\bno|\b(?:don|didn|doesn|isn|wasn|haven|hasn|won)[\'’]t)\s+(?:[\w\'’]+\s+)?$/u';

    /**
     * @return array{points: array<string, int>, hints: list<string>, actions: list<string>}
     */
    private static function noteSignals(string $note, Translator $translator): array
    {
        $result = ['points' => [], 'hints' => [], 'actions' => []];
        $text = str_replace('’', "'", mb_strtolower(trim($note)));
        if ($text === '') {
            return $result;
        }

        foreach (self::NOTE_SIGNALS as [$pattern, $points, $hint, $action]) {
            if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE) < 1) {
                continue;
            }
            $affirmed = false;
            foreach ($matches[0] as [, $offset]) {
                $before = mb_strcut($text, max(0, $offset - 24), min($offset, 24));
                if (preg_match(self::NEGATION, $before) !== 1) {
                    $affirmed = true;
                    break;
                }
            }
            if (!$affirmed) {
                continue;
            }
            $result['hints'][] = $translator->t('clinic.vision.note.' . $hint);
            foreach ($points as $cause => $value) {
                $result['points'][$cause] = ($result['points'][$cause] ?? 0) + $value;
            }
            if ($action !== null) {
                $result['actions'][] = $translator->t('clinic.vision.note.' . $action);
            }
        }

        return $result;
    }

    public function __construct(
        private readonly OllamaClient $client,
        private readonly Translator $translator = new Translator(),
    ) {
    }

    public static function fromEnvironment(?Translator $translator = null): self
    {
        return new self(OllamaClient::fromEnvironment(), $translator ?? new Translator());
    }

    /** Nazwa przyczyny w języku interfejsu (pusta dla nieznanego klucza). */
    public static function causeLabel(string $cause, ?Translator $translator = null): string
    {
        return isset(self::CAUSES[$cause]) ? ($translator ?? new Translator())->t('clinic.vision.causes.' . $cause) : '';
    }

    /** Nazwa pewności wyniku w języku interfejsu; nieznany klucz daje „niska”. */
    public static function confidenceLabel(string $confidence, ?Translator $translator = null): string
    {
        return ($translator ?? new Translator())->t('clinic.vision.confidence.' . (isset(self::CONFIDENCE[$confidence]) ? $confidence : 'low'));
    }

    /**
     * Pokazuje zdjęcie modelowi, zbiera odpowiedzi „tak/nie” i zamienia je na ocenę.
     *
     * @return Analysis
     */
    public function analyze(string $imagePath, string $part, string $note = ''): array
    {
        $image = @file_get_contents($imagePath);
        if ($image === false || $image === '') {
            throw new VisionException($this->translator->t('clinic.vision.readError'));
        }

        $focus = self::FOCUS[$part] ?? self::FOCUS['leaves'];
        $text = $this->client->chat([[
            'role' => 'user',
            'content' => self::prompt($focus),
            'images' => [base64_encode($image)],
        ]], ['temperature' => 0, 'seed' => 7]);
        $answers = self::parseAnswers($text);
        if (!isset($answers['plant'])) {
            error_log('PlantVision: model returned unusable answers: ' . substr($text, 0, 300));
            throw new VisionException($this->translator->t('clinic.vision.unusable'));
        }

        return self::diagnose($answers, $note, $this->translator);
    }

    /**
     * Zamienia odpowiedzi „tak/nie” i opis właściciela na ocenę: przyczyna, powaga, pewność oraz opisy i zalecenia
     * w języku tłumacza (domyślnie polskim).
     * Opis nie zmienia tego, co widać na zdjęciu: dodaje punkty przyczynom, które wymienia (np. „nie podlewałem od tygodnia”),
     * więc rozstrzyga niejasny wynik, a zgodność z objawami na zdjęciu podnosi pewność.
     *
     * @param array<string, bool> $answers pytanie (klucz z QUESTIONS) => odpowiedź
     * @return Analysis
     */
    public static function diagnose(array $answers, string $note = '', ?Translator $translator = null): array
    {
        $t = $translator ?? new Translator();
        if (($answers['plant'] ?? false) !== true) {
            return [
                'plantVisible' => false,
                'condition' => 'watch',
                'vitality' => 0,
                'cause' => 'unclear',
                'confidence' => 'low',
                'summary' => $t->t('clinic.vision.summary.noPlant'),
                'observations' => [],
                'actions' => [$t->t('clinic.vision.extra.noPlant')],
                'verify' => '',
                'noteHints' => [],
            ];
        }

        $scores = array_fill_keys(['underwatering', 'overwatering', 'pests_or_disease', 'light_or_heat', 'nutrients'], 0);
        $severity = 0;
        $found = [];
        foreach (self::SIGNALS as $id => $signal) {
            if (($answers[$id] ?? false) !== true) {
                continue;
            }
            $found[] = $t->t('clinic.vision.signals.' . $id);
            $severity += $signal['s'];
            foreach ($signal['p'] as $cause => $points) {
                $scores[$cause] += $points;
            }
        }

        $photoScores = $scores;
        $noteSignals = self::noteSignals($note, $t);
        foreach ($noteSignals['points'] as $cause => $points) {
            $scores[$cause] += $points;
        }

        arsort($scores);
        $causes = array_keys($scores);
        $top = $scores[$causes[0]];
        $margin = $top - $scores[$causes[1]];

        if ($found === []) {
            $cause = 'healthy';
        } elseif ($top >= 2 && $margin >= 2) {
            $cause = $causes[0];
        } else {
            $cause = 'unclear';
        }

        $blurry = ($answers['blurry'] ?? false) === true;
        $confidence = match (true) {
            $blurry, $cause === 'unclear' => 'low',
            $cause === 'healthy' => 'medium',
            $top >= 6 && $margin >= 4 => 'high',
            $top >= 4 => 'medium',
            default => 'low',
        };
        if (!$blurry && $confidence !== 'high' && ($photoScores[$cause] ?? 0) > 0 && ($noteSignals['points'][$cause] ?? 0) > 0) {
            $confidence = $confidence === 'low' ? 'medium' : 'high';
        }

        $observations = $found === []
            ? array_values($t->group('clinic.vision.healthyObservations'))
            : array_slice($found, 0, 5);
        $actions = self::actions($cause, $answers, $t);
        array_splice($actions, 1, 0, $noteSignals['actions']);
        if ($blurry) {
            $observations[] = $t->t('clinic.vision.blurryObservation');
            $actions[] = $t->t('clinic.vision.extra.blurry');
        }

        return [
            'plantVisible' => true,
            'condition' => $cause === 'healthy' ? 'good' : ($severity <= 2 ? 'watch' : ($severity <= 5 ? 'warning' : 'critical')),
            'vitality' => $cause === 'healthy' ? 92 : max(5, 88 - $severity * 7),
            'cause' => $cause,
            'confidence' => $confidence,
            'summary' => self::summary($cause, $found, $scores, $t),
            'observations' => array_slice($observations, 0, 6),
            'actions' => array_slice($actions, 0, 5),
            'verify' => $cause === 'healthy' ? '' : $t->t('clinic.vision.verify.' . $cause),
            'noteHints' => $noteSignals['hints'],
        ];
    }

    /**
     * Czyści i ogranicza dane oceny przysłane z formularza; null, gdy brakuje wymaganych pól.
     *
     * @param array<mixed> $raw
     * @return Analysis|null
     */
    public static function normalize(array $raw): ?array
    {
        if (!isset($raw['plantVisible'], $raw['condition'], $raw['cause'])) {
            return null;
        }

        $cause = (string) $raw['cause'];
        $condition = (string) $raw['condition'];
        $confidence = (string) ($raw['confidence'] ?? 'low');
        if (!isset(self::CAUSES[$cause]) || !in_array($condition, self::CONDITIONS, true)) {
            return null;
        }

        return [
            'plantVisible' => (bool) $raw['plantVisible'],
            'condition' => $condition,
            'vitality' => max(0, min(100, (int) ($raw['vitality'] ?? 0))),
            'cause' => $cause,
            'confidence' => isset(self::CONFIDENCE[$confidence]) ? $confidence : 'low',
            'summary' => self::text($raw['summary'] ?? '', 320),
            'observations' => self::list($raw['observations'] ?? [], 6, 160),
            'actions' => self::list($raw['actions'] ?? [], 5, 80),
            'verify' => self::text($raw['verify'] ?? '', 220),
            'noteHints' => self::list($raw['noteHints'] ?? [], 6, 160),
        ];
    }

    /**
     * Postęp okazu względem poprzedniego skanu: zmiana wskaźnika kondycji i objawów. Oba zdjęcia ocenia ten sam zestaw
     * pytań niezależnie, bo bezpośrednie porównanie dwóch zdjęć przez model zawsze faworyzowało drugie (także dla identycznych).
     * Wynik jest ostrożny: „poprawa” albo „pogorszenie” wymaga zgodnych sygnałów, a drobne różnice to szum modelu.
     *
     * @param Analysis $previous
     * @param Analysis $current
     * @return array{status: string, label: string, text: string, previousAt: int, previousVitality: int, vitalityDelta: int}
     */
    public static function progress(array $previous, array $current, int $previousAt, ?Translator $translator = null): array
    {
        $t = $translator ?? new Translator();
        $delta = $current['vitality'] - $previous['vitality'];
        $resolved = array_values(array_diff($previous['observations'], $current['observations']));
        $appeared = array_values(array_diff($current['observations'], $previous['observations']));

        $score = (int) ($delta >= 15) + (int) ($delta >= 8) - (int) ($delta <= -15) - (int) ($delta <= -8)
            + max(-1, min(1, count($resolved) - count($appeared)));
        $status = $score >= 2 ? 'improved' : ($score <= -2 ? 'worse' : 'unchanged');

        $parts = [$t->t('clinic.vision.progress.previous', [
            'date' => PolishDate::dayMonthYear(PolishDate::now()->setTimestamp($previousAt)),
            'ago' => PolishDate::ago($previousAt),
        ])];
        $parts[] = $t->t('clinic.vision.progress.vitality', ['before' => $previous['vitality'], 'after' => $current['vitality']]);
        if ($previous['cause'] !== $current['cause']) {
            $parts[] = $t->t('clinic.vision.progress.cause', [
                'before' => mb_strtolower(self::causeLabel($previous['cause'], $t)),
                'after' => mb_strtolower(self::causeLabel($current['cause'], $t)),
            ]);
        }
        if ($resolved !== []) {
            $parts[] = $t->t('clinic.vision.progress.resolved', ['items' => mb_strtolower(implode('; ', array_slice($resolved, 0, 2)))]);
        }
        if ($appeared !== []) {
            $parts[] = $t->t('clinic.vision.progress.appeared', ['items' => mb_strtolower(implode('; ', array_slice($appeared, 0, 2)))]);
        }

        return [
            'status' => $status,
            'label' => $t->t('clinic.vision.progress.' . $status),
            'text' => implode(' ', $parts),
            'previousAt' => $previousAt,
            'previousVitality' => $previous['vitality'],
            'vitalityDelta' => $delta,
        ];
    }

    private static function prompt(string $focus): string
    {
        $lines = [];
        $number = 1;
        foreach (self::QUESTIONS as $question) {
            $lines[] = $number++ . '. ' . $question;
        }

        return "Look closely at this photo, which mainly shows {$focus}. Answer each question with yes or no, then a few words of evidence. "
            . "Answer only from what is visible; if something is not visible, answer no.\n"
            . implode("\n", $lines)
            . "\nReply with " . count($lines) . ' numbered lines.';
    }

    /**
     * @return array<string, bool> klucz pytania => odpowiedź; pytania bez czytelnej odpowiedzi są pomijane
     */
    private static function parseAnswers(string $text): array
    {
        $ids = array_keys(self::QUESTIONS);
        $answers = [];
        if (preg_match_all('/^\s*(\d{1,2})\s*[.)]\s*\**\s*(yes|no)\b/imu', $text, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as [, $number, $answer]) {
                $id = $ids[(int) $number - 1] ?? null;
                if ($id !== null) {
                    $answers[$id] = strtolower($answer) === 'yes';
                }
            }
        }

        return $answers;
    }

    /**
     * @param array<string, bool> $answers
     * @return list<string>
     */
    private static function actions(string $cause, array $answers, Translator $t): array
    {
        $actions = array_values($t->group('clinic.vision.actions.' . $cause));

        if ($cause === 'pests_or_disease') {
            $treatment = ($answers['coating'] ?? false) === true && ($answers['insects'] ?? false) !== true
                ? $t->t('clinic.vision.extra.fungicide')
                : $t->t('clinic.vision.extra.pesticide');
            array_splice($actions, 2, 0, [$treatment]);
        }

        if ($cause === 'overwatering') {
            if (($answers['soilWet'] ?? false) === true) {
                array_splice($actions, 3, 0, [$t->t('clinic.vision.extra.moss')]);
            }
            if (($answers['trunkRot'] ?? false) === true || ($answers['mushy'] ?? false) === true) {
                array_splice($actions, 3, 0, [$t->t('clinic.vision.extra.repotRot')]);
            }
        }

        return $actions;
    }

    /**
     * @param list<string> $found
     * @param array<string, int> $scores
     */
    private static function summary(string $cause, array $found, array $scores, Translator $t): string
    {
        if ($cause === 'healthy') {
            return $t->t('clinic.vision.summary.healthy');
        }

        if ($cause === 'unclear') {
            return $t->t('clinic.vision.summary.' . ($scores['underwatering'] >= 2 && $scores['overwatering'] >= 2 ? 'contradictory' : 'unclear'));
        }

        $reasons = array_map(
            static fn (string $text): string => mb_strtolower(mb_substr($text, 0, 1)) . mb_substr($text, 1),
            array_slice($found, 0, 3),
        );

        return $t->t('clinic.vision.summary.' . $cause) . ($reasons === [] ? '.' : ': ' . implode('; ', $reasons) . '.');
    }

    /**
     * Opis właściciela z formularza: jedna linia zwykłego tekstu, do MAX_NOTE znaków.
     */
    public static function cleanNote(mixed $value): string
    {
        return self::text($value, self::MAX_NOTE);
    }

    private static function text(mixed $value, int $max): string
    {
        $text = preg_replace('/[\p{Cc}\s]+/u', ' ', is_scalar($value) ? (string) $value : '') ?? '';

        return mb_substr(trim($text), 0, $max);
    }

    /**
     * @return list<string>
     */
    private static function list(mixed $value, int $limit, int $max): array
    {
        if (!is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            $text = self::text($item, $max);
            if (mb_strlen($text) >= 3) {
                $items[] = $text;
            }
            if (count($items) === $limit) {
                break;
            }
        }

        return $items;
    }
}
