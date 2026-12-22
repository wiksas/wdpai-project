<?php
$layout = 'app';
$mainClass = 'studio';
$pageStyles = ['studio'];
$pageScripts = ['studio'];

/**
 * Studio formowania. Symulator cięcia liczy tylko geometrię rysunku.
 *
 * @var list<array<string, mixed>> $styles
 * @var array<string, mixed> $style
 * @var list<array<string, mixed>> $speciesTabs
 * @var array<string, mixed> $calendar
 * @var string $monthName
 */
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

$months = $translator->group('studio.calendar.months');
$currentMonth = $calendar['currentMonth'];
$cellLabels = ['best' => $translator->t('studio.calendar.best'), 'possible' => $translator->t('studio.calendar.possible')];
$season = $calendar['season'];
$monthLabel = $lang === 'pl' ? mb_strtolower($monthName) : $monthName;

$techniques = [];
// Klucz to pozycja tekstu w katalogu; pierwsze na liście jest duże, więc ma zdjęcie w najwyższej rozdzielczości.
foreach ([2 => '/images/juniper-shari.webp', 0 => '/images/wiring-copper-branch-2.jpg', 1 => '/images/bonsai-table-scissors.jpg'] as $index => $image) {
    $techniques[] = ['image' => $image] + $translator->group('studio.cases.items.' . $index);
}
?>
<header class="studio-hero" aria-labelledby="studio-title">
    <p class="eyebrow"><?= $t('studio.hero.eyebrow') ?></p>
    <h1 class="studio-hero__title" id="studio-title"><?= $t('studio.hero.title') ?> <span class="term studio-hero__term">Zōkei <span lang="ja">造形</span></span></h1>
    <p class="studio-hero__lead"><?= $t('studio.hero.lead') ?></p>
    <nav class="studio-jump" aria-label="<?= $t('studio.hero.jump') ?>">
        <a href="#studio-styles-title"><?= $t('studio.hero.jump_styles') ?></a>
        <a href="#studio-calendar-title"><?= $t('studio.hero.jump_calendar') ?></a>
        <a href="#studio-wiring-title"><?= $t('studio.hero.jump_wiring') ?></a>
        <a href="#studio-simulator-title"><?= $t('studio.hero.jump_simulator') ?></a>
    </nav>
</header>

