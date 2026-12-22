<?php
/**
 * Przełącznik motywu. Bez JS: POST /theme zapisuje ciasteczko. Z JS (app.js): `theme` liczony z motywu widocznego teraz.
 * Wymaga: $theme (light|dark|system), $currentPath, $t.
 */
$isDark = ($theme ?? 'system') === 'dark';
?>
<form class="theme-toggle" action="/theme" method="POST" data-theme-form>
    <?php include __DIR__ . '/../partials/csrf.html.php'; ?>
    <input type="hidden" name="_back" value="<?= htmlspecialchars((string) ($currentPath ?? '/'), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" class="theme-toggle__button" name="theme" value="<?= $isDark ? 'light' : 'dark' ?>" aria-pressed="<?= $isDark ? 'true' : 'false' ?>" aria-label="<?= $t('chrome.theme.dark') ?>" title="<?= $t('chrome.theme.dark') ?>">
        <?php /* Słońce, księżyc i gwiazdy ustawia CSS (`--night`), sosna w kształcie znaku marki stoi przed nimi. */ ?>
        <svg class="theme-toggle__scene" viewBox="0 0 58 30" fill="none" aria-hidden="true" focusable="false">
            <circle class="theme-toggle__star" cx="9" cy="8.5" r="1.2"/>
            <circle class="theme-toggle__star" cx="17" cy="14.5" r="0.9"/>
            <circle class="theme-toggle__star" cx="20" cy="5.5" r="1"/>
            <circle class="theme-toggle__sun" cx="14" cy="13" r="6"/>
            <path class="theme-toggle__moon" d="M43.6 6.4A6.6 6.6 0 1 0 50 15.4A5.4 5.4 0 0 1 43.6 6.4Z"/>
            <path class="theme-toggle__trunk" d="M27 30C27.4 26 25.2 24 26.6 20.6C27.8 17.8 29.8 17 29.4 13H31.4C32 17.6 30 19 29.4 21.6C28.8 24.4 31 26.4 31 30Z"/>
            <path class="theme-toggle__crown" d="M22.4 13.4C22.8 9.4 26.2 7.6 30 7.6C33.8 7.6 36.6 9.4 37 13.4C32 14.8 27.4 14.8 22.4 13.4ZM30.6 20.4C30.8 17.8 33.4 16.4 36.2 16.4C39 16.4 41.4 17.8 41.6 20.4C38 21.4 34.2 21.4 30.6 20.4ZM16.6 24C16.8 21.4 19.2 20 21.8 20C24.4 20 26.8 21.4 27.2 24C23.6 25.2 20.2 25.2 16.6 24Z"/>
        </svg>
    </button>
</form>
