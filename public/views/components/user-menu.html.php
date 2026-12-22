<?php
/**
 * Menu konta zalogowanego użytkownika (natywne <details>, bez JavaScriptu).
 *
 * Wymaga: $currentUser, $t, $lang. Opcjonalnie: $userMenuTrigger = 'chip' (awatar + imię + rola) | 'avatar' (sam awatar).
 */
$userMenuTrigger = $userMenuTrigger ?? 'avatar';
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<details class="user-menu user-menu--<?= $escape($userMenuTrigger) ?>">
    <summary class="user-menu__trigger" aria-label="<?= $t('chrome.userMenu.trigger', ['name' => $currentUser['name']]) ?>">
        <?php include __DIR__ . '/avatar.html.php'; ?>
        <?php if ($userMenuTrigger === 'chip'): ?>
            <span class="user-chip__text">
                <span class="user-chip__name"><?= $escape($currentUser['name']) ?></span>
                <span class="user-chip__role"><?= $escape($currentUser['label']) ?></span>
            </span>
            <span class="ms user-chip__chevron" aria-hidden="true">expand_more</span>
        <?php endif; ?>
    </summary>
    <div class="user-menu__panel">
        <div class="user-menu__who">
            <p class="user-menu__name"><?= $escape($currentUser['name']) ?></p>
            <p class="user-menu__email"><?= $t('chrome.userMenu.login', ['login' => $currentUser['login']]) ?></p>
            <p class="user-menu__email"><?= $escape($currentUser['email']) ?></p>
        </div>
        <a href="/profile" class="user-menu__item">
            <span class="ms" aria-hidden="true">person</span>
            <?= $t('chrome.userMenu.profile') ?>
        </a>
        <a href="/collection" class="user-menu__item">
            <span class="ms" aria-hidden="true">potted_plant</span>
            <?= $t('chrome.nav.collection') ?>
        </a>
        <a href="/keepers" class="user-menu__item">
            <span class="ms" aria-hidden="true">groups</span>
            <?= $t('chrome.nav.keepers') ?>
        </a>
        <?php if (($currentUser['role'] ?? null) === 'admin'): ?>
            <a href="/admin/users" class="user-menu__item">
                <span class="ms" aria-hidden="true">admin_panel_settings</span>
                <?= $t('chrome.userMenu.admin') ?>
            </a>
        <?php endif; ?>
        <div class="user-menu__lang">
            <span class="ms" aria-hidden="true">translate</span>
            <span class="user-menu__lang-label" aria-hidden="true"><?= $t('chrome.language.label') ?></span>
            <?php include __DIR__ . '/language-switch.html.php'; ?>
        </div>
        <form action="/logout" method="POST">
            <?php include __DIR__ . '/../partials/csrf.html.php'; ?>
            <button type="submit" class="user-menu__item user-menu__item--danger">
                <span class="ms" aria-hidden="true">logout</span>
                <?= $t('chrome.userMenu.logout') ?>
            </button>
        </form>
    </div>
</details>
