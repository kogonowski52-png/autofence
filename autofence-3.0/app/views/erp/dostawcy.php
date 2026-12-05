<?php
$record=$id?salesOne($db,'SELECT * FROM af_erp_suppliers WHERE id=?',[$id]):null;
if ($id&&!$record) { echo '<p class="af-warning">Nie znaleziono dostawcy.</p>'; return; }
if ($record||isset($_GET['nowy'])):
    $supplierUrl=salesUrl('dostawcy',$id?['id'=>$id]:['nowy'=>1]);
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('dostawcy')) ?>">← Dostawcy</a>
    <div class="af-panel-top"><h2><?= e($record['name']??'Nowy dostawca') ?></h2>
        <?php if ($id&&$record['active']): ?><a href="<?= e(salesUrl('zamowienia',['nowe'=>1,'dostawca'=>$id])) ?>" class="button">Dodaj zamówienie</a><?php endif; ?></div>
    <form method="post" enctype="multipart/form-data" class="af-form-grid" action="<?= e($supplierUrl) ?>">
        <?php adminToken('erp-supplier-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <?php foreach (['name'=>['Nazwa firmy',180],'nip'=>['NIP',24],'address'=>['Adres',300],
            'representative'=>['Przedstawiciel',150],'email'=>['E-mail',254,'email'],'phone'=>['Telefon',32,'tel']] as $field=>[$label,$max]) {
                afSalesText($label,$field,$record[$field]??'',$max,match($field){'email'=>'email','phone'=>'tel',default=>'text'},$field==='name');
            }
            afSalesArea('Warunki handlowe','terms',$record['terms']??''); afSalesArea('Notatki wewnętrzne','notes',$record['notes']??''); ?>
        <label>Dokumenty dostawcy<input type="file" name="documents[]" accept=".pdf,.jpg,.png,.webp" multiple></label>
        <label class="af-check"><input type="checkbox" name="active" value="1" <?= ($record['active']??true)?'checked':'' ?>> Aktywny</label>
        <div class="af-wide"><button type="submit" class="button">Zapisz dostawcę</button></div>
    </form>
</section>
<?php if ($id):
    $prices=salesQuery($db,'SELECT p.*,s.sku,s.name,s.unit FROM af_erp_supplier_prices p JOIN af_erp_stock s ON s.id=p.item_id
        WHERE p.supplier_id=? ORDER BY s.sku LIMIT 250',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $orders=salesQuery($db,'SELECT id,number,status,payment FROM af_erp_purchase_orders WHERE supplier_id=? ORDER BY id DESC LIMIT 50',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><h2>Cennik dostawcy</h2>
        <?php if ($record['active']): ?><form method="post" class="af-form-grid" action="<?= e($supplierUrl) ?>">
            <?php adminToken('erp-supplier-price'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesSelect('Materiał','item_id',erpStockOptions($db),'');
            afSalesText('Cena katalogowa netto','unit_price','',14,'text',true);
            afSalesText('Rabat (%)','discount','0',8); afSalesText('Dni do dostawy','lead_days','0',4,'number'); ?>
            <div class="af-wide"><button type="submit" class="af-quiet">Zapisz cenę</button></div>
        </form><?php endif; ?>
        <ul class="erp-list erp-separate"><?php foreach ($prices as $price): ?><li>
            <a href="<?= e(salesUrl('magazyn',['id'=>$price['item_id']])) ?>"><?= e($price['sku'].' · '.$price['name']) ?></a>
            <span><?= e(money(erpSupplierRate($price)).' / '.$price['unit'].' · '.$price['lead_days'].' dni') ?></span>
        </li><?php endforeach; ?></ul>
        <?php if (!$prices): ?><p>Brak pozycji cennika.</p><?php endif; ?>
    </section>
    <section class="af-panel"><h2>Zamówienia i płatności</h2>
        <ul class="erp-list"><?php foreach ($orders as $order): ?><li><a href="<?= e(salesUrl('zamowienia',['id'=>$order['id']])) ?>"><?= e($order['number']) ?></a>
            <span><?= e(ERP_PURCHASE_STATES[$order['status']].' · '.ERP_PAYMENT_STATES[$order['payment']]) ?></span></li><?php endforeach; ?></ul>
        <?php if (!$orders): ?><p>Brak zamówień.</p><?php endif; ?>
        <h3>Dokumenty</h3>
        <ul class="erp-list"><?php foreach (erpFiles($db,'supplier',$id) as $file): ?>
            <li><a href="<?= e($supplierUrl.'&zalacznik='.$file['id']) ?>"><?= e($file['label']) ?></a></li>
        <?php endforeach; ?></ul>
    </section>
</div>
<?php endif; return; endif;
$q=salesFilter();
[$sql,$pageNo]=salesTablePage('SELECT * FROM af_erp_suppliers'.($q!==''?" WHERE name LIKE ? ESCAPE '!' OR nip LIKE ? ESCAPE '!'":'').' ORDER BY active DESC,name,id');
$list=salesQuery($db,$sql,$q!==''?array_fill(0,2,salesSearch($q)):[])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><div class="af-panel-top"><h2>Baza dostawców</h2><a href="<?= e(salesUrl('dostawcy',['nowy'=>1])) ?>" class="button">Dodaj dostawcę</a></div>
    <form method="get" action="/administracja" class="af-toolbar"><input type="hidden" name="modul" value="dostawcy">
        <?php afSalesText('Firma lub NIP','q',$q,180,'search'); ?><button class="af-quiet" type="submit">Szukaj</button></form>
    <ul class="erp-list"><?php foreach (array_slice($list,0,40) as $row): ?><li>
        <a href="<?= e(salesUrl('dostawcy',['id'=>$row['id']])) ?>"><?= e($row['name']) ?></a>
        <span><?= e(implode(' · ',array_filter([$row['representative'],$row['phone'],$row['active']?'':'Nieaktywny']))) ?></span>
    </li><?php endforeach; ?></ul>
    <?php if (!$list): ?><p>Brak dostawców w tym widoku.</p><?php endif; ?>
    <?php afSalesPageLinks('dostawcy',$pageNo,count($list)>40,['q'=>$q]); ?>
</section>
