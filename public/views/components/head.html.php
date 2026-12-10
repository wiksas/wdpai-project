<?php
/**
 * Wspólny `<head>`: tytuł, opis, reguły dla robotów i dane strukturalne.
 *
 * Strona do indeksowania podaje w kontrolerze `canonicalPath` (np. `/`) i `pageDescription`: dostaje wtedy
 * adres kanoniczny, Open Graph i `index` bez limitu fragmentu (cytowania w wynikach i odpowiedziach AI).
 * Bez `canonicalPath` strona ma `noindex` (aplikacja po zalogowaniu, logowanie, błędy).
 * Widok może ustawić `$structuredData` (tablica schema.org), która trafia do JSON-LD.
 */
$headText = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$headTitle = (string) ($pageTitle ?? 'KOMOREBI');
$headCanonical = isset($canonicalPath) ? ($appUrl ?? '') . $canonicalPath : null;
?>
<meta charset="UTF-8">
<meta name="color-scheme" content="<?= in_array($theme ?? 'system', ['light', 'dark'], true) ? $theme : 'light dark' ?>">
<meta name="csrf-token" content="<?= $headText($csrfToken ?? '') ?>">
<script nonce="<?= $headText($cspNonce) ?>">(function(){var r=document.documentElement;r.classList.add('js');try{var k='komorebi-theme',t=localStorage.getItem(k),s=r.dataset.theme;if(s!=='system'){if(t!==s)localStorage.setItem(k,s);}else if(t==='light'||t==='dark'){r.dataset.theme=t;document.querySelector('meta[name="color-scheme"]').content=t;}}catch(e){}})();</script>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $headText($headTitle) ?></title>
<?php if (!empty($pageDescription)): ?>
<meta name="description" content="<?= $headText($pageDescription) ?>">
<?php endif; ?>
<?php if ($headCanonical !== null): ?>
<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
<link rel="canonical" href="<?= $headText($headCanonical) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="KOMOREBI">
<meta property="og:locale" content="<?= $lang === 'en' ? 'en_US' : 'pl_PL' ?>">
<meta property="og:title" content="<?= $headText($headTitle) ?>">
<?php if (!empty($pageDescription)): ?>
<meta property="og:description" content="<?= $headText($pageDescription) ?>">
<?php endif; ?>
<meta property="og:url" content="<?= $headText($headCanonical) ?>">
<meta property="og:image" content="<?= $headText(($appUrl ?? '') . '/images/og-komorebi.png') ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= $t('meta.ogImageAlt') ?>">
<meta name="twitter:card" content="summary_large_image">
<?php else: ?>
<meta name="robots" content="noindex">
<?php endif; ?>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Zen+Kaku+Gothic+New:wght@400;500;700&family=Zen+Old+Mincho:wght@400;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..24,400,0..1,0&display=block" rel="stylesheet">
<link rel="stylesheet" href="<?= $asset('/css/style.css') ?>">
<?php
// Teksty dla skryptów (komunikaty walidacji, toasty, siła hasła) z gałęzi `js` katalogu: app.js czyta je w Komorebi.t().
// Układ aplikacji ustawia `$clientLanguage = 'pl'`, bo formularze po zalogowaniu są tylko po polsku.
$headClient = isset($clientLanguage) && $clientLanguage !== $lang ? new \App\Service\Translator($clientLanguage) : $translator;
?>
<script type="application/json" id="komorebi-i18n" nonce="<?= $headText($cspNonce) ?>"><?= json_encode(['lang' => $headClient->language(), 'messages' => $headClient->group('js')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<?php if (!empty($structuredData)): ?>
<script type="application/ld+json" nonce="<?= $headText($cspNonce) ?>"><?= json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<?php endif; ?>
