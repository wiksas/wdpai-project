<?php
/**
 * Rok drzewka jako słoje: w środku zdjęcie okazu, wokół pierścień dla każdego zabiegu z kalendarza gatunku
 * (`StudioCatalog::calendar()`), styczeń na górze, dalej zgodnie z ruchem wskazówek zegara.
 *
 * @var array<string, mixed> $tree
 * @var array<string, mixed> $year
 * @var callable $e
 */
$yearMonths = array_values($translator->group('studio.calendar.months'));
$yearNow = (int) $year['currentMonth'];
$yearRings = [182, 158, 134, 110];

/** Punkt na okręgu: 0 to początek stycznia, 12 to pełny obrót. */
$yearPoint = static function (float $radius, float $month): string {
    $angle = deg2rad($month * 30 - 90);

    return round(230 + $radius * cos($angle), 1) . ' ' . round(230 + $radius * sin($angle), 1);
};
$yearArc = static fn (float $radius, float $from, float $to, int $sweep = 1): string => 'A' . $radius . ' ' . $radius . ' 0 0 ' . $sweep . ' ' . $yearPoint($radius, $sweep === 1 ? $to : $from);

/** Stan zabiegu dzisiaj: dobry termin, możliwy ostrożnie albo najbliższy dobry miesiąc. */
$yearState = static function (array $cells) use ($yearNow, $yearMonths, $translator): array {
    if (isset($cells[$yearNow])) {
        return [$cells[$yearNow], $translator->t('collection.specimen.year.' . $cells[$yearNow])];
    }
    for ($ahead = 1; $ahead < 12; $ahead++) {
        $month = ($yearNow + $ahead) % 12;
        if (($cells[$month] ?? '') === 'best') {
            return ['later', $translator->t('collection.specimen.year.later', ['month' => $yearMonths[$month]])];
        }
    }

    return ['later', ''];
};
?>
<section class="passport-year" aria-labelledby="passport-year-title">
    <div class="passport-year__wheel">
        <svg viewBox="0 0 460 460" role="img" aria-label="<?= $t('collection.specimen.year.chart', ['name' => (string) $tree['name']]) ?>">
            <path class="passport-year__now" d="M<?= $yearPoint(98, $yearNow) ?>L<?= $yearPoint(226, $yearNow) . $yearArc(226, $yearNow, $yearNow + 1) ?>L<?= $yearPoint(98, $yearNow + 1) . $yearArc(98, $yearNow, $yearNow + 1, 0) ?>Z"/>
            <?php foreach ($year['rows'] as $index => $row): ?>
                <g class="passport-year__ring" data-ring="<?= $index ?>">
                    <circle cx="230" cy="230" r="<?= $yearRings[$index] ?>"/>
                    <?php foreach ($row['cells'] as $month => $variant): ?>
                        <path class="is-<?= $e($variant) ?>" d="M<?= $yearPoint($yearRings[$index], $month + 0.05) . $yearArc($yearRings[$index], $month, $month + 0.95) ?>"/>
                    <?php endforeach; ?>
                </g>
            <?php endforeach; ?>
            <?php foreach ($yearMonths as $month => $label): ?>
                <?php [$labelX, $labelY] = explode(' ', $yearPoint(209, $month + 0.5)); ?>
                <text class="passport-year__month<?= $month === $yearNow ? ' is-now' : '' ?>" x="<?= $labelX ?>" y="<?= $labelY ?>" dy="0.35em" text-anchor="middle"><?= $e($label) ?></text>
            <?php endforeach; ?>
        </svg>
        <img class="passport-year__photo" src="<?= $e($tree['image']) ?>" alt="" width="240" height="240" loading="lazy">
    </div>

    <div class="passport-year__body">
        <h2 class="passport-year__title" id="passport-year-title"><?= $t('collection.specimen.year.title', ['name' => (string) $tree['name']]) ?></h2>
        <p class="passport-year__season"><strong><?= $e(\App\Support\PolishDate::month(\App\Support\PolishDate::today())) ?>:</strong> <?= $e($year['season']['alert']) ?></p>
        <ul class="passport-year__rows">
            <?php foreach ($year['rows'] as $index => $row): ?>
                <?php [$state, $stateLabel] = $yearState($row['cells']); ?>
                <li class="passport-year__row is-<?= $e($state) ?>" data-ring="<?= $index ?>">
                    <span class="passport-year__name"><?= $e($row['title']) ?></span>
                    <span class="passport-year__state"><?= $e($stateLabel) ?></span>
                    <span class="passport-year__note"><?= $e($row['note']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="passport-year__source"><?= $t('collection.specimen.year.source', ['species' => (string) $year['title']]) ?></p>
    </div>
</section>
