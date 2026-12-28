<?php
$layout = 'app';
$mainClass = 'passport';
$pageStyles = ['passport', 'schedule-add'];
$pageScripts = ['form-validation', 'collection', 'specimen'];
$topbarBack = ['href' => '/collection', 'title' => $translator->t('collection.specimen.topbar')];


/**
 * @var array<string, mixed> $year kalendarz gatunku (`StudioCatalog::calendar()`)
 */
$photoCount = count($photos);
$treeUrl = '/collection/' . (int) $tree['id'];
$isWarning = in_array($tree['status'], ['attention', 'critical'], true);

// Stanowisko okazu (tylko własne drzewka z podanymi współrzędnymi): osadzona mapa OpenStreetMap z pinezką.
$location = $tree['location'] ?? null;
if ($location !== null) {
    $lat = (float) $location['latitude'];
    $lng = (float) $location['longitude'];
    $coordinate = static fn (float $value): string => sprintf('%.5F', $value);
    $bbox = implode(',', array_map($coordinate, [max(-180, $lng - 0.006), max(-90, $lat - 0.0035), min(180, $lng + 0.006), min(90, $lat + 0.0035)]));
    $mapUrl = 'https://www.openstreetmap.org/export/embed.html?bbox=' . $bbox . '&layer=mapnik&marker=' . $coordinate($lat) . ',' . $coordinate($lng);
    $osmUrl = 'https://www.openstreetmap.org/?mlat=' . $coordinate($lat) . '&mlon=' . $coordinate($lng) . '#map=17/' . $coordinate($lat) . '/' . $coordinate($lng);
    $decimal = $translator->t('collection.decimal');
    $locationLabel = number_format(abs($lat), 3, $decimal, '') . '° ' . ($lat < 0 ? 'S' : 'N') . ', '
        . number_format(abs($lng), 3, $decimal, '') . '° ' . ($lng < 0 ? 'W' : 'E');
}

// Japońskie nazwy stylów, glin i podłoży z danych okazu: motyw tożsamości `.term` (romaji + kanji).
$termKanji = [
    'Moyogi' => '模様木',
    'Chokkan' => '直幹',
    'Kengai' => '懸崖',
    'Hokidachi' => '箒立ち',
    'Yose-ue' => '寄せ植え',
    'Shakan' => '斜幹',
    'Fukinagashi' => '吹流し',
    'Akadama' => '赤玉',
    'Kiryu' => '桐生',
    'Tokoname' => '常滑',
    'Shudei' => '朱泥',
];
$term = static function (string $value) use ($e, $termKanji): string {
    if (!isset($termKanji[$value])) {
        return $e($value);
    }

    return '<span class="term">' . $e($value) . ' <span lang="ja">' . $e($termKanji[$value]) . '</span></span>';
};
// Zwój obok zdjęcia: japońska nazwa drzewka, a gdy jej nie ma, nazwa stylu.
$scroll = $tree['kanji'] !== '' ? $tree['kanji'] : ($termKanji[$tree['style']] ?? '');
?>
<nav class="passport-toolbar" aria-label="<?= $t('collection.specimen.toolbar') ?>">
    <a href="/collection" class="passport-toolbar__back">
        <span class="ms" aria-hidden="true">arrow_back</span>
        <?= $t('collection.specimen.back') ?>
    </a>
    <div class="passport-toolbar__actions">
        <button type="button" class="icon-button" aria-label="<?= $t('collection.specimen.print') ?>" data-print>
            <span class="ms" aria-hidden="true">print</span>
        </button>
        <button type="button" class="icon-button" aria-label="<?= $t('collection.specimen.share') ?>" data-share data-share-title="<?= $t('collection.specimen.shareTitle', ['name' => (string) $tree['name']]) ?>">
            <span class="ms" aria-hidden="true">share</span>
        </button>
    </div>
</nav>