<section class="studio-section" aria-labelledby="studio-styles-title">
    <header class="studio-head">
        <h2 class="studio-head__title" id="studio-styles-title"><?= $t('studio.styles.title') ?></h2>
        <p class="studio-head__desc"><?= $t('studio.styles.desc') ?></p>
    </header>

    <ul class="studio-styles" aria-label="<?= $t('studio.styles.list') ?>">
        <?php foreach ($styles as $item): ?>
            <li>
                <a href="/studio?style=<?= $e($item['id']) ?>&amp;species=<?= $e($calendar['id']) ?>#studio-styles-title" class="studio-style<?= $item['active'] ? ' is-active' : '' ?>" data-style="<?= $e($item['id']) ?>"<?= $item['active'] ? ' aria-current="true"' : '' ?>>
                    <span class="studio-style__kanji" lang="ja"><?= $e($item['kanji']) ?></span>
                    <span class="studio-style__name"><?= $e($item['name']) ?></span>
                    <span class="studio-style__subtitle"><?= $e($item['subtitle']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <article class="studio-detail" aria-labelledby="studio-detail-title">
        <figure class="studio-detail__visual">
            <label class="studio-detail__toggle">
                <input type="checkbox" checked>
                <?= $t('studio.styles.toggle') ?>
            </label>
            <div class="studio-detail__stage"><?php include __DIR__ . '/partials/studio-diagram.html.php'; ?></div>
            <figcaption class="studio-detail__caption">
                <?= $t('studio.styles.caption', ['balance' => $style['balance'], 'note' => $style['note']]) ?>
            </figcaption>
        </figure>

        <div class="studio-detail__info">
            <p class="term studio-detail__term"><?= $e($style['name']) ?> <span lang="ja"><?= $e($style['kanji']) ?></span></p>
            <h3 class="studio-detail__title" id="studio-detail-title"><?= $e($style['title']) ?></h3>
            <p class="studio-detail__text"><?= $e($style['text']) ?></p>

            <dl class="studio-facts">
                <?php foreach ($style['metrics'] as $index => $metric): ?>
                    <div class="studio-facts__row">
                        <dt><span class="studio-facts__n" aria-hidden="true"><?= $index + 1 ?></span><?= $e($metric['label']) ?></dt>
                        <dd><?= $e($metric['value']) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>

            <div class="studio-detail__block">
                <h4 class="studio-label"><?= $t('studio.styles.species') ?></h4>
                <ul class="studio-species">
                    <?php foreach ($style['species'] as $name): ?>
                        <li><?= $e($name) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="studio-detail__block">
                <h4 class="studio-label"><?= $t('studio.styles.errors') ?></h4>
                <ul class="studio-errors">
                    <?php foreach ($style['errors'] as $error): ?>
                        <li><span class="term"><?= $e($error['term']) ?> <span lang="ja"><?= $e($error['kanji']) ?></span></span> <?= $e($error['text']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </article>
</section>

<section class="studio-section" aria-labelledby="studio-calendar-title">
    <header class="studio-head">
        <h2 class="studio-head__title" id="studio-calendar-title"><?= $t('studio.calendar.title') ?></h2>
        <nav class="studio-tabs" aria-label="<?= $t('studio.calendar.species') ?>">
            <?php foreach ($speciesTabs as $tab): ?>
                <a href="/studio?style=<?= $e($style['id']) ?>&amp;species=<?= $e($tab['id']) ?>#studio-calendar-title" class="studio-tabs__tab<?= $tab['active'] ? ' is-active' : '' ?>" data-species="<?= $e($tab['id']) ?>"<?= $tab['active'] ? ' aria-current="true"' : '' ?>><?= $e($tab['tab']) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

    <article class="studio-calendar" aria-labelledby="studio-species-title">
        <header class="studio-calendar__head">
            <div>
                <h3 class="studio-calendar__title" id="studio-species-title"><?= $e($calendar['title']) ?> <span class="studio-calendar__latin"><?= $e($calendar['latin']) ?></span></h3>
                <p class="studio-calendar__subtitle"><span class="term"><?= $e($calendar['jaName']) ?> <span lang="ja"><?= $e($calendar['jaKanji']) ?></span></span> <?= $e($calendar['subtitle']) ?></p>
            </div>
            <button type="button" class="btn btn--secondary btn--sm studio-calendar__print" data-print><span class="ms" aria-hidden="true">print</span><?= $t('studio.calendar.print') ?></button>
        </header>

        <div class="studio-season<?= $season['urgent'] ? ' is-urgent' : '' ?>">
            <span class="ms" aria-hidden="true"><?= $season['urgent'] ? 'warning' : 'event' ?></span>
            <p><strong><?= $t($season['urgent'] ? 'studio.calendar.warning' : 'studio.calendar.now', ['month' => $monthLabel, 'state' => $season['state']]) ?></strong> <?= $e($season['alert']) ?></p>
        </div>

        <div class="studio-gantt" role="region" aria-label="<?= $t('studio.calendar.chart') ?>" tabindex="0">
            <div class="studio-gantt__inner">
                <ol class="studio-gantt__months" aria-hidden="true">
                    <?php foreach ($months as $index => $month): ?>
                        <li<?= $index === $currentMonth ? ' class="is-current"' : '' ?>><?= $e($month) ?></li>
                    <?php endforeach; ?>
                </ol>
                <?php foreach ($calendar['rows'] as $row): ?>
                    <div class="studio-gantt__row">
                        <div class="studio-gantt__label">
                            <h4 class="studio-gantt__title"><?= $e($row['title']) ?></h4>
                            <span class="studio-gantt__note"><?= $e($row['note']) ?></span>
                        </div>
                        <ol class="studio-gantt__track">
                            <?php foreach ($months as $index => $month): ?>
                                <?php $variant = $row['cells'][$index] ?? 'none'; ?>
                                <li class="studio-gantt__cell studio-gantt__cell--<?= $e($variant) ?><?= $index === $currentMonth ? ' is-current' : '' ?>">
                                    <?php if (isset($cellLabels[$variant])): ?><span class="visually-hidden"><?= $t('studio.calendar.cell', ['month' => $month, 'label' => $cellLabels[$variant]]) ?></span><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <ul class="studio-legend" aria-label="<?= $t('studio.calendar.legend') ?>">
            <li><span class="studio-legend__swatch studio-gantt__cell--best" aria-hidden="true"></span><?= $t('studio.calendar.legend_best') ?></li>
            <li><span class="studio-legend__swatch studio-gantt__cell--possible" aria-hidden="true"></span><?= $t('studio.calendar.legend_possible') ?></li>
            <li><span class="studio-legend__swatch studio-legend__swatch--now" aria-hidden="true"></span><?= $t('studio.calendar.legend_now') ?></li>
        </ul>
    </article>
</section>

<section class="studio-section" aria-labelledby="studio-wiring-title">
    <header class="studio-head">
        <h2 class="studio-head__title" id="studio-wiring-title"><?= $t('studio.wiring.title') ?></h2>
        <p class="studio-head__desc"><?= $t('studio.wiring.desc') ?></p>
    </header>

    <div class="studio-wiring">
        <form class="studio-panel studio-calc" action="/studio" method="get" aria-labelledby="studio-calc-title" data-wire-calc>
            <h3 class="studio-panel__title" id="studio-calc-title"><?= $t('studio.wiring.calc_title') ?></h3>
            <p class="studio-panel__text"><?= $t('studio.wiring.calc_text') ?></p>

            <fieldset class="studio-calc__alloys">
                <legend class="studio-label"><?= $t('studio.wiring.material') ?></legend>
                <label class="studio-alloy">
                    <input type="radio" name="alloy" value="aluminium" checked>
                    <span class="studio-alloy__name"><?= $t('studio.wiring.aluminium') ?></span>
                    <span class="studio-alloy__hint"><?= $t('studio.wiring.aluminium_hint') ?></span>
                </label>
                <label class="studio-alloy">
                    <input type="radio" name="alloy" value="copper">
                    <span class="studio-alloy__name"><?= $t('studio.wiring.copper') ?></span>
                    <span class="studio-alloy__hint"><?= $t('studio.wiring.copper_hint') ?></span>
                </label>
            </fieldset>

            <div class="studio-range">
                <div class="studio-range__head">
                    <label for="studio-diameter" class="studio-label"><?= $t('studio.wiring.diameter') ?></label>
                    <output for="studio-diameter" class="studio-range__value" data-wire-output>12.0 mm</output>
                </div>
                <input class="studio-range__input" type="range" id="studio-diameter" name="diameter" min="2" max="35" step="0.5" value="12" data-wire-diameter>
                <div class="studio-range__scale" aria-hidden="true">
                    <span><?= $t('studio.wiring.scale_min') ?></span>
                    <span><?= $t('studio.wiring.scale_max') ?></span>
                </div>
            </div>

            <dl class="studio-result" aria-live="polite">
                <div class="studio-result__main">
                    <dt><?= $t('studio.wiring.wire') ?></dt>
                    <dd><span class="studio-result__size" data-wire-size>4.0 mm</span> <span data-wire-alloy><?= $t('studio.js.wire.aluminium') ?></span></dd>
                </div>
                <div class="studio-result__row">
                    <dt><?= $t('studio.wiring.check') ?></dt>
                    <dd data-wire-time><?= $t('studio.js.wire.time_medium') ?></dd>
                </div>
                <div class="studio-result__row">
                    <dt><?= $t('studio.wiring.anchor') ?></dt>
                    <dd data-wire-anchor><?= $t('studio.js.wire.anchor_trunk') ?></dd>
                </div>
            </dl>

            <p class="studio-note"><span class="ms" aria-hidden="true">content_cut</span><span><?= $t('studio.wiring.note') ?></span></p>
        </form>

        <article class="studio-panel studio-angle" aria-labelledby="studio-angle-title">
            <div class="studio-angle__head">
                <h3 class="studio-panel__title" id="studio-angle-title"><?= $t('studio.wiring.angle_title') ?></h3>
                <span class="studio-angle__status" data-angle-badge><?= $t('studio.js.angle.good', ['angle' => 45]) ?></span>
            </div>

            <svg class="studio-angle__diagram" viewBox="0 0 467 222" role="img" aria-label="<?= $t('studio.wiring.angle_diagram') ?>">
                <defs><clipPath id="studio-angle-clip"><rect x="45" y="88" width="377" height="48"/></clipPath></defs>
                <rect class="studio-svg-wood" x="45" y="88" width="377" height="48"/>
                <line class="studio-svg-edge" x1="45" y1="88" x2="422" y2="88"/>
                <line class="studio-svg-edge" x1="45" y1="136" x2="422" y2="136"/>
                <g class="studio-svg-wire-back" clip-path="url(#studio-angle-clip)" data-angle-under>
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <line x1="<?= 120 + 75 * $i ?>" y1="88" x2="<?= 146 + 75 * $i ?>" y2="136"/>
                    <?php endfor; ?>
                </g>
                <g class="studio-svg-wire" clip-path="url(#studio-angle-clip)" data-angle-wire>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <line x1="<?= 71 + 75 * $i ?>" y1="136" x2="<?= 120 + 75 * $i ?>" y2="88"/>
                    <?php endfor; ?>
                </g>
                <line class="studio-svg-measure" x1="195" y1="88" x2="243" y2="88" data-angle-measure/>
                <text x="219" y="79" text-anchor="middle" class="studio-svg-label" data-angle-label>45°</text>
                <text x="58" y="168" class="studio-svg-label studio-svg-label--muted"><?= $t('studio.wiring.branch') ?></text>
            </svg>

            <div class="studio-range">
                <div class="studio-range__head">
                    <label for="studio-angle" class="studio-label"><?= $t('studio.wiring.angle_label') ?></label>
                    <output for="studio-angle" class="studio-range__value" data-angle-output>45°</output>
                </div>
                <input class="studio-range__input" type="range" id="studio-angle" name="angle" min="15" max="75" step="1" value="45" data-angle-input>
                <div class="studio-range__scale" aria-hidden="true">
                    <span><?= $t('studio.wiring.scale_tight') ?></span>
                    <span>45°</span>
                    <span><?= $t('studio.wiring.scale_loose') ?></span>
                </div>
            </div>

            <p class="studio-note" data-angle-note><span class="ms" aria-hidden="true">check_circle</span><span><strong><?= $t('studio.js.angle.good_title') ?></strong> <?= $t('studio.js.angle.good_text') ?></span></p>
        </article>
    </div>
</section>

<section class="studio-section" aria-labelledby="studio-simulator-title">
    <header class="studio-head">
        <h2 class="studio-head__title" id="studio-simulator-title"><?= $t('studio.simulator.title') ?></h2>
        <p class="studio-head__desc"><?= $t('studio.simulator.desc') ?></p>
    </header>

    <article class="studio-sim" aria-label="<?= $t('studio.simulator.title') ?>">
        <div class="studio-sim__stage">
            <svg class="studio-sim__tree" viewBox="24 48 520 510" role="group" aria-label="<?= $t('studio.simulator.tree') ?>">
                <?= \App\Support\BonsaiArt::tree($simulator, 'simulator', true) ?>
                <line class="studio-svg-axis" x1="284" y1="120" x2="284" y2="438"/>
                <circle class="studio-svg-center" cx="284" cy="300" r="7" data-sim-center/>
                <g class="studio-sim__markers">
                    <?php foreach ($simulator['branches'] as $branchIndex => $branch): ?>
                        <?php foreach ($simulator['pads'] as $pad): ?>
                            <?php if (($pad['branch'] ?? null) === $branchIndex): ?>
                                <g class="studio-sim__marker" data-branch-toggle="<?= (int) $branch['group'] ?>" role="button" tabindex="0" aria-pressed="false" aria-label="<?= $t('studio.js.sim.mark', ['branch' => (int) $branch['group']]) ?>"><circle class="studio-sim__hit" cx="<?= $pad['cx'] ?>" cy="<?= $pad['cy'] ?>" r="36"/><circle cx="<?= $pad['cx'] ?>" cy="<?= $pad['cy'] ?>" r="14"/><text x="<?= $pad['cx'] ?>" y="<?= $pad['cy'] + 5 ?>"><?= (int) $branch['group'] ?></text></g>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </g>
            </svg>
            <p class="studio-sim__hint"><?= $t('studio.simulator.hint') ?></p>
        </div>

        <aside class="studio-sim__panel" aria-labelledby="studio-sim-result">
            <h3 class="studio-panel__title" id="studio-sim-result"><?= $t('studio.simulator.result') ?></h3>
            <dl class="studio-sim__metrics" aria-live="polite">
                <div>
                    <dt><?= $t('studio.simulator.foliage') ?></dt>
                    <dd data-sim-metric="foliage">100%</dd>
                </div>
                <div>
                    <dt><?= $t('studio.simulator.center') ?></dt>
                    <dd data-sim-metric="shift"><?= $t('studio.js.sim.on_axis') ?></dd>
                </div>
            </dl>
            <div class="progress studio-sim__bar" aria-hidden="true">
                <span class="progress__bar progress__bar--green" style="--value: 100%" data-sim-bar></span>
            </div>

            <p class="studio-sim__advice" data-sim-advice><?= $t('studio.js.sim.start') ?></p>

            <div class="studio-sim__buttons">
                <button type="button" class="btn btn--primary" data-sim-save disabled><span class="ms" aria-hidden="true">event_available</span><?= $t('studio.simulator.save') ?></button>
                <button type="button" class="btn btn--tonal" data-sim-jin aria-pressed="false" disabled><span class="ms" aria-hidden="true">brush</span><?= $t('studio.simulator.jin') ?></button>
                <button type="button" class="btn btn--ghost" data-sim-reset><span class="ms" aria-hidden="true">undo</span><?= $t('studio.simulator.reset') ?></button>
            </div>
        </aside>
    </article>
</section>

<section class="studio-section" aria-labelledby="studio-cases-title">
    <header class="studio-head">
        <h2 class="studio-head__title" id="studio-cases-title"><?= $t('studio.cases.title') ?></h2>
    </header>

    <div class="studio-cases">
        <?php foreach ($techniques as $index => $case): ?>
            <article class="studio-case<?= $index === 0 ? ' studio-case--lead' : '' ?>">
                <div class="studio-case__media">
                    <img src="<?= $e($case['image']) ?>" alt="<?= $e($case['alt']) ?>" loading="lazy" width="512" height="390">
                </div>
                <div class="studio-case__body">
                    <h3 class="studio-case__title"><?= $e($case['title']) ?></h3>
                    <p class="studio-case__text"><?= $e($case['text']) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
