<?php
$layout = 'site';
$mainClass = 'home container';
$pageStyles = ['home'];
$pageScripts = ['home'];
$activeNav = 'home';

// Pytania i odpowiedzi z katalogu tłumaczeń: ta sama treść trafia do sekcji „Pytania” i do danych strukturalnych FAQPage.
$faqGroups = $translator->group('home.faq.groups');
$schemaLanguage = $lang === 'en' ? 'en' : 'pl-PL';

$homeUrl = $appUrl . '/';
$faqEntities = [];
foreach ($faqGroups as $group) {
    foreach ($group['items'] as $item) {
        $faqEntities[] = [
            '@type' => 'Question',
            'name' => $item['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
        ];
    }
}

$structuredData = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebSite',
            '@id' => $homeUrl . '#website',
            'url' => $homeUrl,
            'name' => 'KOMOREBI',
            'alternateName' => '木漏れ日',
            'inLanguage' => $schemaLanguage,
        ],
        [
            '@type' => 'WebApplication',
            '@id' => $homeUrl . '#app',
            'name' => 'KOMOREBI',
            'url' => $homeUrl,
            'description' => $translator->t('home.schema.description'),
            'applicationCategory' => 'LifestyleApplication',
            'operatingSystem' => $translator->t('home.schema.operatingSystem'),
            'inLanguage' => $schemaLanguage,
            'image' => $appUrl . '/images/og-komorebi.png',
            'featureList' => $translator->group('home.schema.features'),
            'isPartOf' => ['@id' => $homeUrl . '#website'],
        ],
        [
            '@type' => 'FAQPage',
            '@id' => $homeUrl . '#pytania',
            'inLanguage' => $schemaLanguage,
            'mainEntity' => $faqEntities,
        ],
    ],
];

