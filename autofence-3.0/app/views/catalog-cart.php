<main id="tresc" class="catalog-page">
    <?php pageHeading($page); ?>
    <div class="wrap catalog-container catalog-basket" id="sales-cart">
        <section class="tool-card basket-positions">
            <div class="catalog-result-bar"><h2>Pozycje do wyceny</h2><a class="text-link" href="/katalog">Wróć do katalogu <?= icon('arrow') ?></a></div>
            <?php if (!empty($page['kit'])): ?><div class="notice" role="status" id="catalog-kit-notice"><?= e($page['kit']['name']) ?> jest gotowy do edycji.</div><?php endif; ?>
            <div id="basket-rows"></div>
            <p id="basket-empty" class="field-hint" hidden>Dodaj pozycję z katalogu lub zapisz projekt z konfiguratora albo planera.</p>
            <p id="basket-error" class="notice notice-error" role="status" hidden></p>
            <noscript><p>Do obsługi zapisanego koszyka potrzebny jest JavaScript.</p></noscript>
        </section>
        <section class="tool-card basket-summary" aria-labelledby="basket-cost">
            <h2 id="basket-cost">Podsumowanie</h2>
            <label>Transport w jedną stronę (km)<input type="number" id="basket-distance" min="0" max="1000" step="0.01" value="0"></label>
            <?php if ($catalog?->showDemo): ?><label>Rabat demonstracyjny<select id="basket-discount"><option value="0">Bez rabatu</option><option value="3">3%</option><option value="5">5%</option></select></label><?php endif; ?>
            <dl class="cost-lines" id="basket-totals"></dl>
            <p class="field-hint" id="basket-pending" hidden></p>
            <form method="post" action="/wycena" id="basket-quote-form">
                <input type="hidden" name="basket_transfer" value="1"><input type="hidden" name="basket_json" id="basket-quote-data">
                <button class="button" type="submit" id="basket-transfer" disabled>Prześlij do indywidualnej wyceny <?= icon('arrow') ?></button>
            </form>
            <button type="button" class="studio-button" id="basket-pdf" disabled>Pobierz PDF</button>
        </section>
    </div>
    <?php if (!empty($page['kit'])): ?><script type="application/json" id="basket-kit"><?= json_encode(['key'=>$page['kit']['sku'],'parts'=>$page['kit']['spec']['parts']],JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script><?php endif; ?>
</main>
