<?php
$measurement = $id ? salesOne($db,'SELECT * FROM af_erp_measurements WHERE id=?',[$id]) : null;
if ($id&&!$measurement) { echo '<p class="af-warning">Nie znaleziono pomiaru.</p>'; return; }
if ($measurement || isset($_GET['nowy'])):
    $values = $measurement??[];
    $data = $measurement?salesReadJson($measurement['payload']):['segments'=>[['label'=>'Front','length'=>'','height'=>'','slope'=>0,'level'=>0,'bearing'=>0]],'holes'=>[],'notes'=>[]];
    $fromQuote = !$id?salesId($_GET['zapytanie']??null):0;
    $source = $fromQuote?salesInquiry($db,$fromQuote):null;
    $fromClient = !$id?salesId($_GET['klient']??null):0;
    $measureUrl = salesUrl('pomiary',$id?['id'=>$id]:['nowy'=>1]);
    $holeTypes = array_intersect_key(PLANNER_APERTURES,['sliding'=>1,'swing'=>1,'wicket'=>1]);
    $segmentInputs = static function (int|string $i,array $segment): void {
        afSalesText('Oznaczenie','segments['.$i.'][label]',$segment['label']??'',80,'text',true);
        foreach (['length'=>'Długość (mm)','height'=>'Wysokość (mm)','slope'=>'Spadek (‰)','level'=>'Różnica poziomów (mm)','bearing'=>'Kierunek (°)'] as $key=>$label) {
            afSalesText($label,'segments['.$i.']['.$key.']',$segment[$key]??'',10,'number',in_array($key,['length','height'],true));
        }
    };
    $holeInputs = static function (int|string $i,array $hole) use ($holeTypes): void {
        afSalesSelect('Rodzaj','holes['.$i.'][kind]',$holeTypes,$hole['kind']??'sliding');
        foreach (['segment'=>'Numer odcinka','offset'=>'Od początku (mm)','width'=>'Szerokość (mm)','height'=>'Wysokość (mm)'] as $key=>$label) {
            afSalesText($label,'holes['.$i.']['.$key.']',$hole[$key]??'',10,'number',true);
        }
    };
