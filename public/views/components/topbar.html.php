<?php
// Opcjonalnie: $topbarBack = ['href' => '/collection', 'title' => 'Karta okazu']; na mobile zastępuje logo przyciskiem powrotu.
?>
<header class="app-topbar<?= isset($topbarBack) ? ' app-topbar--back' : '' ?>">
    <?php if (isset($topbarBack)): ?>
        <a href="<?= $e($topbarBack['href']) ?>" class="app-topbar__back" aria-label="<?= $t('app.topbar.back') ?>">
            <span class="ms" aria-hidden="true">arrow_back_ios_new</span>
        </a>
        <p class="app-topbar__title"><?= $e($topbarBack['title']) ?></p>
    <?php endif; ?>

    <?php $brandClass = 'app-topbar__brand'; include __DIR__ . '/brand.html.php'; ?>

    <?php /* Bez JS formularz prowadzi do /collection?q=; search.js dodaje podpowiedzi z GET /api/collection w panelu poniżej. */ ?>
    <form class="search app-topbar__search" action="/collection" method="GET" role="search" data-live-search>
        <span class="ms" aria-hidden="true">search</span>
        <label class="visually-hidden" for="app-search"><?= $t('app.topbar.searchLabel') ?></label>
        <input class="search__input" type="search" id="app-search" name="q" value="<?= $e($criteria['q'] ?? '') ?>" placeholder="<?= $t('app.topbar.searchPlaceholder') ?>" maxlength="60" autocomplete="off">
        <div class="search-panel" id="app-search-panel" hidden>
            <p class="search-panel__status" data-search-status hidden></p>
            <div class="search-panel__list" id="app-search-list" role="listbox" aria-label="<?= $t('app.topbar.searchResults') ?>"></div>
            <p class="search-panel__total" data-search-total hidden></p>
        </div>
        <p class="visually-hidden" aria-live="polite" data-search-live></p>
    </form>

    <div class="app-topbar__actions">
        <?php include __DIR__ . '/theme-toggle.html.php'; ?>
        <?php include __DIR__ . '/notifications.html.php'; ?>
        <span class="app-topbar__divider" aria-hidden="true"></span>
        <?php $userMenuTrigger = 'avatar'; ?>
        <?php include __DIR__ . '/user-menu.html.php'; ?>
    </div>
</header>
