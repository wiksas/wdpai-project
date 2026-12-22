<?php
$layout = 'app';
$mainClass = 'profile';
$pageStyles = ['profile'];

/**
 * Własny profil (/profile) i profil innego hodowcy (/keepers/{id}).
 *
 * @var \App\Model\User $profile
 * @var bool $isOwner  false na /keepers/{id}: bez edycji, a drzewka bez linków, bo karta okazu jest prywatna
 * @var string|null $avatarUrl
 * @var int|null $years  pełne lata z bonsai (0 = pierwszy rok), null = nie podano
 * @var list<array<string, mixed>> $trees  okazy z kolekcji, od najstarszego
 */
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$portrait = [
    'initials' => $profile->initials(),
    'image' => $avatarUrl,
    'alt' => $translator->t('profile.photoAlt', ['name' => $profile->name]),
    'years' => $years,
    'vt' => $isOwner ? 'profile' : 'keeper-' . $profile->id,
    'maxRings' => 40,
    'lazy' => false,
];

$facts = array_filter([
    'location' => $profile->location,
    'since' => (string) $profile->bonsaiSince,
    'level' => $translator->t('admin.levels.' . $profile->level),
    'species' => implode(', ', array_map(static fn (string $item): string => $translator->t('auth.register.speciesOptions.' . $item), $profile->species)),
], static fn (string $value): bool => $value !== '');

$missing = !$isOwner ? [] : array_keys(array_filter([
    'photo' => $profile->avatar === null,
    'location' => $profile->location === '',
    'since' => $profile->bonsaiSince === null,
    'bio' => $profile->bio === '',
]));
if (!$isOwner) {
    $topbarBack = ['href' => '/keepers', 'title' => $translator->t('profile.keepers.title')];
}
?>
<?php if (!$isOwner): ?>
    <a href="/keepers" class="profile-back">
        <span class="ms" aria-hidden="true">arrow_back</span>
        <?= $t('profile.keepers.back') ?>
    </a>
<?php endif; ?>

<section class="profile-hero" aria-labelledby="profile-name">
    <figure class="profile-figure">
        <?php include __DIR__ . '/partials/profile-portrait.html.php'; ?>
        <?php if ($years !== null): ?>
            <figcaption class="profile-figure__caption">
                <strong><?= $years === 0 ? $t('profile.firstYear') : $t('profile.years', ['count' => $years]) ?></strong>
                <?php if ($years > 0 && $years <= $portrait['maxRings']): ?>
                    <span><?= $t('profile.rings') ?></span>
                <?php endif; ?>
            </figcaption>
        <?php endif; ?>
    </figure>

    <div class="profile-body">
        <h1 class="profile-body__name" id="profile-name"><?= $e($profile->name) ?></h1>
        <?php if ($isOwner && $profile->isPublic): ?>
            <p class="profile-body__private"><span class="ms" aria-hidden="true">visibility</span><span><?= $t('profile.public') ?> <a href="/keepers/<?= $profile->id ?>"><?= $t('profile.preview') ?></a></span></p>
        <?php elseif ($isOwner): ?>
            <p class="profile-body__private"><span class="ms" aria-hidden="true">lock</span><span><?= $t('profile.private') ?> <a href="/profile/edit#profile-public"><?= $t('profile.reveal') ?></a></span></p>
        <?php endif; ?>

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

        <?php if ($isOwner): ?>
            <a href="/profile/edit" class="btn btn--primary profile-body__edit">
                <span class="ms" aria-hidden="true">edit</span>
                <?= $t('profile.editLink') ?>
            </a>
        <?php endif; ?>
    </div>
</section>

<section class="profile-trees" aria-labelledby="profile-trees-title">
    <div class="profile-trees__head">
        <div>
            <h2 class="profile-trees__title" id="profile-trees-title"><?= $t($isOwner ? 'profile.trees.title' : 'profile.keepers.treesTitle') ?></h2>
            <?php if (count($trees) > 1): ?>
                <p class="profile-trees__lead"><?= $t('profile.trees.lead') ?></p>
            <?php endif; ?>
        </div>
        <?php if ($isOwner && $trees !== []): ?>
            <a href="/collection" class="profile-trees__all"><?= $t('profile.trees.all') ?></a>
        <?php endif; ?>
    </div>

    <?php if ($trees === [] && !$isOwner): ?>
        <p class="profile-empty"><?= $t('profile.keepers.noTrees') ?></p>
    <?php elseif ($trees === []): ?>
        <div class="profile-empty">
            <p><?= $t('profile.trees.empty') ?></p>
            <a href="/collection/new" class="btn btn--secondary"><?= $t('profile.trees.add') ?></a>
        </div>
    <?php else: ?>
        <ul class="profile-trees__list">
            <?php foreach ($trees as $tree): ?>
                <li class="profile-tree">
                    <<?= $isOwner ? 'a href="/collection/' . (int) $tree['id'] . '" class="profile-tree__link"' : 'div class="profile-tree__card"' ?>>
                        <span class="profile-tree__photo"<?= $isOwner ? ' data-vt="tree-' . (int) $tree['id'] . '"' : '' ?>>
                            <img src="<?= $e($tree['image']) ?>" alt="" width="480" height="600" loading="lazy">
                        </span>
                        <span class="profile-tree__name term"><?= $e($tree['name']) ?><?php if ($tree['kanji'] !== ''): ?> <span lang="ja"><?= $e($tree['kanji']) ?></span><?php endif; ?></span>
                        <span class="profile-tree__meta"><?= $e($tree['ageLabel']) ?>, <?= $e($tree['commonName']) ?></span>
                    </<?= $isOwner ? 'a' : 'div' ?>>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