// Wybory kalkulatora ryzyka: wartości formularza i klucze tekstów (opisy czynników dla home.js w data-risk-texts).
$riskChoices = [
    'species' => [['pinus-thunbergii', 'Pinus thunbergii'], ['ulmus-parvifolia', 'Ulmus parvifolia'], ['ficus-retusa', 'Ficus retusa, ginseng']],
    'substrate' => [['akadama', null], ['akadama-kiryu', null], ['universal', null]],
];
$riskOptions = [
    'watering' => ['weekly', 'dry-top', 'daily'],
    'light' => ['south', 'east', 'terrace'],
];
$riskTexts = json_encode($translator->group('home.risk.script'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$riskParts = ['species' => 12, 'substrate' => 14, 'watering' => 14, 'light' => 10];

// Prawdziwe ekrany aplikacji z kolekcją przykładową: osobne pliki dla języka i motywu, CSS pokazuje ten z motywu na ekranie.
$appShot = static function (string $name, string $alt, int $width, int $height) use ($lang, $asset): void {
    foreach (['light', 'dark'] as $theme) {
        printf(
            '<img class="app-shot app-shot--%s" src="%s" alt="%s" width="%d" height="%d" loading="lazy">',
            $theme,
            $asset('/images/app/' . $name . '-' . ($lang === 'en' ? 'en' : 'pl') . '-' . $theme . '.webp'),
            $alt,
            $width,
            $height,
        );
    }
};
?>
<section class="home-hero" aria-labelledby="home-hero-title">
    <div class="home-hero__content">
        <h1 class="home-hero__title" id="home-hero-title"><?= $translator->html('home.hero.title', ['em' => '<em>' . $t('home.hero.titleEm') . '</em>']) ?></h1>
        <p class="home-hero__lead"><?= $t('home.hero.lead') ?></p>
        <div class="home-hero__actions">
            <?php if ($currentUser === null): ?>
                <a href="/register" class="btn btn--primary btn--lg"><?= $t('home.cta.register') ?></a>
            <?php else: ?>
                <a href="/collection" class="btn btn--primary btn--lg"><?= $t('home.hero.openCollection') ?></a>
            <?php endif; ?>
            <a href="#ocena-ryzyka" class="btn btn--secondary btn--lg"><?= $t('home.hero.checkRisk') ?></a>
        </div>

        <nav class="home-tools" aria-label="<?= $t('home.tools.navLabel') ?>">
            <p class="home-tools__title" id="home-tools-title"><?= $currentUser === null ? $t('home.tools.guestTitle') : $t('home.tools.userTitle') ?></p>
            <ul class="home-tools__list">
                <li><a href="/collection" class="home-tools__link"><strong><?= $t('home.tools.collection') ?></strong><span><?= $t('home.tools.collectionText') ?></span></a></li>
                <li><a href="/schedule" class="home-tools__link"><strong><?= $t('home.tools.schedule') ?></strong><span><?= $t('home.tools.scheduleText') ?></span></a></li>
                <li><a href="/clinic" class="home-tools__link"><strong><?= $t('home.tools.clinic') ?></strong><span><?= $t('home.tools.clinicText') ?></span></a></li>
                <li><a href="/studio" class="home-tools__link"><strong><?= $t('home.tools.studio') ?></strong><span><?= $t('home.tools.studioText') ?></span></a></li>
            </ul>
        </nav>
    </div>

    <div class="home-hero__stage">
        <figure class="home-hero__media">
            <img src="/images/juniper-hero.webp" srcset="/images/juniper-hero-640.webp 640w, /images/juniper-hero.webp 1200w" sizes="(max-width: 1024px) 92vw, 590px" alt="<?= $t('home.hero.imageAlt') ?>" width="1200" height="1200" fetchpriority="high">
        </figure>
        <div class="home-hero__phone"><?php $appShot('schedule', $t('home.inside.scheduleAlt'), 780, 1480); ?></div>
    </div>
</section>

<section class="home-section home-inside" id="aplikacja" aria-labelledby="home-inside-title">
    <div class="home-inside__text">
        <h2 class="home-section__title" id="home-inside-title"><?= $t('home.inside.title') ?></h2>
        <p class="home-section__lead"><?= $t('home.inside.lead') ?></p>
        <dl class="home-inside__points">
            <?php foreach (['water', 'week', 'photo'] as $point): ?>
                <div>
                    <dt><?= $t('home.inside.points.' . $point . '.title') ?></dt>
                    <dd><?= $t('home.inside.points.' . $point . '.text') ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
    <figure class="home-inside__screen">
        <?php $appShot('collection', $t('home.inside.collectionAlt'), 1800, 1260); ?>
        <figcaption><?= $t('home.inside.caption') ?></figcaption>
    </figure>
</section>

<section class="home-section home-risk" id="ocena-ryzyka" aria-labelledby="home-risk-title">
    <header class="home-section__head home-section__head--split">
        <div>
            <p class="eyebrow"><?= $t('home.risk.eyebrow') ?></p>
            <h2 class="home-section__title" id="home-risk-title"><?= $t('home.risk.title') ?></h2>
        </div>
        <p class="home-section__aside"><?= $t('home.risk.aside') ?></p>
    </header>

    <div class="home-risk__panel">
        <form class="home-risk__form" id="home-risk-form" action="/clinic" method="GET" data-risk-form>
            <?php foreach ($riskChoices as $factor => $choices): ?>
                <fieldset class="home-risk__group">
                    <legend class="home-risk__label"><?= $t('home.risk.factors.' . $factor) ?></legend>
                    <div class="home-risk__choices">
                        <?php foreach ($choices as $index => [$value, $latin]): ?>
                            <label class="home-choice">
                                <input type="radio" name="<?= $factor ?>" value="<?= $value ?>"<?= $index === 0 ? ' checked' : '' ?>>
                                <span class="home-choice__body">
                                    <span class="home-choice__title"><?= $t('home.risk.options.' . $factor . '.' . $value . '.title') ?></span>
                                    <?php if ($latin !== null): ?>
                                        <span class="home-choice__hint home-choice__hint--latin"><?= $latin ?></span>
                                    <?php else: ?>
                                        <span class="home-choice__hint"><?= $t('home.risk.options.' . $factor . '.' . $value . '.hint') ?></span>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <div class="home-risk__selects">
                <?php foreach ($riskOptions as $factor => $values): ?>
                    <div class="home-risk__field">
                        <label class="home-risk__label" for="home-<?= $factor ?>"><?= $t('home.risk.factors.' . $factor) ?></label>
                        <select class="home-risk__select" id="home-<?= $factor ?>" name="<?= $factor ?>">
                            <?php foreach ($values as $index => $value): ?>
                                <option value="<?= $value ?>"<?= $index === 0 ? ' selected' : '' ?>><?= $t('home.risk.options.' . $factor . '.' . $value) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
            </div>
        </form>

        <aside class="home-result" data-level="mid" aria-labelledby="home-result-title" data-risk-texts="<?= htmlspecialchars($riskTexts, ENT_QUOTES, 'UTF-8') ?>">
            <div class="home-result__head">
                <h3 class="home-result__title" id="home-result-title"><?= $t('home.risk.result') ?></h3>
                <span class="home-result__badge" data-risk-badge><?= $t('home.risk.script.levels.mid') ?></span>
            </div>
            <p class="home-result__score"><span class="home-result__value" data-risk-value>50</span><span class="home-result__unit"><?= $t('home.risk.unit') ?></span></p>
            <div class="progress home-result__progress" role="progressbar" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100" aria-label="<?= $t('home.risk.progressLabel') ?>" data-risk-progress>
                <span class="progress__bar" style="--value: 50%" data-risk-bar></span>
            </div>

            <dl class="home-result__parts">
                <?php foreach ($riskParts as $factor => $score): ?>
                    <div><dt><?= $t('home.risk.factors.' . $factor) ?></dt><dd data-risk-part="<?= $factor ?>"><?= $t('home.risk.script.points', ['score' => $score]) ?></dd></div>
                <?php endforeach; ?>
            </dl>

            <div class="home-result__live" aria-live="polite">
                <p class="home-result__text" data-risk-text><?= $t('home.risk.script.stressLead', ['notes' => $translator->t('home.risk.script.notes.substrate.akadama') . ' ' . $translator->t('home.risk.script.notes.watering.weekly')]) ?></p>
                <div class="home-result__alert">
                    <span class="ms" aria-hidden="true">water_drop</span>
                    <div>
                        <strong data-risk-action-title><?= $t('home.risk.script.actionLead', ['action' => $translator->t('home.risk.script.actions.weekly.title')]) ?></strong>
                        <p data-risk-action><?= $t('home.risk.script.actions.weekly.text') ?></p>
                    </div>
                </div>
            </div>
            <noscript><p class="home-result__note"><?= $t('home.risk.noscript') ?></p></noscript>
            <button type="submit" form="home-risk-form" class="btn btn--primary btn--block home-result__cta" data-risk-submit><?= $t('home.risk.submit') ?></button>
        </aside>
    </div>
</section>

<section class="home-section home-causes" id="przyczyny" aria-labelledby="home-causes-title">
    <header class="home-section__head">
        <p class="eyebrow"><?= $t('home.causes.eyebrow') ?></p>
        <h2 class="home-section__title" id="home-causes-title"><?= $t('home.causes.title') ?></h2>
        <p class="home-section__lead"><?= $t('home.causes.lead') ?></p>
    </header>

    <article class="home-cause-lead">
        <figure class="home-cause-lead__media">
            <img src="/images/maple-roots.webp" alt="<?= $t('home.causes.overwatering.imageAlt') ?>" width="1280" height="853" loading="lazy">
        </figure>
        <div class="home-cause-lead__body">
            <p class="home-cause-lead__kicker"><?= $t('home.causes.overwatering.kicker') ?></p>
            <h3 class="home-cause-lead__title"><?= $t('home.causes.overwatering.title') ?></h3>
            <p class="home-cause-lead__text"><?= $t('home.causes.overwatering.text') ?></p>
            <p class="home-cause__symptom"><span><?= $t('home.causes.symptom') ?></span> <?= $t('home.causes.overwatering.symptom') ?></p>
        </div>
    </article>

    <ul class="home-causes__list">
        <?php foreach (['drought', 'pruning', 'wire'] as $cause): ?>
            <li class="home-cause">
                <h3 class="home-cause__title"><?= $t('home.causes.' . $cause . '.title') ?></h3>
                <p class="home-cause__text"><?= $t('home.causes.' . $cause . '.text') ?></p>
                <p class="home-cause__symptom"><span><?= $t('home.causes.symptom') ?></span> <?= $t('home.causes.' . $cause . '.symptom') ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="home-section home-rescue" id="pierwsza-pomoc" aria-labelledby="home-rescue-title">
    <div class="home-rescue__intro">
        <p class="home-rescue__eyebrow"><?= $t('home.rescue.eyebrow') ?></p>
        <h2 class="home-rescue__title" id="home-rescue-title"><?= $t('home.rescue.title') ?></h2>
        <p class="home-rescue__lead"><?= $t('home.rescue.lead') ?></p>
        <a href="/clinic" class="home-rescue__link"><?= $t('home.rescue.link') ?></a>
    </div>

    <ol class="home-rescue__steps">
        <?php foreach (['bath', 'cover', 'shade'] as $step): ?>
            <li class="home-step">
                <h3 class="home-step__title"><?= $t('home.rescue.' . $step . '.title') ?></h3>
                <p class="home-step__text"><?= $t('home.rescue.' . $step . '.text') ?></p>
                <p class="home-step__note<?= $step === 'bath' ? ' home-step__note--warn' : '' ?>"><?= $t('home.rescue.' . $step . '.note') ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="home-section home-styles" id="style" aria-labelledby="home-styles-title">
    <header class="home-section__head home-section__head--split">
        <div>
            <p class="eyebrow"><?= $t('home.styles.eyebrow') ?></p>
            <h2 class="home-section__title" id="home-styles-title"><?= $t('home.styles.title') ?></h2>
        </div>
        <p class="home-section__aside"><?= $t('home.styles.aside') ?></p>
    </header>

    <div class="home-styles__grid">
        <?php foreach (['moyogi' => ['Moyogi', '模様木', 1280, 854], 'chokkan' => ['Chokkan', '直幹', 900, 1282], 'kengai' => ['Kengai', '懸崖', 900, 933]] as $style => [$romaji, $kanji, $width, $height]): ?>
            <article class="home-style<?= $style === 'moyogi' ? ' home-style--lead' : '' ?>">
                <div class="home-style__media">
                    <img src="/images/style-<?= $style ?>.webp" alt="<?= $t('home.styles.' . $style . '.imageAlt') ?>" width="<?= $width ?>" height="<?= $height ?>" loading="lazy">
                </div>
                <div class="home-style__body">
                    <p class="home-style__name"><span class="term"><?= $romaji ?> <span lang="ja"><?= $kanji ?></span></span></p>
                    <h3 class="home-style__title"><?= $t('home.styles.' . $style . '.title') ?></h3>
                    <p class="home-style__text"><?= $t('home.styles.' . $style . '.text') ?></p>
                    <p class="home-style__level"><?= $t('home.styles.difficulty') ?> <strong><?= $t('home.styles.' . $style . '.level') ?></strong></p>
                    <a href="/studio?style=<?= $style ?>#studio-styles-title" class="home-style__link"><?= $t('home.styles.plan', ['style' => $romaji]) ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="home-section home-faq" id="pytania" aria-labelledby="home-faq-title">
    <header class="home-section__head">
        <p class="eyebrow"><?= $t('home.faq.eyebrow') ?></p>
        <h2 class="home-section__title" id="home-faq-title"><?= $t('home.faq.title') ?></h2>
        <p class="home-section__lead"><?= $t('home.faq.lead') ?></p>
    </header>

    <?php foreach ($faqGroups as $groupIndex => $group): ?>
        <section class="home-faq__group" aria-labelledby="home-faq-group-<?= $groupIndex ?>">
            <div class="home-faq__label">
                <h3 class="home-faq__group-title" id="home-faq-group-<?= $groupIndex ?>"><?= htmlspecialchars($group['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="home-faq__group-text"><?= htmlspecialchars($group['text'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="home-faq__list">
                <?php foreach ($group['items'] as $item): ?>
                    <article class="home-faq__item">
                        <h4 class="home-faq__question"><?= htmlspecialchars($item['question'], ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="home-faq__answer"><?= htmlspecialchars($item['answer'], ENT_QUOTES, 'UTF-8') ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</section>

<section class="home-section home-cta" aria-labelledby="home-cta-title">
    <?php if ($currentUser === null): ?>
        <h2 class="home-cta__title" id="home-cta-title"><?= $t('home.cta.guestTitle') ?></h2>
        <p class="home-cta__lead"><?= $t('home.cta.guestLead') ?></p>
        <div class="home-cta__actions">
            <a href="/register" class="btn btn--primary btn--lg"><?= $t('home.cta.register') ?></a>
            <a href="/login" class="btn btn--ghost btn--lg"><?= $t('home.cta.haveAccount') ?></a>
        </div>
    <?php else: ?>
        <h2 class="home-cta__title" id="home-cta-title"><?= $t('home.cta.userTitle') ?></h2>
        <p class="home-cta__lead"><?= $t('home.cta.userLead') ?></p>
        <div class="home-cta__actions">
            <a href="/schedule" class="btn btn--primary btn--lg"><?= $t('home.cta.openSchedule') ?></a>
            <a href="/collection" class="btn btn--ghost btn--lg"><?= $t('errors.toCollection') ?></a>
        </div>
    <?php endif; ?>
</section>
