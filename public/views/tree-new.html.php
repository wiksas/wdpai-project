<?php
$layout = 'app';
$mainClass = 'treeform';
$pageStyles = ['tree-form'];
$pageScripts = ['form-validation', 'tree-new'];

/**
 * @var array<string, string> $errors  komunikaty błędów pól (klucz = nazwa pola)
 * @var array<string, string> $old     wpisane wartości
 * @var array<string, string> $styles  styl => opis
 * @var array{id: int, name: string, image: string}|null $editTree  edytowany okaz albo null (nowe drzewko)
 */
$backUrl = $editTree === null ? '/collection' : '/collection/' . $editTree['id'];
$topbarBack = ['href' => $backUrl, 'title' => $translator->t($editTree === null ? 'collection.form.topbarNew' : 'collection.form.topbarEdit')];
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$errorTargets = [
    'name' => 'tree-name',
    'commonName' => 'tree-common',
    'species' => 'tree-species',
    'category' => 'tree-category',
    'style' => 'tree-style',
    'age' => 'tree-age',
    'pot' => 'tree-pot',
    'latitude' => 'tree-lat',
    'longitude' => 'tree-lng',
    'photo' => 'tree-photo',
];
$label = static fn (string $field): string => $t('collection.form.labels.' . $field);
$optional = '<span class="treeform-optional">' . $t('collection.optional') . '</span>';
$notSaved = $t($editTree === null ? 'collection.form.notAdded' : 'collection.form.notSaved');
$fieldError = static fn (string $field, string $id): string => isset($errors[$field])
    ? '<p class="treeform-error" id="' . $id . '-error"><span class="ms" aria-hidden="true">error</span>' . $e($errors[$field]) . '</p>'
    : '';
$invalid = static fn (string $field, string $id): string => isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . $id . '-error"' : '';
?>
<a href="<?= $e($backUrl) ?>" class="treeform-back">
    <span class="ms" aria-hidden="true">arrow_back</span>
    <?= $t($editTree === null ? 'collection.form.backCollection' : 'collection.form.backSpecimen') ?>
</a>

<header class="treeform-head">
    <?php if ($editTree === null): ?>
        <h1 class="treeform-head__title"><?= $t('collection.form.titleNew') ?></h1>
        <p class="treeform-head__lead"><?= $t('collection.form.leadNew') ?></p>
    <?php else: ?>
        <h1 class="treeform-head__title"><?= $t('collection.form.titleEdit', ['name' => $editTree['name']]) ?></h1>
        <p class="treeform-head__lead"><?= $t('collection.form.leadEdit') ?></p>
    <?php endif; ?>
</header>

