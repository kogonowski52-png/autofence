<?php
$imports = $db->query('SELECT id,dimension_key,row_count,created_at FROM af_seo_search_imports ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
$importId = salesId($_GET['import'] ?? null) ?: (int)($imports[0]['id'] ?? 0);
$selected = $importId ? salesOne($db,'SELECT rows_json,dimension_key,row_count FROM af_seo_search_imports WHERE id=?',[$importId]) : null;
$csvPage = min(100,max(1,salesId($_GET['strona']??null)));
$periods = $catalog?->options('seo:search:period:') ?? [];
$dimensions = ['query'=>'Zapytania','page'=>'Strony','query_page'=>'Zapytanie i strona'];
$comparisonId = salesId($_GET['porownaj'] ?? null);
$previous = $comparisonId && $selected && $comparisonId !== $importId
    ? salesOne($db,'SELECT rows_json,dimension_key FROM af_seo_search_imports WHERE id=? AND dimension_key=?',[$comparisonId,$selected['dimension_key']]) : null;
$rows = $selected ? catalogData($selected['rows_json']) : [];
$leadTotals = in_array('1008.5',$versions,true) ? seoSearchLeadSources($db,!empty($config['quote_demo'])||!empty($config['catalog_demo'])) : [];
$base = salesUrl('seo-centrum',['sekcja'=>'search-console']);
$flag = ($_GET['szansa'] ?? '') === '1';
$minImpressions = max(1,min(1000000,salesId($_GET['wyswietlenia'] ?? null) ?: 100));
$ctrFilter = filter_var($_GET['ctr'] ?? '2',FILTER_VALIDATE_FLOAT);
$maxCtr = $ctrFilter === false ? 2 : max(0,min(100,$ctrFilter));
$sort = catalogKey($_GET['sort'] ?? '');
$display = $flag ? array_values(array_filter($rows,static fn(array $item): bool => $item['impressions'] >= $minImpressions && $item['ctr'] <= $maxCtr)) : $rows;
if (in_array($sort,['impressions','clicks','ctr','position'],true)) {
    usort($display,static fn(array $a,array $b): int => $sort === 'position' ? $a[$sort] <=> $b[$sort] : $b[$sort] <=> $a[$sort]);
}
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
    <p>Wgraj eksport Zapytania lub Strony z wybranego okresu. Do analizy zapytanie–adres użyj danych z obu wymiarami w jednym pliku z nagłówkiem <code>Zapytanie;Strona;Kliknięcia;Wyświetlenia;CTR;Pozycja</code>.</p>
    <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>'search-console'])) ?>" enctype="multipart/form-data">
        <?php adminToken('erp-seo-search-import'); ?>
        <div class="af-form-grid"><label>Plik CSV<input type="file" name="search_csv" accept=".csv,text/csv" required></label>
            <?php afSalesText('Początek okresu','period_start','',10,'date'); afSalesText('Koniec okresu','period_end','',10,'date'); ?>
        </div>
        <button class="button" type="submit">Importuj CSV</button>
    </form>
    <?php if (!$imports): ?><p>Dane Search Console są niedostępne do czasu wczytania raportu.</p><?php endif; ?>
    <ul><?php foreach ($imports as $report):
        $period = $periods['seo:search:period:'.$report['id']] ?? [];
        ?><li><a href="<?= e($base.'&import='.$report['id']) ?>"><?= e($dimensions[$report['dimension_key']].' · '.($period ? $period['start'].' – '.$period['end'] : $report['created_at'].' · import').' · '.$report['row_count'].' wierszy') ?></a></li><?php endforeach; ?>
    </ul>
