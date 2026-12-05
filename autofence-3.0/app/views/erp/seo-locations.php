<?php
$townEntries = seoTowns($catalog, true);
$townSlug = catalogKey($_GET['miasto'] ?? '');
$editTown = $townEntries[$townSlug] ?? [];
$townData = $editTown;
if ($salesAdmin['error'] && ($_POST['action'] ?? '') === 'erp-seo-town') {
    foreach (['slug','name','region','status','title','intro','site','transport','service','distance','lat','lon','source','verified_on','approved'] as $field) {
        if (is_string($_POST[$field] ?? null)) $townData[$field] = $_POST[$field];
    }
    $townData['approved'] = ($_POST['approved'] ?? '') === '1';
}
?>
<section class="af-panel" id="miejscowosci">
    <h2>Miejscowości i dojazd</h2>
    <p>Publikacja wymaga zgody właściciela, treści dla klienta, współrzędnych centrum i sprawdzonej trasy drogowej. Łomża jest punktem odniesienia.</p>
    <div class="af-actions"><a class="af-quiet" href="<?= e(salesUrl('seo-centrum',['sekcja'=>'miejscowosci'])) ?>#miejscowosci">Dodaj miejscowość</a><a class="af-quiet" href="/obszar-dzialania">Sprawdź stronę obszaru działania</a></div>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Miejscowość</th><th scope="col">Województwo</th><th scope="col">Status</th><th scope="col">Odległość drogowa</th></tr></thead>
        <tbody><?php foreach ($townEntries as $entry): ?>
            <tr><th scope="row"><a href="<?= e(salesUrl('seo-centrum',['sekcja'=>'miejscowosci','miasto'=>$entry['slug']])) ?>#edycja-miasta"><?= e($entry['name']) ?></a></th>
                <td><?= e(SEO_REGIONS[$entry['region']] ?? '') ?></td><td><?= e(SEO_TOWN_STATUSES[$entry['status']] ?? '') ?></td>
                <td><?= e($entry['distance'] === '' ? 'Do sprawdzenia' : $entry['distance'].' km') ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</section>
<section class="af-panel" id="edycja-miasta">
    <h2><?= e($editTown['name'] ?? 'Nowa miejscowość') ?></h2>
    <?php if ($editTown && seoTownEligible($editTown)): ?><a class="af-quiet" href="/miejscowosci/<?= e($townSlug) ?>">Zobacz stronę</a><?php endif; ?>
    <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>'miejscowosci','miasto'=>$townSlug])) ?>#edycja-miasta">
        <?php adminToken('erp-seo-town'); ?>
        <div class="af-form-grid">
            <?php if ($editTown): ?><input type="hidden" name="slug" value="<?= e($townSlug) ?>">
            <?php else: afSalesText('Identyfikator URL','slug',$townData['slug']??'',90,'text',true); endif; ?>
            <?php afSalesText('Nazwa miejscowości','name',$townData['name']??'',90,'text',true);
                afSalesSelect('Województwo','region',SEO_REGIONS,$townData['region']??'podlaskie');
                afSalesSelect('Status','status',SEO_TOWN_STATUSES,$townData['status']??'draft');
                afSalesText('Nagłówek','title',$townData['title']??'',140);
                afSalesSelect('Powiązana usługa','service',[''=>'Wybierz']+array_map(static fn(array $entry): string => $entry[0],seoServices()),$townData['service']??'');
                afSalesText('Odległość drogowa od Łomży w km','distance',$townData['distance']??'',8);
                afSalesText('Źródło zweryfikowanej trasy HTTPS','source',$townData['source']??'',500,'url');
                afSalesText('Data sprawdzenia','verified_on',$townData['verified_on']??'',10,'date');
                afSalesText('Szerokość geograficzna centrum','lat',$townData['lat']??'',12);
                afSalesText('Długość geograficzna centrum','lon',$townData['lon']??'',12);
                afSalesArea('Wprowadzenie','intro',$townData['intro']??'',600,3);
                afSalesArea('Warunki pomiaru','site',$townData['site']??'',1300,4);
                afSalesArea('Dojazd i transport','transport',$townData['transport']??'',1300,4); ?>
            <label class="af-check"><input type="checkbox" name="approved" value="1" <?= !empty($townData['approved'])?'checked':'' ?>> Właściciel zatwierdził obsługę i publikację miejscowości</label>
        </div>
        <button class="button" type="submit">Zapisz miejscowość</button>
    </form>
</section>
