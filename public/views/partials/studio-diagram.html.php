<?php
/**
 * Rysunek stylu drzewka (SVG): drzewo z `BonsaiArt` i nakładka dydaktyczna (pion nad nasadą, trójkąt korony, numery
 * opisów). Wymaga: $style (z StudioCatalog::style()). Nakładkę (.studio-overlay) można wyłączyć przełącznikiem nad rysunkiem.
 */
use App\Support\BonsaiArt;

$d = $style['diagram'];
$triangle = implode(' ', array_map(static fn (array $point): string => implode(',', $point), $d['triangle']));
[$axisX, $axisTop, $axisBottom] = $d['axis'];
?>
<svg class="studio-detail__diagram" viewBox="0 0 520 480" role="img" aria-label="<?= $t('studio.styles.diagram', ['name' => $style['name']]) ?>">
    <?= BonsaiArt::tree($d, $style['id']) ?>
    <g class="studio-overlay" aria-hidden="true">
        <polygon class="studio-diagram__triangle" points="<?= $triangle ?>"/>
        <line class="studio-svg-axis" x1="<?= (int) $axisX ?>" y1="<?= (int) $axisTop ?>" x2="<?= (int) $axisX ?>" y2="<?= (int) $axisBottom ?>"/>
        <?php foreach ($d['marks'] as $index => $mark): ?>
            <g class="studio-mark">
                <circle cx="<?= (int) $mark[0] ?>" cy="<?= (int) $mark[1] ?>" r="12"/>
                <text x="<?= (int) $mark[0] ?>" y="<?= (int) $mark[1] + 4.5 ?>"><?= $index + 1 ?></text>
            </g>
        <?php endforeach; ?>
    </g>
</svg>
