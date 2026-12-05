<main id="tresc">
    <?php pageHeading($page); ?>
    <?php [$townQuery,$regions] = seoTownSearch($towns,$_GET['q'] ?? ''); ?>
    <div class="wrap workspace-section offer-detail">
        <section class="offer-intro" aria-label="Mapa i wyszukiwarka miejscowości">
            <figure class="area-map">
                <div class="area-map-plot" role="img" aria-label="Mapa położenia zatwierdzonych miejscowości">
                    <span class="area-map-north" aria-hidden="true">↑ N</span>
                    <?php foreach ($towns as $town): if ($town['lat']==='' || $town['lon']==='') continue; ?>
                        <span class="area-map-point" data-map-lat="<?= e($town['lat']) ?>" data-map-lon="<?= e($town['lon']) ?>"><span><?= e($town['name']) ?></span></span>
                    <?php endforeach; ?>
                </div>
                <figcaption>Punkty w centrach miejscowości. Dystans dostawy i pomiaru ustalamy według rzeczywistej trasy.</figcaption>
            </figure>
            <div class="tool-card">
                <h2>Wyszukaj miejscowość</h2>
                <form method="get" action="/obszar-dzialania" class="area-search">
                    <label for="area-search">Miejscowość lub województwo</label>
                    <div class="offer-actions"><input type="search" name="q" id="area-search" maxlength="80" value="<?= e($townQuery) ?>"><button class="button" type="submit">Szukaj</button></div>
                </form>
                <?php if (!$regions): ?><p>Brak dopasowania w zatwierdzonej liście. Podaj miejscowość w formularzu, żeby sprawdzić dojazd.</p><?php endif; ?>
                <?php foreach ($regions as $region=>$entries): ?>
                    <section><h3><?= e(SEO_REGIONS[$region]) ?></h3>
                    <ul class="area-list"><?php foreach ($entries as $town): ?><li>
                        <a class="text-link" href="/miejscowosci/<?= e($town['slug']) ?>"><?= e($town['name']) ?></a>
                        <?php if ($town['slug'] !== 'lomza'): ?><span><?= e($town['distance']) ?> km drogą od Łomży według zapisanej trasy</span><?php endif; ?>
                    </li><?php endforeach; ?></ul></section>
                <?php endforeach; ?>
                <p><a class="text-link" href="/wycena?typ=pomiar">Zapytaj o inną miejscowość <?= icon('arrow') ?></a></p>
            </div>
        </section>
        <div class="offer-two">
            <section class="tool-card"><h2>Pomiar na działce</h2><p>Przed spotkaniem przygotuj wymiary orientacyjne, informację o granicy i zdjęcia wjazdu. Podaj również planowaną wysokość podjazdu oraz miejsca istniejących przewodów.</p><a href="/montaz-ogrodzen" class="text-link">Przygotuj zakres montażu <?= icon('arrow') ?></a></section>
            <section class="tool-card"><h2>Dojazd i transport</h2><p>Termin i dojazd ustalamy po podaniu miejscowości i zakresu realizacji. Przy dostawie ustal dostęp i miejsce rozładunku. Długi transport lub przenoszenie elementów wyceniamy według uzgodnionych warunków.</p><a href="/realizacje" class="text-link">Zobacz rzeczywiste zdjęcia realizacji <?= icon('arrow') ?></a></section>
        </div>
        <section class="offer-cta"><div><h2>Zamów pomiar lub zapytaj o dojazd</h2><p>Wybierz miejscowość, żeby otworzyć formularz z uzupełnionym miejscem inwestycji.</p></div>
            <form method="get" action="/wycena" class="area-quote-form">
                <input type="hidden" name="typ" value="pomiar">
                <label for="area-quote-city">Miejscowość<select id="area-quote-city" name="miasto">
                    <?php optionList([''=>'Inna miejscowość']+array_column($towns,'name','slug'), count($towns) === 1 ? array_key_first($towns) : ''); ?>
                </select></label>
                <button class="button" type="submit">Przejdź do zapytania <?= icon('arrow') ?></button>
            </form>
        </section>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
