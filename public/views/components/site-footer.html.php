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

        <p class="site-footer__bottom">&copy; KOMOREBI. <?= $t('chrome.footer.bottom') ?></p>
    </div>
</footer>