</section>
<?php if ($selected): ?>
    <section class="af-panel">
        <h2>Analiza raportu</h2>
        <form method="get" class="af-toolbar">
            <input type="hidden" name="modul" value="seo-centrum"><input type="hidden" name="sekcja" value="search-console">
            <input type="hidden" name="import" value="<?= $importId ?>">
            <?php $others = [''=>'Wybierz do porównania'];
                foreach ($imports as $item) if ((int)$item['id'] !== $importId && $item['dimension_key'] === $selected['dimension_key']) {
                    $period = $periods['seo:search:period:'.$item['id']] ?? [];
                    $others[$item['id']] = $period ? $period['start'].' – '.$period['end'] : 'Import z '.$item['created_at'];
                }
                afSalesSelect('Raport tego samego wymiaru','porownaj',$others,$comparisonId);
                afSalesSelect('Sortowanie','sort',[''=>'Jak w pliku','impressions'=>'Wyświetlenia','clicks'=>'Kliknięcia','ctr'=>'CTR','position'=>'Pozycja'],$sort); ?>
            <label class="af-check"><input type="checkbox" name="szansa" value="1" <?= $flag?'checked':'' ?>> Wysokie wyświetlenia i niski CTR</label>
            <label>Minimum wyświetleń<input type="number" name="wyswietlenia" min="1" value="<?= $minImpressions ?>"></label>
            <label>Maksimum CTR (%)<input type="number" name="ctr" min="0" max="100" step="0.1" value="<?= e($maxCtr) ?>"></label>
            <button type="submit" class="af-quiet">Przelicz</button>
        </form>
        <?php if ($previous): $presentMetrics=seoSearchSummary($rows); $pastMetrics=seoSearchSummary(catalogData($previous['rows_json'])); ?>
            <div class="table-scroll"><table class="af-table"><thead><tr><th>Miara w wczytanych wierszach</th><th>Bieżący raport</th><th>Porównywany raport</th><th>Różnica</th></tr></thead><tbody>
            <?php foreach (['clicks'=>'Kliknięcia','impressions'=>'Wyświetlenia','ctr'=>'CTR (%)','position'=>'Pozycja ważona wyświetleniami'] as $key=>$name): $digits=in_array($key,['ctr','position'],true)?2:0; ?>
                <tr><th scope="row"><?= e($name) ?></th><td><?= e(number_format($presentMetrics[$key],$digits,',',' ')) ?></td>
                    <td><?= e(number_format($pastMetrics[$key],$digits,',',' ')) ?></td><td><?= e(number_format($presentMetrics[$key]-$pastMetrics[$key],$digits,',',' ')) ?></td></tr>
            <?php endforeach; ?></tbody></table></div>
        <?php endif; ?>
        <div class="table-scroll"><table class="af-table">
            <thead><tr><th scope="col"><?= $dimensions[$selected['dimension_key']] ?></th><th scope="col">Kliknięcia</th><th scope="col">Wyświetlenia</th><th scope="col">CTR</th><th scope="col">Pozycja</th><th scope="col">Zapytania CRM ze strony</th></tr></thead>
            <tbody><?php foreach (array_slice($display,($csvPage-1)*50,50) as $row):
                $path = isset($row['page']) ? substr($row['page'],strlen(SEO_ORIGIN)) : ($selected['dimension_key'] === 'page' ? substr($row['label'],strlen(SEO_ORIGIN)) : '');
                ?><tr><th scope="row"><?= e($row['label']) ?><?= isset($row['page']) ? '<small>'.e($path).'</small>' : '' ?></th>
                    <td><?= e($row['clicks']) ?></td><td><?= e($row['impressions']) ?></td><td><?= e($row['ctr']) ?>%</td><td><?= e($row['position']) ?></td>
                    <td><?= $path !== '' ? (int)($leadTotals[$path] ?? 0) : '—' ?></td></tr><?php endforeach; ?>
            </tbody>
        </table></div>
        <?php afSalesPageLinks('seo-centrum',$csvPage,$csvPage*50 < count($display),['sekcja'=>'search-console','import'=>$importId,'porownaj'=>$comparisonId,'sort'=>$sort,
            'szansa'=>$flag?'1':'0','wyswietlenia'=>$minImpressions,'ctr'=>$maxCtr]); ?>
        <p>Zapytania CRM dotyczą zapisanej ścieżki wejścia lub formularza. Zestawienie ma własny zakres danych i nie przypisuje zapytań do konkretnej frazy z Google.</p>
    </section>
    <?php if ($selected['dimension_key'] === 'query_page'): $overlap=seoSearchOverlap($rows); ?>
        <section class="af-panel"><h2>Frazy pojawiające się przy wielu stronach</h2>
            <?php if (!$overlap): ?><p>Brak takich fraz w wczytanych wierszach.</p><?php endif; ?>
            <?php foreach (array_slice($overlap,0,50,true) as $query=>$pages): ?>
                <details><summary><?= e($query) ?> · <?= count($pages) ?> stron</summary><ul class="offer-link-list">
                    <?php foreach ($pages as $url=>$impressions): ?><li><a href="<?= e($url) ?>"><?= e($url) ?></a> · <?= e($impressions) ?> wyświetleń</li><?php endforeach; ?>
                </ul></details>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
