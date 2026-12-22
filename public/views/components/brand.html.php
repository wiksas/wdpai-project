<?php
/** Znak i nazwa KOMOREBI z linkiem do strony głównej. Wymaga: $t. Opcjonalnie: `$brandClass` (dodatkowa klasa, np. miejsce w pasku). */
?>
<a href="/" class="brand<?= isset($brandClass) ? ' ' . $brandClass : '' ?>">
    <?php include __DIR__ . '/logo-mark.html.php'; ?>
    <span class="brand__text" aria-hidden="true">
        <span class="brand__name">KOMOREBI</span>
        <span class="brand__tag"><span lang="ja">木漏れ日</span> · Bonsai</span>
    </span>
    <span class="visually-hidden"><?= $t('chrome.brandHome') ?></span>
</a>
<?php unset($brandClass); ?>
