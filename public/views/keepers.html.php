<?php
$layout = 'app';
$mainClass = 'keepers';
$pageStyles = ['profile'];

/**
 * @var list<array{user: \App\Model\User, trees: int}> $keepers  od najdłuższego stażu
 * @var int $currentYear
 * @var int $page
 * @var bool $hasNext
 * @var bool $isPublic  czy zalogowany pokazuje swój profil
 */
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<header class="keepers-head">
    <h1 class="keepers-head__title"><?= $t('profile.keepers.title') ?></h1>
    <p class="keepers-head__lead"><?= $t('profile.keepers.lead') ?></p>
    <?php if (!$isPublic): ?>
        <p class="keepers-head__hidden">
            <span class="ms" aria-hidden="true">lock</span>
            <span><?= $t('profile.keepers.hidden') ?> <a href="/profile/edit#profile-public"><?= $t('profile.keepers.reveal') ?></a></span>
        </p>
    <?php endif; ?>
</header>

<?php if ($keepers === []): ?>
    <p class="profile-empty"><?= $t($page === 1 ? 'profile.keepers.empty' : 'profile.keepers.emptyPage') ?></p>
<?php else: ?>
    <ul class="keepers-list">
        <?php foreach ($keepers as ['user' => $keeper, 'trees' => $treeCount]): ?>
            <?php
            $years = $keeper->yearsWithBonsai($currentYear);
            $facts = array_filter([
                $keeper->location,
                $years === null ? '' : ($years === 0 ? $translator->t('profile.firstYear') : $translator->t('profile.years', ['count' => $years])),
                $treeCount > 0 ? $translator->t('profile.keepers.trees', ['count' => $treeCount]) : '',
            ], static fn (string $fact): bool => $fact !== '');
            $portrait = [
                'initials' => $keeper->initials(),
                'image' => $keeper->avatar !== null ? '/keepers/' . $keeper->id . '/photo' : null,
                'alt' => '',
                'years' => $years,
                'vt' => 'keeper-' . $keeper->id,
                'maxRings' => 10,
                'lazy' => true,
            ];
            ?>
            <li class="keeper">
                <a href="/keepers/<?= $keeper->id ?>" class="keeper__link">
                    <?php include __DIR__ . '/partials/profile-portrait.html.php'; ?>
                    <span class="keeper__name"><?= $e($keeper->name) ?><?php if ($keeper->id === $currentUser['id']): ?> <span class="keeper__you"><?= $t('profile.keepers.you') ?></span><?php endif; ?></span>
                    <?php foreach ($facts as $fact): ?>
                        <span class="keeper__fact"><?= $e($fact) ?></span>
                    <?php endforeach; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($page > 1 || $hasNext): ?>
    <nav class="keepers-pages" aria-label="<?= $t('profile.keepers.pages') ?>">
        <?php if ($page > 1): ?>
            <a href="/keepers?page=<?= $page - 1 ?>" class="btn btn--secondary"><?= $t('profile.keepers.previous') ?></a>
        <?php endif; ?>
        <?php if ($hasNext): ?>
            <a href="/keepers?page=<?= $page + 1 ?>" class="btn btn--secondary"><?= $t('profile.keepers.next') ?></a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
