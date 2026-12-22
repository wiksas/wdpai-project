<?php
$layout = 'app';
$mainClass = 'clinic';
$pageStyles = ['clinic'];
$pageScripts = ['clinic'];

$clinicGuide = [
    ['key' => 'pine', 'category' => 'conifer', 'image' => '/images/black-pine.webp', 'romaji' => 'Kuromatsu', 'kanji' => '黒松'],
    ['key' => 'maple', 'category' => 'deciduous', 'image' => '/images/japanese-maple.webp', 'romaji' => 'Momiji', 'kanji' => '紅葉'],
    ['key' => 'juniper', 'category' => 'conifer', 'image' => '/images/style-moyogi.webp', 'romaji' => 'Shimpaku', 'kanji' => '真柏'],
    ['key' => 'elm', 'category' => 'deciduous', 'image' => '/images/chinese-elm.webp', 'romaji' => '', 'kanji' => ''],
];
$clinicFilters = $translator->group('clinic.guide.filters');
$clinicProtocol = array_values($translator->group('clinic.protocol.steps'));
$clinicFaq = array_values($translator->group('clinic.consult.faq'));
$clinicExam = $translator->group('clinic.exam.parts');
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>


<header class="clinic-head">
    <p class="eyebrow"><?= $t('clinic.head.eyebrow') ?></p>
    <h1 class="clinic-head__title"><?= $t('clinic.head.title') ?></h1>
    <p class="clinic-head__lead"><?= $t('clinic.head.lead') ?></p>
</header>

