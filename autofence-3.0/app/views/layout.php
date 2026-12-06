<?php
$phone = companyPhoneUri($config['phone']);
$withContactWidget = $config['contact_widget'] && !seoProtected($page['path']) && !in_array($page['view'],['admin','install','error'],true) && empty($page['private']);
$inlineContact = in_array($page['view'],['contact','configurator','planner','calculator'],true);
$withConsent = seoAnalyticsPageAllowed($page['path'],$_GET) && !in_array($page['view'],['admin','install','error'],true);
$analyticsPayload = $withConsent ? [
    'tags'=>(in_array($page['path'],['/wycena','/kontakt'],true) && empty($quote['conversion']) && !$page['canonical']) ? [] : $tags,
    'origin'=>SEO_ORIGIN,'path'=>$page['canonical_path'] ?? $page['path'],
    'scope'=>$page['canonical'] !== '' ? 'public' : 'form',
    'product'=>($page['product']['status'] ?? '')==='published' && !empty($page['product']['approved']) ? $page['product']['sku'] : '',
    'conversion'=>$quote['conversion'] ?? '',
    'measurement'=>($quote['conversionForm'] ?? '') === 'pomiar',
] : [];
$canonical = $page['canonical'];
$title = $page['title'] . ' | AutoFence';
$description = $page['description'];
$image = SEO_ORIGIN . (($page['share_image'] ?? '') ?: '/assets/' . ($page['image'] ?? 'hero-1280') . '.webp');
$schema = seoSchema($page, $config, $canonical, $image);
$verification = $config['seo_settings']['google_verification'] ?? $config['search_console'];
?><!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<?php if ($description !== ''): ?><meta name="description" content="<?= e($description) ?>"><?php endif; ?>
<?php if ($page['robots'] !== null): ?><meta name="robots" content="<?= e($page['robots']) ?>"><?php endif; ?>
<?php if ($canonical !== ''): ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="<?= $page['view'] === 'article' ? 'article' : 'website' ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($image) ?>">
<meta property="og:locale" content="pl_PL">
<meta property="og:site_name" content="AutoFence">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($description) ?>">
<meta name="twitter:image" content="<?= e($image) ?>">
<?php endif; ?>
<?php if ($page['view'] === 'home' && is_string($verification) && preg_match('/\A[A-Za-z0-9_-]{10,128}\z/D', $verification)): ?><meta name="google-site-verification" content="<?= e($verification) ?>"><?php endif; ?>
<?php if ($schema): ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => $schema], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
<link rel="icon" href="/assets/mark.svg" type="image/svg+xml">
<?php if ($page['view'] === 'home'): ?><link rel="preload" as="image" href="/assets/hero-480.webp" media="(max-width: 520px)" fetchpriority="high"><?php endif; ?>
<link rel="stylesheet" href="/assets/site.css?v=1008.6">
<link rel="stylesheet" href="/assets/build-1002.css?v=1004">
<?php if ($page['view'] !== 'admin'): ?><script src="/assets/site.js?v=1008.6" defer></script><?php endif; ?>
<?php if (in_array($page['view'], ['home', 'configurator', 'calculator'], true)): ?>
<script src="/assets/tools.js?v=1008.2" defer></script>
<?php endif; ?>
<link rel="stylesheet" href="/assets/build-1003.css?v=1003">
<link rel="stylesheet" href="/assets/build-1004.css?v=1004">
<link rel="stylesheet" href="/assets/build-1008.css?v=1008.6">
<link rel="stylesheet" href="/assets/contact.css?v=1010.1">
<?php if (str_starts_with($page['view'],'catalog')||in_array($page['view'],['planner','configurator','admin','project','projects','comb-landing'],true)): ?>
<link rel="stylesheet" href="/assets/build-1005.css?v=1008.6">
<script type="module" src="/assets/catalog.js?v=1008.5"></script>
<?php endif; ?>
<?php if ($page['view']==='catalog-cart'): ?><script type="module" src="/assets/catalog-cart.js?v=1005"></script><?php endif; ?>
<?php if ($page['view']==='admin'): ?>
<link rel="stylesheet" href="/assets/build-1006.css?v=1009.2">
<?php if (in_array('1007',$admin['versions']??[],true)): ?>
<link rel="stylesheet" href="/assets/erp.css?v=1007.6">
<script type="module" src="/assets/erp.js?v=1010.2"></script>
<?php endif; ?>
<link rel="stylesheet" href="/assets/admin.css?v=1010.2">
<script type="module" src="/assets/admin.js?v=1010.2"></script>
<script type="module" src="/assets/catalog-admin.js?v=1005"></script>
<?php if (isset($salesAdmin)): ?><script type="module" src="/assets/sales-editor.js?v=1006"></script><?php endif; ?>
<?php if (($salesAdmin['module'] ?? '')==='seo-centrum'): ?><script src="/assets/seo-panel.js?v=1008.4" defer></script><?php endif; ?>
<?php endif; ?>
<?php if (in_array($page['view'],['configurator','planner'],true)): ?><link rel="stylesheet" href="/assets/joniec.css?v=1005"><?php endif; ?>
<?php if ($page['view'] === 'configurator'): ?>
<link rel="stylesheet" href="/assets/fence-drawing.css?v=1004-drawing">
<script type="module" src="/assets/studio.js?v=1008.5"></script>
<?php endif; ?>
<?php if ($page['view'] === 'planner' && !$sharedError): ?><script type="module" src="/assets/planner.js?v=1008.5"></script><?php endif; ?>
<?php if ($page['view'] === 'service-area'): ?><script src="/assets/location-map.js?v=1008.3" defer></script><?php endif; ?>
<?php if ($withConsent): ?><script src="/assets/consent.js?v=1010.1" defer></script><?php endif; ?>
</head>
<body class="page-<?= e($page['view']) ?>">
<a class="skip" href="#tresc">Przejdź do treści</a>
<?php if ($page['view'] !== 'admin'): ?>
<header class="header">
    <div class="header-inner">
        <a href="/" aria-label="AutoFence – strona główna"><?= logo() ?></a>
        <button class="mobile-toggle" type="button" aria-expanded="false" aria-controls="navigation" aria-label="Menu"><?= icon('menu') ?></button>
        <nav class="navigation" id="navigation" aria-label="Nawigacja główna">
            <?php foreach ($menus as $label => $indices): ?>
                <details class="nav-group">
                    <summary><?= e($label) ?> <?= icon('chevron') ?></summary>
                    <div class="mega">
                        <?php foreach ($indices as $i): $item = $cards[$i]; ?>
                            <a class="mega-item" href="<?= e($categoryLinks[$i]) ?>" <?= $page['view'] === 'home' ? 'data-category="' . $i . '"' : '' ?>>
                                <?= photo($item[2], '', '170px') ?>
                                <span><?= icon($item[3]) ?><strong><?= e($item[1]) ?></strong><small><?= e($categories[$item[4][0]][1]) ?></small></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
            <a href="/katalog" <?= strpos($page['view'],'catalog')===0?'aria-current="page"':'' ?>>Katalog</a>
            <a href="/realizacje">Realizacje</a>
            <a href="/konfigurator" <?= $page['view'] === 'configurator' ? 'aria-current="page"' : '' ?>>Konfigurator</a>
            <a href="/planer-ogrodzenia" <?= $page['view'] === 'planner' ? 'aria-current="page"' : '' ?>>Planer działki</a>
            <a href="/kalkulatory" <?= in_array($page['view'], ['calculator', 'calculators'], true) ? 'aria-current="page"' : '' ?>>Kalkulatory</a>
            <a href="/kontakt" <?= $page['view'] === 'contact' ? 'aria-current="page"' : '' ?>>Kontakt</a>
        </nav>
        <?php if ($page['view'] !== 'admin'): ?><div class="header-cta header-contact">
            <a class="header-phone" href="tel:<?= e($phone) ?>" aria-label="<?= e('Zadzwoń: '.$config['phone']) ?>"><?= icon('phone') ?> <span><?= e($config['phone']) ?></span></a>
            <a class="button" href="/wycena">Darmowa wycena <?= icon('arrow') ?></a>
        </div><?php endif; ?>
    </div>
