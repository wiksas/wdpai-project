<?php
/**
 * Układ stron aplikacji po zalogowaniu: panel boczny, pasek górny, treść i dolna nawigacja mobilna.
 *
 * Widok wybiera go przez `$layout = 'app'` i podaje: `$mainClass` (klasa elementu <main>),
 * `$pageStyles` (nazwy plików z css/pages bez rozszerzenia), `$pageScripts` (nazwy plików z js bez rozszerzenia).
 * Treść widoku trafia do `$content` (renderuje ją AppController::render()).
 */
$layoutHtml = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// Formularze aplikacji są po polsku, więc i komunikaty skryptów (walidacja, toasty) zostają polskie.
$clientLanguage = 'pl';
?>
<!DOCTYPE html>
<html lang="<?= $layoutHtml($lang) ?>" data-theme="<?= $layoutHtml($theme ?? 'system') ?>">
<head>
    <?php include __DIR__ . '/../components/head.html.php'; ?>
    <?php foreach (($pageStyles ?? []) as $style): ?>
        <link rel="stylesheet" href="<?= $asset('/css/pages/' . $style . '.css') ?>">
    <?php endforeach; ?>
</head>
<body>
    <a class="skip-link" href="#main-content"><?= $t('chrome.skipToContent') ?></a>
    <div class="app">
        <?php include __DIR__ . '/../components/sidebar.html.php'; ?>

        <div class="app-main">
            <?php include __DIR__ . '/../components/topbar.html.php'; ?>

            <?php /* Treść aplikacji po zalogowaniu jest tylko po polsku; po angielsku tłumaczone są wspólne elementy (menu konta, motyw, dolna nawigacja). */ ?>
            <main id="main-content" class="app-content <?= $layoutHtml($mainClass ?? '') ?>"<?= $lang !== 'pl' ? ' lang="pl"' : '' ?>>
                <?= $content ?>
            </main>
        </div>
    </div>

    <?php include __DIR__ . '/../components/bottom-nav.html.php'; ?>
    <?php include __DIR__ . '/../components/foot.html.php'; ?>
    <script src="<?= $asset('/js/search.js') ?>" defer></script>
    <?php foreach (($pageScripts ?? []) as $script): ?>
        <script src="<?= $asset('/js/' . $script . '.js') ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