<div class="passport-layout">
    <section class="passport-hero" aria-labelledby="passport-name">
        <?php /* Drzewko stoi na pasku swojej wilgotności, tak jak w kolekcji. */ ?>
        <div class="passport-hero__stand">
            <div class="passport-hero__frame" data-vt="tree-<?= (int) $tree['id'] ?>">
                <img class="passport-hero__image" src="<?= $e($tree['image']) ?>" alt="<?= $e($tree['name'] . ', ' . $tree['commonName']) ?>" width="800" height="800" fetchpriority="high">
            </div>
            <div class="passport-meter<?= $tree['moisture'] < 30 ? ' passport-meter--low' : '' ?>" role="progressbar" aria-label="<?= $t('collection.specimen.status.moisture') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $e($tree['moisture']) ?>">
                <span class="passport-meter__bar" style="--value: <?= $e($tree['moisture']) ?>%"></span>
            </div>
        </div>

        <div class="passport-hero__body">
            <p class="passport-hero__meta">
                <?= $t('collection.specimen.meta', ['number' => sprintf('%03d', $tree['id']), 'since' => (string) $tree['inCollectionSince'], 'age' => (string) $tree['ageLabel']]) ?>
            </p>
            <h1 class="passport-hero__name" id="passport-name"><?= $e($tree['name']) ?></h1>
            <p class="passport-hero__species"><i><?= $e($tree['species']) ?></i>, <?= $e($tree['commonName']) ?></p>

            <?php if ($tree['alert'] !== null): ?>
                <div class="passport-alert" role="alert">
                    <p class="passport-alert__title">
                        <span class="ms" aria-hidden="true">warning</span>
                        <?= $e($tree['alert']['title']) ?>
                    </p>
                    <p class="passport-alert__text"><?= $e($tree['alert']['text']) ?></p>
                </div>
            <?php endif; ?>

            <div class="passport-water<?= $isWarning ? ' passport-water--warning' : '' ?>">
                <p class="passport-water__number"><?= $e($tree['moisture']) ?>%</p>
                <div class="passport-water__facts">
                    <p class="passport-water__label"><?= $t('collection.specimen.status.moisture') ?>: <?= $e(mb_strtolower($tree['moistureLabel'])) ?></p>
                    <p><?= $t('collection.specimen.status.lastWatering', ['watered' => (string) $tree['lastWatering']]) ?></p>
                    <?php if (isset($tree['sensor'])): ?>
                        <p><?= $translator->html('collection.specimen.status.sensor', ['link' => '<a href="#passport-sensor">' . $t('collection.specimen.status.sensorTime', ['time' => \App\Support\PolishDate::now()->setTimestamp($tree['sensor']['at'])->format('H:i')]) . '</a>']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <dl class="passport-facts">
                <div<?= $isWarning ? ' class="is-warning"' : '' ?>>
                    <dt><?= $t('collection.specimen.status.title') ?></dt>
                    <dd><strong><?= $e($tree['statusLabel']) ?></strong></dd>
                </div>
                <div<?= $isWarning ? ' class="is-warning"' : '' ?>>
                    <dt><?= $e($tree['vitality']['label']) ?></dt>
                    <dd><strong><?= $e($tree['vitality']['value']) ?></strong> <?= $e($tree['vitality']['description']) ?></dd>
                </div>
                <?php if ($tree['care'] !== null): ?>
                    <div>
                        <dt><?= $e($tree['care']['title']) ?></dt>
                        <dd><strong><?= $e($tree['care']['meta']) ?></strong> <?= $e($tree['care']['text']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <div class="passport-hero__actions">
                <form action="<?= $treeUrl ?>/care" method="POST" data-care-form>
                    <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                    <input type="hidden" name="type" value="water">
                    <input type="hidden" name="_back" value="<?= $treeUrl ?>">
                    <button type="submit" class="btn passport-water__button">
                        <span class="ms" aria-hidden="true">water_drop</span>
                        <?= $t('collection.specimen.status.water') ?>
                    </button>
                </form>
                <a href="/studio?tree=<?= (int) $tree['id'] ?>" class="btn btn--secondary">
                    <span class="ms" aria-hidden="true">content_cut</span>
                    <?= $t('collection.specimen.status.studio') ?>
                </a>
                <a href="#add-title" class="btn btn--secondary" data-open-add>
                    <span class="ms" aria-hidden="true">event</span>
                    <?= $t('collection.specimen.status.plan') ?>
                </a>
            </div>
            <p class="passport-consult">
                <?= $t('collection.specimen.status.consult') ?>
                <a href="/clinic#clinic-consultant" class="passport-consult__link"><?= $t('collection.specimen.status.consultLink') ?></a>
            </p>
        </div>

        <?php if ($scroll !== ''): ?>
            <p class="passport-hero__scroll" lang="ja" aria-hidden="true"><?= $e($scroll) ?></p>
        <?php endif; ?>
    </section>

    <dl class="passport-specs">
        <div class="passport-spec">
            <dt class="passport-spec__label"><?= $t('collection.specimen.specs.style') ?></dt>
            <dd class="passport-spec__value"><?= $term((string) $tree['style']) ?></dd>
            <dd class="passport-spec__desc"><?= $e($tree['styleDescription']) ?></dd>
        </div>
        <div class="passport-spec">
            <dt class="passport-spec__label"><?= $t('collection.specimen.specs.substrate') ?></dt>
            <dd class="passport-spec__value"><?= $term((string) $tree['substrate']) ?></dd>
            <dd class="passport-spec__desc"><?= $e($tree['substrateMix']) ?></dd>
        </div>
        <div class="passport-spec">
            <dt class="passport-spec__label"><?= $t('collection.specimen.specs.pot') ?></dt>
            <dd class="passport-spec__value"><?= $term((string) $tree['pot']) ?></dd>
            <dd class="passport-spec__desc"><?= $e($tree['potDescription']) ?></dd>
        </div>
    </dl>

    <?php include __DIR__ . '/partials/passport-year.html.php'; ?>

    <div class="passport-columns">
    <div class="passport-main">
        <?php include __DIR__ . '/partials/passport-schedule.html.php'; ?>

        <?php include __DIR__ . '/partials/passport-scan.html.php'; ?>
    </div>

    <div class="passport-side">
        <section class="passport-history" aria-labelledby="passport-history-title">
            <header class="passport-section-header">
                <h2 class="passport-section-header__title" id="passport-history-title"><?= $t('collection.specimen.history.title') ?></h2>
                <span class="passport-section-header__count"><?= $t('collection.specimen.history.entries', ['count' => count($tree['history'])]) ?></span>
            </header>

            <ol class="passport-timeline">
                    <?php foreach ($tree['history'] as $entry): ?>
                        <?php
                        $imageCount = count($entry['images']);
                        // Data wpisu to „miesiąc rok”: rok stoi duży na osi, miesiąc przy rodzaju zabiegu.
                        [$entryMonth, $entryYear] = [...explode(' ', (string) $entry['date'], 2), ''];
                        ?>
                        <li class="passport-entry">
                            <p class="passport-entry__year"><?= $e($entryYear) ?></p>
                            <article class="passport-entry__card">
                                <p class="passport-entry__meta"><?= $e($entryMonth) ?>, <?= $e(mb_strtolower($entry['type'])) ?></p>
                                <h3 class="passport-entry__title"><?= $e($entry['title']) ?></h3>
                                <p class="passport-entry__text"><?= $e($entry['description']) ?></p>

                                <?php if ($imageCount > 0): ?>
                                    <div class="passport-gallery<?= $imageCount === 1 ? ' passport-gallery--single' : '' ?>">
                                        <?php foreach ($entry['images'] as $image): ?>
                                            <figure class="passport-shot">
                                                <div class="passport-shot__frame">
                                                    <img src="<?= $e($image['src']) ?>" alt="<?= $e($entry['title'] . ': ' . $image['label']) ?>" width="400" height="300" loading="lazy">
                                                    <span class="passport-shot__label"><?= $e($image['label']) ?></span>
                                                </div>
                                                <?php if ($image['caption'] !== null): ?>
                                                    <figcaption class="passport-shot__caption"><?= $e($image['caption']) ?></figcaption>
                                                <?php endif; ?>
                                            </figure>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </article>
                        </li>
                    <?php endforeach; ?>
            </ol>
        </section>

        <section class="passport-photos" aria-labelledby="passport-photos-title" data-photos>
            <header class="passport-section-header">
                <h2 class="passport-section-header__title" id="passport-photos-title"><?= $t('collection.specimen.photos.title') ?></h2>
                <?php if ($photoCount > 0): ?>
                    <span class="passport-section-header__count"><?= $t('collection.specimen.photos.files', ['count' => $photoCount]) ?></span>
                <?php endif; ?>
            </header>

            <?php if ($photos !== []): ?>
                <ul class="passport-photos__grid">
                    <?php foreach ($photos as $photo): ?>
                        <?php
                        $photoMoment = \App\Support\PolishDate::now()->setTimestamp((int) $photo['at']);
                        $photoVideo = \App\Service\MediaStorage::isVideo((string) $photo['file']);
                        $photoLabel = $photo['caption'] !== '' ? $photo['caption'] : $translator->t($photoVideo ? 'collection.specimen.photos.videoLabel' : 'collection.specimen.photos.photoLabel', ['name' => (string) $tree['name']]);
                        ?>
                        <li class="passport-photos__item<?= $photoVideo ? ' passport-photos__item--video' : '' ?>" data-glide="photo-<?= $e($photo['id']) ?>">
                            <?php if ($photoVideo): ?>
                                <div class="passport-photos__link">
                                    <video src="/media/<?= $e($photo['file']) ?>" controls preload="metadata" playsinline width="240" height="240" aria-label="<?= $e($photoLabel) ?>"></video>
                            <?php else: ?>
                                <a href="/media/<?= $e($photo['file']) ?>" target="_blank" rel="noopener" class="passport-photos__link">
                                    <img src="/media/<?= $e($photo['file']) ?>" alt="<?= $e($photoLabel) ?>" width="240" height="240" loading="lazy">
                            <?php endif; ?>
                                <span class="passport-photos__date">
                                    <time datetime="<?= $e($photoMoment->format('c')) ?>"><?= $e(\App\Support\PolishDate::dayMonthYear($photoMoment)) ?></time>
                                    <span><?= $e($photoMoment->format('H:i')) ?></span>
                                </span>
                            <?= $photoVideo ? '</div>' : '</a>' ?>
                            <?php if (!$photoVideo): ?>
                                <form action="<?= $treeUrl ?>/scan" method="POST" class="passport-photos__scan" data-scan-form>
                                    <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                    <input type="hidden" name="photo_id" value="<?= $e($photo['id']) ?>">
                                    <button type="submit" aria-label="<?= $t('collection.specimen.photos.scan') ?>" title="<?= $t('collection.specimen.photos.scan') ?>"><span class="ms" aria-hidden="true">center_focus_strong</span></button>
                                </form>
                            <?php endif; ?>
                            <?php // Plik znika na zawsze: klik otwiera potwierdzenie, a przytrzymanie kosza (specimen.js) usuwa od razu. ?>
                            <details class="passport-photos__remove" name="photo-remove">
                                <summary aria-label="<?= $t($photoVideo ? 'collection.specimen.photos.deleteVideo' : 'collection.specimen.photos.deletePhoto') ?>" data-photo-hold>
                                    <span class="ms passport-photos__bin" aria-hidden="true">delete</span>
                                    <span class="ms passport-photos__close" aria-hidden="true">close</span>
                                </summary>
                                <form action="<?= $treeUrl ?>/photos/delete" method="POST" class="passport-photos__confirm" data-photo-delete>
                                    <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                    <input type="hidden" name="photo" value="<?= $e($photo['id']) ?>">
                                    <input type="hidden" name="_back" value="<?= $treeUrl ?>">
                                    <button type="submit"><?= $t('collection.specimen.photos.deleteConfirm') ?></button>
                                </form>
                            </details>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="passport-upload<?= $photos === [] ? ' passport-upload--empty' : '' ?>" action="<?= $treeUrl ?>/photos" method="POST" enctype="multipart/form-data" data-photo-form data-glide="<?= $photos === [] ? 'upload-empty' : 'upload' ?>">
                <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                <input type="hidden" name="_back" value="<?= $treeUrl ?>">
                <label class="btn passport-upload__label" for="passport-photo">
                    <span class="ms" aria-hidden="true">add_a_photo</span>
                    <span><?= $t('collection.specimen.photos.add') ?></span>
                    <?php if ($photos === []): ?>
                        <span class="passport-upload__why"><?= $t('collection.specimen.photos.empty') ?></span>
                    <?php endif; ?>
                </label>
                <input class="visually-hidden" id="passport-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" aria-describedby="passport-photo-hint" data-photo-input required>
                <button type="submit" class="btn passport-upload__send"><?= $t('collection.specimen.photos.send') ?></button>
                <p class="passport-upload__hint" id="passport-photo-hint"><?= $t('collection.specimen.photos.hint') ?></p>
            </form>
        </section>

        <?php if ($location !== null): ?>
            <section class="passport-location" aria-labelledby="passport-location-title">
                <header class="passport-section-header">
                    <h2 class="passport-section-header__title" id="passport-location-title"><?= $t('collection.specimen.location.title') ?></h2>
                    <span class="passport-section-header__count"><?= $e($locationLabel) ?></span>
                </header>
                <p class="passport-location__lead"><?= $t('collection.specimen.location.lead') ?></p>
                <iframe class="passport-location__map" src="<?= $e($mapUrl) ?>" title="<?= $t('collection.specimen.location.map', ['name' => (string) $tree['name']]) ?>" width="800" height="450" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                <a class="passport-location__link" href="<?= $e($osmUrl) ?>" target="_blank" rel="noopener">
                    <?= $t('collection.specimen.location.open') ?>
                    <span class="ms" aria-hidden="true">open_in_new</span>
                </a>
            </section>
        <?php endif; ?>

        <section class="passport-remove" aria-labelledby="passport-remove-title" data-glide="remove">
            <h2 class="passport-remove__title" id="passport-remove-title"><?= $t(!empty($tree['editable']) ? 'collection.specimen.remove.titleEdit' : 'collection.specimen.remove.title') ?></h2>
            <?php if (!empty($tree['editable'])): ?>
                <a href="<?= $treeUrl ?>/edit" class="btn btn--secondary passport-remove__edit">
                    <span class="ms" aria-hidden="true">edit</span>
                    <?= $t('collection.specimen.remove.edit') ?>
                </a>
            <?php endif; ?>
            <details class="passport-remove__box">
                <summary class="btn btn--secondary passport-remove__toggle">
                    <span class="ms" aria-hidden="true">delete</span>
                    <?= $t('collection.specimen.remove.toggle') ?>
                </summary>
                <form action="<?= $treeUrl ?>/delete" method="POST" class="passport-remove__form">
                    <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                    <p class="passport-remove__text">
                        <?= $t('collection.specimen.remove.text', ['name' => (string) $tree['name']]) ?>
                        <?= empty($tree['editable']) ? $t('collection.specimen.remove.demo') : '' ?>
                        <?= $t('collection.specimen.remove.irreversible') ?>
                    </p>
                    <button type="submit" class="btn btn--tertiary"><?= $t('collection.specimen.remove.confirm') ?></button>
                </form>
            </details>
        </section>
    </div>
    </div>

    <?php include __DIR__ . '/partials/passport-sensor.html.php'; ?>
</div>
