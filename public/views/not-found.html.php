<?php
$layout = 'site';
$mainClass = 'container not-found';
$pageStyles = [];
$pageScripts = [];
?>
<?php $code = (int) ($errorCode ?? 404); ?>
<section class="not-found__card" aria-labelledby="not-found-title">
    <p class="eyebrow"><?= $t('errors.code', ['code' => $code]) ?></p>
    <h1 id="not-found-title" class="not-found__title"><?= htmlspecialchars((string) ($errorTitle ?? $translator->t('errors.404.title')), ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="lead">
        <span<?= isset($errorLang) && $errorLang !== $lang ? ' lang="' . htmlspecialchars((string) $errorLang, ENT_QUOTES, 'UTF-8') . '"' : '' ?>><?= htmlspecialchars((string) ($errorMessage ?? $translator->t('errors.404.message')), ENT_QUOTES, 'UTF-8') ?></span>
        <?= $code === 404 ? $t('errors.404.hint') : '' ?>
    </p>
    <div class="not-found__actions">
        <a href="/collection" class="btn btn--primary btn--lg"><?= $t('errors.toCollection') ?></a>
        <a href="/" class="btn btn--ghost btn--lg"><?= $t('errors.toHome') ?></a>
    </div>
</section>
