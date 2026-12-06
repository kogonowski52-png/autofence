<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section contact-overview">
        <section class="tool-card contact-direct" aria-labelledby="contact-direct-heading">
            <?= logo() ?>
            <h2 id="contact-direct-heading">Porozmawiajmy o inwestycji</h2>
            <?php require __DIR__.'/company-links.php'; ?>
            <p>Produkcja, sprzedaż i montaż w Łomży oraz w promieniu około <?= (int)$config['service_radius'] ?> km. Dojazd i termin pomiaru ustalamy według miejscowości i zakresu prac.</p>
            <ul class="offer-link-list">
                <li><a href="/montaz-ogrodzen">Produkcja i montaż ogrodzeń</a></li>
                <li><a href="/automatyka-bramowa">Bramy i automatyka</a></li>
                <li><a href="/kontrola-wjazdu">Monitoring, wideodomofony i kontrola wjazdu</a></li>
            </ul>
        </section>
        <figure class="tool-card contact-map">
            <?php require __DIR__.'/coverage-map.php'; ?>
            <figcaption>Orientacyjny zasięg od centrum Łomży w linii prostej. Dojazd potwierdzamy indywidualnie.</figcaption>
            <a class="text-link" href="/obszar-dzialania">Sprawdź miejscowości i dojazd <?= icon('arrow') ?></a>
        </figure>
    </div>
    <?php if (!$quote['reference']): ?>
        <nav class="wrap contact-form-nav" aria-label="Rodzaj zapytania">
            <a class="button <?= $quote['form'] === 'contact' ? '' : 'outline' ?>" href="/kontakt#quote-form" <?= $quote['form'] === 'contact' ? 'aria-current="page"' : '' ?>>Napisz do nas</a>
            <a class="button <?= $quote['form'] === 'pomiar' ? '' : 'outline' ?>" href="/kontakt?typ=pomiar#quote-form" <?= $quote['form'] === 'pomiar' ? 'aria-current="page"' : '' ?>>Zamów pomiar</a>
        </nav>
    <?php endif; ?>
    <?php require __DIR__.'/quote-body.php'; ?>
    <section class="wrap workspace-section contact-resources" aria-labelledby="contact-resources-heading">
        <h2 id="contact-resources-heading">Przygotuj zakres prac</h2>
        <ul class="offer-link-list">
            <li><a href="/kalkulatory">Kalkulatory kosztów i materiałów</a></li>
            <li><a href="/konfigurator">Konfigurator 3D</a></li>
            <li><a href="/planer-ogrodzenia">Planer działki</a></li>
            <?php foreach (array_slice($towns,0,8) as $entry): ?>
                <li><a href="/miejscowosci/<?= e($entry['slug']) ?>"><?= e($entry['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
</main>
