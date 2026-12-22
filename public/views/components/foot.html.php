<?php
/**
 * Koniec <body>: kontener toastów (komunikaty flash po przekierowaniu) i skrypt aplikacji.
 * Wymaga: $flashes (lista ['type', 'message']), $t, $e, $asset.
 */
?>
<div class="toasts" data-toasts role="region" aria-label="<?= $t('chrome.toasts') ?>" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <div class="toast toast--<?= $e($flash['type']) ?>" role="status">
            <span class="ms" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'check_circle') ?></span>
            <span class="toast__text"><?= $e($flash['message']) ?></span>
        </div>
    <?php endforeach; ?>
</div>
<script src="<?= $asset('/js/app.js') ?>" defer></script>
