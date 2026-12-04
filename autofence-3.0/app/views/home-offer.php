<section id="polecane" class="home-section" aria-labelledby="product-heading" data-reveal>
    <div class="section-heading">
        <div><h2 class="ruled" id="product-heading">Polecane produkty</h2><p>Trzy wypełnienia o różnym stopniu osłony. Wybierz model i dopasuj go do wymiarów posesji.</p></div>
        <a class="text-link" href="#porownanie">Porównaj systemy <?= icon('arrow') ?></a>
    </div>
    <div class="product-grid">
        <?php foreach ($products as $product):
            $unitPrice = ($pricing['types'][$product['type']][1] + $pricing['models'][$product['type']][$product['model']][1]) * 100;
            $productUrl = '/konfigurator?' . http_build_query(['type' => $product['type'], 'model' => $product['model']]);
        ?>
            <article class="product-card">
                <div class="product-image"><?= photo($product['image'], (str_starts_with($product['image'],'real-')?'Zdjęcie przykładowej palisady · ':'Wizualizacja · ') . $product['name'], '(max-width: 700px) 92vw, 29vw') ?></div>
                <div class="product-body">
                    <p class="category-type"><?= e($product['series']) ?></p>
                    <h3><?= e($product['name']) ?></h3>
                    <p><?= e($product['copy']) ?></p>
                    <ul class="product-spec">
                        <?php foreach ($product['spec'] as $spec): ?><li><?= icon('shield') ?> <?= e($spec) ?></li><?php endforeach; ?>
                    </ul>
                    <div class="product-bottom">
                        <div><strong><?= e(money($unitPrice)) ?><small> / m</small></strong><p><?= $pricing['demo'] ? 'Cena demonstracyjna' : 'Szacunkowa cena materiału' ?> · wys. 1,50 m</p></div>
                        <a class="button outline" href="<?= e($productUrl) ?>" aria-label="<?= e('Wybierz ' . $product['name'] . ' w konfiguratorze') ?>">Wybierz <?= icon('arrow') ?></a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="section-note">Karty pokazują przykładowe wypełnienia. Zdjęcie palisady pochodzi z galerii Bramtex.</p>
</section>
<section class="config-promo planner-promo home-section" aria-labelledby="planner-promo-heading" data-reveal>
    <div class="config-promo-copy">
        <h2 class="ruled" id="planner-promo-heading">Zaplanuj ogrodzenie całej działki</h2>
        <p>Wprowadź wymiary, rozmieść bramę i furtki oraz dobierz ogrodzenie osobno do każdego boku. Zobacz rzut 2D, przejdź do widoku 3D i pobierz kosztorys z zestawieniem materiałów.</p>
        <a href="/planer-ogrodzenia" class="button">Otwórz planer działki <?= icon('arrow') ?></a>
    </div>
    <figure class="planner-promo-image">
        <?= photo('real-palisada-przy-chodniku', 'Palisada na froncie posesji przy chodniku', '(max-width: 760px) 90vw, 46vw') ?>
        <figcaption>Realizacja Bramtex</figcaption>
    </figure>
</section>
<section id="porownanie" class="home-section compare-section" aria-labelledby="compare-heading" data-reveal>
    <div class="section-heading"><div><h2 class="ruled" id="compare-heading">Najpopularniejsze rodzaje ogrodzeń</h2><p>Porównaj stopień osłony, charakter wypełnienia i najczęstsze zastosowania.</p></div></div>
    <div class="comparison-table">
        <table>
            <caption class="visually-hidden">Porównanie ogrodzeń panelowych, palisadowych i betonowych</caption>
            <thead><tr>
                <th scope="col">Cecha</th>
                <th scope="col"><?= icon('panel') ?> Panelowe</th>
                <th scope="col"><?= icon('slat') ?> Palisadowe</th>
                <th scope="col"><?= icon('wall') ?> Betonowe</th>
            </tr></thead>
            <tbody>
                <tr><th scope="row">Wypełnienie</th><td>Otwarta siatka stalowa</td><td>Profile poziome lub pionowe</td><td>Pełne płyty lub bloczki</td></tr>
                <tr><th scope="row">Prywatność</th><td>Widok przez ogrodzenie</td><td>Zależna od prześwitu</td><td>Pełna osłona</td></tr>
                <tr><th scope="row">Gdzie się sprawdzi</th><td>Granice działki i długie odcinki</td><td>Front domu oraz wjazd</td><td>Taras, ogród i osłona od ulicy</td></tr>
                <tr><th scope="row">Koszt materiału*</th>
                    <?php foreach (['panelowe-3d', 'palisadowe-poziome', 'betonowe'] as $type): ?><td><strong><?= e(money($pricing['types'][$type][1] * 100)) ?> / m</strong></td><?php endforeach; ?>
                </tr>
            </tbody>
            <tfoot><tr><th scope="row">Policz koszt</th>
                <?php foreach (['panelowe', 'palisadowe', 'betonowe'] as $type): ?><td><a class="text-link" href="/kalkulatory/ogrodzenia-<?= e($type) ?>" aria-label="Oblicz koszt ogrodzenia · <?= e($type) ?>">Oblicz <?= icon('arrow') ?></a></td><?php endforeach; ?>
            </tr></tfoot>
        </table>
    </div>
    <p class="section-note">* Przykładowe ogrodzenie w wariancie standardowym przy wysokości 1,50 m. <?= $pricing['demo'] ? 'Stawki demonstracyjne.' : '' ?></p>
</section>
<?php
$promoFence = fenceConfiguration(['type' => 'palisadowe-poziome', 'model' => 'standard', 'length' => '15', 'sliding' => '400', 'wicket' => '1', 'foundation' => 'prefab'], $pricing);
?>
<section class="config-promo home-section" aria-labelledby="configurator-heading" data-reveal>
    <div class="config-promo-copy">
        <h2 class="ruled" id="configurator-heading">Zaprojektuj swoje ogrodzenie</h2>
        <p>Obejrzyj ogrodzenie w interaktywnym widoku 3D i porównaj koszt wybranych opcji. Gotowy projekt możesz od razu dołączyć do zapytania.</p>
        <ul>
            <li><?= icon('slat') ?> Modele przęseł, wysokości i kolory RAL</li>
            <li><?= icon('gate') ?> Bramy, furtki, podmurówka i napędy</li>
            <li><?= icon('calc') ?> Koszt materiałów i robocizny</li>
        </ul>
        <a href="/konfigurator" class="button">Uruchom konfigurator 3D <?= icon('arrow') ?></a>
    </div>
    <div class="config-promo-preview">
        <div><strong>Przykładowa konfiguracja</strong><span>Widok 2D</span></div>
        <?= fenceElevation(fenceScene($promoFence, $pricing)) ?>
        <p>Palisada pozioma · RAL 7016 · brama przesuwna · furtka</p>
    </div>
</section>
