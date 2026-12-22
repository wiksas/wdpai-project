<?php
// Autorstwo zdjęć (CC BY wymaga podania autora i licencji): opis, autor, licencja, strona pliku w Wikimedia Commons.
$photoCredits = [
    ['Juniperus, National Bonsai & Penjing Museum', 'William Neuheisel', 'CC BY 2.0', 'National_Bonsai_%26_Penjing_Museum_(15730143342).jpg'],
    ['Bonsai', 'Preston Keres, USDA', 'Public domain', 'Bonsai_by_Preston_Keres.jpg'],
    ['Juniperus horizontalis', 'Cliff', 'CC BY 2.0', 'Prostrate_Juniper_(Juniperus_horizontalis)_Prostrata_(3506400864).jpg'],
    ['Taxodium mucronatum', 'Cliff', 'CC BY 2.0', 'Montezuma_Cypress_(Taxodium_mucronatum)_(3508643544).jpg'],
    ['Juniperus chinensis ‘Shimpaku’', 'Daderot', 'CC0', 'Juniperus_chinensis_%27Shimpaku%27_-_Portland_Japanese_Garden_-_Portland,_Oregon_-_DSC08162.jpg'],
    ['Acer palmatum', 'Sam Howzit', 'CC BY 2.0', 'Bonsai_(33362746034).jpg'],
    ['Bonsai, National Arboretum', 'DC Gardens', 'CC BY 2.0', 'National_Arboretum_in_April_(23491045411).jpg'],
    ['Pinus thunbergii', 'Cliff', 'CC BY 2.0', 'Cork-Bark_Japanese_Black_Pine_(_Pinus_thunbergii_var._corticosa)_(3502431759).jpg'],
    ['Acer palmatum ‘Kotohime’', 'Cliff', 'CC BY 2.0', 'Japanese_Maple_(Acer_palmatum)_Kotohime_(3503243220).jpg'],
    ['Juniperus chinensis var. sargentii', 'Cliff', 'CC BY 2.0', 'Sargent_Juniper_(Juniperus_chinesis_var._sargentii)_(3501620217).jpg'],
    ['Zelkova serrata', 'Cliff', 'CC BY 2.0', 'Japanese_Zelkova_(Zelkova_serrata)_(3506712046).jpg'],
    ['Ulmus parvifolia', 'Cliff', 'CC BY 2.0', 'Chinese_Elm_(Ulmus_parvifolia)_(3562956639).jpg'],
    ['Ginkgo biloba', 'Tangopaso', 'Public domain', 'Ginkgo_bonsai_D160830_wiring.jpg'],
];
$photoLicenses = [
    'CC BY 2.0' => 'https://creativecommons.org/licenses/by/2.0/',
    'CC0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
];
?>
<footer class="site-footer">
    <div class="site-footer__inner">
        <div class="site-footer__main">
            <div class="site-footer__about">
                <a href="/" class="brand">
                    <?php include __DIR__ . '/logo-mark.html.php'; ?>
                    <span class="brand__text" aria-hidden="true">
                        <span class="brand__name">KOMOREBI</span>
                        <span class="brand__tag"><span lang="ja">木漏れ日</span> · Bonsai</span>
                    </span>
                    <span class="visually-hidden"><?= $t('chrome.brandHome') ?></span>
                </a>
                <p class="site-footer__lead"><?= $t('chrome.footer.lead') ?></p>
                <?php $languageSwitchClass = 'site-footer__lang'; include __DIR__ . '/language-switch.html.php'; ?>
            </div>

            <nav class="site-footer__nav" aria-labelledby="footer-app">
                <h2 class="site-footer__heading" id="footer-app"><?= $t('chrome.footer.appHeading') ?></h2>
                <ul class="site-footer__links">
                    <li><a href="/collection"><?= $t('chrome.nav.collection') ?></a></li>
                    <li><a href="/schedule"><?= $t('chrome.nav.schedule') ?></a></li>
                    <li><a href="/clinic"><?= $t('chrome.nav.clinic') ?></a></li>
                    <li><a href="/studio"><?= $t('chrome.nav.studio') ?></a></li>
                </ul>
            </nav>

            <nav class="site-footer__nav" aria-labelledby="footer-guide">
                <h2 class="site-footer__heading" id="footer-guide"><?= $t('chrome.footer.guideHeading') ?></h2>
                <ul class="site-footer__links">
                    <li><a href="/#ocena-ryzyka"><?= $t('chrome.footer.risk') ?></a></li>
                    <li><a href="/#przyczyny"><?= $t('chrome.footer.causes') ?></a></li>
                    <li><a href="/#pierwsza-pomoc"><?= $t('chrome.footer.rescue') ?></a></li>
                    <li><a href="/#style"><?= $t('chrome.footer.styles') ?></a></li>
                    <li><a href="/#pytania"><?= $t('chrome.footer.faq') ?></a></li>
                </ul>
            </nav>
        </div>

        <details class="site-footer__photos">
            <summary><?= $t('chrome.footer.photos') ?></summary>
            <p><?= $t('chrome.footer.photosLead') ?></p>
            <ul>
                <?php foreach ($photoCredits as [$title, $author, $license, $file]): ?>
                    <li><a href="https://commons.wikimedia.org/wiki/File:<?= htmlspecialchars($file, ENT_QUOTES, 'UTF-8') ?>" rel="noopener"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></a>, <?= $author ?>,
                        <?php if (isset($photoLicenses[$license])): ?><a href="<?= $photoLicenses[$license] ?>" rel="license noopener"><?= $license ?></a><?php else: ?><?= $license ?><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </details>

        <p class="site-footer__bottom">&copy; KOMOREBI. <?= $t('chrome.footer.bottom') ?></p>
    </div>
</footer>
