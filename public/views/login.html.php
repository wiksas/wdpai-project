<?php
$layout = 'auth';
$pageScripts = ['form-validation'];
$activeNav = 'login';
?>
<h1 class="auth-title"><?= $t('auth.login.title') ?></h1>
<p class="auth-lead"><?= $t('auth.login.lead') ?></p>

<form action="/login" method="POST" class="auth-form" data-validate data-error-class="auth-error" data-send-state>
    <?php include __DIR__ . '/partials/csrf.html.php'; ?>
    <?php if ($next !== ''): ?>
        <input type="hidden" name="next" value="<?= $e($next) ?>">
    <?php endif; ?>
    <?php if (isset($errors['form'])): ?>
        <p class="auth-alert" role="alert">
            <span class="ms" aria-hidden="true">error</span>
            <?= $e($errors['form']) ?>
        </p>
    <?php endif; ?>
    <div class="auth-alert auth-alert--list" role="alert" tabindex="-1" data-error-summary data-lead="<?= $t('auth.login.summaryLead') ?>" hidden>
        <span class="ms" aria-hidden="true">error</span>
        <div>
            <p class="auth-alert__title" data-summary-title></p>
            <ul class="auth-alert__list" data-summary-list></ul>
        </div>
    </div>

    <div class="field auth-field">
        <label class="field__label auth-field__label" for="login-login"><?= $t('auth.login.identifier') ?></label>
        <div class="input-group auth-input">
            <span class="ms" aria-hidden="true">person</span>
            <input class="input" type="text" id="login-login" name="login" value="<?= $e($old['login']) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required data-msg-required="<?= $t('auth.login.identifierRequired') ?>"<?= isset($errors['form']) ? ' aria-invalid="true"' : '' ?>>
        </div>
    </div>

    <div class="field auth-field">
        <label class="field__label auth-field__label" for="login-password"><?= $t('auth.field.password') ?></label>
        <div class="input-group auth-input">
            <span class="ms" aria-hidden="true">lock</span>
            <input class="input" type="password" id="login-password" name="password" autocomplete="current-password" required data-msg-required="<?= $t('auth.login.passwordRequired') ?>"<?= isset($errors['form']) ? ' aria-invalid="true"' : '' ?>>
            <button type="button" class="input-group__action auth-input__action" aria-label="<?= $t('js.password.show') ?>" aria-pressed="false">
                <span class="ms" aria-hidden="true">visibility</span>
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn--primary btn--block auth-submit"><?= $t('auth.login.submit') ?></button>
</form>

<?php if (!empty($unverified)): ?>
    <form action="/verify-email/resend" method="POST" class="auth-verify__form auth-verify__form--login" data-send-state>
        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
        <input type="hidden" name="identifier" value="<?= $e($old['login']) ?>">
        <button type="submit" class="btn btn--secondary btn--block">
            <span class="ms" aria-hidden="true">send</span>
            <?= $t('auth.login.resend') ?>
        </button>
    </form>
<?php endif; ?>

<p class="auth-demo">
    <span class="ms" aria-hidden="true">info</span>
    <span><?= $translator->html('auth.login.demo', ['login' => '<strong>admin</strong>', 'password' => '<strong>admin</strong>']) ?></span>
</p>
