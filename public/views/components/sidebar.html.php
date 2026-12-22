<?php
$activeNav = $activeNav ?? '';
$sidebarLinks = [
    'collection' => ['href' => '/collection', 'icon' => 'potted_plant', 'label' => $t('chrome.nav.collection')],
    'clinic' => ['href' => '/clinic', 'icon' => 'vital_signs', 'label' => $t('chrome.nav.clinic')],
    'studio' => ['href' => '/studio', 'icon' => 'content_cut', 'label' => $t('chrome.nav.studio')],
    'schedule' => ['href' => '/schedule', 'icon' => 'calendar_month', 'label' => $t('chrome.nav.schedule')],
    'keepers' => ['href' => '/keepers', 'icon' => 'groups', 'label' => $t('chrome.nav.keepers')],
    'home' => ['href' => '/', 'icon' => 'home', 'label' => $t('app.sidebar.home')],
];
// Pozycja tylko dla administratora; prawdziwą ochroną jest requireAdmin() w AdminController.
if (($currentUser['role'] ?? null) === 'admin') {
    $sidebarLinks['admin'] = ['href' => '/admin/users', 'icon' => 'admin_panel_settings', 'label' => $t('app.sidebar.admin')];
}
?>
<aside class="app-sidebar" aria-label="<?= $t('app.sidebar.label') ?>">
    <a href="/" class="brand">
        <?php include __DIR__ . '/logo-mark.html.php'; ?>
        <span class="brand__text" aria-hidden="true">
            <span class="brand__name">KOMOREBI</span>
            <span class="brand__tag"><span lang="ja">木漏れ日</span> · Bonsai</span>
        </span>
        <span class="visually-hidden"><?= $t('chrome.brandHome') ?></span>
    </a>

    <?php
    $sbHealth = (int) ($sidebarSummary['health'] ?? 100);
    $sbThirsty = (int) ($sidebarSummary['thirsty'] ?? 0);
    $sbTotal = (int) ($sidebarSummary['total'] ?? 0);
    ?>
    <section class="status-card" aria-label="<?= $t('app.sidebar.status') ?>">
        <div class="status-card__row">
            <span><?= $t('app.sidebar.health') ?></span>
            <span class="status-card__value" data-sidebar-health><?= $t('app.sidebar.healthValue', ['value' => $sbHealth]) ?></span>
        </div>
        <div class="progress progress--thin" aria-hidden="true">
            <span class="progress__bar" style="--value: <?= $sbHealth ?>%"></span>
        </div>
        <div class="status-card__row status-card__row--meta">
            <span class="status-card__alert<?= $sbThirsty > 0 ? ' is-urgent' : '' ?>" data-sidebar-thirsty><span class="ms" aria-hidden="true">water_drop</span><?= $sbThirsty === 0 ? $t('app.sidebar.allWatered') : $t('app.sidebar.thirsty', ['count' => $sbThirsty]) ?></span>
            <span><?= $t('app.sidebar.total', ['count' => $sbTotal]) ?></span>
        </div>
    </section>

    <nav class="app-nav" aria-label="<?= $t('app.sidebar.nav') ?>">
        <?php foreach ($sidebarLinks as $key => $link): ?>
            <a href="<?= $link['href'] ?>" class="app-nav__link<?= $key === $activeNav ? ' is-active' : '' ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>>
                <span class="ms" aria-hidden="true"><?= $link['icon'] ?></span>
                <?= $link['label'] ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="app-sidebar__footer">
        <div class="app-user">
            <?php include __DIR__ . '/avatar.html.php'; ?>
            <span>
                <span class="app-user__name"><?= htmlspecialchars((string) $currentUser['name'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="app-user__plan"><?= htmlspecialchars((string) $currentUser['label'], ENT_QUOTES, 'UTF-8') ?></span>
            </span>
        </div>
    </div>
</aside>
