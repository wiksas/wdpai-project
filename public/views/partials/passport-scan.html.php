<?php
/**
 * Skan kondycji okazu: wybór zdjęcia, ostatni wynik z krokami i postępami względem poprzedniego skanu, historia skanów.
 * Wymaga: $tree, $treeUrl, $treeScans (najnowszy pierwszy), $photos, $e. Odświeżana przez specimen.js ([data-passport-scan]).
 */
use App\Controllers\ClinicController;
use App\Service\PlantVision;
use App\Support\PolishDate;

$latest = $treeScans[0] ?? null;
$older = array_slice($treeScans, 1, 5);
$scanDate = static fn (int $timestamp): string => PolishDate::dayMonthYear(PolishDate::now()->setTimestamp($timestamp));
$progressIcons = ['improved' => 'trending_up', 'worse' => 'trending_down', 'unchanged' => 'trending_flat'];
// Najnowsze zdjęcie (bez filmów, których skaner nie ocenia).
$latestPhoto = current(array_filter($photos, static fn (array $photo): bool => !\App\Service\MediaStorage::isVideo((string) $photo['file']))) ?: null;
?>
<section class="passport-scan" id="passport-scan" aria-labelledby="passport-scan-title" data-passport-scan>
    <header class="passport-section-header">
        <h2 class="passport-section-header__title" id="passport-scan-title"><?= $t('collection.scan.title') ?></h2>
        <?php if ($treeScans !== []): ?>
            <span class="passport-section-header__count"><?= $t('collection.scan.count', ['count' => count($treeScans)]) ?></span>
        <?php endif; ?>
    </header>

    <p class="passport-scan__lead"><?= $t('collection.scan.lead') ?></p>

    <form class="passport-scan__form" action="<?= $treeUrl ?>/scan" method="POST" enctype="multipart/form-data" data-scan-form>
        <?php include __DIR__ . '/csrf.html.php'; ?>
        <div class="field passport-scan__note">
            <label class="field__label" for="passport-scan-note"><?= $t('collection.scan.noteLabel') ?></label>
            <textarea class="textarea" id="passport-scan-note" name="note" rows="3" maxlength="500" placeholder="<?= $t('collection.scan.notePlaceholder') ?>"></textarea>
        </div>
        <label class="btn passport-upload__label" for="passport-scan-photo">
            <span class="ms" aria-hidden="true">center_focus_strong</span>
            <?= $t('collection.scan.pick') ?>
        </label>
        <input class="visually-hidden" id="passport-scan-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-scan-input required>
        <button type="submit" class="btn passport-scan__send"><?= $t('collection.scan.send') ?></button>
        <?php if ($latestPhoto !== null): ?>
            <button type="submit" class="btn passport-scan__latest" name="photo_id" value="<?= $e($latestPhoto['id']) ?>" formnovalidate data-scan-existing>
                <?= $t('collection.scan.latest', ['date' => $scanDate((int) $latestPhoto['at'])]) ?>
            </button>
        <?php endif; ?>
    </form>

    <div class="passport-scan__status" role="status" aria-live="polite" data-scan-status hidden><?= $t('collection.scan.status') ?></div>

    <?php if ($latest !== null): ?>
        <?php $d = is_array($latest['diagnosis'] ?? null) ? $latest['diagnosis'] : []; ?>
        <article class="passport-scan__result" data-level="<?= $e($d['condition'] ?? 'watch') ?>">
            <p class="passport-scan__when">
                <?= $t('collection.scan.when', ['scan' => $scanDate((int) $latest['at']), 'photo' => $scanDate((int) ($latest['photoAt'] ?? $latest['at']))]) ?>
            </p>

            <?php if (!($d['plantVisible'] ?? false)): ?>
                <h3 class="passport-scan__cause"><?= $t('collection.scan.noPlant') ?></h3>
                <p class="passport-scan__summary"><?= $e($d['summary'] ?? '') ?> <?= $t('collection.scan.noPlantHint') ?></p>
            <?php else: ?>
                <p class="passport-scan__confidence"><?= $t('collection.scan.confidence', ['confidence' => PlantVision::confidenceLabel($d['confidence'] ?? 'low', $translator), 'vitality' => (int) $d['vitality']]) ?></p>
                <h3 class="passport-scan__cause"><?= $e(PlantVision::causeLabel($d['cause'] ?? 'unclear', $translator)) ?></h3>
                <p class="passport-scan__summary"><?= $e($d['summary'] ?? '') ?></p>

                <?php if (is_array($d['progress'] ?? null)): ?>
                    <?php $progress = $d['progress']; ?>
                    <div class="passport-scan__progress is-<?= $e($progress['status']) ?>">
                        <p class="passport-scan__progress-title">
                            <span class="ms" aria-hidden="true"><?= $e($progressIcons[$progress['status']] ?? 'trending_flat') ?></span>
                            <?= $t('collection.scan.progress', ['label' => (string) $progress['label']]) ?>
                        </p>
                        <p class="passport-scan__progress-text"><?= $e($progress['text']) ?></p>
                    </div>
                <?php else: ?>
                    <p class="passport-scan__progress-note"><?= $t('collection.scan.first') ?></p>
                <?php endif; ?>

                <div class="passport-scan__cols">
                    <div>
                        <h4 class="passport-scan__heading"><?= $t('collection.scan.seen') ?></h4>
                        <ul class="passport-scan__list">
                            <?php foreach (($d['observations'] ?? []) as $observation): ?>
                                <li><?= $e($observation) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div>
                        <h4 class="passport-scan__heading"><?= $t('collection.scan.todo') ?></h4>
                        <ol class="passport-scan__list passport-scan__list--steps">
                            <?php foreach (($d['actions'] ?? []) as $action): ?>
                                <li><?= $e($action) ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </div>

                <?php if (($d['verify'] ?? '') !== ''): ?>
                    <p class="passport-scan__verify"><strong><?= $t('collection.scan.verify') ?></strong> <?= $e($d['verify']) ?></p>
                <?php endif; ?>

                <?php if (($d['actions'] ?? []) !== []): ?>
                    <?php if ($latest['scheduled'] ?? false): ?>
                        <a href="/schedule" class="btn btn--tonal passport-scan__schedule is-done">
                            <span class="ms" aria-hidden="true">check</span>
                            <?= $t('collection.scan.scheduled') ?>
                        </a>
                    <?php else: ?>
                        <form action="/clinic/protocol" method="POST" class="passport-scan__schedule-form" data-scan-schedule>
                            <?php include __DIR__ . '/csrf.html.php'; ?>
                            <input type="hidden" name="label" value="<?= $e($tree['name']) ?>">
                            <input type="hidden" name="scan" value="<?= $e($latest['id']) ?>">
                            <input type="hidden" name="tree" value="<?= (int) $tree['id'] ?>">
                            <input type="hidden" name="_back" value="<?= $treeUrl ?>#passport-scan">
                            <?php foreach ($d['actions'] as $action): ?>
                                <input type="hidden" name="steps[]" value="<?= $e($action) ?>">
                            <?php endforeach; ?>
                            <button type="submit" class="btn btn--tonal passport-scan__schedule">
                                <span class="ms" aria-hidden="true">event_available</span>
                                <?= $t('collection.scan.addSteps') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </article>

        <?php if ($older !== []): ?>
            <h3 class="passport-scan__heading passport-scan__heading--history"><?= $t('collection.scan.older') ?></h3>
            <ul class="passport-scan__history">
                <?php foreach ($older as $scan): ?>
                    <?php $sd = is_array($scan['diagnosis'] ?? null) ? $scan['diagnosis'] : []; ?>
                    <li class="passport-scan__past">
                        <img src="/media/<?= $e($scan['file']) ?>" alt="" width="48" height="48" loading="lazy">
                        <div>
                            <p class="passport-scan__past-title"><?= $e(ClinicController::scanTitle($scan, $translator)) ?></p>
                            <?php
                            $meta = [$scanDate((int) ($scan['photoAt'] ?? $scan['at']))];
                            if ((int) $scan['vitality'] > 0) {
                                $meta[] = $translator->t('collection.scan.pastVitality', ['vitality' => (int) $scan['vitality']]);
                            }
                            if (is_array($sd['progress'] ?? null)) {
                                $meta[] = mb_strtolower($sd['progress']['label']);
                            }
                            ?>
                            <p class="passport-scan__past-meta"><?= $e(implode(', ', $meta)) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php else: ?>
        <p class="passport-empty"><?= $t('collection.scan.empty') ?></p>
    <?php endif; ?>
</section>
