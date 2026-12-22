<?php
/**
 * Przełącznik języka (PL / EN). Bez JS: POST /lang zapisuje ciasteczko `lang` na rok i wraca na tę samą stronę.
 * Wymaga: $lang, $currentPath, $t, $e. Opcjonalnie: $languageSwitchClass (dodatkowa klasa, np. miejsce w nagłówku).
 */
$switchClass = trim('lang-switch ' . ($languageSwitchClass ?? ''));
$languageSwitchClass = null;
?>
<form class="<?= $e($switchClass) ?>" action="/lang" method="POST">
    <?php include __DIR__ . '/../partials/csrf.html.php'; ?>
    <input type="hidden" name="_back" value="<?= $e($currentPath) ?>">
    <div class="lang-switch__group" role="group" aria-label="<?= $t('chrome.language.label') ?>">
        <?php foreach (\App\Service\Translator::NAMES as $code => $name): ?>
            <button type="submit" class="lang-switch__option" name="lang" value="<?= $code ?>" lang="<?= $code ?>" title="<?= $name ?>"<?= $code === $lang ? ' aria-current="true"' : '' ?>><?= strtoupper($code) ?></button>
        <?php endforeach; ?>
    </div>
</form>
