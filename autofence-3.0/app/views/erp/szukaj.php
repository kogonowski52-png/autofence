<?php
$phrase=salesFilter();
$search=salesSearch($phrase);
$access=$salesAdmin['access'];
$catalog=[
    'klienci'=>['Klienci',"SELECT c.id,COALESCE(NULLIF(c.company,''),c.name) AS label,c.email AS hint FROM af_sales_clients c
        LEFT JOIN af_crm_client_profiles p ON p.client_id=c.id WHERE p.archived_at IS NULL AND (c.name LIKE ? ESCAPE '!' OR c.email LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!') ORDER BY c.id DESC LIMIT 12",3],
    'zapytania'=>['Zapytania',"SELECT id,full_name AS label,reference AS hint FROM quote_requests WHERE full_name LIKE ? ESCAPE '!' OR reference LIKE ? ESCAPE '!' OR locality LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 12",3],
    'oferty'=>['Oferty',"SELECT id,title AS label,number AS hint FROM af_sales_offers WHERE title LIKE ? ESCAPE '!' OR number LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 12",2],
    'zlecenia'=>['Realizacje',"SELECT id,title AS label,number AS hint FROM af_erp_jobs WHERE title LIKE ? ESCAPE '!' OR number LIKE ? ESCAPE '!' OR address LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 12",3],
    'produkty'=>['Produkty', "SELECT sku AS id,name AS label,sku AS hint FROM af_catalog_products
        WHERE name LIKE ? ESCAPE '!' OR CONVERT(sku USING utf8mb4) LIKE ? ESCAPE '!' ORDER BY name LIMIT 12",2],
    'magazyn'=>['Magazyn',"SELECT id,name AS label,sku AS hint FROM af_erp_stock WHERE name LIKE ? ESCAPE '!' OR sku LIKE ? ESCAPE '!' ORDER BY sku LIMIT 12",2],
    'serwis'=>['Serwis',"SELECT id,title AS label,serial_number AS hint FROM af_erp_service WHERE title LIKE ? ESCAPE '!' OR serial_number LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 12",2],
    'przetargi'=>['Przetargi',"SELECT id,title AS label,ref_number AS hint FROM af_erp_tenders WHERE title LIKE ? ESCAPE '!' OR ref_number LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 12",2],
    'dostawcy'=>['Dostawcy',"SELECT id,name AS label,representative AS hint FROM af_erp_suppliers WHERE name LIKE ? ESCAPE '!' OR nip LIKE ? ESCAPE '!' ORDER BY name LIMIT 12",2],
];
$results=[];
if ($phrase!=='') foreach ($catalog as $moduleName=>[$label,$sql,$count]) {
    if (!erpAllowRoute($access,$moduleName)) continue;
    $rows=salesQuery($db,$sql,array_fill(0,$count,$search))->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) $results[$moduleName]=[$label,$rows];
}
?>
<section class="af-panel"><h2>Wyniki wyszukiwania</h2>
    <?php if ($phrase===''): ?><p>Wpisz nazwę, numer albo adres w polu wyszukiwania.</p>
    <?php elseif (!$results): ?><p>Brak wyników dla „<?= e($phrase) ?>”.</p>
    <?php else: ?><p>Pasujące rekordy dla „<?= e($phrase) ?>”.</p><?php endif; ?>
</section>
<div class="af-dashboard-grid">
    <?php foreach ($results as $moduleName=>[$label,$rows]): ?><section class="af-panel">
        <div class="af-panel-top"><h2><?= e($label) ?></h2><a class="af-quiet" href="<?= e(salesUrl($moduleName,['q'=>$phrase])) ?>">Zobacz listę</a></div>
        <ul class="erp-list"><?php foreach ($rows as $row): ?><li><a href="<?= e(salesUrl($moduleName,$moduleName==='produkty'?['edytuj'=>$row['id']]:['id'=>$row['id']])) ?>"><?= e($row['label']) ?></a><span><?= e($row['hint']) ?></span></li><?php endforeach; ?></ul>
    </section><?php endforeach; ?>
</div>
