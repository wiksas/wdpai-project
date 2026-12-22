<?php
$layout = 'auth';
$pageScripts = ['form-validation', 'register-check'];
?>
<div class="auth-card__top">
    <a href="/" class="brand auth-logo" aria-label="<?= $t('chrome.brandHome') ?>">
        <?php include __DIR__ . '/components/logo-mark.html.php'; ?>
        <span class="brand__name">KOMOREBI</span>
    </a>
    <nav class="auth-tabs" aria-label="<?= $t('auth.tabs.label') ?>">
        <a href="/login" class="auth-tab"><?= $t('auth.tabs.login') ?></a>
        <a href="/register" class="auth-tab is-active" aria-current="page"><?= $t('auth.tabs.register') ?></a>
    </nav>
    <div class="auth-card__tools">
        <?php include __DIR__ . '/components/language-switch.html.php'; ?>
        <?php include __DIR__ . '/components/theme-toggle.html.php'; ?>
    </div>
</div>

<h1 class="auth-title"><?= $t('auth.register.title') ?></h1>
<p class="auth-lead"><?= $t('auth.register.lead') ?></p>

<?php
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$speciesOptions = ['pinus', 'acer', 'juniperus', 'ficus', 'ulmus'];
$levelOptions = ['beginner', 'enthusiast', 'master'];
// Etykiety i pola do listy błędów u góry formularza (link przenosi do pola).
$errorTargets = [
    'login' => ['auth.field.login', 'register-login'],
    'name' => ['auth.field.name', 'register-name'],
    'email' => ['auth.field.email', 'register-email'],
    'password' => ['auth.field.password', 'register-password'],
    'password_repeat' => ['auth.field.passwordRepeat', 'register-password-repeat'],
    'terms' => ['auth.field.terms', 'register-terms'],
];
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<p class="auth-error" id="register-' . str_replace('_', '-', $field) . '-error"><span class="ms" aria-hidden="true">error</span>' . $e($errors[$field]) . '</p>'
    : '';
