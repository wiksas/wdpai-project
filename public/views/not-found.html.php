<?php
$layout = 'site';
$mainClass = 'container not-found';
$code = $errorCode ?? 404;
?>
<section class="not-found__card" aria-labelledby="not-found-title">
    <p class="eyebrow"><?= $t('errors.code', ['code' => $code]) ?></p>
    <h1 id="not-found-title" class="not-found__title"><?= $e($errorTitle ?? $translator->t('errors.404.title')) ?></h1>
    <p class="lead">
        <span><?= $e($errorMessage) ?></span>
        <?= $code === 404 ? $t('errors.404.hint') : '' ?>
    </p>
    <div class="not-found__actions">
        <a href="/collection" class="btn btn--primary btn--lg"><?= $t('errors.toCollection') ?></a>
        <a href="/" class="btn btn--ghost btn--lg"><?= $t('errors.toHome') ?></a>
    </div>
</section>
