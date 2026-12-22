<?php

use App\Model\User;
use App\Service\ProfileInput;

$layout = 'app';
$mainClass = 'treeform';
// Pola, podgląd zdjęcia i lista błędów są wspólne z formularzem drzewka.
$pageStyles = ['tree-form', 'profile'];
$pageScripts = ['form-validation', 'tree-new'];
$topbarBack = ['href' => '/profile', 'title' => $translator->t('profile.edit.topbar')];

/**
 * @var array{name: string, location: string, bio: string, since: string, level: string, species: list<string>, isPublic: bool} $old
 * @var array<string, string> $errors  komunikaty błędów pól
 * @var bool $hasPhoto
 * @var int $maxYear
 */
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$label = static fn (string $field): string => $t('profile.labels.' . $field);
$optional = '<span class="treeform-optional">' . $t('profile.edit.optional') . '</span>';
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<p class="treeform-error" id="profile-' . $field . '-error"><span class="ms" aria-hidden="true">error</span>' . $e($errors[$field]) . '</p>'
    : '';
// Opis pola łączy podpowiedź (gdy jest) z błędem serwera.
$described = static function (string $field, string $hint = '') use ($errors): string {
    $ids = trim($hint . (isset($errors[$field]) ? ' profile-' . $field . '-error' : ''));

    return ($ids !== '' ? ' aria-describedby="' . $ids . '"' : '') . (isset($errors[$field]) ? ' aria-invalid="true"' : '');
};
?>
<a href="/profile" class="treeform-back">
    <span class="ms" aria-hidden="true">arrow_back</span>
    <?= $t('profile.edit.back') ?>
</a>

<header class="treeform-head">
    <h1 class="treeform-head__title"><?= $t('profile.edit.title') ?></h1>
    <p class="treeform-head__lead"><?= $t('profile.edit.lead') ?></p>
</header>

