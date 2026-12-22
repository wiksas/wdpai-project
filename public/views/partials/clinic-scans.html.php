<?php
/**
 * Lista ostatnich skanów użytkownika. Wymaga: $scans (najnowsze pierwsze), $treeNames (id => nazwa okazu), $e.
 * Odświeżana przez clinic.js po zapisie skanu (podmiana [data-scans-list]).
 */
use App\Controllers\ClinicController;
use App\Support\PolishDate;

$scanLevels = $translator->group('clinic.levels');
$scanParts = $translator->group('clinic.parts');
?>
<div class="clinic-scans" data-scans-list>
    <?php if ($scans !== []): ?>
        <ul class="clinic-scans__list">
            <?php foreach ($scans as $scanIndex => $scan): ?>
                <?php $scanLevel = (string) ($scan['level'] ?? 'watch'); ?>
                <?php $scanDiagnosis = is_array($scan['diagnosis'] ?? null) ? $scan['diagnosis'] : null; ?>
                <li>
                    <a href="/clinic/scans/<?= $e($scan['id']) ?>" class="clinic-scans__item">
                        <img class="clinic-scans__thumb" data-vt="scan-<?= $e($scan['id']) ?>" src="/media/<?= $e($scan['file']) ?>" alt="" width="320" height="240" loading="lazy">
                        <?php /* Zdjęcie stoi na pasku kondycji, tak jak okaz w kolekcji na pasku wilgotności. */ ?>
                        <span class="clinic-scans__bar" aria-hidden="true"><span class="progress__bar <?= in_array($scanLevel, ['warning', 'critical'], true) ? 'progress__bar--terra' : 'progress__bar--green' ?>" style="--value: <?= (int) $scan['vitality'] ?>%"></span></span>
                        <span class="clinic-scans__text">
                            <span class="clinic-scans__title"><?= $e(ClinicController::scanTitle($scan, $translator)) ?></span>
                            <span class="clinic-scans__meta">
                                <?= $e($scanParts[$scan['part'] ?? ''] ?? $scanParts['photo']) ?>, <?= $e(PolishDate::ago((int) $scan['at'])) ?>
                            </span>
                            <?php if (isset($scan['treeId'], $treeNames[(int) $scan['treeId']])): ?>
                                <span class="clinic-scans__tree"><span class="ms" aria-hidden="true">spa</span><?= $e($treeNames[(int) $scan['treeId']]) ?></span>
                            <?php endif; ?>
                            <?php if ((int) $scan['vitality'] > 0): ?>
                                <span class="clinic-scans__score clinic-scans__score--<?= $e($scanLevel) ?>"><?= $scanDiagnosis !== null ? $t('clinic.history.condition') : $t('clinic.history.colourIndex') ?> <?= (int) $scan['vitality'] ?>/100, <?= $e($scanLevels[$scanLevel] ?? '') ?></span>
                            <?php endif; ?>
                            <?php /* Najnowszy skan jest duży i od razu mówi, co zrobić; starsze tylko pokazują postęp. */ ?>
                            <?php if ($scanIndex === 0 && ($scanDiagnosis['summary'] ?? '') !== ''): ?>
                                <span class="clinic-scans__summary"><?= $e($scanDiagnosis['summary']) ?></span>
                                <?php foreach (array_slice((array) ($scanDiagnosis['actions'] ?? []), 0, 3) as $scanStep): ?>
                                    <span class="clinic-scans__step"><span class="ms" aria-hidden="true">check</span><?= $e($scanStep) ?></span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </span>
                        <span class="visually-hidden"><?= $t('clinic.history.open') ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="clinic-scans__empty" data-scans-empty><?= $t('clinic.history.empty') ?></p>
    <?php endif; ?>
</div>
