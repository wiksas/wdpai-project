<?php
/**
 * Układ logowania, rejestracji i potwierdzania e-maila: panel z hasłem marki obok karty z formularzem.
 *
 * Widok wybiera go przez `$layout = 'auth'` i może podać `$pageScripts` (nazwy plików z js bez rozszerzenia).
 * Treść widoku trafia do `$content` (wnętrze karty).
 */
$layoutHtml = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= $layoutHtml($lang) ?>" data-theme="<?= $layoutHtml($theme ?? 'system') ?>">
<head>
    <?php include __DIR__ . '/../components/head.html.php'; ?>
    <link rel="stylesheet" href="<?= $asset('/css/pages/auth.css') ?>">
</head>
<body class="auth-page">
    <a class="skip-link" href="#main-content"><?= $t('chrome.skipToContent') ?></a>
    <div class="auth">
        <?php include __DIR__ . '/../components/auth-panel.html.php'; ?>

        <main id="main-content" class="auth-card">
            <?= $content ?>
        </main>
    </div>
    <?php include __DIR__ . '/../components/foot.html.php'; ?>
    <?php foreach (($pageScripts ?? []) as $script): ?>
        <script src="<?= $asset('/js/' . $script . '.js') ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
