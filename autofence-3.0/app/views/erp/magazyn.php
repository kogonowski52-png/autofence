<?php
$stock=$id?salesOne($db,'SELECT * FROM af_erp_stock WHERE id=?',[$id]):null;
if ($id&&!$stock) { echo '<p class="af-warning">Nie znaleziono materiału.</p>'; return; }
if ($stock||isset($_GET['nowy'])):
    $stockUrl=salesUrl('magazyn',$id?['id'=>$id]:['nowy'=>1]);
    $job=salesId($_GET['realizacja']??null);
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('magazyn')) ?>">← Magazyn</a>
    <div class="af-panel-top"><div><h2><?= e($stock['name']??'Nowy materiał') ?></h2><?php if ($stock): ?><p><?= e($stock['sku'].' · '.$stock['bin_location']) ?></p><?php endif; ?></div></div>
    <?php if ($stock): afSalesMetrics([
        ['Stan fizyczny',salesQuantity((int)$stock['on_hand']).' '.$stock['unit'],''],
        ['Zarezerwowane',salesQuantity((int)$stock['reserved']).' '.$stock['unit'],''],
        ['Dostępne',salesQuantity((int)$stock['on_hand']-(int)$stock['reserved']).' '.$stock['unit'],''],
    ]); endif; ?>
    <form method="post" class="af-form-grid erp-separate" action="<?= e($stockUrl) ?>">
        <?php adminToken('erp-stock-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <?php afSalesText('Indeks materiału','sku',$stock['sku']??'',65,'text',true);
        afSalesText('Nazwa materiału','name',$stock['name']??'',180,'text',true);
        afSalesSelect('Kategoria','category',ERP_STOCK_CATEGORIES,$stock['category']??'steel');
        afSalesSelect('Jednostka','unit',ERP_STOCK_UNITS,$stock['unit']??'szt.');
        afSalesText('Lokalizacja magazynowa','bin_location',$stock['bin_location']??'',120);
        afSalesText('Stan minimalny','minimum_qty',salesQuantity((int)($stock['minimum_qty']??0)),14);
        afSalesText('Cena ewidencyjna netto (PLN)','unit_cost',salesPrice(isset($stock['unit_cost'])?(int)$stock['unit_cost']:null),14); ?>
        <label class="af-check"><input type="checkbox" name="active" value="1" <?= ($stock['active']??true)?'checked':'' ?>> Aktywny</label>
        <div class="af-wide"><button class="button" type="submit">Zapisz materiał</button></div>
    </form>
</section>
<?php if ($stock):
    $moves=salesQuery($db,'SELECT m.*,j.number AS job_number,p.number AS purchase_number FROM af_erp_stock_moves m LEFT JOIN af_erp_jobs j
        ON j.id=m.job_id LEFT JOIN af_erp_purchase_orders p ON p.id=m.purchase_id WHERE m.item_id=? ORDER BY m.id DESC LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $allocs=salesQuery($db,'SELECT a.job_id,j.number,a.quantity FROM af_erp_stock_allocations a JOIN af_erp_jobs j ON j.id=a.job_id
        WHERE a.item_id=? AND a.quantity>0 ORDER BY j.number LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><h2>Ruch magazynowy</h2>
    <form method="post" class="af-form-grid" action="<?= e($stockUrl) ?>">
        <?php adminToken('erp-stock-move'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="request_key" value="<?= e(bin2hex(random_bytes(16))) ?>">
        <?php afSalesSelect('Operacja','kind',ERP_STOCK_MOVES,'receipt');
        afSalesText('Ilość lub stan policzony','quantity','',18,'text',true);
        afSalesText('Numer realizacji','job_id',$job?:'',20,'number');
        afSalesText('Cena przyjęcia netto (opcjonalna)','unit_cost','',14);
        afSalesArea('Uwagi do ruchu','notes','',1200,2); ?>
        <div class="af-wide"><button class="button" type="submit">Zaksięguj ruch</button></div>
    </form>
</section>
<section class="af-panel"><h2>Rezerwacje i historia</h2>
    <ul class="erp-list"><?php foreach ($allocs as $item): ?><li>
        <a href="<?= e(salesUrl('zlecenia',['id'=>$item['job_id']])) ?>"><?= e($item['number']) ?></a><span><?= e(salesQuantity((int)$item['quantity']).' '.$stock['unit']) ?></span>
    </li><?php endforeach; ?></ul>
    <div class="table-scroll"><table class="af-table"><thead><tr><th>Ruch</th><th>Zmiana stanu</th><th>Zmiana rezerwacji</th><th>Powiązanie</th></tr></thead><tbody>
        <?php foreach ($moves as $move): ?><tr>
            <td><strong><?= e(ERP_STOCK_MOVES[$move['kind']]) ?></strong><small><?= e(afSalesDate($move['created_at']).' · '.$move['notes']) ?></small></td>
            <td><?= e(salesQuantity((int)$move['delta_on_hand']).' '.$stock['unit']) ?></td><td><?= e(salesQuantity((int)$move['delta_reserved']).' '.$stock['unit']) ?></td>
            <td><?php if ($move['purchase_id']): ?><a href="<?= e(salesUrl('zamowienia',['id'=>$move['purchase_id']])) ?>"><?= e($move['purchase_number']) ?></a>
                <?php elseif ($move['job_id']): ?><a href="<?= e(salesUrl('zlecenia',['id'=>$move['job_id']])) ?>"><?= e($move['job_number']) ?></a><?php else: ?>—<?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$moves): ?><tr><td colspan="4">Brak ruchów.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php endif; return; endif;
$q=salesFilter(); $kind=salesFilter('kategoria'); $short=($_GET['braki']??'')==='1';
$where=[]; $params=[];
if ($q!=='') { $where[]="(sku LIKE ? ESCAPE '!' OR name LIKE ? ESCAPE '!')"; $params=array_fill(0,2,salesSearch($q)); }
if (isset(ERP_STOCK_CATEGORIES[$kind])) { $where[]='category=?'; $params[]=$kind; }
if ($short) $where[]='active=1 AND on_hand-reserved<minimum_qty';
[$sql,$pageNo]=salesTablePage('SELECT * FROM af_erp_stock'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY active DESC,sku,id');
$list=salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
$value=(int)$db->query('SELECT COALESCE(ROUND(SUM(CAST(on_hand AS DECIMAL(30,0))*unit_cost)/1000),0) FROM af_erp_stock')->fetchColumn();
?>
<section class="af-panel"><div class="af-panel-top"><div><h2>Materiały i stany magazynowe</h2><p>Wartość według cen ewidencyjnych netto <?= e(money($value)) ?></p></div>
    <a class="button" href="<?= e(salesUrl('magazyn',['nowy'=>1])) ?>">Dodaj materiał</a></div>
    <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="magazyn">
        <?php afSalesText('Indeks lub nazwa','q',$q,180,'search'); afSalesSelect('Kategoria','kategoria',[''=>'Wszystkie']+ERP_STOCK_CATEGORIES,$kind); ?>
        <label class="af-check"><input type="checkbox" name="braki" value="1" <?= $short?'checked':'' ?>> Tylko braki</label><button class="af-quiet" type="submit">Filtruj</button>
    </form>
    <div class="table-scroll"><table class="af-table" data-sortable><thead><tr><th>Materiał</th><th>Lokalizacja</th><th>Stan</th><th>Rezerwacje</th><th>Dostępne / minimum</th></tr></thead><tbody>
        <?php foreach (array_slice($list,0,40) as $row): $available=(int)$row['on_hand']-(int)$row['reserved']; ?>
            <tr><td><a href="<?= e(salesUrl('magazyn',['id'=>$row['id']])) ?>"><?= e($row['sku']) ?></a><small><?= e($row['name'].($row['active']?'':' · nieaktywny')) ?></small></td>
                <td><?= e($row['bin_location']?:'—') ?></td><td><?= e(salesQuantity((int)$row['on_hand']).' '.$row['unit']) ?></td>
                <td><?= e(salesQuantity((int)$row['reserved']).' '.$row['unit']) ?></td>
                <td><?= e(salesQuantity($available).' / '.salesQuantity((int)$row['minimum_qty']).' '.$row['unit']) ?>
                    <?php if ($available<(int)$row['minimum_qty']): ?><small class="erp-priority" data-priority="urgent">Brak</small><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="5">Brak materiałów w tym widoku.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('magazyn',$pageNo,count($list)>40,['q'=>$q,'kategoria'=>$kind,'braki'=>$short?'1':null]); ?>
</section>