<div class="clinic-work">
    <section class="clinic-card clinic-scanner" aria-labelledby="clinic-scanner-title">
        <h2 class="clinic-card__title" id="clinic-scanner-title"><?= $t('clinic.scanner.title') ?></h2>
        <p class="clinic-card__note"><?= $t('clinic.scanner.note') ?></p>

        <form class="clinic-scanner__form" action="/clinic/scans" method="post" enctype="multipart/form-data" data-scan-form>
            <?php include __DIR__ . '/partials/csrf.html.php'; ?>
            <fieldset class="clinic-parts">
                <legend class="clinic-parts__legend"><?= $t('clinic.scanner.treeLabel') ?></legend>
                <div class="clinic-patients">
                    <label class="clinic-patient">
                        <input class="clinic-patient__input" type="radio" name="tree" value="" data-scan-tree checked>
                        <span class="clinic-patient__photo clinic-patient__photo--none"><span class="ms" aria-hidden="true">potted_plant</span></span>
                        <span class="clinic-patient__name"><?= $t('clinic.scanner.treeNone') ?></span>
                    </label>
                    <?php foreach ($trees as $tree): ?>
                        <?php $isWeak = in_array($tree['status'], ['attention', 'critical'], true); ?>
                        <label class="clinic-patient">
                            <input class="clinic-patient__input" type="radio" name="tree" value="<?= (int) $tree['id'] ?>" data-scan-tree data-name="<?= $e($tree['name']) ?>">
                            <img class="clinic-patient__photo" src="<?= $e($tree['image']) ?>" alt="" width="96" height="96">
                            <span class="clinic-patient__name"><?= $e($tree['name']) ?></span>
                            <span class="clinic-patient__water<?= $isWeak ? ' is-weak' : '' ?>"><span class="ms" aria-hidden="true">water_drop</span><span class="visually-hidden"><?= $t('clinic.scanner.moisture') ?></span> <?= (int) $tree['moisture'] ?>%</span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="clinic-upload__hint"><?= $t('clinic.scanner.treeHint') ?></p>
            </fieldset>

            <fieldset class="clinic-parts">
                <legend class="clinic-parts__legend"><?= $t('clinic.scanner.partsLegend') ?></legend>
                <div class="clinic-parts__grid">
                    <label class="clinic-part">
                        <input class="clinic-part__input" type="radio" name="part" value="leaves" checked>
                        <span class="clinic-part__name"><?= $t('clinic.parts.leaves') ?></span>
                    </label>
                    <label class="clinic-part">
                        <input class="clinic-part__input" type="radio" name="part" value="bark">
                        <span class="clinic-part__name"><?= $t('clinic.parts.bark') ?></span>
                    </label>
                    <label class="clinic-part">
                        <input class="clinic-part__input" type="radio" name="part" value="roots">
                        <span class="clinic-part__name"><?= $t('clinic.parts.roots') ?></span>
                    </label>
                    <label class="clinic-part">
                        <input class="clinic-part__input" type="radio" name="part" value="wiring">
                        <span class="clinic-part__name"><?= $t('clinic.parts.wiring') ?></span>
                    </label>
                </div>
            </fieldset>

            <div class="clinic-upload">
                <input class="visually-hidden" type="file" id="clinic-photo" name="photo" accept="image/jpeg,image/png,image/webp" data-scan-input required>
                <label class="clinic-upload__zone" for="clinic-photo" data-dropzone>
                    <span class="ms clinic-upload__icon" aria-hidden="true">add_photo_alternate</span>
                    <span class="clinic-upload__title"><?= $t('clinic.scanner.uploadTitle') ?></span>
                    <span class="clinic-upload__text"><?= $t('clinic.scanner.uploadText') ?></span>
                </label>

                <figure class="clinic-preview" data-scan-preview hidden>
                    <div class="clinic-preview__frame">
                        <img class="clinic-preview__img" data-scan-preview-img alt="<?= $t('clinic.scanner.previewAlt') ?>" width="512" height="512">
                        <span class="clinic-scanline" aria-hidden="true"></span>
                    </div>
                    <figcaption class="clinic-preview__caption" data-scan-summary aria-live="polite"></figcaption>
                </figure>

                <section class="clinic-result" data-scan-result aria-labelledby="clinic-result-cause" hidden>
                    <p class="clinic-result__confidence" data-result-confidence></p>
                    <h3 class="clinic-result__cause" id="clinic-result-cause" data-result-cause></h3>
                    <p class="clinic-result__summary" data-result-summary></p>
                    <div class="clinic-result__cols">
                        <div>
                            <h4 class="clinic-result__heading"><?= $t('clinic.result.observations') ?></h4>
                            <ul class="clinic-result__list" data-result-observations></ul>
                        </div>
                        <div>
                            <h4 class="clinic-result__heading"><?= $t('clinic.result.actions') ?></h4>
                            <ol class="clinic-result__list clinic-result__list--steps" data-result-actions></ol>
                        </div>
                    </div>
                    <div data-result-note-row hidden>
                        <h4 class="clinic-result__heading"><?= $t('clinic.result.noteHints') ?></h4>
                        <ul class="clinic-result__list" data-result-note-hints></ul>
                    </div>
                    <p class="clinic-result__verify" data-result-verify-row><strong><?= $t('clinic.result.verify') ?></strong> <span data-result-verify></span></p>
                    <button type="button" class="btn btn--tonal clinic-result__schedule" data-result-schedule>
                        <span class="ms" aria-hidden="true">event_available</span>
                        <span data-result-schedule-label><?= $t('clinic.result.schedule') ?></span>
                    </button>
                </section>

                <input type="hidden" name="level" value="watch" data-scan-level>
                <input type="hidden" name="vitality" value="0" data-scan-vitality>
                <input type="hidden" name="title" value="" data-scan-title>
                <input type="hidden" name="analysis" value="" data-scan-analysis>
                <div class="field clinic-scanner__note">
                    <label class="field__label" for="clinic-note"><?= $t('clinic.scanner.noteLabel') ?></label>
                    <textarea class="textarea" id="clinic-note" name="note" rows="3" maxlength="500" placeholder="<?= $t('clinic.scanner.notePlaceholder') ?>" data-scan-note></textarea>
                    <p class="clinic-upload__hint"><?= $t('clinic.scanner.noteHint') ?></p>
                </div>
                <button type="submit" class="btn btn--primary clinic-upload__save">
                    <span class="ms" aria-hidden="true">save</span>
                    <?= $t('clinic.scanner.save') ?>
                </button>
            </div>
        </form>
    </section>

    <?php /* Kadr i objawy wybranej części drzewka: pokazuje je samo CSS (`:has()` w clinic.css), więc działa bez JS. */ ?>
    <aside class="clinic-exam" aria-label="<?= $t('clinic.exam.label') ?>">
        <div class="clinic-exam__frame">
            <img class="clinic-exam__photo" src="<?= $asset('/images/exam-maple.webp') ?>" alt="<?= $t('clinic.exam.photoAlt') ?>" width="1920" height="1280" fetchpriority="high">
            <img class="clinic-exam__photo clinic-exam__photo--wiring" src="<?= $asset('/images/exam-wiring.webp') ?>" alt="" width="1000" height="1000">
        </div>
        <div class="clinic-exam__parts">
            <?php foreach ($clinicExam as $partKey => $part): ?>
                <section class="clinic-exam__part" data-part="<?= $e($partKey) ?>">
                    <h2 class="clinic-card__title"><?= $e($part['title']) ?></h2>
                    <dl class="clinic-exam__signs">
                        <?php foreach ($part['signs'] as [$sign, $meaning]): ?>
                            <div>
                                <dt><?= $e($sign) ?></dt>
                                <dd><?= $e($meaning) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <p class="clinic-exam__tip"><span class="ms" aria-hidden="true">photo_camera</span><?= $e($part['tip']) ?></p>
                </section>
            <?php endforeach; ?>
        </div>
    </aside>