<form class="treeform-form" action="<?= $editTree === null ? '/collection' : $e($backUrl . '/edit') ?>" method="POST" enctype="multipart/form-data" novalidate data-validate data-error-class="treeform-error">
    <?php include __DIR__ . '/partials/csrf.html.php'; ?>

    <?php /* Lista błędów: wypełnia ją serwer albo form-validation.js (bez błędów jest ukryta). */ ?>
    <div class="treeform-errors" role="alert" tabindex="-1" data-error-summary data-lead="<?= $notSaved ?>"<?= $errors === [] ? ' hidden' : '' ?>>
        <p class="treeform-errors__title" data-summary-title><?php if ($errors !== []): ?><?= $notSaved ?> <?= $t('collection.form.fix', ['count' => count($errors)]) ?><?php endif; ?></p>
        <ul data-summary-list>
            <?php foreach ($errorTargets as $field => $target): ?>
                <?php if (isset($errors[$field])): ?>
                    <li><a href="#<?= $target ?>"><?= $label($field) ?>:</a> <?= $e($errors[$field]) ?></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
        <?php if (isset($errors['photo'])): ?>
            <p class="treeform-errors__note"><?= $t('collection.form.photoNote') ?></p>
        <?php endif; ?>
    </div>

    <div class="treeform-row">
        <div class="field">
            <label class="field__label" for="tree-name"><?= $t('collection.form.name') ?></label>
            <input class="input" type="text" id="tree-name" name="name" value="<?= $e($old['name']) ?>" maxlength="40" required placeholder="<?= $t('collection.form.namePlaceholder') ?>" data-label="<?= $label('name') ?>" data-msg="<?= $t('collection.errors.name') ?>"<?= $invalid('name', 'tree-name') ?>>
            <?= $fieldError('name', 'tree-name') ?>
        </div>
        <div class="field">
            <label class="field__label" for="tree-age"><?= $t('collection.form.age') ?></label>
            <input class="input" type="number" id="tree-age" name="age" value="<?= $e($old['age']) ?>" min="1" max="500" inputmode="numeric" required data-label="<?= $label('age') ?>" data-msg="<?= $t('collection.errors.age') ?>"<?= $invalid('age', 'tree-age') ?>>
            <?= $fieldError('age', 'tree-age') ?>
        </div>
    </div>

    <div class="treeform-row">
        <div class="field">
            <label class="field__label" for="tree-common"><?= $label('commonName') ?></label>
            <input class="input" type="text" id="tree-common" name="commonName" value="<?= $e($old['commonName']) ?>" minlength="2" maxlength="60" required placeholder="<?= $t('collection.form.commonPlaceholder') ?>" data-msg="<?= $t('collection.errors.commonName') ?>"<?= $invalid('commonName', 'tree-common') ?>>
            <?= $fieldError('commonName', 'tree-common') ?>
        </div>
        <div class="field">
            <label class="field__label" for="tree-species"><?= $label('species') ?> <?= $optional ?></label>
            <input class="input" type="text" id="tree-species" name="species" value="<?= $e($old['species']) ?>" maxlength="60" placeholder="<?= $t('collection.form.speciesPlaceholder') ?>" data-label="<?= $label('species') ?>" data-msg="<?= $t('collection.errors.species') ?>"<?= $invalid('species', 'tree-species') ?>>
            <?= $fieldError('species', 'tree-species') ?>
        </div>
    </div>

    <fieldset class="treeform-choices" id="tree-category" data-field-group data-msg="<?= $t('collection.errors.category') ?>"<?= isset($errors['category']) ? ' aria-describedby="tree-category-error"' : '' ?>>
        <legend class="field__label"><?= $label('category') ?></legend>
        <label class="treeform-choice">
            <input class="visually-hidden" type="radio" name="category" value="conifer" required<?= $old['category'] === 'conifer' ? ' checked' : '' ?><?= isset($errors['category']) ? ' aria-invalid="true"' : '' ?>>
            <span class="treeform-choice__name"><?= $t('collection.form.conifer') ?></span>
            <span class="treeform-choice__text"><?= $t('collection.form.coniferHint') ?></span>
        </label>
        <label class="treeform-choice">
            <input class="visually-hidden" type="radio" name="category" value="deciduous" required<?= $old['category'] === 'deciduous' ? ' checked' : '' ?><?= isset($errors['category']) ? ' aria-invalid="true"' : '' ?>>
            <span class="treeform-choice__name"><?= $t('collection.form.deciduous') ?></span>
            <span class="treeform-choice__text"><?= $t('collection.form.deciduousHint') ?></span>
        </label>
        <?= $fieldError('category', 'tree-category') ?>
    </fieldset>

    <div class="treeform-row">
        <div class="field">
            <label class="field__label" for="tree-style"><?= $label('style') ?></label>
            <select class="select" id="tree-style" name="style" required data-msg="<?= $t('collection.errors.style') ?>"<?= $invalid('style', 'tree-style') ?>>
                <?php foreach ($styles as $name => $description): ?>
                    <option value="<?= $e($name) ?>"<?= $old['style'] === $name ? ' selected' : '' ?>><?= $e($name) ?>: <?= $e(mb_strtolower($description)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $fieldError('style', 'tree-style') ?>
        </div>
        <div class="field">
            <label class="field__label" for="tree-pot"><?= $label('pot') ?> <?= $optional ?></label>
            <input class="input" type="text" id="tree-pot" name="pot" value="<?= $e($old['pot']) ?>" maxlength="40" placeholder="<?= $t('collection.form.potPlaceholder') ?>" data-label="<?= $label('pot') ?>" data-msg="<?= $t('collection.errors.pot') ?>"<?= $invalid('pot', 'tree-pot') ?>>
            <?= $fieldError('pot', 'tree-pot') ?>
        </div>
    </div>

    <?php /* Stanowisko: obie współrzędne albo żadna. Przycisk lokalizacji widać tylko z JS (bez JS pola wpisuje się ręcznie). */ ?>
    <fieldset class="treeform-location" aria-describedby="tree-location-hint">
        <legend class="field__label"><?= $t('collection.form.location') ?> <?= $optional ?></legend>
        <p class="treeform-hint" id="tree-location-hint"><?= $t('collection.form.locationHint') ?></p>
        <div class="treeform-row">
            <div class="field">
                <label class="field__label" for="tree-lat"><?= $label('latitude') ?></label>
                <input class="input" type="number" id="tree-lat" name="latitude" value="<?= $e(str_replace(',', '.', $old['latitude'])) ?>" step="any" min="-90" max="90" inputmode="decimal" placeholder="<?= $t('collection.form.latPlaceholder') ?>" data-label="<?= $label('latitude') ?>" data-msg="<?= $t('collection.errors.latitude') ?>" data-coordinate<?= $invalid('latitude', 'tree-lat') ?>>
                <?= $fieldError('latitude', 'tree-lat') ?>
            </div>
            <div class="field">
                <label class="field__label" for="tree-lng"><?= $label('longitude') ?></label>
                <input class="input" type="number" id="tree-lng" name="longitude" value="<?= $e(str_replace(',', '.', $old['longitude'])) ?>" step="any" min="-180" max="180" inputmode="decimal" placeholder="<?= $t('collection.form.lngPlaceholder') ?>" data-label="<?= $label('longitude') ?>" data-msg="<?= $t('collection.errors.longitude') ?>" data-coordinate<?= $invalid('longitude', 'tree-lng') ?>>
                <?= $fieldError('longitude', 'tree-lng') ?>
            </div>
        </div>
        <div class="treeform-locate" data-locate>
            <button type="button" class="btn btn--secondary" data-locate-button>
                <span class="ms" aria-hidden="true">my_location</span>
                <?= $t('collection.form.locate') ?>
            </button>
            <p class="treeform-hint treeform-locate__status" role="status" aria-live="polite" data-locate-status></p>
        </div>
    </fieldset>

    <div class="field">
        <label class="field__label" for="tree-photo" id="tree-photo-label"><?= $editTree === null ? $label('photo') : $t('collection.form.newPhoto') ?> <?= $optional ?></label>
        <?php /* Ramka ma stałe miejsce: podgląd z tree-new.js nakłada się na obecne zdjęcie (albo ikonę) i nic nie przesuwa. */ ?>
        <div class="treeform-photo<?= $editTree === null ? ' treeform-photo--new' : '' ?>" data-photo>
            <div class="treeform-photo__slot">
                <label class="treeform-photo__frame" for="tree-photo" data-photo-frame data-vt="tree-<?= $editTree === null ? 'new' : (int) $editTree['id'] ?>" data-preview-alt="<?= $t('clinic.scanner.previewAlt') ?>">
                    <?php if ($editTree === null): ?>
                        <span class="ms" aria-hidden="true">add_photo_alternate</span>
                    <?php else: ?>
                        <img src="<?= $e($editTree['image']) ?>" alt="<?= $t('collection.specimen.photos.photoLabel', ['name' => $editTree['name']]) ?>" width="112" height="112">
                    <?php endif; ?>
                </label>
                <button type="button" class="treeform-photo__remove" aria-label="<?= $t('collection.specimen.photos.deletePhoto') ?>" data-photo-remove>
                    <span class="ms" aria-hidden="true">delete</span>
                </button>
            </div>
            <input class="input treeform-file" type="file" id="tree-photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-labelledby="tree-photo-label" aria-describedby="tree-photo-hint<?= isset($errors['photo']) ? ' tree-photo-error' : '' ?>"<?= isset($errors['photo']) ? ' aria-invalid="true"' : '' ?> data-tree-photo>
            <p class="treeform-hint" id="tree-photo-hint"><?= $t('collection.form.photoHint') ?> <?= $t($editTree === null ? 'collection.form.photoHintNew' : 'collection.form.photoHintEdit') ?></p>
        </div>
        <?= $fieldError('photo', 'tree-photo') ?>
    </div>

    <div class="treeform-actions">
        <button type="submit" class="btn btn--primary"><?= $t($editTree === null ? 'collection.form.submitNew' : 'collection.form.submitEdit') ?></button>
        <a href="<?= $e($backUrl) ?>" class="btn btn--ghost"><?= $t('collection.form.cancel') ?></a>
    </div>
</form>
