<?php
/**
 * Panel marki na stronach logowania i rejestracji (lewa kolumna od 1025 px, niżej pod formularzem).
 * Ciemny pas (`--c-band`) w obu motywach: rysunek tuszem leży na nim jak na kartce.
 */
?>
<aside class="auth-panel" aria-labelledby="auth-panel-title">
    <a href="/" class="brand auth-panel__brand" aria-label="<?= $t('chrome.brandHome') ?>">
        <?php $logoClass = 'auth-panel__mark'; include __DIR__ . '/logo-mark.html.php'; ?>
        <span class="brand__name auth-panel__name">KOMOREBI</span>
    </a>

    <figure class="auth-panel__art">
        <img src="/images/ink-bonsai-paper.jpg" alt="<?= $t('chrome.authPanel.imageAlt') ?>" width="264" height="264">
    </figure>

    <h2 class="auth-panel__title" id="auth-panel-title">
        <span class="term">Komorebi <span lang="ja">木漏れ日</span></span>
    </h2>
    <p class="auth-panel__lead"><?= $t('chrome.authPanel.lead') ?></p>

    <ul class="auth-perks">
        <?php foreach (['collection' => 'potted_plant', 'schedule' => 'calendar_month', 'clinic' => 'healing'] as $perk => $icon): ?>
            <li class="auth-perk">
                <span class="ms" aria-hidden="true"><?= $icon ?></span>
                <p><strong><?= $t('chrome.authPanel.' . $perk . 'Title') ?></strong> <?= $t('chrome.authPanel.' . $perk . 'Text') ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</aside>
