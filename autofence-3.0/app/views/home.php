<?php
$cards = [
    ['Ogrodzenia<br>panelowe', 'Ogrodzenia panelowe', 'mesh', 'panel', ['panelowe-2d', 'panelowe-3d']],
    ['Ogrodzenia<br>palisadowe', 'Ogrodzenia palisadowe', 'slats', 'slat', ['palisadowe-poziome', 'palisadowe-pionowe', 'zaluzjowe', 'frontowe', 'przesla']],
    ['Ogrodzenia<br>betonowe / Joniec', 'Ogrodzenia betonowe / Joniec', 'concrete', 'wall', ['betonowe', 'joniec']],
    ['Bramy<br>przesuwne', 'Bramy przesuwne', 'gate', 'gate', ['bramy-przesuwne', 'bramy-dwuskrzydlowe', 'furtki', 'szlabany', 'napedy']],
    ['Wideodomofony', 'Wideodomofony', 'intercom', 'intercom', ['wideodomofony']],
    ['Monitoring', 'Monitoring', 'camera', 'camera', ['monitoring']],
];
$gallery = [
    ['gallery-wall', 'Palisada żaluzjowa', 'Palisady'],
    ['gallery-mesh', 'Panele stalowe przy ogrodzie', 'Panele'],
    ['concrete', 'Modułowe ogrodzenie betonowe', 'Beton'],
    ['gallery-gate', 'Brama przesuwna na podjeździe', 'Bramy'],
];
$menus = ['Ogrodzenia' => [0, 1, 2], 'Bramy i furtki' => [3], 'Automatyka' => [3, 4, 5]];
$phone = preg_replace('/[^+0-9]/', '', $config['phone']);
$title = $home ? ($config['seo']['/']['title'] ?? 'Ogrodzenia Łomża – produkcja, sprzedaż i montaż | AutoFence') : ($gone ? 'Strona wycofana | AutoFence' : 'Nie znaleziono strony | AutoFence');
$description = $config['seo']['/']['description'] ?? 'AutoFence – ogrodzenia panelowe i palisadowe, bramy oraz automatyka. Produkcja, sprzedaż i montaż w Łomży i okolicach. Sprawdź orientacyjny koszt.';
$canonical = rtrim($config['url'], '/') . '/';
?>
<!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<?php if ($home): ?>
<meta name="description" content="<?= e($description) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($canonical) ?>assets/hero-1280.webp">
<?php if ($config['search_console']): ?><meta name="google-site-verification" content="<?= e($config['search_console']) ?>"><?php endif; ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'Organization', 'name' => 'AutoFence', 'url' => $canonical, 'areaServed' => $towns],
    ['@type' => 'WebSite', 'name' => 'AutoFence', 'url' => $canonical, 'inLanguage' => 'pl-PL'],
]], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
<link rel="icon" href="/assets/mark.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/site.css">
<script src="/assets/site.js" defer></script>
</head>
<body>
<a class="skip" href="#tresc">Przejdź do treści</a>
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
                            <a class="mega-item" href="/#oferta" data-category="<?= $i ?>">
                                <?= photo($item[2], '', '170px') ?>
                                <span><?= icon($item[3]) ?><strong><?= e($item[1]) ?></strong><small><?= e($categories[$item[4][0]][1]) ?></small></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
            <a href="/#realizacje">Realizacje</a>
            <a href="/#kalkulator">Kalkulator</a>
            <a href="/#kontakt">Kontakt</a>
        </nav>
        <a class="button header-cta" href="/#kontakt">Darmowa wycena <?= icon('arrow') ?></a>
    </div>
</header>
<?php if (!$home): ?>
<main id="tresc" class="wrap error-page">
    <p><?= $gone ? '410' : '404' ?></p>
    <h1><?= $gone ? 'Ta strona została wycofana' : 'Nie znaleziono strony' ?></h1>
    <a class="button" href="/">Wróć na stronę główną <?= icon('arrow') ?></a>
