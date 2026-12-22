<?php
/**
 * Droga słońca przez 24 pory roku (sekki) nad bonsai ze znaku marki: najwyżej w Geshi (najdłuższy dzień), najniżej
 * w Tōji (najkrótszy). Położenie słońca to `progress` z `ScheduleService::sekki()`; style: sekcja 11b style.css.
 *
 * @var array<string, mixed> $sekki
 */
$arcPoint = static fn (float $progress): array => [
    round(20 + $progress * 440, 1),
    round(84 + 48 * cos(2 * M_PI * ($progress - 21 / 24)), 1),
];
// Rok się powtarza, więc linia biegnie do obu krawędzi rysunku, poza pierwszą i ostatnią porę.
$arcLine = 'M' . implode('L', array_map(static fn (int $step): string => implode(' ', $arcPoint($step / 88)), range(-4, 92)));
[$sunX, $sunY] = $arcPoint((float) $sekki['progress']);
?>
<svg class="season-arc" viewBox="0 0 480 172" preserveAspectRatio="xMidYMax meet" role="img" aria-label="<?= $t('schedule.season.arc', ['name' => (string) $sekki['name'], 'number' => (int) $sekki['number']]) ?>">
    <path class="season-arc__ground" d="<?= $arcLine ?>V172H0Z"/>
    <g transform="translate(145 64) scale(1.72)">
        <path class="season-arc__bark" d="M20.6 36.6C20.6 32.6 15.6 31.6 17.3 26.6C18.7 22 25 22.6 24.6 17.6C24.4 15 24.6 13 25.4 11H27.8C27.6 13 27.8 15 28.4 17.4C29.6 23.6 23 24.6 22.4 27.6C21.8 30.6 26.8 32.6 26.8 36.6Z"/>
        <path class="season-arc__crown" d="M13.5 13C14 7 19.5 4.4 25.2 4.4C31 4.4 36 7 36.6 13C29 15.2 21 15.2 13.5 13ZM26.8 23.6C27 19.6 31.4 17.4 35.8 17.4C40.2 17.4 44.4 19.6 44.6 23.6C38.6 25.2 32.8 25.2 26.8 23.6ZM3.4 29.8C3.6 25.6 7.6 23.4 11.6 23.4C15.6 23.4 19.6 25.6 20.2 29.8C14.4 31.6 9 31.6 3.4 29.8Z"/>
        <path class="season-arc__pot" d="M9.4 36.4H38.6V39.2H36.8L35.4 44.4H12.6L11.2 39.2H9.4Z"/>
    </g>
    <path class="season-arc__line" d="<?= $arcLine ?>"/>
    <?php for ($index = 0; $index < 24; $index++): ?>
        <?php [$dotX, $dotY] = $arcPoint($index / 24); ?>
        <circle class="season-arc__dot<?= $index % 6 === 3 ? ' season-arc__dot--turn' : '' ?>" cx="<?= $dotX ?>" cy="<?= $dotY ?>" r="<?= $index % 6 === 3 ? 3.5 : 2 ?>"/>
    <?php endfor; ?>
    <circle class="season-arc__ring" cx="0" cy="0" r="6"/>
    <g class="season-arc__sun" transform="translate(<?= $sunX ?> <?= $sunY ?>)" data-progress="<?= round((float) $sekki['progress'], 5) ?>">
        <circle class="season-arc__glow" r="11"/>
        <circle r="11"/>
    </g>
    <?php foreach ([3 => ['春分', 26], 9 => ['夏至', -19], 15 => ['秋分', 26], 21 => ['冬至', 32]] as $index => [$kanji, $offset]): ?>
        <?php [$labelX, $labelY] = $arcPoint($index / 24); ?>
        <text class="season-arc__label" x="<?= $labelX ?>" y="<?= $labelY + $offset ?>" text-anchor="middle" lang="ja" aria-hidden="true"><?= $kanji ?></text>
    <?php endforeach; ?>
</svg>
