<?php
$activeNav = $activeNav ?? '';
$bottomLinks = [
    'collection' => ['href' => '/collection', 'icon' => 'potted_plant', 'label' => 'chrome.bottomNav.collection'],
    'clinic' => ['href' => '/clinic', 'icon' => 'vital_signs', 'label' => 'chrome.nav.clinic'],
    'studio' => ['href' => '/studio', 'icon' => 'content_cut', 'label' => 'chrome.bottomNav.studio'],
    'schedule' => ['href' => '/schedule', 'icon' => 'calendar_month', 'label' => 'chrome.nav.schedule'],
    'home' => ['href' => '/', 'icon' => 'home', 'label' => 'chrome.bottomNav.home'],
];
?>
<nav class="bottom-nav" aria-label="<?= $t('chrome.bottomNav.label') ?>">
    <?php foreach ($bottomLinks as $key => $link): ?>
        <a href="<?= $link['href'] ?>" class="bottom-nav__link<?= $key === $activeNav ? ' is-active' : '' ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>>
            <span class="ms" aria-hidden="true"><?= $link['icon'] ?></span>
            <?= $t($link['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>
