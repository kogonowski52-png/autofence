<?php
$analytics = seoAnalyticsSettings($config);
$leadRows = seoLeadReport($db, (bool)$config['quote_demo']);
?>
<section class="af-panel">
    <h2>Pomiar Google Analytics i Google Ads</h2>
    <p>Wybierz bezpośredni tag Google lub kontener Tag Manager. Znaczniki uruchamiają się po zapisaniu odpowiedniej zgody w przeglądarce.</p>
    <?php if ($config['quote_demo']): ?><p>Tryb demonstracyjny pomija wysyłkę do systemów Google.</p><?php endif; ?>
    <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>'analityka'])) ?>">
        <?php adminToken('erp-seo-analytics'); ?>
        <div class="af-form-grid">
            <?php afSalesSelect('Sposób uruchamiania','method',['direct'=>'Bezpośredni tag Google','gtm'=>'Google Tag Manager'],$analytics['method']);
                afSalesText('Identyfikator GA4','ga4',$analytics['ga4'],24);
                afSalesText('Identyfikator kontenera GTM','gtm',$analytics['gtm'],24);
                afSalesText('Identyfikator konwersji Ads','ads',$analytics['ads'],24);
                afSalesText('Etykieta konwersji Ads','label',$analytics['label'],60); ?>
        </div>
        <button class="button" type="submit">Zapisz konfigurację Google</button>
    </form>
</section>
<section class="af-panel">
    <h2>Źródła zapytań i zaakceptowane oferty</h2>
    <p><?= $config['quote_demo'] ? 'Zestawienie testowe z ostatnich 90 dni.' : 'Zestawienie zapisanych zapytań z ostatnich 90 dni.' ?> Każde zapytanie z potwierdzoną akceptacją oferty liczy się raz.</p>
    <?php if (!$leadRows): ?><p>Brak zgłoszeń w tym okresie.</p><?php endif; ?>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Źródło kampanii</th><th scope="col">Zapisane zapytania</th><th scope="col">Zapytania z zaakceptowaną ofertą</th></tr></thead>
        <tbody><?php foreach ($leadRows as $row): ?>
            <tr><th scope="row"><?= e($row['campaign_source'] ?: 'Źródło nieznane') ?></th><td><?= e($row['inquiries']) ?></td><td><?= e($row['accepted']) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <p><a class="text-link" href="<?= e(salesUrl('zapytania')) ?>">Przejdź do zapytań CRM</a></p>
</section>
