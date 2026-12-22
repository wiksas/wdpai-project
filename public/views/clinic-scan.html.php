<?php
$layout = 'app';
$mainClass = 'clinic clinic-scan-page';
$pageStyles = ['clinic'];
$pageScripts = ['clinic-scan'];

use App\Controllers\ClinicController;
use App\Service\PlantVision;
use App\Support\PolishDate;

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$levels = $translator->group('clinic.levels');
$parts = $translator->group('clinic.parts');
$progressIcons = ['improved' => 'trending_up', 'worse' => 'trending_down', 'unchanged' => 'trending_flat'];
$date = static fn (int $timestamp): string => PolishDate::dayMonthYear(PolishDate::now()->setTimestamp($timestamp));

$d = is_array($scan['diagnosis'] ?? null) ? $scan['diagnosis'] : null;
$visible = $d !== null && ($d['plantVisible'] ?? false) === true;
$level = (string) ($scan['level'] ?? 'watch');
$photoUrl = '/media/' . $scan['file'];
$scanUrl = '/clinic/scans/' . $scan['id'];
$note = (string) ($scan['note'] ?? '');
$treeName = $tree !== null ? (string) $tree['name'] : '';
$title = ClinicController::scanTitle($scan, $translator);
?>


<a class="clinic-scan__back" href="/clinic#clinic-history-title">
    <span class="ms" aria-hidden="true">arrow_back</span>
    <?= $t('clinic.scan.back') ?>
</a>

<header class="clinic-head" data-scan-head>
    <p class="eyebrow"><?= $t('clinic.scan.eyebrow') ?></p>
    <h1 class="clinic-head__title"><?= $e($title) ?></h1>
    <p class="clinic-head__lead">
        <?= $t('clinic.scan.savedAt', ['part' => (string) ($parts[$scan['part'] ?? ''] ?? $parts['photo']), 'date' => $date((int) $scan['at']), 'ago' => PolishDate::ago((int) $scan['at'])]) ?>
        <?php if ($tree !== null): ?>
            <?= $translator->html('clinic.scan.tree', ['link' => '<a href="/collection/' . (int) $tree['id'] . '">' . $e($treeName) . '</a>']) ?>
        <?php endif; ?>
        <?php if (isset($scan['reassessedAt'])): ?>
            <?= $t('clinic.scan.reassessedAt', ['ago' => PolishDate::ago((int) $scan['reassessedAt'])]) ?>
        <?php endif; ?>
    </p>
</header>

