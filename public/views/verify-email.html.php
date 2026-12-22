<?php
$layout = 'auth';
$pageScripts = ['form-validation']; // tylko wskaźnik wysyłania (data-send-state), bez walidacji

/**
 * Stany $state: sent (po rejestracji), resend (formularz ponownej wysyłki), expired (link wygasł po 24 h), invalid (link zły albo użyty).
 *
 * @var string $state
 * @var string $email
 * @var string $mailPreviewUrl
 */
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$verifyIcon = [
    'sent' => 'mark_email_unread',
    'resend' => 'forward_to_inbox',
    'expired' => 'schedule',
    'invalid' => 'link_off',
][$state];
$verifyEmail = '<strong class="auth-verify__email">' . $e($email) . '</strong>';
?>
<div class="auth-card__top">
    <a href="/" class="brand auth-logo" aria-label="<?= $t('chrome.brandHome') ?>">
        <?php include __DIR__ . '/components/logo-mark.html.php'; ?>
        <span class="brand__name">KOMOREBI</span>
    </a>
    <nav class="auth-tabs" aria-label="<?= $t('auth.tabs.label') ?>">
        <a href="/login" class="auth-tab"><?= $t('auth.tabs.login') ?></a>
        <a href="/register" class="auth-tab"><?= $t('auth.tabs.register') ?></a>
    </nav>
    <div class="auth-card__tools">
        <?php include __DIR__ . '/components/language-switch.html.php'; ?>
        <?php include __DIR__ . '/components/theme-toggle.html.php'; ?>
    </div>
</div>

<span class="auth-verify__icon<?= ['sent' => ' auth-verify__icon--sent', 'expired' => ' auth-verify__icon--warn', 'invalid' => ' auth-verify__icon--warn'][$state] ?? '' ?>" aria-hidden="true"><span class="ms"><?= $verifyIcon ?></span></span>
<h1 class="auth-title"><?= $t('verify.' . $state . '.title') ?></h1>

<?php if ($state === 'sent'): ?>
    <p class="auth-lead"><?= $translator->html('verify.sent.lead', ['email' => $verifyEmail, 'action' => '<em>' . $t('verify.sent.action') . '</em>']) ?></p>
    <ul class="auth-verify__steps">
        <li><?= $t('verify.sent.step1') ?></li>
        <li><?= $t('verify.sent.step2') ?></li>
        <li><?= $t('verify.sent.step3') ?></li>
    </ul>
<?php elseif ($state === 'resend'): ?>
    <p class="auth-lead"><?= $t('verify.resend.lead') ?></p>
<?php elseif ($state === 'expired'): ?>
    <p class="auth-lead"><?= $translator->html('verify.expired.lead', ['email' => $verifyEmail]) ?></p>
<?php else: ?>
    <p class="auth-lead"><?= $translator->html('verify.invalid.lead', ['login' => '<a href="/login" class="auth-link">' . $t('verify.invalid.loginLink') . '</a>']) ?></p>
<?php endif; ?>

<form action="/verify-email/resend" method="POST" class="auth-form auth-verify__form" data-send-state>
    <?php include __DIR__ . '/partials/csrf.html.php'; ?>
    <?php if ($email !== ''): ?>
        <input type="hidden" name="identifier" value="<?= $e($email) ?>">
        <button type="submit" class="btn <?= $state === 'sent' ? 'btn--secondary' : 'btn--primary' ?> btn--block auth-submit">
            <span class="ms" aria-hidden="true">send</span>
            <?= $state === 'sent' ? $t('verify.sent.resend') : $t('verify.expired.resend') ?>
        </button>
    <?php else: ?>
        <div class="field auth-field">
            <label class="field__label auth-field__label" for="verify-identifier"><?= $t('auth.login.identifier') ?></label>
            <div class="input-group auth-input">
                <span class="ms" aria-hidden="true">person</span>
                <input class="input" type="text" id="verify-identifier" name="identifier" autocomplete="username" autocapitalize="none" spellcheck="false" required>
            </div>
        </div>
        <button type="submit" class="btn btn--primary btn--block auth-submit">
            <span class="ms" aria-hidden="true">send</span>
            <?= $t('verify.resend.submit') ?>
        </button>
    <?php endif; ?>
</form>

<?php if ($mailPreviewUrl !== ''): ?>
    <p class="auth-demo">
        <span class="ms" aria-hidden="true">info</span>
        <span><?= $translator->html('verify.devMail', ['mailpit' => '<a class="auth-link" href="' . $e($mailPreviewUrl) . '" target="_blank" rel="noopener">Mailpit</a>']) ?></span>
    </p>
<?php endif; ?>
