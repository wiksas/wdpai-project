<?php
/**
 * Formularz własnego zabiegu, wspólny dla harmonogramu i karty okazu (`POST /schedule/tasks`). Działa bez JS (<details>).
 * Style: css/pages/schedule-add.css, wysyłanie: schedule.js albo specimen.js, walidacja: form-validation.js.
 *
 * Wymaga: $addBack (adres powrotu bez JS), $addDate (DateTimeImmutable), $t, $e, $translator oraz jednego z dwóch:
 * - $addTrees: lista okazów do wyboru; dzień jest wtedy wybrany w tygodniu nad formularzem,
 * - $addTree: okaz, którego kartę widać; dzień wybiera się w formularzu.
 */
use App\Service\ScheduleService;
use App\Support\PolishDate;

$addTree ??= null;
$addIso = $addDate->format('Y-m-d');
?>
<details class="schedule-add" data-add>
    <summary class="schedule-add__toggle">
        <span class="ms" aria-hidden="true">add</span>
        <?= $t($addTree !== null ? 'schedule.add.toggle_tree' : 'schedule.add.toggle') ?>
    </summary>
    <form class="schedule-add__form" action="/schedule/tasks" method="POST" data-add-form data-validate data-error-class="schedule-add__error">
        <?php include __DIR__ . '/csrf.html.php'; ?>
        <input type="hidden" name="_back" value="<?= $e($addBack) ?>">
        <div class="schedule-add__summary" role="alert" tabindex="-1" data-error-summary data-lead="<?= $t('schedule.add.lead') ?>" hidden>
            <p class="schedule-add__summary-title" data-summary-title></p>
            <ul class="schedule-add__summary-list" data-summary-list></ul>
        </div>
        <?php if ($addTree !== null): ?>
            <input type="hidden" name="tree" value="<?= (int) $addTree['id'] ?>">
        <?php else: ?>
            <input type="hidden" name="date" value="<?= $e($addIso) ?>">
            <p class="schedule-add__hint"><?= $translator->html('schedule.add.day', ['date' => '<strong>' . $e(PolishDate::full($addDate)) . '</strong>']) ?></p>
            <?php if ($addTrees !== []): ?>
                <fieldset class="schedule-add__trees">
                    <legend class="field__label"><?= $t('schedule.add.tree_label') ?></legend>
                    <?php
                    $pickTrees = $addTrees;
                    $pickNone = $t('schedule.add.tree_none');
                    include __DIR__ . '/tree-picker.html.php';
                    ?>
                </fieldset>
            <?php endif; ?>
        <?php endif; ?>
        <div class="field">
            <label class="field__label" for="add-title"><?= $t('schedule.add.title_label') ?></label>
            <input class="input" id="add-title" name="title" type="text" maxlength="80" minlength="3" placeholder="<?= $t('schedule.add.title_placeholder') ?>" required data-msg="<?= $t('schedule.messages.title_length') ?>">
        </div>
        <div class="schedule-add__row">
            <div class="field">
                <label class="field__label" for="add-type"><?= $t('schedule.add.type_label') ?></label>
                <select class="select" id="add-type" name="type">
                    <?php foreach (array_keys(ScheduleService::TYPE_TONES) as $addType): ?>
                        <option value="<?= $e($addType) ?>"<?= $addType === ScheduleService::TYPE_CARE ? ' selected' : '' ?>><?= $t('schedule.types.' . $addType) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($addTree !== null): ?>
                <div class="field">
                    <label class="field__label" for="add-date"><?= $t('schedule.add.date_label') ?></label>
                    <input class="input" id="add-date" name="date" type="date" value="<?= $e($addIso) ?>" min="<?= $e($addIso) ?>" required data-msg="<?= $t('schedule.messages.date') ?>" data-msg-min="<?= $t('schedule.add.date_past') ?>">
                </div>
            <?php endif; ?>
            <div class="field">
                <label class="field__label" for="add-time"><?= $t('schedule.add.time_label') ?></label>
                <input class="input" id="add-time" name="time" type="time" data-label="<?= $t('schedule.add.time_field') ?>" data-msg-bad="<?= $t('schedule.add.time_bad') ?>">
            </div>
        </div>
        <div class="field">
            <label class="field__label" for="add-note"><?= $t('schedule.add.note_label') ?></label>
            <textarea class="textarea" id="add-note" name="note" rows="2" maxlength="240" placeholder="<?= $t('schedule.add.note_placeholder') ?>" data-label="<?= $t('schedule.add.note_field') ?>" data-msg="<?= $t('schedule.messages.note_type') ?>"></textarea>
        </div>
        <button type="submit" class="btn btn--primary btn--block"><?= $t('schedule.add.submit') ?></button>
    </form>
</details>
