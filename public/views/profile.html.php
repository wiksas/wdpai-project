<?php
$layout = 'app';
$mainClass = 'profile';
$pageStyles = ['profile'];

/**
 * @var \App\Model\User $profile
 * @var int|null $years  pełne lata z bonsai (0 = pierwszy rok), null = nie podano
 * @var list<array<string, mixed>> $trees  okazy z kolekcji, od najstarszego
 */
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Portret ma tyle słojów, ile lat z bonsai. Powyżej 40 linie zlałyby się w plamę, więc wtedy podpis nie obiecuje liczenia.
$maxRings = 40;
$rings = $years === null ? 0 : min($maxRings, max(1, $years));

$facts = array_filter([
    'location' => $profile->location,
    'since' => (string) $profile->bonsaiSince,
    'level' => $translator->t('admin.levels.' . $profile->level),
    'species' => implode(', ', array_map(static fn (string $item): string => $translator->t('auth.register.speciesOptions.' . $item), $profile->species)),
], static fn (string $value): bool => $value !== '');

$missing = array_keys(array_filter([
    'photo' => $profile->avatar === null,
    'location' => $profile->location === '',
    'since' => $profile->bonsaiSince === null,
    'bio' => $profile->bio === '',
]));
?>
<section class="profile-hero" aria-labelledby="profile-name">
    <figure class="profile-figure">
        <div class="profile-portrait<?= $rings === 0 ? ' profile-portrait--plain' : '' ?>" style="--n: <?= max(1, $rings) ?>">
            <?php for ($i = 1; $i <= $rings; $i++): ?>
                <span class="profile-ring" style="--i: <?= $i ?>" aria-hidden="true"></span>
            <?php endfor; ?>
            <div class="profile-portrait__photo" data-vt="profile">
                <?php if ($profile->avatar !== null): ?>
                    <img src="<?= $e($currentUser['avatar']) ?>" alt="<?= $t('profile.photoAlt', ['name' => $profile->name]) ?>" width="320" height="320" fetchpriority="high">
                <?php else: ?>
                    <span aria-hidden="true"><?= $e($profile->initials()) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($years !== null): ?>
            <figcaption class="profile-figure__caption">
                <strong><?= $years === 0 ? $t('profile.firstYear') : $t('profile.years', ['count' => $years]) ?></strong>
                <?php if ($years > 0 && $years <= $maxRings): ?>
                    <span><?= $t('profile.rings') ?></span>
                <?php endif; ?>
            </figcaption>
        <?php endif; ?>
    </figure>

    <div class="profile-body">
        <h1 class="profile-body__name" id="profile-name"><?= $e($profile->name) ?></h1>
        <p class="profile-body__private"><span class="ms" aria-hidden="true">lock</span><?= $t('profile.private') ?></p>

        <?php if ($profile->bio !== ''): ?>
            <p class="profile-body__bio"><?= nl2br($e($profile->bio)) ?></p>
        <?php endif; ?>

        <dl class="profile-facts">
            <?php foreach ($facts as $key => $value): ?>
                <div class="profile-facts__row">
                    <dt><?= $t('profile.labels.' . $key) ?></dt>
                    <dd><?= $e($value) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>

        <?php if ($missing !== []): ?>
            <p class="profile-body__missing"><?= $t('profile.missing.lead', ['items' => implode(', ', array_map(static fn (string $key): string => $translator->t('profile.missing.' . $key), $missing))]) ?></p>
        <?php endif; ?>

        <a href="/profile/edit" class="btn btn--primary profile-body__edit">
            <span class="ms" aria-hidden="true">edit</span>
            <?= $t('profile.editLink') ?>
        </a>
    </div>
</section>

<section class="profile-trees" aria-labelledby="profile-trees-title">
    <div class="profile-trees__head">
        <div>
            <h2 class="profile-trees__title" id="profile-trees-title"><?= $t('profile.trees.title') ?></h2>
            <?php if (count($trees) > 1): ?>
                <p class="profile-trees__lead"><?= $t('profile.trees.lead') ?></p>
            <?php endif; ?>
        </div>
        <?php if ($trees !== []): ?>
            <a href="/collection" class="profile-trees__all"><?= $t('profile.trees.all') ?></a>
        <?php endif; ?>
    </div>

    <?php if ($trees === []): ?>
        <div class="profile-empty">
            <p><?= $t('profile.trees.empty') ?></p>
            <a href="/collection/new" class="btn btn--secondary"><?= $t('profile.trees.add') ?></a>
        </div>
    <?php else: ?>
        <ul class="profile-trees__list">
            <?php foreach ($trees as $tree): ?>
                <li class="profile-tree">
                    <a href="/collection/<?= (int) $tree['id'] ?>" class="profile-tree__link">
                        <span class="profile-tree__photo" data-vt="tree-<?= (int) $tree['id'] ?>">
                            <img src="<?= $e($tree['image']) ?>" alt="" width="480" height="600" loading="lazy">
                        </span>
                        <span class="profile-tree__name term"><?= $e($tree['name']) ?><?php if ($tree['kanji'] !== ''): ?> <span lang="ja"><?= $e($tree['kanji']) ?></span><?php endif; ?></span>
                        <span class="profile-tree__meta"><?= $e($tree['ageLabel']) ?>, <?= $e($tree['commonName']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
