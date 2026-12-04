<main id="tresc" class="catalog-page">
    <?php pageHeading($page); ?>
    <div class="wrap catalog-container">
        <div class="catalog-result-bar"><a class="text-link" href="/katalog">Wybierz produkty w katalogu <?= icon('arrow') ?></a>
            <label><input id="compare-hide-same" type="checkbox"> Ukryj identyczne parametry</label></div>
        <div id="compare-output" class="tool-card table-scroll" aria-live="polite"></div>
        <noscript><p>Porównywanie produktów wymaga JavaScriptu.</p></noscript>
    </div>
</main>
