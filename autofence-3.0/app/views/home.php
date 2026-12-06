<main id="tresc">
    <section class="hero" aria-labelledby="hero-title">
        <picture>
            <source media="(max-width: 520px)" srcset="/assets/hero-480.webp">
            <img class="hero-photo" src="/assets/hero-1920.webp" srcset="/assets/hero-480.webp 480w, /assets/hero-768.webp 768w, /assets/hero-1280.webp 1280w, /assets/hero-1920.webp 1920w" sizes="100vw" width="1920" height="586" alt="Front posesji z ciemną bramą i słupkami z jasnych bloczków" fetchpriority="high">
        </picture>
        <div class="hero-inner">
            <h1 id="hero-title"><?php if (isset($page['heading'])): ?><?= e($page['heading']) ?><?php else: ?>Ogrodzenia na wymiar<br> w Łomży<?php endif; ?></h1>
            <p><?= e($page['lead'] ?? 'Produkujemy i montujemy ogrodzenia oraz bramy. Dobierz technologię, rozplanuj wjazd i przygotuj wycenę dla swojej działki.') ?></p>
            <div class="hero-actions">
                <a class="button" href="/wycena"><?= icon('calc') ?> Darmowa wycena <?= icon('arrow') ?></a>
                <a class="button outline light" href="/konfigurator"><?= icon('panel') ?> Konfigurator 3D</a>
            </div>
            <p class="hero-tools"><a href="/planer-ogrodzenia"><?= icon('pin') ?> Planer działki</a><a href="#kalkulator"><?= icon('calc') ?> Kalkulator kosztów</a><a href="#realizacje"><?= icon('image') ?> Realizacje</a></p>
        </div>
        <span class="hero-caption">Zdjęcie z galerii Bramtex</span>
    </section>
    <section class="estimate" id="kalkulator" aria-labelledby="calc-title">
        <form id="quick-estimate" method="get" action="/konfigurator">
            <div class="estimate-title"><?= icon('calc') ?><div><h2 id="calc-title">Szybki kalkulator<br> ogrodzenia</h2><p>Sprawdź orientacyjny koszt<br> w kilka sekund.</p></div></div>
            <label>Rodzaj ogrodzenia <select name="type">
                <?php foreach ($pricing['types'] as $slug => [$name]): ?>
                    <option value="<?= e($slug) ?>" <?= $slug === 'panelowe-3d' ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Długość ogrodzenia <span class="input-unit"><input name="length" type="number" min="1" max="5000" step="0.01" value="50" required><span>mb</span></span></label>
            <label>Wysokość <select name="height">
                <?php foreach (array_keys($pricing['heights']) as $height): ?>
                    <option value="<?= e($height) ?>" <?= $height === 150 ? 'selected' : '' ?>><?= e(number_format($height / 100, 2, ',', ' ')) ?> m</option>
                <?php endforeach; ?>
            </select></label>
            <button type="submit" class="button">Oblicz koszt <?= icon('arrow') ?></button>
            <p class="estimate-error" id="estimate-error" role="status" hidden></p>
            <div class="estimate-result" hidden>
                <div class="estimate-options">
                    <label><input type="checkbox" name="foundation" value="prefab"> Podmurówka</label>
                    <label><input type="checkbox" name="labor" value="1"> Montaż</label>
                </div>
                <div class="estimate-values">
                    <div>Materiały <output id="materials"></output></div><div>Montaż <output id="labor-cost"></output></div><div><span id="total-label">Razem netto</span> <output id="total"></output></div>
                </div>
                <p><?= $pricing['demo'] ? 'Stawki demonstracyjne. ' : '' ?>Szacunek według długości. Dokładny dobór słupków, docinek, transportu i VAT jest dostępny w konfiguratorze.</p>
                <a class="button outline" href="/wycena" id="quick-quote">Zapytaj o wycenę <?= icon('arrow') ?></a>
            </div>
        </form>
    </section>
    <div class="wrap home-content">
        <section id="oferta" class="home-section" aria-labelledby="offer-title">
        <div class="section-heading">
            <div><h2 id="offer-title" class="ruled">Ogrodzenia, bramy i wyposażenie</h2><p>Wybierz system na całą posesję lub dopasuj pojedynczy element wjazdu.</p></div>
            <div class="offer-actions"><a class="text-link" href="/uslugi">Przeglądaj usługi <?= icon('arrow') ?></a><a class="text-link" href="/katalog">Katalog <?= icon('arrow') ?></a></div>
        </div>
        <div class="categories">
            <?php foreach ($cards as $i => [$label, $name, $image, $symbol]): ?>
            <a class="category" href="<?= e($categoryLinks[$i]) ?>" data-category="<?= $i ?>">
                <?= photo($image, 'Przykład – ' . $name, '(max-width: 620px) 40vw, (max-width: 980px) 31vw, 15vw') ?>
                <span class="category-label"><?= icon($symbol) ?><strong><?= $label ?></strong><?= icon('chevron', 'category-arrow') ?></span>
            </a>
            <?php endforeach; ?>
        </div>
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
        <?php require __DIR__ . '/home-offer.php'; ?>
        <section id="realizacje" class="projects home-section" aria-labelledby="gallery-title">
            <div class="projects-intro">
                <h2 class="ruled" id="gallery-title">Realizacje</h2>
                <p>Zobacz przykłady ogrodzeń,<br> bram i automatyki.<br> Zdjęcia z galerii Bramtex.</p>
                <a class="text-link" href="/realizacje">Centrum realizacji <?= icon('arrow') ?></a>
                <a href="/assets/gallery-wall-640.webp" class="button outline small" data-gallery>Otwórz galerię <?= icon('arrow') ?></a>
            </div>
            <?php foreach ($gallery as $i => [$image, $name]): ?>
                <a class="project" href="/assets/<?= e($image) ?>-640.webp" data-photo="<?= $i ?>" aria-label="<?= e($name) ?> – powiększ zdjęcie">
                    <?= photo($image, 'Przykład – ' . $name) ?>
                </a>
            <?php endforeach; ?>
        </section>
        <?php require __DIR__ . '/home-resources.php'; ?>
        <section class="home-section" aria-labelledby="home-audience">
            <div class="section-heading"><h2 class="ruled" id="home-audience">Zaplanujmy zakres Twojej inwestycji</h2></div>
            <div class="offer-directory">
                <article class="tool-card"><h3>Dla domu i posesji</h3><p>Dobierz bramę, furtkę i osłonę od ulicy. Prześlij wymiary, żeby ustalić wariant i koszt montażu.</p><a class="text-link" href="/wycena?typ=inwestycja">Wyceń ogrodzenie posesji <?= icon('arrow') ?></a></article>
                <article class="tool-card"><h3>Dla firm</h3><p>Rozdziel wjazd dostaw, wejścia piesze i strefy składowe. Możesz zamówić wycenę dla poszczególnych odcinków.</p><a class="text-link" href="/wycena?typ=firma&amp;project_type=firma">Zapytaj o wycenę dla firmy <?= icon('arrow') ?></a></article>
                <article class="tool-card"><h3>Dla generalnych wykonawców</h3><p>Dołącz rysunki, przedmiar i wymagania odbiorowe. Omówimy terminy, zakres wyposażenia i etapy montażu.</p><a class="text-link" href="/wycena?typ=wykonawca&amp;project_type=firma">Prześlij dokumentację inwestycji <?= icon('arrow') ?></a></article>
            </div>
        </section>
        <section class="local" id="obszar" aria-labelledby="area-title">
            <?= icon('pin', 'accent') ?>
            <div><h2 id="area-title">Obszar działania</h2><p>Działamy w Łomży i w promieniu około <?= (int)$config['service_radius'] ?> km. Dojazd i pomiar ustalamy według miejsca inwestycji.</p></div>
            <div class="area-places"><div class="area-tag"><?= icon('pin') ?> Łomża</div><p>Zapytaj o dojazd i pomiar w swojej miejscowości.</p><a class="text-link" href="/obszar-dzialania">Sprawdź obszar działania <?= icon('arrow') ?></a></div>
        </section>
        <section class="faq" id="faq" aria-labelledby="faq-title">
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
            <div><h2 class="ruled">Planujesz ogrodzenie, bramę lub automatykę?</h2><p>Opisz potrzeby albo dołącz gotową konfigurację do zapytania.</p></div>
            <div class="contact-actions">
                <a href="/wycena" class="button"><?= icon('calc') ?> Darmowa wycena <?= icon('arrow') ?></a>
                <a href="/kontakt" class="button outline light">Napisz do nas</a>
                <?php if ($phone): ?><a href="tel:<?= e($phone) ?>" class="button outline light"><?= icon('phone') ?> <?= e($config['phone']) ?></a><?php endif; ?>
            </div>
        </div>
    </section>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
