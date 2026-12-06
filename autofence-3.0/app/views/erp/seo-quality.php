<?php
$corpus = ($config['seo_quality_corpus'])();
$thresholds = seoQualityThresholds($config['seo_settings']);
$review = $config['seo_quality_review'];
$index = $config['seo_index_inventory'];
$quality = seoQualityReport($corpus,$review,$index,$thresholds,array_keys($config['seo_inventory']));
$filterOptions = [
    ''=>'Wszystkie','title'=>'Powielone title','description'=>'Powielone opisy','h1'=>'Powielone H1',
    'similar'=>'Podobieństwo lub układ','paragraph'=>'Powtarzalne fragmenty',
    'keyword'=>'Kanibalizacja fraz','incomplete'=>'Do uzupełnienia','orphan'=>'Brak linków tematycznych',
    'broken'=>'Odsyłacze do sprawdzenia','excluded'=>'Poza sitemap','review'=>'Do weryfikacji','approved'=>'Zatwierdzone',
];
$filter = catalogKey($_GET['audyt'] ?? '');
$q = catalogFilters(['q'=>$_GET['q']??''])['q'];
$status = catalogKey($_GET['status'] ?? '');
$base = salesUrl('seo-centrum',['sekcja'=>'jakosc']);
$matchFilters = [
    'title'=>'Powielony title','description'=>'Powielony meta description','h1'=>'Powielony H1',
    'paragraph'=>'Powtarzalne zdania lub akapity','keyword'=>'Potencjalna kanibalizacja frazy',
];
$results = array_filter($quality,static function(array $item,string $path) use ($filter,$q,$corpus,$status,$matchFilters): bool {
    if ($q !== '' && !preg_match('/'.preg_quote($q,'/').'/iu',$path.' '.$corpus[$path]['title'])) return false;
    if (isset(SEO_QUALITY_STATES[$status]) && $item['state'] !== $status) return false;
    if (isset($matchFilters[$filter])) {
        foreach ($item['pairs'] as $pair) if (in_array($matchFilters[$filter],$pair['flags'],true)) return true;
        return false;
    }
    return match ($filter) {
        'similar'=>$item['state'] === 'similar' || (bool)$item['pairs'],
        'incomplete'=>$item['state'] === 'incomplete','orphan'=>$item['orphan'],'broken'=>(bool)$item['broken'],
        'excluded'=>!$item['sitemap'],'review'=>in_array($item['state'],['review','similar','incomplete'],true),
        'approved'=>in_array($item['state'],['approved','published'],true),default=>true,
    };
},ARRAY_FILTER_USE_BOTH);
uasort($results,static fn(array $a,array $b): int => [count($b['pairs']),$b['score']] <=> [count($a['pairs']),$a['score']]);
$reportPage = min(max(1,(int)ceil(count($results)/25)),max(1,salesId($_GET['strona']??null)));
?>
<section class="af-panel">
    <h2>Audyt jakości treści</h2>
    <dl class="af-summary">
        <dt>Pozycje w inwentarzu treści</dt><dd><?= count($corpus) ?></dd>
        <dt>Kwalifikują się do sitemap</dt><dd><?= count($index) ?></dd>
        <dt>Wymagają omówienia podobieństwa</dt><dd><?= count(array_filter($quality,static fn(array $item): bool => (bool)$item['pairs'])) ?></dd>
    </dl>
    <p>Wskaźnik porównuje trójki słów, wspólne zdania i nagłówki po normalizacji. Raport ma wspierać przegląd redakcyjny. Brak wskazania nie wyklucza parafrazy znaczeniowej.</p>
    <p>Linki tematyczne w tej sekcji pochodzą z danych aplikacji. Faktyczne odpowiedzi i odsyłacze w renderowanym serwisie zawiera raport po crawlu.</p>
    <details>
        <summary>Progi analizy</summary>
        <form class="af-toolbar" method="post" action="<?= e($base) ?>">
            <?php adminToken('erp-seo-quality-settings'); ?>
            <label>Przegląd (%)<input type="number" name="review_threshold" min="45" max="90" value="<?= $thresholds['review'] ?>" required></label>
            <label>Blokada publikacji (%)<input type="number" name="block_threshold" min="48" max="99" value="<?= $thresholds['block'] ?>" required></label>
            <button type="submit" class="af-quiet">Zapisz progi</button>
        </form>
    </details>