</main>
<?php else: ?>
<main id="tresc">
    <section class="hero" aria-labelledby="hero-title">
        <img class="hero-photo" src="/assets/hero-1920.webp" srcset="/assets/hero-768.webp 768w, /assets/hero-1280.webp 1280w, /assets/hero-1920.webp 1920w" sizes="100vw" width="1920" height="373" alt="Wizualizacja nowoczesnego domu z antracytową bramą przesuwną i ogrodzeniem palisadowym" fetchpriority="high">
        <div class="hero-inner">
            <h1 id="hero-title">Nowoczesne ogrodzenia,<br> bramy i automatyka</h1>
            <p>Kompleksowe rozwiązania dla Twojej posesji –<br> Łomża i okolice.</p>
            <div class="hero-actions">
                <a class="button" href="#kontakt"><?= icon('calc') ?> Darmowa wycena <?= icon('arrow') ?></a>
                <a class="button outline light" href="#realizacje"><?= icon('play') ?> Zobacz realizacje</a>
            </div>
            <ul class="hero-perks">
                <li><?= icon('shield') ?><span>Solidne<br> wykonanie</span></li>
                <li><?= icon('tools') ?><span>Montaż<br> od A do Z</span></li>
                <li><?= icon('pin') ?><span>Łomża<br> i okolice</span></li>
            </ul>
        </div>
        <span class="hero-caption">Wizualizacja demonstracyjna</span>
    </section>
    <section class="estimate" id="kalkulator" aria-labelledby="calc-title">
        <form id="quick-estimate">
            <div class="estimate-title"><?= icon('calc') ?><div><h2 id="calc-title">Szybki kalkulator<br> ogrodzenia</h2><p>Sprawdź orientacyjny koszt<br> w kilka sekund.</p></div></div>
            <label>Rodzaj ogrodzenia <select name="type">
                <?php foreach ($pricing['types'] as $slug => [$name, $rate]): ?>
                    <option value="<?= e($slug) ?>" data-rate="<?= e($rate) ?>" <?= $slug === 'panelowe-3d' ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Długość ogrodzenia <span class="input-unit"><input name="length" type="number" min="1" max="5000" step="0.01" value="50" required><span>mb</span></span></label>
            <label>Wysokość <select name="height">
                <?php foreach ($pricing['heights'] as $height => $factor): ?>
                    <option value="<?= e($height) ?>" data-factor="<?= e($factor) ?>" <?= $height === 150 ? 'selected' : '' ?>><?= e(number_format($height / 100, 2, ',', ' ')) ?> m</option>
                <?php endforeach; ?>
            </select></label>
            <button type="submit" class="button">Oblicz koszt <?= icon('arrow') ?></button>
            <div class="estimate-result" hidden>
                <div class="estimate-options">
                    <label><input type="checkbox" name="base" value="<?= e($pricing['extras']['base']) ?>"> Podmurówka</label>
                    <label><input type="checkbox" name="labor" value="<?= e($pricing['extras']['labor']) ?>"> Montaż</label>
                </div>
                <div class="estimate-values">
                    <div>Materiały <output id="materials"></output></div><div>Montaż <output id="labor-cost"></output></div><div>Razem <output id="total"></output></div>
                </div>
                <p><?= $pricing['demo'] ? 'Ceny demonstracyjne. ' : '' ?>Wynik ma charakter orientacyjny.</p>
                <a class="button outline" href="#kontakt">Zapytaj o wycenę <?= icon('arrow') ?></a>
            </div>
        </form>
    </section>
    <div class="wrap home-content">
        <section id="oferta" aria-label="Kategorie oferty" class="categories">
            <?php foreach ($cards as $i => [$label, $name, $image, $symbol]): ?>
            <a class="category" href="#oferta-<?= $i ?>" data-category="<?= $i ?>">
                <?= photo($image, 'Wizualizacja – ' . $name, '(max-width: 620px) 46vw, (max-width: 980px) 31vw, 15vw') ?>
                <span class="category-label"><?= icon($symbol) ?><strong><?= $label ?></strong><?= icon('chevron', 'category-arrow') ?></span>
            </a>
            <?php endforeach; ?>
        </section>
        <section class="advantages" aria-labelledby="advantages-title">
            <div class="advantage intro"><h2 id="advantages-title">Dlaczego my?</h2><p>Stawiamy na jakość, terminowość<br> i kompleksową obsługę.</p></div>
            <?php foreach ([
                ['factory', 'Własna produkcja', 'Metalowe ogrodzenia<br> dopasowane na wymiar.'],
                ['tools', 'Profesjonalny montaż', 'Doradztwo, przygotowanie<br> i montaż ogrodzenia.'],
                ['bolt', 'Indywidualna wycena', 'Koszt dopasowany do<br> Twojego zamówienia.'],
                ['car', 'Dojazd do klienta', 'Pomiar i doradztwo<br> na miejscu.'],
            ] as [$symbol, $head, $copy]): ?>
                <div class="advantage"><?= icon($symbol) ?><div><h3><?= e($head) ?></h3><p><?= $copy ?></p></div></div>
            <?php endforeach; ?>
        </section>
        <section id="realizacje" class="projects" aria-labelledby="gallery-title">
            <div class="projects-intro">
                <h2 class="ruled" id="gallery-title">Realizacje</h2>
                <p>Zobacz przykłady ogrodzeń,<br> bram i automatyki.<br> Wizualizacje demonstracyjne.</p>
                <a href="#galeria" class="button outline small" data-gallery>Otwórz galerię <?= icon('arrow') ?></a>
            </div>
            <?php foreach ($gallery as $i => [$image, $name]): ?>
                <a class="project" href="/assets/<?= e($image) ?>-640.webp" data-photo="<?= $i ?>" aria-label="<?= e($name) ?> – otwórz wizualizację">
                    <?= photo($image, 'Wizualizacja – ' . $name) ?>
                </a>
            <?php endforeach; ?>
        </section>
        <section class="local" aria-labelledby="area-title">
            <?= icon('pin', 'accent') ?>
            <div><h2 id="area-title">Obszar działania</h2><p>Działamy w Łomży i okolicznych miejscowościach. Zapewniamy dojazd, pomiar i wycenę.</p></div>
            <div class="area-places"><div class="area-tag"><?= icon('pin') ?> Łomża</div><p>Obsługujemy m.in.</p><p class="towns"><?= e(implode(' · ', array_slice($towns, 1))) ?></p></div>
        </section>
        <section class="faq" aria-labelledby="faq-title">
            <div class="faq-intro"><?= icon('help', 'accent') ?><div><h2 id="faq-title">Najczęściej zadawane pytania</h2><p>Sprawdź odpowiedzi na pytania<br> o ogrodzenia, wycenę i montaż.</p><button class="more-faq" type="button" aria-expanded="false" aria-controls="faq-more" hidden>Więcej pytań <?= icon('chevron') ?></button></div></div>
            <div class="faq-grid">
                <?php foreach (array_slice($faqs, 0, 4, true) as $question => $answer): ?>
                    <details><summary><?= e($question) ?><?= icon('chevron') ?></summary><p><?= e($answer) ?></p></details>
                <?php endforeach; ?>
                <div class="faq-more" id="faq-more">
                    <?php foreach (array_slice($faqs, 4, null, true) as $question => $answer): ?>
                        <details><summary><?= e($question) ?><?= icon('chevron') ?></summary><p><?= e($answer) ?></p></details>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>
    <section class="contact" id="kontakt">
        <div class="contact-inner">
            <div><h2 class="ruled">Planujesz ogrodzenie, bramę lub automatykę?</h2><p><?= $config['email'] || $phone ? 'Skontaktuj się z nami i otrzymaj indywidualną wycenę.' : 'Sprawdź orientacyjny koszt w kalkulatorze ogrodzeń.' ?></p></div>
            <div class="contact-actions">
                <?php if ($config['email']): ?><a href="mailto:<?= e($config['email']) ?>" class="button"><?= icon('calc') ?> Darmowa wycena <?= icon('arrow') ?></a><?php endif; ?>
                <?php if ($phone): ?><a href="tel:<?= e($phone) ?>" class="button outline light"><?= icon('phone') ?> <?= e($config['phone']) ?></a><?php endif; ?>
                <?php if (!$config['email'] && !$phone): ?><a href="#kalkulator" class="button"><?= icon('calc') ?> Oblicz koszt <?= icon('arrow') ?></a><?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php foreach ($cards as $i => [, $name, $image, , $slugs]): ?>
    <dialog id="oferta-<?= $i ?>" aria-labelledby="category-title-<?= $i ?>">
        <button class="dialog-close" type="button" aria-label="Zamknij"><?= icon('close') ?></button>
        <?= photo($image, 'Wizualizacja – ' . $name, '(max-width: 650px) 90vw, 620px') ?>
        <div class="dialog-body">
            <h2 id="category-title-<?= $i ?>"><?= e($name) ?></h2>
            <p class="demo-label">Wizualizacja demonstracyjna</p>
            <ul class="category-items">
                <?php foreach ($slugs as $slug): ?>
                    <li><strong><?= e($categories[$slug][0]) ?></strong><p><?= e($categories[$slug][1]) ?></p></li>
                <?php endforeach; ?>
            </ul>
            <?php if (isset($pricing['types'][$slugs[0]])): ?>
                <a class="button" href="#kalkulator" data-use-type="<?= e($slugs[0]) ?>">Sprawdź koszt ogrodzenia <?= icon('arrow') ?></a>
            <?php else: ?>
                <a class="button" href="#kontakt" data-close-dialog>Kontakt w sprawie wyceny <?= icon('arrow') ?></a>
            <?php endif; ?>
        </div>
    </dialog>
