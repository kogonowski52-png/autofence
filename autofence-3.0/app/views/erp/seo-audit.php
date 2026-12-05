<?php
$auditInventory = $config['seo_index_inventory'];
$routeEdits = $config['seo_pages'];
$redirects = $config['redirects'];
$enabled = $config['seo_state']['index'];
$misses = $seoTab === 'audyt' ? $db->query('SELECT path,hits,last_seen FROM af_seo_404 WHERE last_seen >= UTC_TIMESTAMP() - INTERVAL 30 DAY ORDER BY hits DESC,last_seen DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC) : [];
$deepLinks = [];
foreach ($routeEdits as $source=>$rule) {
    if (!empty($rule['related'])) $deepLinks[$source] = $rule['related'];
}
?>
<?php if ($seoTab === 'przekierowania'): ?>
<section class="af-panel">
    <h2>Przekierowania stałe 301</h2>
    <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>'przekierowania'])) ?>">
        <?php adminToken('erp-seo-redirect'); ?>
        <div class="af-form-grid">
            <?php afSalesText('Stara ścieżka','source','',240,'text',true); ?>
            <label>Adres docelowy<select name="target" required><option value="">Wybierz adres</option><?php optionList(array_combine(array_keys($auditInventory),array_keys($auditInventory)),''); ?></select></label>
        </div>
        <button class="button" type="submit">Zapisz przekierowanie 301</button>
    </form>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Źródło</th><th scope="col">Cel</th><th scope="col">Status</th><th scope="col">Operacja</th></tr></thead>
        <tbody><?php foreach ($redirects as $source=>$target): ?>
            <tr><th scope="row"><?= e($source) ?></th><td><?= e($target) ?></td>
                <td><?= isset($config['seo_redirects_active'][$source]) ? '301 do '.$config['seo_redirects_active'][$source] : 'Konflikt lub niedostępny cel' ?></td>
                <td><?php if (isset($config['seo_settings']['redirects'][$source])): ?>
                <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>'przekierowania'])) ?>"><?php adminToken('erp-seo-redirect'); ?>
                    <input type="hidden" name="source" value="<?= e($source) ?>"><button class="af-quiet" name="operation" value="remove" type="submit">Usuń regułę</button>
                </form><?php else: ?>Konfiguracja hostingu<?php endif; ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</section>
<?php elseif ($seoTab === 'mapy'): ?>
<section class="af-panel">
    <h2>Canonical, sitemap i robots.txt</h2>
    <p>Adresy spełniające kryteria sitemap w skonfigurowanym trybie produkcyjnym. <?= $enabled ? 'Mapy są dostępne w tym środowisku.' : 'Mapy są wyłączone w tym środowisku.' ?></p>
    <pre class="af-pre"><?= e(seoRobots($enabled)) ?></pre>
    <div class="af-actions"><?php if ($enabled): ?><a class="af-quiet" href="/sitemap.xml">Otwórz indeks sitemap</a><?php endif; ?></div>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Adres kanoniczny</th><th scope="col">Mapa</th><th scope="col">Aktualizacja</th></tr></thead>
        <tbody><?php foreach ($auditInventory as $path=>$record): ?>
            <tr><th scope="row"><a href="<?= e($path) ?>"><?= e(SEO_ORIGIN.$path) ?></a></th><td><?= e(SEO_SITEMAPS[$record['group']]) ?></td><td><?= e($record['updated_at']??'—') ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <h3>Ręczne reguły stron</h3>
    <ul><?php foreach ($routeEdits as $source=>$rule): if (empty($rule['canonical'])&&empty($rule['noindex'])) continue; ?>
        <li><a href="<?= e(salesUrl('seo-centrum',['sekcja'=>'strony','adres'=>$source])) ?>"><?= e($source) ?></a> <?= !empty($rule['canonical']) ? e('→ '.$rule['canonical'].(isset($auditInventory[$rule['canonical']])?'':' · cel wymaga sprawdzenia')) : '· noindex' ?></li>
    <?php endforeach; ?></ul>
</section>
<section class="af-panel">
    <h2>Dane strukturalne JSON-LD</h2>
    <p>Stały identyfikator organizacji <code><?= e(SEO_ORIGIN.'/#firma') ?></code>. Znaczniki WebSite, WebPage, ImageObject i nawigacja opisują konkretne adresy i treści.</p>
    <ul>
        <li><a href="/uslugi">Usługi</a> · Service i FAQPage na kartach z widocznymi pytaniami</li>
        <li><a href="/katalog">Katalog</a> · Product dla kompletnych zatwierdzonych kart i Offer dla rzeczywistych cen</li>
        <li><a href="/poradniki">Poradniki</a> · Article dla opublikowanych poradników</li>
    </ul>
</section>
<?php else: ?>
<section class="af-panel">
    <h2>Audyt linkowania wewnętrznego</h2>
    <p>Sprawdzenie odsyłaczy ustawionych w edytorze SEO obejmuje istnienie celu, przekierowanie i kwalifikację do sitemap.</p>
    <?php if (!$deepLinks): ?><p>Brak dodatkowych linków zapisanych w edytorze.</p><?php endif; ?>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Strona</th><th scope="col">Cel linku</th><th scope="col">Wynik</th></tr></thead>
        <tbody><?php foreach ($deepLinks as $source=>$target): ?>
            <tr><td><?= e($source) ?></td><td><?= e($target) ?></td>
                <td><?= isset($auditInventory[$target]) ? 'Kwalifikuje się do sitemap' : (isset($config['seo_redirects_active'][$target]) ? 'Przekierowanie' : 'Sprawdź cel') ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <p>Raport pełnego crawla HTML obejmuje nawigację, odsyłacze w szablonach i strony osierocone.</p>
</section>
<section class="af-panel">
    <h2>Błędy 404 z ostatnich 30 dni</h2>
    <p>Podsumowanie zawiera ścieżki i zliczenia odpowiedzi publicznych. Parametry i chronione ścieżki pomijamy.</p>
    <?php if (!$misses): ?><p>Brak zapisanych ścieżek z odpowiedzią 404.</p><?php endif; ?>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Ścieżka</th><th scope="col">Wystąpienia</th><th scope="col">Ostatnia odpowiedź</th></tr></thead>
        <tbody><?php foreach ($misses as $row): ?><tr><th scope="row"><?= e($row['path']) ?></th><td><?= e($row['hits']) ?></td><td><?= e($row['last_seen']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
</section>
<?php endif; ?>