?>
<section class="af-panel">
    <div class="af-panel-top"><div><a class="af-back" href="<?= e(salesUrl('pomiary')) ?>">← Pomiary</a><h2><?= e($values['title']??'Pomiary w terenie') ?></h2></div>
        <?php if ($id): ?>
        <div class="af-actions">
            <a class="af-quiet" href="<?= e(salesUrl('pomiary',['id'=>$id,'format'=>'pdf'])) ?>">Pobierz protokół PDF</a>
            <a class="af-quiet" href="<?= e(salesUrl('kalendarz',['nowy'=>1,'pomiar'=>$id])) ?>">Zaplanuj termin</a>
            <form method="post" action="<?= e($measureUrl) ?>"><?php adminToken('erp-measurement-project'); ?>
                <input type="hidden" name="id" value="<?= $id ?>"><button class="af-quiet" type="submit">Otwórz odcinki w planerze</button>
            </form>
        </div><?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data" action="<?= e($measureUrl) ?>" class="af-form-grid">
        <?php adminToken('erp-measurement-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="version" value="<?= (int)($values['version']??0) ?>">
        <?php
        afSalesText('Nazwa pomiaru','title',$values['title']??'',180,'text',true);
        afSalesText('Adres inwestycji','address',$values['address']??$source['locality']??'',300,'text',true);
        afSalesText('Wykonano','measured_at',erpLocalDate($values['measured_at']??null)?:((new DateTimeImmutable('now',erpWarsaw()))->format('Y-m-d\TH:i')),16,'datetime-local',true);
        afSalesText('Numer karty klienta','client_id',$values['client_id']??$source['client_id']??($fromClient?:''),20,'number');
        afSalesText('Numer zapytania','quote_id',$values['quote_id']??($fromQuote?:''),20,'number');
        ?>
        <fieldset class="af-wide erp-repeater" data-repeater="segments"><legend>Odcinki</legend>
            <p class="af-muted">Kierunek jest mierzony od osi poziomej planu. Wpisz 0° dla odcinka w prawo, 90° dla odcinka w dół.</p>
            <div data-rows><?php foreach ($data['segments'] as $i=>$segment): ?>
                <div class="erp-repeat-row" data-row><span class="erp-row-number" data-row-number><?= $i+1 ?></span>
                    <?php $segmentInputs($i,$segment); ?><button type="button" class="af-quiet" data-remove-row <?= $i===0?'disabled':'' ?>>Usuń odcinek</button>
                </div>
            <?php endforeach; ?></div>
            <template data-row-template><div class="erp-repeat-row" data-row><span class="erp-row-number" data-row-number></span>
                <?php $segmentInputs('ROW',['slope'=>0,'level'=>0,'bearing'=>0]); ?><button type="button" class="af-quiet" data-remove-row>Usuń odcinek</button>
            </div></template>
            <button type="button" class="af-quiet" data-add-row>Dodaj odcinek</button>
        </fieldset>
        <fieldset class="af-wide erp-repeater" data-repeater="holes"><legend>Bramy i furtki</legend>
            <div data-rows><?php foreach ($data['holes'] as $i=>$hole): ?>
                <div class="erp-repeat-row" data-row><?php $holeInputs($i,$hole); ?><button type="button" class="af-quiet" data-remove-row>Usuń otwór</button></div>
            <?php endforeach; ?></div>
            <template data-row-template><div class="erp-repeat-row" data-row><?php $holeInputs('ROW',[]); ?><button type="button" class="af-quiet" data-remove-row>Usuń otwór</button></div></template>
            <button type="button" class="af-quiet" data-add-row>Dodaj bramę lub furtkę</button>
        </fieldset>
        <details class="af-wide af-details" open><summary>Warunki techniczne i preferencje</summary>
            <div class="af-form-grid erp-separate"><?php foreach (ERP_MEASUREMENT_NOTES as $key=>$label) afSalesArea($label,$key,$data['notes'][$key]??'',1200,2); ?></div>
        </details>
        <label>Zdjęcia z aparatu telefonu<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" capture="environment"></label>
        <label>Zdjęcia i szkice (do 2 MB na plik)<input type="file" name="documents[]" accept="image/jpeg,image/png,image/webp,application/pdf" multiple></label>
        <div class="af-wide"><button class="button" type="submit">Zapisz pomiar</button></div>
    </form>
</section>
<?php if ($id): ?><div class="af-dashboard-grid">
    <section class="af-panel"><h2>Zdjęcia i szkice</h2>
        <?php $files=erpFiles($db,'measurement',$id); if (!$files): ?><p>Brak załączników.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($files as $file): ?><li><a href="<?= e(salesUrl('pomiary',['id'=>$id,'zalacznik'=>$file['id']])) ?>"><?= e($file['label']) ?></a></li><?php endforeach; ?></ul>
    </section>
    <section class="af-panel"><h2>Historia pomiaru</h2><?php afSalesActivity(salesEvents($db,'measurement',$id)); ?></section>
</div><?php endif; ?>
<?php return; endif;
$q = salesFilter();
[$sql,$pageNo] = salesTablePage('SELECT m.id,m.title,m.address,m.measured_at,c.name,c.company FROM af_erp_measurements m
    LEFT JOIN af_sales_clients c ON c.id=m.client_id '.($q!==''?"WHERE m.title LIKE ? ESCAPE '!' OR m.address LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!' ":'').'ORDER BY m.measured_at DESC,m.id DESC');
$measurements = salesQuery($db,$sql,$q!==''?array_fill(0,4,salesSearch($q)):[])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel">
    <div class="af-panel-top"><h2>Rejestr pomiarów</h2><a class="button" href="<?= e(salesUrl('pomiary',['nowy'=>1])) ?>">Dodaj pomiar</a></div>
    <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="pomiary">
        <?php afSalesText('Nazwa, adres lub klient','q',$q,180,'search'); ?><button class="af-quiet" type="submit">Szukaj</button>
    </form>
    <div class="table-scroll"><table class="af-table" data-sortable><thead><tr><th>Pomiar</th><th>Inwestycja</th><th>Wykonano</th></tr></thead><tbody>
        <?php foreach (array_slice($measurements,0,40) as $row): ?>
            <tr><td><a href="<?= e(salesUrl('pomiary',['id'=>$row['id']])) ?>"><?= e($row['title']) ?></a></td>
                <td><?= e($row['address']) ?><small><?= e($row['company']?:$row['name']) ?></small></td><td><?= e(afSalesDate($row['measured_at'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$measurements): ?><tr><td colspan="3">Brak pomiarów w tym widoku.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('pomiary',$pageNo,count($measurements)>40,['q'=>$q]); ?>
</section>
