<?php
$layout = 'app';
$mainClass = 'clinic';
$pageStyles = ['clinic'];
$pageScripts = ['clinic'];

$clinicGuide = [
    ['key' => 'pine', 'category' => 'conifer', 'image' => '/images/pine-needles-soil.jpg', 'romaji' => 'Kuromatsu', 'kanji' => '黒松'],
    ['key' => 'maple', 'category' => 'deciduous', 'image' => '/images/garden-red-maple-lantern.jpg', 'romaji' => 'Momiji', 'kanji' => '紅葉'],
    ['key' => 'juniper', 'category' => 'conifer', 'image' => '/images/bonsai-white-room.jpg', 'romaji' => 'Shimpaku', 'kanji' => '真柏'],
    ['key' => 'elm', 'category' => 'deciduous', 'image' => '/images/bonsai-wooden-table.jpg', 'romaji' => '', 'kanji' => ''],
];
$clinicFilters = $translator->group('clinic.guide.filters');
$clinicProtocol = array_values($translator->group('clinic.protocol.steps'));
$clinicFaq = array_values($translator->group('clinic.consult.faq'));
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

            <div class="field clinic-scanner__note">
                <label class="field__label" for="clinic-note"><?= $t('clinic.scanner.noteLabel') ?></label>
                <textarea class="textarea" id="clinic-note" name="note" rows="3" maxlength="500" placeholder="<?= $t('clinic.scanner.notePlaceholder') ?>" data-scan-note></textarea>
                <p class="clinic-upload__hint"><?= $t('clinic.scanner.noteHint') ?></p>
            </div>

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
                        <span class="clinic-preview__scanline" aria-hidden="true"></span>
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
                <div class="field clinic-upload__tree">
                    <label class="field__label" for="clinic-tree"><?= $t('clinic.scanner.treeLabel') ?></label>
                    <select class="select" id="clinic-tree" name="tree" data-scan-tree>
                        <option value=""><?= $t('clinic.scanner.treeNone') ?></option>
                        <?php foreach ($trees as $tree): ?>
                            <option value="<?= (int) $tree['id'] ?>" data-name="<?= htmlspecialchars((string) $tree['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $tree['name'], ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars((string) $tree['species'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="clinic-upload__hint"><?= $t('clinic.scanner.treeHint') ?></p>
                </div>
                <button type="submit" class="btn btn--primary clinic-upload__save">
                    <span class="ms" aria-hidden="true">save</span>
                    <?= $t('clinic.scanner.save') ?>
                </button>
            </div>
        </form>
    </section>

    <section class="clinic-card clinic-history" aria-labelledby="clinic-history-title">
        <header class="clinic-history__head">
            <h2 class="clinic-card__title" id="clinic-history-title"><?= $t('clinic.history.title') ?></h2>
            <p class="clinic-history__count" data-scans-count><?= $scanCount > 5 ? $t('clinic.history.latest', ['count' => (int) $scanCount]) : $t('clinic.history.saved', ['count' => (int) $scanCount]) ?></p>
        </header>
        <?php include __DIR__ . '/partials/clinic-scans.html.php'; ?>
    </section>
</div>

<section class="clinic-consult" id="clinic-consultant" aria-labelledby="clinic-chat-title">
    <div class="clinic-consult__intro">
        <h2 class="clinic-consult__title" id="clinic-chat-title"><?= $t('clinic.consult.title') ?></h2>
        <p class="clinic-consult__lead"><?= $t('clinic.consult.lead') ?></p>
        <p class="clinic-consult__faq-title" id="clinic-faq-title"><?= $t('clinic.consult.faqTitle') ?></p>
        <?php /* Domyślny przycisk formularza rozmowy (Enter w polu pytania): pierwszy w kolejności dokumentu, przed przyciskami częstych pytań. */ ?>
        <button type="submit" form="clinic-chat-form" class="visually-hidden" tabindex="-1" aria-hidden="true"></button>
        <ul class="clinic-consult__faq" aria-labelledby="clinic-faq-title">
            <?php foreach ($clinicFaq as $faq): ?>
                <li>
                    <button type="submit" form="clinic-chat-form" class="clinic-consult__question" name="faq" value="<?= htmlspecialchars($faq, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($faq, ENT_QUOTES, 'UTF-8') ?></button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="clinic-card clinic-chat">
        <div class="clinic-chat__thread" data-chat-thread aria-live="polite">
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

<section class="clinic-protocol" id="clinic-protocol" aria-labelledby="clinic-protocol-title">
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
        <?php foreach ($clinicProtocol as $step): ?>
            <input type="hidden" name="steps[]" value="<?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
        <button type="submit" class="btn clinic-protocol__button">
            <span class="ms" aria-hidden="true">event_available</span>
            <span data-protocol-label><?= $t('clinic.protocol.button', ['count' => count($clinicProtocol)]) ?></span>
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
