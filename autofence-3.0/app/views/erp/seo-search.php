<?php
$imports = $db->query('SELECT id,dimension_key,row_count,created_at FROM af_seo_search_imports ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
$importId = salesId($_GET['import'] ?? null) ?: (int)($imports[0]['id'] ?? 0);
$selected = $importId ? salesOne($db,'SELECT rows_json,dimension_key,row_count FROM af_seo_search_imports WHERE id=?',[$importId]) : null;
$csvPage = min(100,max(1,salesId($_GET['strona']??null)));
?>
<section class="af-panel">
    <h2>Weryfikacja Search Console</h2>
    <p>Dla właściwości z prefiksem adresu URL użyj wartości content znacznika Google. Weryfikacja całej domeny odbywa się rekordem DNS u operatora domeny.</p>
    <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>'search-console'])) ?>">
        <?php adminToken('erp-seo-verification'); ?>
        <div class="af-form-grid"><?php afSalesText('Wartość weryfikacyjna Google','google_verification',$config['seo_settings']['google_verification']??$config['search_console'],128); ?></div>
        <button class="button" type="submit">Zapisz znacznik</button>
    </form>
    <p><a class="text-link" href="https://search.google.com/search-console">Otwórz Google Search Console</a></p>
</section>
<section class="af-panel">
    <h2>Import raportu Skuteczność</h2>
    <p>Wgraj eksport Zapytania lub Strony z wybranego okresu. Panel pokazuje wartości z pliku kliknięć, wyświetleń, CTR i pozycji.</p>
    <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>'search-console'])) ?>" enctype="multipart/form-data">
        <?php adminToken('erp-seo-search-import'); ?>
        <div class="af-form-grid"><label>Plik CSV<input type="file" name="search_csv" accept=".csv,text/csv" required></label></div>
        <button class="button" type="submit">Importuj CSV</button>
    </form>
    <?php if (!$imports): ?><p>Dane Search Console są niedostępne do czasu wczytania raportu.</p><?php endif; ?>
    <ul><?php foreach ($imports as $report): ?><li><a href="<?= e(salesUrl('seo-centrum',['sekcja'=>'search-console','import'=>$report['id']])) ?>"><?= e(($report['dimension_key']==='page'?'Strony':'Zapytania').' · '.$report['created_at'].' · '.$report['row_count'].' wierszy') ?></a></li><?php endforeach; ?></ul>
    <?php if ($selected): ?><div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col"><?= $selected['dimension_key']==='page'?'Strona':'Zapytanie' ?></th><th scope="col">Kliknięcia</th><th scope="col">Wyświetlenia</th><th scope="col">CTR</th><th scope="col">Pozycja</th></tr></thead>
        <tbody><?php foreach (array_slice(catalogData($selected['rows_json']),($csvPage-1)*50,50) as $row): ?><tr>
            <th scope="row"><?= e($row['label']) ?></th><td><?= e($row['clicks']) ?></td><td><?= e($row['impressions']) ?></td><td><?= e($row['ctr']) ?>%</td><td><?= e($row['position']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
    <?php afSalesPageLinks('seo-centrum',$csvPage,$csvPage*50 < (int)$selected['row_count'],['sekcja'=>'search-console','import'=>$importId]); endif; ?>
</section>