<?php endforeach; ?>
<dialog id="galeria" aria-labelledby="gallery-dialog-title">
    <button class="dialog-close" type="button" aria-label="Zamknij"><?= icon('close') ?></button>
    <div class="dialog-body">
        <h2 id="gallery-dialog-title">Galeria wizualizacji</h2>
        <label class="filter-label">Kategoria <select id="gallery-filter"><option value="">Wszystkie</option><?php foreach ($gallery as [, , $group]): ?><option><?= e($group) ?></option><?php endforeach; ?></select></label>
        <div class="gallery-grid">
            <?php foreach ($gallery as $i => [$image, $name, $group]): ?>
                <figure data-group="<?= e($group) ?>">
                    <a href="/assets/<?= e($image) ?>-640.webp" data-photo="<?= $i ?>"><?= photo($image, e($name)) ?></a>
                    <figcaption><?= e($name) ?></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</dialog>
<dialog id="photo-dialog" aria-label="Podgląd wizualizacji">
    <button class="dialog-close" type="button" aria-label="Zamknij"><?= icon('close') ?></button>
    <figure><img alt=""><figcaption></figcaption></figure>
</dialog>
<?php endif; ?>
<footer class="footer">
    <div class="footer-inner">
        <a href="/" aria-label="AutoFence – strona główna"><?= logo() ?></a>
        <p>Nowoczesne ogrodzenia, bramy i automatyka<br>Łomża i okolice</p>
        <div class="footer-links"><strong>Nawigacja</strong><a href="/#oferta">Ogrodzenia</a><a href="/#realizacje">Realizacje</a><a href="/#kalkulator">Kalkulator</a></div>
        <div class="footer-links"><strong>Kontakt</strong><a href="/#kontakt">Łomża i okolice</a>
            <?php if ($phone): ?><a href="tel:<?= e($phone) ?>"><?= e($config['phone']) ?></a><?php endif; ?>
            <?php if ($config['email']): ?><a href="mailto:<?= e($config['email']) ?>"><?= e($config['email']) ?></a><?php endif; ?>
        </div>
        <div class="footer-links"><strong>AutoFence 3.0</strong><span>Build 1001 · Premium Foundation</span></div>
    </div>
</footer>
<nav class="mobile-bar" aria-label="Szybkie działania">
    <?php if ($phone): ?><a href="tel:<?= e($phone) ?>"><?= icon('phone') ?> Zadzwoń</a><?php else: ?><a href="/#kontakt"><?= icon('pin') ?> Kontakt</a><?php endif; ?>
    <a href="/#kalkulator"><?= icon('calc') ?> Kalkulator</a>
    <button type="button" data-mobile-menu><?= icon('menu') ?> Menu</button>
</nav>
</body>
</html>
