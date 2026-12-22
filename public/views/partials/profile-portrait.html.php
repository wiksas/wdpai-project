<?php
/**
 * Portret hodowcy w słojach: jeden pierścień za każdy rok z bonsai (style: css/pages/profile.css).
 *
 * @var array{initials: string, image: string|null, alt: string, years: int|null, vt: string, maxRings: int, lazy: bool} $portrait
 *      `maxRings`: powyżej tej liczby linie zlałyby się w plamę
 */
$rings = $portrait['years'] === null ? 0 : min($portrait['maxRings'], max(1, $portrait['years']));
$attribute = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<div class="profile-portrait<?= $rings === 0 ? ' profile-portrait--plain' : '' ?>" style="--n: <?= max(1, $rings) ?>">
    <?php for ($i = 1; $i <= $rings; $i++): ?>
        <span class="profile-ring" style="--i: <?= $i ?>" aria-hidden="true"></span>
    <?php endfor; ?>
    <div class="profile-portrait__photo" data-vt="<?= $attribute($portrait['vt']) ?>">
        <?php if ($portrait['image'] !== null): ?>
            <img src="<?= $attribute($portrait['image']) ?>" alt="<?= $attribute($portrait['alt']) ?>" width="320" height="320" <?= $portrait['lazy'] ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
        <?php else: ?>
            <span aria-hidden="true"><?= $attribute($portrait['initials']) ?></span>
        <?php endif; ?>
    </div>
</div>
