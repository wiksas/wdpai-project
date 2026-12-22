<?php
/**
 * Układ logowania, rejestracji i potwierdzania e-maila: panel z hasłem marki obok karty z formularzem.
 *
 * Widok wybiera go przez `$layout = 'auth'` i podaje `$pageScripts` (nazwy plików z js bez rozszerzenia),
 * a opcjonalnie `$activeNav` ('login' | 'register': bieżąca zakładka). Treść widoku trafia do `$content` (karta pod zakładkami).
 */
?>
<!DOCTYPE html>
<html lang="<?= $e($lang) ?>" data-theme="<?= $e($theme) ?>">
<head>
    <?php include __DIR__ . '/../components/head.html.php'; ?>
    <link rel="stylesheet" href="<?= $asset('/css/pages/auth.css') ?>">
</head>
<body class="auth-page">
    <a class="skip-link" href="#main-content"><?= $t('chrome.skipToContent') ?></a>
    <div class="auth">
        <?php include __DIR__ . '/../components/auth-panel.html.php'; ?>

        <main id="main-content" class="auth-card">
            <div class="auth-card__top">
                <a href="/" class="brand auth-logo" aria-label="<?= $t('chrome.brandHome') ?>">
                    <?php include __DIR__ . '/../components/logo-mark.html.php'; ?>
                    <span class="brand__name">KOMOREBI</span>
                </a>
                <nav class="auth-tabs" aria-label="<?= $t('auth.tabs.label') ?>">
                    <?php foreach (['login', 'register'] as $tab): ?>
                        <?php $isActive = $tab === ($activeNav ?? ''); ?>
                        <a href="/<?= $tab ?>" class="auth-tab<?= $isActive ? ' is-active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>><?= $t('auth.tabs.' . $tab) ?></a>
                    <?php endforeach; ?>
                </nav>
                <div class="auth-card__tools">
                    <?php include __DIR__ . '/../components/language-switch.html.php'; ?>
                    <?php include __DIR__ . '/../components/theme-toggle.html.php'; ?>
                </div>
            </div>

            <?= $content ?>
        </main>
    </div>
    <?php include __DIR__ . '/../components/foot.html.php'; ?>
    <?php foreach ($pageScripts as $script): ?>
        <script src="<?= $asset('/js/' . $script . '.js') ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
