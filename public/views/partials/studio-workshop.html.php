<?php
/**
 * Warsztat Studia: wybór drzewka z kolekcji, model 3D ze zdjęcia, wskazówki i plan (public/js/studio-workshop.js).
 *
 * @var list<array<string, mixed>> $trees
 * @var array<string, mixed>|null $tree
 * @var array<string, mixed>|null $workshop
 */
$goals = ['chokkan' => 'Chokkan', 'moyogi' => 'Moyogi', 'shakan' => 'Shakan', 'kengai' => 'Kengai', 'fukinagashi' => 'Fukinagashi', 'hokidachi' => 'Hokidachi', 'yose-ue' => 'Yose-ue'];
?>
<?php if ($tree === null || $workshop === null): ?>
    <section class="workshop-empty">
        <h2><?= $t('studio.workshop.empty_title') ?></h2>
        <p><?= $t('studio.workshop.empty_text') ?></p>
        <a href="/collection/new" class="btn btn--primary"><span class="ms" aria-hidden="true">add</span><?= $t('studio.workshop.empty_action') ?></a>
    </section>
<?php else: ?>
<section class="workshop" aria-label="<?= $t('studio.workshop.panel') ?>" data-workshop="<?= $e(json_encode($workshop, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) ?>">
    <nav class="workshop-trees" aria-label="<?= $t('studio.workshop.pick') ?>">
        <?php foreach ($trees as $item): ?>
            <a href="/studio?tree=<?= (int) $item['id'] ?>" class="workshop-tree<?= $item['active'] ? ' is-active' : '' ?>"<?= $item['active'] ? ' aria-current="true"' : '' ?>>
                <img src="<?= $e($item['image']) ?>" alt="" width="64" height="64">
                <span class="workshop-tree__name"><?= $e($item['name']) ?></span>
                <?php if ($item['shaped']): ?><span class="workshop-tree__state"><?= $t('studio.workshop.shaped') ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="workshop-bench">
        <div class="workshop-view">
            <div class="workshop-stage" data-stage data-tool="hand">
                <canvas class="workshop-stage__canvas" data-canvas role="img" aria-label="<?= $t('studio.workshop.canvas', ['name' => $tree['name']]) ?>"></canvas>
                <div class="workshop-stage__marks" data-marks role="group" aria-label="<?= $t('studio.workshop.marks') ?>"></div>

                <p class="workshop-stage__loading"><span class="ms" aria-hidden="true">photo_camera</span><?= $t('studio.workshop.loading') ?></p>
                <p class="workshop-stage__unsupported"><?= $t('studio.workshop.unsupported') ?></p>
                <noscript><p class="workshop-stage__noscript"><?= $t('studio.workshop.noscript') ?></p></noscript>

                <div class="workshop-tools" role="group" aria-label="<?= $t('studio.workshop.tools') ?>" data-no-drag>
                    <button type="button" class="workshop-tool" data-tool="hand" aria-pressed="true"><span class="ms" aria-hidden="true">gesture</span><span class="workshop-tool__text"><?= $t('studio.workshop.tool_hand') ?></span></button>
                    <button type="button" class="workshop-tool" data-tool="shears" aria-pressed="false"><span class="ms" aria-hidden="true">content_cut</span><span class="workshop-tool__text"><?= $t('studio.workshop.tool_shears') ?></span></button>
                    <button type="button" class="workshop-tool" data-select-trunk aria-pressed="false"><span class="ms" aria-hidden="true">park</span><span class="workshop-tool__text"><?= $t('studio.workshop.tool_trunk') ?></span></button>
                </div>

                <div class="workshop-history" data-no-drag>
                    <button type="button" class="workshop-icon" data-undo disabled aria-label="<?= $t('studio.workshop.undo') ?>" title="<?= $t('studio.workshop.undo') ?>"><span class="ms" aria-hidden="true">undo</span></button>
                    <button type="button" class="workshop-icon" data-redo disabled aria-label="<?= $t('studio.workshop.redo') ?>" title="<?= $t('studio.workshop.redo') ?>"><span class="ms" aria-hidden="true">redo</span></button>
                    <button type="button" class="workshop-icon" data-reset disabled aria-label="<?= $t('studio.workshop.reset') ?>" title="<?= $t('studio.workshop.reset') ?>"><span class="ms" aria-hidden="true">restart_alt</span></button>
                </div>

                <figure class="workshop-inset" data-no-drag>
                    <img src="<?= $e($workshop['photos'][0]) ?>" alt="<?= $t('studio.workshop.photo_alt', ['name' => $tree['name']]) ?>" data-inset>
                    <button type="button" class="workshop-inset__button" data-fit><span class="ms" aria-hidden="true">tune</span><span class="workshop-inset__text"><?= $t('studio.workshop.fit') ?></span></button>
                </figure>

                <div class="workshop-camera" role="group" aria-label="<?= $t('studio.workshop.camera') ?>" data-no-drag>
                    <?php foreach (['front', 'side', 'top'] as $side): ?>
                        <button type="button" class="workshop-icon workshop-icon--text" data-<?= $side ?>><?= $t('studio.workshop.view_' . $side) ?></button>
                    <?php endforeach; ?>
                    <?php foreach (['further' => 'remove', 'closer' => 'add'] as $action => $icon): ?>
                        <button type="button" class="workshop-icon" data-<?= $action ?> aria-label="<?= $t('studio.workshop.view_' . $action) ?>" title="<?= $t('studio.workshop.view_' . $action) ?>"><span class="ms" aria-hidden="true"><?= $icon ?></span></button>
                    <?php endforeach; ?>
                </div>

                <div class="workshop-fit" data-fitting data-no-drag hidden>
                    <div class="workshop-fit__photo">
                        <img src="" alt="" data-fit-photo>
                        <svg class="workshop-fit__board" data-fit-board role="group" aria-label="<?= $t('studio.workshop.fit_board') ?>"></svg>
                    </div>
                    <div class="workshop-fit__side">
                        <h2 class="workshop-fit__title" tabindex="-1" data-fit-title><?= $t('studio.workshop.fit_title') ?></h2>
                        <p data-fit-text><?= $t('studio.js.workshop.fit_text') ?></p>
                        <label class="workshop-switch"><input type="checkbox" data-fit-bare><span><?= $t('studio.workshop.fit_bare') ?></span></label>
                        <label class="workshop-range">
                            <span><?= $t('studio.workshop.fit_width') ?></span>
                            <input class="studio-range__input" type="range" min="10" max="200" step="1" data-range-width>
                        </label>
                        <div class="workshop-fit__row">
                            <button type="button" class="btn btn--secondary btn--sm" data-fit-add><span class="ms" aria-hidden="true">add</span><span><?= $t('studio.js.workshop.fit_add') ?></span></button>
                            <button type="button" class="btn btn--secondary btn--sm" data-fit-remove><span class="ms" aria-hidden="true">delete</span><span><?= $t('studio.js.workshop.fit_remove') ?></span></button>
                            <button type="button" class="btn btn--ghost btn--sm" data-fit-auto><?= $t('studio.workshop.fit_auto') ?></button>
                        </div>
                        <div class="workshop-fit__row">
                            <button type="button" class="btn btn--primary" data-fit-build><?= $t('studio.workshop.fit_build') ?></button>
                            <button type="button" class="btn btn--ghost" data-fit-cancel><?= $t('studio.workshop.fit_cancel') ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="workshop-below">
                <p class="workshop-help" data-help><?= $t('studio.js.workshop.help_hand') ?></p>
                <p class="workshop-status" role="status" data-status></p>
            </div>

            <?php if (count($workshop['photos']) > 1): ?>
                <div class="workshop-photos" role="group" aria-label="<?= $t('studio.workshop.photos') ?>">
                    <span class="studio-label"><?= $t('studio.workshop.photos') ?></span>
                    <?php foreach ($workshop['photos'] as $index => $url): ?>
                        <button type="button" class="workshop-photo" data-photo="<?= $e($url) ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>" aria-label="<?= $t('studio.workshop.photo', ['number' => $index + 1]) ?>"><img src="<?= $e($url) ?>" alt="" width="64" height="64" loading="lazy"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="workshop-note" data-default-photo hidden><span class="ms" aria-hidden="true">photo_camera</span><span><?= $t('studio.workshop.default_photo') ?> <a href="/collection/<?= (int) $tree['id'] ?>#passport-photos-title"><?= $t('studio.workshop.default_photo_link') ?></a></span></p>
        </div>

        <div class="workshop-panel">
            <section class="workshop-card" data-branch-panel data-mode="none" aria-labelledby="workshop-branch-title">
                <h2 class="workshop-card__title" id="workshop-branch-title" aria-live="polite" data-branch-title><?= $t('studio.js.workshop.choose') ?></h2>
                <p class="workshop-card__hint"><?= $t('studio.workshop.choose_hint') ?></p>
                <div class="workshop-controls workshop-controls--branch">
                    <?php foreach (['angle' => [-90, 90], 'turn' => [-60, 60], 'size' => [35, 100], 'density' => [40, 100]] as $name => [$min, $max]): ?>
                        <label class="workshop-range workshop-range--<?= $name ?>">
                            <span><?= $t('studio.workshop.range_' . $name) ?></span>
                            <output data-output="<?= $name ?>"></output>
                            <input class="studio-range__input" type="range" min="<?= $min ?>" max="<?= $max ?>" step="1" value="<?= $max ?>" data-range="<?= $name ?>">
                        </label>
                    <?php endforeach; ?>
                    <div class="workshop-controls__row">
                        <button type="button" class="btn btn--secondary btn--sm" data-cut aria-pressed="false"><span class="ms" aria-hidden="true">content_cut</span><span><?= $t('studio.js.workshop.cut') ?></span></button>
                        <button type="button" class="btn btn--secondary btn--sm" data-jin aria-pressed="false"><span class="ms" aria-hidden="true">brush</span><span><?= $t('studio.js.workshop.jin') ?></span></button>
                    </div>
                </div>
                <div class="workshop-controls workshop-controls--trunk">
                    <p class="workshop-card__text"><?= $t('studio.workshop.trunk_hint') ?></p>
                    <label class="workshop-range">
                        <span><?= $t('studio.workshop.range_lean') ?></span>
                        <output data-output="lean"></output>
                        <input class="studio-range__input" type="range" min="-30" max="30" step="1" value="0" data-range="lean">
                    </label>
                </div>
            </section>

            <section class="workshop-card" aria-labelledby="workshop-tips-title">
                <div class="workshop-card__head">
                    <h2 class="workshop-card__title" id="workshop-tips-title"><?= $t('studio.workshop.tips_title') ?></h2>
                    <label class="workshop-goal"><span><?= $t('studio.workshop.goal') ?></span>
                        <select data-style-goal>
                            <?php if (!isset($goals[$workshop['style']])): ?><option value="<?= $e($workshop['style']) ?>" selected><?= $e((string) $tree['style']) ?></option><?php endif; ?>
                            <?php foreach ($goals as $id => $name): ?>
                                <option value="<?= $id ?>"<?= $id === $workshop['style'] ? ' selected' : '' ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <ol class="workshop-tips" data-tips></ol>
                <p class="workshop-card__text" data-tips-empty hidden><?= $t('studio.workshop.tips_empty') ?></p>
                <button type="button" class="btn btn--secondary workshop-card__wide" data-propose hidden><span class="ms" aria-hidden="true">auto_fix_high</span><?= $t('studio.workshop.propose') ?></button>
            </section>

            <section class="workshop-card" aria-labelledby="workshop-plan-title">
                <h2 class="workshop-card__title" id="workshop-plan-title"><?= $t('studio.workshop.plan_title') ?></h2>
                <dl class="workshop-metrics">
                    <div><dt data-metric-label><?= $t('studio.js.workshop.foliage_left') ?></dt><dd data-metric="foliage">100%</dd></div>
                    <div><dt><?= $t('studio.workshop.balance') ?></dt><dd data-metric="balance"></dd></div>
                </dl>
                <p class="workshop-card__text" data-plan-empty><?= $t('studio.workshop.plan_empty') ?></p>
                <ol class="workshop-plan" data-plan></ol>
                <button type="button" class="btn btn--primary workshop-card__wide" data-schedule disabled><span class="ms" aria-hidden="true">event_available</span><?= $t('studio.workshop.schedule') ?></button>
            </section>
        </div>
    </div>

    <p class="workshop-note workshop-note--quiet"><?= $t('studio.workshop.disclaimer') ?></p>
</section>
<?php endif; ?>