</header>
<?php endif; ?>
<?php require __DIR__ . '/' . ($page['view']==='project'?'projects':$page['view']) . '.php'; ?>
<?php if (str_starts_with($page['view'],'catalog')||in_array($page['view'],['planner','configurator'],true)): ?>
    <dialog id="sales-dialog" class="catalog-dialog" aria-label="Podgląd katalogu"><button data-close-sales class="studio-button dialog-close" type="button">Zamknij</button><div data-dialog-content></div></dialog>
    <p class="catalog-toast" data-sales-message role="status" hidden></p>
<?php endif; ?>
<?php if ($page['view'] !== 'admin'): ?>
<?php if ($withContactWidget): require __DIR__.'/contact-widget.php'; endif; ?>
<footer class="footer">
    <div class="wrap footer-layout">
        <div class="footer-brand">
            <a href="/" aria-label="AutoFence – strona główna"><?= logo() ?></a>
            <p>Produkcja, sprzedaż i montaż ogrodzeń.<br>Łomża i okolice.</p>
            <?php if ($phone): ?><a href="tel:<?= e($phone) ?>"><?= e($config['phone']) ?></a><?php endif; ?>
            <?php if ($config['email']): ?><a href="mailto:<?= e($config['email']) ?>"><?= e($config['email']) ?></a><?php endif; ?>
        </div>
        <div>
            <h2>Oferta</h2>
            <a href="/uslugi">Ogrodzenia, bramy i automatyka</a>
            <a href="/cennik-ogrodzen">Cennik i przykładowe kosztorysy</a>
            <a href="/katalog">Katalog produktów</a>
            <a href="/ogrodzenia-grzebieniowe">Ogrodzenia grzebieniowe</a>
            <a href="/#polecane">Polecane produkty</a>
            <a href="/#porownanie">Porównanie systemów</a>
            <a href="/realizacje">Galeria realizacji</a>
            <a href="/#dla-firm">Oferta dla inwestycji</a>
        </div>
        <div>
            <h2>Narzędzia</h2>
            <a href="/konfigurator">Konfigurator ogrodzeń 3D</a>
            <a href="/planer-ogrodzenia">Planer ogrodzenia działki</a>
            <a href="/kalkulatory">Kalkulatory kosztów i materiałów</a>
            <a href="/kalkulatory/panele-i-slupki">Liczba paneli i słupków</a>
            <a href="/kalkulatory/montaz">Koszt montażu</a>
            <a href="/kalkulatory/brama">Koszt bramy</a>
            <a href="/porownywarka">Porównywarka produktów</a>
            <a href="/koszyk-wyceny">Koszyk wyceny</a>
        </div>
        <div>
            <h2>Pomoc i kontakt</h2>
            <a href="/poradniki">Poradniki branżowe</a>
            <a href="/#faq">Najczęstsze pytania</a>
            <a href="/obszar-dzialania">Obszar działania</a>
            <a href="/wycena">Zamów wycenę</a>
            <a href="/kontakt">Kontakt i formularz pomiaru</a>
            <a href="/prywatnosc">Informacja o danych i zgodach</a>
            <?php if ($withConsent): ?><button class="cookie-link" type="button" data-cookie-settings>Ustawienia plików cookie</button><?php endif; ?>
        </div>
    </div>
    <div class="wrap footer-bottom"><span>AutoFence 3.0</span><span>Build 1009</span></div>
</footer>
<nav class="mobile-bar" aria-label="Szybkie działania">
    <a href="/wycena"><?= icon('pin') ?> Wycena</a>
    <?php if ($phone): ?><a href="tel:<?= e($phone) ?>" aria-label="<?= e('Zadzwoń · '.$config['phone']) ?>"><?= icon('phone') ?> Zadzwoń</a>
    <?php else: ?><a href="/kontakt"><?= icon('phone') ?> Kontakt</a><?php endif; ?>
    <button type="button" data-mobile-menu><?= icon('menu') ?> Menu</button>
</nav>
<?php endif; ?>
<?php if ($withConsent): ?>
    <script type="application/json" id="af-analytics"><?= json_encode($analyticsPayload, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) ?></script>
    <?php require __DIR__.'/consent.php'; ?>
<?php endif; ?>
</body>
</html>
