<header class="site-header">
    <div class="site-header__inner">
        <a href="/" class="brand">
            <?php include __DIR__ . '/logo-mark.html.php'; ?>
            <span class="brand__text" aria-hidden="true">
                <span class="brand__name">KOMOREBI</span>
                <span class="brand__tag"><span lang="ja">木漏れ日</span> · Bonsai</span>
            </span>
            <span class="visually-hidden"><?= $t('chrome.brandHome') ?></span>
        </a>

        <form class="search site-header__search" action="/collection" method="GET" role="search">
            <span class="ms" aria-hidden="true">search</span>
            <label class="visually-hidden" for="site-search"><?= $t('chrome.search.label') ?></label>
            <input class="search__input" type="search" id="site-search" name="q" placeholder="<?= $t('chrome.search.placeholder') ?>">
        </form>

        <nav class="site-nav" aria-label="<?= $t('chrome.nav.main') ?>">
            <a href="/collection" class="site-nav__link"><?= $t('chrome.nav.collection') ?></a>
            <a href="/clinic" class="site-nav__link"><?= $t('chrome.nav.clinic') ?></a>
            <a href="/studio" class="site-nav__link"><?= $t('chrome.nav.studio') ?></a>
            <a href="/schedule" class="site-nav__link"><?= $t('chrome.nav.schedule') ?></a>
        </nav>

        <div class="site-header__tools">
            <?php include __DIR__ . '/theme-toggle.html.php'; ?>

            <?php if (($currentUser ?? null) !== null): ?>
                <?php include __DIR__ . '/notifications.html.php'; ?>
                <?php $userMenuTrigger = 'chip'; ?>
                <?php include __DIR__ . '/user-menu.html.php'; ?>
            <?php else: ?>
                <?php $languageSwitchClass = 'site-header__lang'; include __DIR__ . '/language-switch.html.php'; ?>
                <div class="site-header__auth">
                    <a href="/login" class="btn btn--ghost"><?= $t('chrome.auth.login') ?></a>
                    <a href="/register" class="btn btn--primary"><?= $t('chrome.auth.register') ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
