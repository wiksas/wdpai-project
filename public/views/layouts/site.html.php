<?php
/**
 * Układ stron publicznych: nagłówek witryny, treść, stopka i (do 1024 px) ta sama dolna nawigacja co w aplikacji.
 *
 * Widok wybiera go przez `$layout = 'site'` i podaje: `$mainClass`, `$pageStyles`, `$pageScripts`
 * (jak w layouts/app.html.php). Treść widoku trafia do `$content`.
 */
$layoutHtml = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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
    <?php include __DIR__ . '/../components/site-header.html.php'; ?>

    <main id="main-content" class="<?= $layoutHtml($mainClass ?? '') ?>">
        <?= $content ?>
    </main>

    <?php include __DIR__ . '/../components/site-footer.html.php'; ?>
    <?php include __DIR__ . '/../components/bottom-nav.html.php'; ?>
    <?php include __DIR__ . '/../components/foot.html.php'; ?>
    <?php foreach (($pageScripts ?? []) as $script): ?>
        <script src="<?= $asset('/js/' . $script . '.js') ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
