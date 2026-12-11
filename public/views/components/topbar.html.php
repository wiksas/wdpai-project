<?php
// Opcjonalnie: $topbarBack = ['href' => '/collection', 'title' => 'Karta okazu']; na mobile zastępuje logo przyciskiem powrotu.
$topbarBack = $topbarBack ?? null;
?>
<header class="app-topbar<?= $topbarBack !== null ? ' app-topbar--back' : '' ?>">
    <?php if ($topbarBack !== null): ?>
        <a href="<?= htmlspecialchars($topbarBack['href'], ENT_QUOTES, 'UTF-8') ?>" class="app-topbar__back" aria-label="<?= $t('app.topbar.back') ?>">
            <span class="ms" aria-hidden="true">arrow_back_ios_new</span>
        </a>
        <p class="app-topbar__title"><?= htmlspecialchars($topbarBack['title'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <a href="/" class="brand app-topbar__brand">
        <?php include __DIR__ . '/logo-mark.html.php'; ?>
        <span class="brand__text" aria-hidden="true">
            <span class="brand__name">KOMOREBI</span>
            <span class="brand__tag"><span lang="ja">木漏れ日</span> · Bonsai</span>
        </span>
        <span class="visually-hidden"><?= $t('chrome.brandHome') ?></span>
    </a>

    <?php /* Bez JS formularz prowadzi do /collection?q=; search.js dodaje podpowiedzi z GET /api/collection w panelu poniżej. */ ?>
    <form class="search app-topbar__search" action="/collection" method="GET" role="search" data-live-search>
        <span class="ms" aria-hidden="true">search</span>
        <label class="visually-hidden" for="app-search"><?= $t('app.topbar.searchLabel') ?></label>
        <input class="search__input" type="search" id="app-search" name="q" value="<?= htmlspecialchars((string) ($criteria['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= $t('app.topbar.searchPlaceholder') ?>" maxlength="60" autocomplete="off">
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