</div>

<section class="clinic-history" aria-labelledby="clinic-history-title">
    <header class="clinic-history__head">
        <h2 class="clinic-guide__title" id="clinic-history-title"><?= $t('clinic.history.title') ?></h2>
        <p class="clinic-history__count" data-scans-count><?= $scanCount > 5 ? $t('clinic.history.latest', ['count' => (int) $scanCount]) : ($scanCount > 0 ? $t('clinic.history.saved', ['count' => (int) $scanCount]) : '') ?></p>
    </header>
    <?php include __DIR__ . '/partials/clinic-scans.html.php'; ?>
</section>

<section class="clinic-consult" id="clinic-consultant" aria-labelledby="clinic-chat-title">
    <div class="clinic-consult__intro">
        <h2 class="clinic-consult__title" id="clinic-chat-title"><?= $t('clinic.consult.title') ?></h2>
        <p class="clinic-consult__lead"><?= $t('clinic.consult.lead') ?></p>
        <?php /* Domyślny przycisk formularza rozmowy (Enter w polu pytania): pierwszy w kolejności dokumentu, przed przyciskami częstych pytań. */ ?>
        <button type="submit" form="clinic-chat-form" class="visually-hidden" tabindex="-1" aria-hidden="true"></button>
        <?php if ($treeQuestions !== []): ?>
            <p class="clinic-consult__faq-title" id="clinic-trees-title"><?= $t('clinic.consult.treesTitle') ?></p>
            <ul class="clinic-consult__trees" aria-labelledby="clinic-trees-title">
                <?php foreach ($treeQuestions as $item): ?>
                    <li>
                        <button type="submit" form="clinic-chat-form" class="clinic-consult__tree" name="faq" value="<?= $e($item['question']) ?>">
                            <img src="<?= $e($item['image']) ?>" alt="" width="72" height="72" loading="lazy">
                            <span><strong><?= $e($item['name']) ?></strong><?= $e($item['label']) ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="clinic-card clinic-chat">
        <div class="clinic-chat__thread" data-chat-thread role="log" aria-labelledby="clinic-chat-title" tabindex="0">
            <div class="clinic-chat__row">
                <div class="clinic-chat__message">
                    <p class="clinic-chat__meta"><?= $t('clinic.consult.name') ?></p>
                    <p class="clinic-chat__bubble"><?= $t('clinic.consult.welcome') ?></p>
                </div>
            </div>
            <?php foreach ($chat as $message): ?>
                <?php $isUser = $message['role'] === 'user'; ?>
                <div class="clinic-chat__row<?= $isUser ? ' clinic-chat__row--user' : '' ?>">
                    <div class="clinic-chat__message">
                        <p class="clinic-chat__meta"><?= $isUser ? $t('clinic.consult.you') : $t('clinic.consult.name') ?>, <?= htmlspecialchars(\App\Support\PolishDate::now()->setTimestamp((int) $message['at'])->format('H:i'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="clinic-chat__bubble"><?= htmlspecialchars((string) $message['text'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <form class="clinic-chat__form" id="clinic-chat-form" action="/clinic/ask" method="post" data-chat-form>
            <?php include __DIR__ . '/partials/csrf.html.php'; ?>
            <p class="clinic-chat__label" id="clinic-faq-title"><?= $t('clinic.consult.faqTitle') ?></p>
            <ul class="clinic-chat__faq" aria-labelledby="clinic-faq-title">
                <?php foreach ($clinicFaq as $faq): ?>
                    <li><button type="submit" class="clinic-chat__topic" name="faq" value="<?= $e($faq) ?>"><?= $e($faq) ?></button></li>
                <?php endforeach; ?>
            </ul>
            <label class="clinic-chat__label" for="clinic-question"><?= $t('clinic.consult.questionLabel') ?></label>
            <div class="clinic-chat__compose">
                <input class="clinic-chat__input" type="text" id="clinic-question" name="q" minlength="3" maxlength="300" autocomplete="off" placeholder="<?= $t('clinic.consult.questionPlaceholder') ?>">
                <button type="submit" class="clinic-chat__send" aria-label="<?= $t('clinic.consult.send') ?>">
                    <span class="ms" aria-hidden="true">send</span>
                </button>
            </div>
        </form>
    </div>
</section>

<section class="clinic-protocol<?= $dryTree !== null ? ' clinic-protocol--patient' : '' ?>" id="clinic-protocol" aria-labelledby="clinic-protocol-title">
    <?php if ($dryTree !== null): ?>
        <a class="clinic-protocol__patient" href="/collection/<?= (int) $dryTree['id'] ?>">
            <img src="<?= $e($dryTree['image']) ?>" alt="" width="600" height="600" loading="lazy">
            <span class="clinic-protocol__caption"><strong><?= $e($dryTree['name']) ?></strong><?= $t('clinic.protocol.driest', ['moisture' => (int) $dryTree['moisture']]) ?></span>
        </a>
    <?php endif; ?>
    <div class="clinic-protocol__intro">
        <h2 class="clinic-protocol__title" id="clinic-protocol-title"><?= $t('clinic.protocol.title') ?></h2>
        <p class="clinic-protocol__lead"><?= $t('clinic.protocol.lead') ?></p>
    </div>
    <ol class="clinic-protocol__steps">
        <?php foreach ($clinicProtocol as $index => $step): ?>
            <li class="clinic-protocol__step">
                <span class="clinic-protocol__num" aria-hidden="true"><?= $index + 1 ?></span>
                <h3 class="clinic-protocol__step-title"><?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="clinic-protocol__step-text"><?= htmlspecialchars($step['text'], ENT_QUOTES, 'UTF-8') ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
    <form class="clinic-protocol__form" action="/clinic/protocol" method="post" data-protocol-form>
        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
        <?php if ($dryTree !== null): ?>
            <input type="hidden" name="tree" value="<?= (int) $dryTree['id'] ?>">
            <input type="hidden" name="label" value="<?= $e($dryTree['name']) ?>">
        <?php endif; ?>
        <input type="hidden" name="source" value="protocol">
        <?php foreach ($clinicProtocol as $step): ?>
            <input type="hidden" name="steps[]" value="<?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
        <button type="submit" class="btn clinic-protocol__button">
            <span class="ms" aria-hidden="true">event_available</span>
            <span data-protocol-label><?= $t('clinic.protocol.button', ['count' => count($clinicProtocol)]) ?><?= $dryTree !== null ? $e(': ' . $dryTree['name']) : '' ?></span>
        </button>
    </form>
</section>

<section class="clinic-guide" aria-labelledby="clinic-guide-title">
    <header class="clinic-guide__head">
        <div>
            <h2 class="clinic-guide__title" id="clinic-guide-title"><?= $t('clinic.guide.title') ?></h2>
            <p class="clinic-guide__lead"><?= $t('clinic.guide.lead') ?></p>
        </div>
        <nav class="clinic-guide__filters" aria-label="<?= $t('clinic.guide.filtersLabel') ?>">
            <?php foreach ($clinicFilters as $value => $label): ?>
                <a href="<?= $value === 'all' ? '/clinic' : '/clinic?species=' . $value ?>#clinic-guide-title" class="clinic-guide__filter<?= $archiveFilter === $value ? ' is-active' : '' ?>" data-archive-filter="<?= $value ?>"<?= $archiveFilter === $value ? ' aria-current="true"' : '' ?>><?= $e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>
    <ul class="clinic-guide__list">
        <?php foreach ($clinicGuide as $item): ?>
            <?php $guideKey = 'clinic.guide.items.' . $item['key']; ?>
            <li class="clinic-case" data-category="<?= $item['category'] ?>"<?= $archiveFilter !== 'all' && $archiveFilter !== $item['category'] ? ' hidden' : '' ?>>
                <img class="clinic-case__img" src="<?= $item['image'] ?>" alt="<?= $t($guideKey . '.alt') ?>" width="512" height="279" loading="lazy">
                <div class="clinic-case__body">
                    <p class="clinic-case__species">
                        <?= $t($guideKey . '.species') ?>
                        <?php if ($item['romaji'] !== ''): ?>
                            <span class="term"><?= $item['romaji'] ?> <span lang="ja"><?= $item['kanji'] ?></span></span>
                        <?php endif; ?>
                    </p>
                    <h3 class="clinic-case__title"><?= $t($guideKey . '.problem') ?></h3>
                    <p class="clinic-case__text"><?= $t($guideKey . '.text') ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