<?php foreach ($cards as $i => [, $name, $image, , $slugs]): ?>
    <dialog id="oferta-<?= $i ?>" aria-labelledby="category-title-<?= $i ?>">
        <button class="dialog-close" type="button" aria-label="Zamknij"><?= icon('close') ?></button>
        <?= photo($image, 'Przykład – ' . $name, '(max-width: 650px) 90vw, 620px') ?>
        <div class="dialog-body">
            <h2 id="category-title-<?= $i ?>"><?= e($name) ?></h2>
            <p class="demo-label"><?= str_starts_with($image,'real-') ? 'Zdjęcie z galerii Bramtex' : 'Wizualizacja poglądowa' ?></p>
            <ul class="category-items">
                <?php foreach ($slugs as $slug): ?>
                    <li><strong><?= e($categories[$slug][0]) ?></strong><p><?= e($categories[$slug][1]) ?></p></li>
                <?php endforeach; ?>
            </ul>
            <a class="text-link" href="<?= e($categoryLinks[$i]) ?>">Otwórz ofertę <?= icon('arrow') ?></a>
            <?php if (isset($pricing['types'][$slugs[0]])): ?>
                <a class="button" href="#kalkulator" data-use-type="<?= e($slugs[0]) ?>">Sprawdź koszt ogrodzenia <?= icon('arrow') ?></a>
            <?php else: ?>
                <?php $detail = [3=>'/kalkulatory/brama',4=>'/wycena?usluga=wideodomofony',5=>'/wycena?usluga=monitoring'][$i] ?? '/wycena'; ?>
                <a class="button" href="<?= e($detail) ?>" data-close-dialog><?= $i === 3 ? 'Sprawdź koszt bramy' : 'Kontakt w sprawie wyceny' ?> <?= icon('arrow') ?></a>
            <?php endif; ?>
        </div>
    </dialog>
<?php endforeach; ?>
<dialog id="galeria" aria-labelledby="gallery-dialog-title">
    <button class="dialog-close" type="button" aria-label="Zamknij"><?= icon('close') ?></button>
    <div class="dialog-body">
        <h2 id="gallery-dialog-title">Galeria realizacji</h2>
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
    <figure><img alt="" width="640" height="420" decoding="async"><figcaption></figcaption></figure>
</dialog>