<form class="treeform-form" action="/profile/edit" method="POST" enctype="multipart/form-data" novalidate data-validate data-error-class="treeform-error">
    <?php include __DIR__ . '/partials/csrf.html.php'; ?>

    <?php /* Lista błędów: wypełnia ją serwer albo form-validation.js (bez błędów jest ukryta). */ ?>
    <div class="treeform-errors" role="alert" tabindex="-1" data-error-summary data-lead="<?= $t('profile.edit.notSaved') ?>"<?= $errors === [] ? ' hidden' : '' ?>>
        <p class="treeform-errors__title" data-summary-title><?php if ($errors !== []): ?><?= $t('profile.edit.notSaved') ?> <?= $t('profile.edit.fix', ['count' => count($errors)]) ?><?php endif; ?></p>
        <ul data-summary-list>
            <?php foreach ($errors as $field => $message): ?>
                <li><a href="#profile-<?= $e($field) ?>"><?= $label($field) ?>:</a> <?= $e($message) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($errors !== []): ?>
            <p class="treeform-errors__note"><?= $t('profile.edit.photoNote') ?></p>
        <?php endif; ?>
    </div>

    <div class="field">
        <label class="field__label" for="profile-photo" id="profile-photo-label"><?= $label('photo') ?> <?= $optional ?></label>
        <div class="treeform-photo profile-photo" data-photo>
            <div class="treeform-photo__slot">
                <label class="treeform-photo__frame" for="profile-photo" data-photo-frame data-vt="profile" data-preview-alt="<?= $t('profile.edit.photoPreview') ?>">
                    <?php if ($hasPhoto): ?>
                        <img src="<?= $e($currentUser['avatar']) ?>" alt="<?= $t('profile.photoAlt', ['name' => $currentUser['name']]) ?>" width="112" height="112">
                    <?php else: ?>
                        <span class="profile-photo__initials" aria-hidden="true"><?= $e($currentUser['initials']) ?></span>
                    <?php endif; ?>
                </label>
                <button type="button" class="treeform-photo__remove" aria-label="<?= $t('profile.edit.photoDiscard') ?>" data-photo-remove>
                    <span class="ms" aria-hidden="true">close</span>
                </button>
            </div>
            <input class="input treeform-file" type="file" id="profile-photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-labelledby="profile-photo-label"<?= $described('photo', 'profile-photo-hint') ?> data-tree-photo data-max-side="640">
            <div>
                <p class="treeform-hint" id="profile-photo-hint"><?= $t('profile.edit.photoHint') ?></p>
                <?php if ($hasPhoto): ?>
                    <label class="checkbox profile-photo__clear">
                        <input type="checkbox" name="remove_photo" value="1">
                        <span><?= $t('profile.edit.photoRemove') ?></span>
                    </label>
                <?php endif; ?>
            </div>
        </div>
        <?= $fieldError('photo') ?>
    </div>

    <div class="field">
        <label class="field__label" for="profile-name"><?= $label('name') ?></label>
        <input class="input" type="text" id="profile-name" name="name" value="<?= $e($old['name']) ?>" minlength="2" maxlength="60" required autocomplete="name" data-label="<?= $label('name') ?>" data-msg="<?= $t('validation.name') ?>"<?= $described('name') ?>>
        <?= $fieldError('name') ?>
    </div>

    <div class="treeform-row">
        <div class="field">
            <label class="field__label" for="profile-location"><?= $label('location') ?> <?= $optional ?></label>
            <input class="input" type="text" id="profile-location" name="location" value="<?= $e($old['location']) ?>" maxlength="<?= ProfileInput::MAX_LOCATION ?>" autocomplete="address-level2" placeholder="<?= $t('profile.edit.locationPlaceholder') ?>" data-label="<?= $label('location') ?>" data-msg="<?= $t('profile.errors.location') ?>"<?= $described('location', 'profile-location-hint') ?>>
            <p class="treeform-hint" id="profile-location-hint"><?= $t('profile.edit.locationHint') ?></p>
            <?= $fieldError('location') ?>
        </div>
        <div class="field">
            <label class="field__label" for="profile-since"><?= $label('since') ?> <?= $optional ?></label>
            <input class="input" type="number" id="profile-since" name="since" value="<?= $e($old['since']) ?>" min="<?= ProfileInput::MIN_YEAR ?>" max="<?= $maxYear ?>" step="1" inputmode="numeric" placeholder="<?= $t('profile.edit.sincePlaceholder') ?>" data-label="<?= $label('since') ?>" data-msg="<?= $t('profile.errors.since', ['min' => ProfileInput::MIN_YEAR, 'max' => $maxYear]) ?>"<?= $described('since') ?>>
            <?= $fieldError('since') ?>
        </div>
    </div>

    <div class="field">
        <label class="field__label" for="profile-bio"><?= $label('bio') ?> <?= $optional ?></label>
        <textarea class="textarea" id="profile-bio" name="bio" rows="4" maxlength="<?= ProfileInput::MAX_BIO ?>" placeholder="<?= $t('profile.edit.bioPlaceholder') ?>" data-label="<?= $label('bio') ?>" data-msg="<?= $t('profile.errors.bio') ?>"<?= $described('bio') ?>><?= $e($old['bio']) ?></textarea>
        <?= $fieldError('bio') ?>
    </div>

    <fieldset class="treeform-choices profile-levels" id="profile-level" data-field-group data-msg="<?= $t('profile.errors.level') ?>"<?= isset($errors['level']) ? ' aria-describedby="profile-level-error"' : '' ?>>
        <legend class="field__label"><?= $label('level') ?></legend>
        <?php foreach (User::LEVELS as $level): ?>
            <label class="treeform-choice">
                <input class="visually-hidden" type="radio" name="level" value="<?= $level ?>" required<?= $old['level'] === $level ? ' checked' : '' ?><?= isset($errors['level']) ? ' aria-invalid="true"' : '' ?>>
                <span class="treeform-choice__name"><?= $t('auth.register.levels.' . $level . '.title') ?></span>
                <span class="treeform-choice__text"><?= $t('auth.register.levels.' . $level . '.text') ?></span>
            </label>
        <?php endforeach; ?>
        <?= $fieldError('level') ?>
    </fieldset>

    <fieldset class="profile-species">
        <legend class="field__label"><?= $label('species') ?> <?= $optional ?></legend>
        <?php foreach (User::SPECIES as $species): ?>
            <label class="checkbox">
                <input type="checkbox" name="species[]" value="<?= $species ?>"<?= in_array($species, $old['species'], true) ? ' checked' : '' ?>>
                <span><?= $t('auth.register.speciesOptions.' . $species) ?></span>
            </label>
        <?php endforeach; ?>
    </fieldset>

    <div class="profile-visibility">
        <label class="checkbox">
            <input type="checkbox" id="profile-public" name="public" value="1" aria-describedby="profile-public-hint"<?= $old['isPublic'] ? ' checked' : '' ?>>
            <span><?= $t('profile.edit.public') ?></span>
        </label>
        <p class="treeform-hint" id="profile-public-hint"><?= $t('profile.edit.publicHint') ?></p>
    </div>

    <div class="treeform-actions">
        <button type="submit" class="btn btn--primary"><?= $t('profile.edit.submit') ?></button>
        <a href="/profile" class="btn btn--ghost"><?= $t('profile.edit.cancel') ?></a>
    </div>
</form>