<div class="clinic-scan">
    <section class="clinic-card clinic-scan__photo" aria-label="<?= $t('clinic.scan.photoLabel') ?>">
        <div class="clinic-zoom" data-zoom>
            <a class="clinic-zoom__link" href="<?= $e($photoUrl) ?>" target="_blank" rel="noopener" data-zoom-link data-vt="scan-<?= $e($scan['id']) ?>">
                <img class="clinic-zoom__img" src="<?= $e($photoUrl) ?>" alt="<?= $t('clinic.scan.photoAlt') ?>" width="640" height="640" data-zoom-img>
                <span class="clinic-scanline" aria-hidden="true"></span>
                <span class="visually-hidden"><?= $t('clinic.scan.newTab') ?></span>
            </a>
            <div class="clinic-zoom__tools" data-zoom-tools hidden>
                <button type="button" class="clinic-zoom__btn" data-zoom-out aria-label="<?= $t('clinic.scan.zoomOut') ?>"><span class="ms" aria-hidden="true">remove</span></button>
                <span class="clinic-zoom__level" data-zoom-level aria-live="polite">100%</span>
                <button type="button" class="clinic-zoom__btn" data-zoom-in aria-label="<?= $t('clinic.scan.zoomIn') ?>"><span class="ms" aria-hidden="true">add</span></button>
                <button type="button" class="clinic-zoom__btn" data-zoom-reset aria-label="<?= $t('clinic.scan.zoomReset') ?>"><span class="ms" aria-hidden="true">fit_screen</span></button>
            </div>
        </div>
        <p class="clinic-zoom__hint" data-zoom-hint><?= $t('clinic.scan.zoomHint') ?></p>
    </section>

    <section class="clinic-card clinic-scan__result" aria-labelledby="clinic-scan-cause" data-scan-result-box>
        <?php if ($d === null): ?>
            <div class="clinic-result" data-level="<?= $e($level) ?>">
                <p class="clinic-result__confidence"><?= $t('clinic.scan.colourOnly', ['vitality' => (int) $scan['vitality'], 'level' => (string) ($levels[$level] ?? '')]) ?></p>
                <h2 class="clinic-result__cause" id="clinic-scan-cause"><?= $e($title) ?></h2>
                <p class="clinic-result__summary"><?= $t('clinic.scan.colourOnlyText') ?></p>
            </div>
        <?php elseif (!$visible): ?>
            <div class="clinic-result" data-level="watch">
                <h2 class="clinic-result__cause" id="clinic-scan-cause"><?= $t('clinic.flash.noPlantTitle') ?></h2>
                <p class="clinic-result__summary"><?= $e($d['summary'] ?? '') ?> <?= $t('clinic.scan.noPlantHint') ?></p>
            </div>
        <?php else: ?>
            <div class="clinic-result" data-level="<?= $e($d['condition'] ?? $level) ?>">
                <p class="clinic-result__confidence">
                    <?= $t('clinic.scan.confidence', ['confidence' => PlantVision::confidenceLabel((string) ($d['confidence'] ?? 'low'), $translator), 'vitality' => (int) $d['vitality'], 'level' => (string) ($levels[$d['condition'] ?? $level] ?? '')]) ?>
                </p>
                <h2 class="clinic-result__cause" id="clinic-scan-cause"><?= $e(PlantVision::causeLabel((string) $d['cause'], $translator)) ?></h2>
                <p class="clinic-result__summary"><?= $e($d['summary'] ?? '') ?></p>

                <?php if (is_array($d['progress'] ?? null)): ?>
                    <div class="clinic-scan__progress is-<?= $e($d['progress']['status']) ?>">
                        <p class="clinic-scan__progress-title">
                            <span class="ms" aria-hidden="true"><?= $e($progressIcons[$d['progress']['status']] ?? 'trending_flat') ?></span>
                            <?= $t('clinic.scan.progress', ['label' => (string) $d['progress']['label']]) ?>
                        </p>
                        <p class="clinic-scan__progress-text"><?= $e($d['progress']['text']) ?></p>
                    </div>
                <?php endif; ?>

                <div class="clinic-result__cols">
                    <div>
                        <h3 class="clinic-result__heading"><?= $t('clinic.result.observations') ?></h3>
                        <ul class="clinic-result__list">
                            <?php foreach (($d['observations'] ?? []) as $observation): ?>
                                <li><?= $e($observation) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div>
                        <h3 class="clinic-result__heading"><?= $t('clinic.result.actions') ?></h3>
                        <ol class="clinic-result__list clinic-result__list--steps">
                            <?php foreach (($d['actions'] ?? []) as $action): ?>
                                <li><?= $e($action) ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </div>

                <?php if (($d['noteHints'] ?? []) !== []): ?>
                    <div>
                        <h3 class="clinic-result__heading"><?= $t('clinic.result.noteHints') ?></h3>
                        <ul class="clinic-result__list">
                            <?php foreach ($d['noteHints'] as $hint): ?>
                                <li><?= $e($hint) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (($d['verify'] ?? '') !== ''): ?>
                    <p class="clinic-result__verify"><strong><?= $t('clinic.result.verify') ?></strong> <?= $e($d['verify']) ?></p>
                <?php endif; ?>

                <?php if (($d['actions'] ?? []) !== []): ?>
                    <?php if ($scan['scheduled'] ?? false): ?>
                        <a href="/schedule" class="btn btn--tonal clinic-result__schedule is-done">
                            <span class="ms" aria-hidden="true">check</span>
                            <?= $t('clinic.result.scheduled') ?>
                        </a>
                    <?php else: ?>
                        <form action="/clinic/protocol" method="post" class="clinic-scan__schedule">
                            <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                            <input type="hidden" name="label" value="<?= $e($treeName !== '' ? $treeName : $translator->t('clinic.scan.labelFallback')) ?>">
                            <input type="hidden" name="scan" value="<?= $e($scan['id']) ?>">
                            <?php if ($tree !== null): ?>
                                <input type="hidden" name="tree" value="<?= (int) $tree['id'] ?>">
                            <?php endif; ?>
                            <?php foreach ($d['actions'] as $action): ?>
                                <input type="hidden" name="steps[]" value="<?= $e($action) ?>">
                            <?php endforeach; ?>
                            <button type="submit" class="btn btn--tonal clinic-result__schedule">
                                <span class="ms" aria-hidden="true">event_available</span>
                                <?= $t('clinic.result.schedule') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($note !== ''): ?>
            <p class="clinic-scan__note"><strong><?= $t('clinic.scan.yourNote') ?></strong> <?= $e($note) ?></p>
        <?php endif; ?>
    </section>

    <section class="clinic-card clinic-scan__actions" aria-labelledby="clinic-scan-actions-title">
        <h2 class="clinic-card__title" id="clinic-scan-actions-title"><?= $t('clinic.scan.reassessTitle') ?></h2>
        <p class="clinic-card__note"><?= $t('clinic.scan.reassessNote') ?></p>

        <form class="clinic-scan__form" action="<?= $e($scanUrl) ?>/reassess" method="post" data-reassess-form>
            <?php include __DIR__ . '/partials/csrf.html.php'; ?>
            <div class="field">
                <label class="field__label" for="scan-note"><?= $t('clinic.scanner.noteLabel') ?></label>
                <textarea class="textarea" id="scan-note" name="note" rows="4" maxlength="<?= (int) $maxNote ?>" placeholder="<?= $t('clinic.scanner.notePlaceholder') ?>"><?= $e($note) ?></textarea>
            </div>
            <button type="submit" class="btn btn--primary" data-reassess-button>
                <span class="ms" aria-hidden="true">refresh</span>
                <?= $t('clinic.scan.reassess') ?>
            </button>
            <p class="clinic-scan__status" role="status" aria-live="polite" data-reassess-status hidden><?= $t('clinic.scan.reassessStatus') ?></p>
        </form>

        <details class="clinic-scan__delete">
            <summary><?= $t('clinic.scan.delete') ?></summary>
            <p><?= $t('clinic.scan.deleteText') ?></p>
            <form action="<?= $e($scanUrl) ?>/delete" method="post" data-delete-form>
                <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                <button type="submit" class="btn btn--tonal clinic-scan__delete-button">
                    <span class="ms" aria-hidden="true">delete</span>
                    <?= $t('clinic.scan.deleteConfirm') ?>
                </button>
            </form>
        </details>
    </section>
</div>
