<main id="tresc">
    <?php pageHeading($page); ?>
    <div class="wrap workspace-section offer-detail">
        <section class="tool-card">
            <h2>Cennik materiałów, robocizny i dojazdu</h2>
            <p>Kwoty netto dotyczą wskazanego wariantu lub jednostki. Pełny koszt ustalamy po doborze elementów, sprawdzeniu terenu i określeniu stawki VAT dla zakresu zamówienia.</p>
            <div class="table-scroll">
                <table class="offer-table">
                    <caption>Publiczne stawki zatwierdzone w cenniku AutoFence</caption>
                    <thead><tr><th scope="col">Zakres</th><th scope="col">Materiały, urządzenia lub transport</th><th scope="col">Robocizna</th></tr></thead>
                    <tbody><?php foreach (seoPriceRows() as [$label,$item,$labor,$itemUnit,$laborUnit,$href]): ?>
                        <tr><th scope="row"><a href="<?= e($href) ?>"><?= e($label) ?></a></th>
                            <td><?= e(seoRateLabel($approvedRates,$item,$itemUnit)) ?></td>
                            <td><?= e(seoRateLabel($approvedRates,$labor,$laborUnit)) ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table>
            </div>
        </section>
        <section>
            <h2>Przykładowe odcinki ogrodzenia</h2>
            <p>Jeden prosty odcinek o wysokości 1,50 m, rozstaw 2,50 m, bez bramy i podmurówki. Liczbę paneli i słupków wylicza kalkulator materiałów. Koszt bazowy obejmuje wypełnienie i montaż odcinka według stawek za metr.</p>
            <div class="offer-directory">
            <?php foreach (seoPriceExamples($pricing,$approvedRates,$calculators['panele-i-slupki']) as $example): ?>
                <article class="tool-card"><h3><?= e($example['type'].' · '.$example['length'].' m') ?></h3>
                    <dl class="offer-definitions">
                        <div><dt>Panele</dt><dd><?= e($example['quantities']['Panele bez zapasu'] ?? '') ?></dd></div>
                        <div><dt>Słupki</dt><dd><?= e($example['quantities']['Słupki'] ?? '') ?></dd></div>
                        <?php if ($example['price']): ?>
                            <div><dt>Materiały netto</dt><dd><?= e(money($example['price']['materials'])) ?></dd></div>
                            <div><dt>Robocizna netto</dt><dd><?= e(money($example['price']['labor'])) ?></dd></div>
                        <?php else: ?><div><dt>Koszt odcinka</dt><dd>Indywidualna wycena</dd></div><?php endif; ?>
                    </dl>
                    <p><a class="text-link" href="<?= e($example['configure']) ?>">Przelicz własny odcinek <?= icon('arrow') ?></a></p>
                </article>
            <?php endforeach; ?>
            </div>
        </section>
        <section class="offer-cta"><div><h2>Wycena całego ogrodzenia</h2><p>Uwzględnij przejścia, narożniki, fundament, dojazd i prace ziemne. Podaj miejscowość, wymiary, oczekiwaną wysokość oraz zakres robocizny.</p></div>
            <a class="button" href="/wycena?typ=inwestycja">Przejdź do formularza <?= icon('arrow') ?></a></section>
    </div>
    <?php require __DIR__.'/seo-copy.php'; ?>
</main>