</section>
<section class="af-panel">
    <h2>Adresy i zalecenia</h2>
    <form method="get" class="af-toolbar">
        <input type="hidden" name="modul" value="seo-centrum"><input type="hidden" name="sekcja" value="jakosc">
        <?php afSalesText('Adres lub tytuł','q',$q,80,'search');
            afSalesSelect('Wynik audytu','audyt',$filterOptions,$filter);
            afSalesSelect('Status jakości','status',[''=>'Wszystkie']+SEO_QUALITY_STATES,$status); ?>
        <button type="submit" class="af-quiet">Pokaż <?= count($results) ?> wyników</button>
    </form>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th>Adres i fraza</th><th>Status</th><th>Sitemap</th><th>Podobieństwo i linki</th><th>Operacja</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($results,($reportPage-1)*25,25,true) as $path=>$result): $entry = $corpus[$path]; ?>
            <tr>
                <th scope="row"><?= e($entry['title']) ?><small><?= e($path) ?></small><small><?= e($entry['keyword']) ?> · <?= e($entry['intent']) ?></small></th>
                <td><?= e(SEO_QUALITY_STATES[$result['state']]) ?></td><td><?= $result['sitemap']?'Tak':'Poza mapą' ?></td>
                <td>
                    <?php if ($result['closest']): ?><p><?= $result['score'] ?>% · <a href="<?= e(seoQualityEditLink($result['closest'],$corpus[$result['closest']])) ?>"><?= e($result['closest']) ?></a></p><?php endif; ?>
                    <?php if ($result['pairs']): ?><details><summary>Adresy i fragmenty (<?= count($result['pairs']) ?>)</summary>
                        <?php foreach (array_slice($result['pairs'],0,5,true) as $peer=>$pair): ?>
                            <p><a href="<?= e(seoQualityEditLink($peer,$corpus[$peer])) ?>"><?= e($peer) ?></a> · <?= e(implode(', ',$pair['flags'])) ?></p>
                            <?php if ($pair['fragment']): ?><blockquote><?= e($pair['fragment']) ?></blockquote><blockquote><?= e($pair['otherFragment']) ?></blockquote><?php endif; ?>
                        <?php endforeach; ?>
                    </details><?php endif; ?>
                    <?php if ($result['orphan']): ?><small>Brak potwierdzonego odsyłacza w klastrach.</small><?php endif; ?>
                    <?php if ($result['broken']): ?><small>Przejrzyj odsyłacze <?= e(implode(', ',$result['broken'])) ?>.</small><?php endif; ?>
                </td>
                <td><a href="<?= e(seoQualityEditLink($path,$entry)) ?>">Edytuj treść</a>
                    <details><summary>Przegląd</summary>
                        <form method="post" action="<?= e($base) ?>">
                            <?php adminToken('erp-seo-quality-review'); ?><input type="hidden" name="path" value="<?= e($path) ?>">
                            <?php afSalesSelect('Status','status',SEO_QUALITY_STATES,$result['state']);
                                afSalesArea('Uwagi redakcyjne','note',$result['note'],1000,2); ?>
                            <button type="submit" class="af-quiet">Zapisz przegląd</button>
                        </form>
                    </details>
                </td>
            </tr>
        <?php endforeach; if (!$results): ?><tr><td colspan="5">Brak adresów dla wybranych filtrów.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php afSalesPageLinks('seo-centrum',$reportPage,$reportPage*25 < count($results),['sekcja'=>'jakosc','audyt'=>$filter,'q'=>$q,'status'=>$status]); ?>
</section>