?>
<form action="/register" method="POST" class="auth-form" novalidate data-validate data-error-class="auth-error" data-send-state>
    <?php include __DIR__ . '/partials/csrf.html.php'; ?>
    <?php /* Lista błędów: wypełnia ją serwer albo form-validation.js (bez błędów jest ukryta). */ ?>
    <div class="auth-alert auth-alert--list" role="alert" tabindex="-1" data-error-summary data-lead="<?= $t('auth.register.summaryLead') ?>"<?= $errors === [] ? ' hidden' : '' ?>>
        <span class="ms" aria-hidden="true">error</span>
        <div>
            <p class="auth-alert__title" data-summary-title><?php if ($errors !== []): ?><?= $t('auth.register.summaryLead') ?> <?= $t('js.validation.fix', ['count' => count($errors)]) ?><?php endif; ?></p>
            <ul class="auth-alert__list" data-summary-list>
                <?php foreach ($errorTargets as $field => [$label, $target]): ?>
                    <?php if (isset($errors[$field])): ?>
                        <li><a href="#<?= $target ?>"><?= $t($label) ?>:</a> <?= $e($errors[$field]) ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php if ($errors !== []): ?>
                <p class="auth-alert__note"><?= $t('auth.register.passwordNote') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="auth-form__row">
        <div class="field auth-field">
            <label class="field__label auth-field__label" for="register-login"><?= $t('auth.field.login') ?></label>
            <div class="input-group auth-input">
                <span class="ms" aria-hidden="true">badge</span>
                <input class="input" type="text" id="register-login" name="login" value="<?= $e($old['login']) ?>" minlength="3" maxlength="30" pattern="[A-Za-z][A-Za-z0-9._\-]{2,29}" autocomplete="username" autocapitalize="none" spellcheck="false" required data-msg="<?= $t('validation.login.invalid') ?>" data-lowercase-hint="<?= $t('auth.register.lowercaseHint') ?>" aria-describedby="register-login-hint<?= isset($errors['login']) ? ' register-login-error' : '' ?>"<?= isset($errors['login']) ? ' aria-invalid="true"' : '' ?>>
            </div>
            <p class="auth-hint" id="register-login-hint"><?= $t('auth.register.loginHint') ?></p>
            <?= $fieldError('login') ?>
        </div>
        <div class="field auth-field">
            <label class="field__label auth-field__label" for="register-name"><?= $t('auth.field.name') ?></label>
            <div class="input-group auth-input">
                <span class="ms" aria-hidden="true">person</span>
                <input class="input" type="text" id="register-name" name="name" value="<?= $e($old['name']) ?>" minlength="2" maxlength="60" autocomplete="name" required data-msg="<?= $t('validation.name') ?>"<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="register-name-error"' : '' ?>>
            </div>
            <?= $fieldError('name') ?>
        </div>
    </div>

    <div class="field auth-field">
        <label class="field__label auth-field__label" for="register-email"><?= $t('auth.field.email') ?></label>
        <div class="input-group auth-input">
            <span class="ms" aria-hidden="true">mail</span>
            <input class="input" type="email" id="register-email" name="email" value="<?= $e($old['email']) ?>" placeholder="<?= $t('auth.register.emailPlaceholder') ?>" maxlength="120" autocomplete="email" required data-msg="<?= $t('validation.email.invalid') ?>"<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="register-email-error"' : '' ?>>
        </div>
        <?= $fieldError('email') ?>
    </div>

    <div class="auth-form__row">
        <div class="field auth-field">
            <label class="field__label auth-field__label" for="register-password"><?= $t('auth.field.password') ?></label>
            <div class="input-group auth-input">
                <span class="ms" aria-hidden="true">lock</span>
                <input class="input" type="password" id="register-password" name="password" minlength="8" maxlength="128" autocomplete="new-password" required data-msg="<?= $t('validation.password') ?>" data-strength="auth-strength" aria-describedby="register-password-hint<?= isset($errors['password']) ? ' register-password-error' : '' ?>"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>>
                <button type="button" class="input-group__action auth-input__action" aria-label="<?= $t('js.password.show') ?>" aria-pressed="false">
                    <span class="ms" aria-hidden="true">visibility</span>
                </button>
            </div>
            <p class="auth-hint" id="register-password-hint"><?= $t('auth.register.passwordHint') ?></p>
            <?= $fieldError('password') ?>
        </div>

        <div class="field auth-field">
            <label class="field__label auth-field__label" for="register-password-repeat"><?= $t('auth.field.passwordRepeat') ?></label>
            <div class="input-group auth-input">
                <span class="ms" aria-hidden="true">lock</span>
                <input class="input" type="password" id="register-password-repeat" name="password_repeat" minlength="8" maxlength="128" autocomplete="new-password" required data-match="#register-password" data-msg="<?= $t('validation.passwordRepeat') ?>"<?= isset($errors['password_repeat']) ? ' aria-invalid="true" aria-describedby="register-password-repeat-error"' : '' ?>>
                <button type="button" class="input-group__action auth-input__action" aria-label="<?= $t('js.password.show') ?>" aria-pressed="false">
                    <span class="ms" aria-hidden="true">visibility</span>
                </button>
            </div>
            <?= $fieldError('password_repeat') ?>
        </div>
    </div>

    <fieldset class="auth-fieldset">
        <legend class="auth-fieldset__legend"><?= $t('auth.register.experience') ?></legend>
        <div class="auth-levels">
            <?php foreach ($levelOptions as $value): ?>
                <label class="auth-level">
                    <input class="visually-hidden" type="radio" name="experience" value="<?= $e($value) ?>"<?= $old['experience'] === $value ? ' checked' : '' ?>>
                    <span class="auth-level__title"><?= $t('auth.register.levels.' . $value . '.title') ?></span>
                    <span class="auth-level__text"><?= $t('auth.register.levels.' . $value . '.text') ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <fieldset class="auth-fieldset">
        <legend class="auth-fieldset__legend"><?= $t('auth.register.species') ?> <span class="auth-fieldset__optional"><?= $t('auth.register.speciesOptional') ?></span></legend>
        <div class="auth-chips">
            <?php foreach ($speciesOptions as $value): ?>
                <label class="auth-chip">
                    <input class="visually-hidden" type="checkbox" name="species[]" value="<?= $e($value) ?>"<?= in_array($value, $old['species'], true) ? ' checked' : '' ?>>
                    <span class="auth-chip__body"><span class="ms auth-chip__check" aria-hidden="true">check</span><?= $t('auth.register.speciesOptions.' . $value) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <div class="auth-terms-box<?= isset($errors['terms']) ? ' is-invalid' : '' ?>" data-invalid-box>
        <label class="checkbox auth-terms">
            <input type="checkbox" id="register-terms" name="terms" value="1"<?= $old['terms'] ? ' checked' : '' ?> required data-label="<?= $t('auth.field.terms') ?>" data-msg="<?= $t('validation.terms') ?>"<?= isset($errors['terms']) ? ' aria-invalid="true" aria-describedby="register-terms-error"' : '' ?>>
            <span><?= $t('auth.register.terms') ?></span>
        </label>
        <?= $fieldError('terms') ?>
    </div>

    <button type="submit" class="btn btn--primary btn--block auth-submit"><?= $t('auth.register.submit') ?></button>
</form>
