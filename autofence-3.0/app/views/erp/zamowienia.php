<?php
$order=$id?salesOne($db,'SELECT * FROM af_erp_purchase_orders WHERE id=?',[$id]):null;
if ($id&&!$order) { echo '<p class="af-warning">Nie znaleziono zamówienia.</p>'; return; }
if ($order):
    $supplier=salesReadJson($order['supplier_snapshot']);
    $items=erpPurchaseItems($db,$id);
    $orderUrl=salesUrl('zamowienia',['id'=>$id]);
    $next=match($order['status']) {'draft'=>['approved','cancelled'],'approved'=>['ordered','cancelled'],'ordered'=>['received','cancelled'],default=>[]};
    $total=array_sum(array_map(static fn(array $line): int => salesScale((int)$line['rate_cents'],(int)$line['quantity'],1000),$items));
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('zamowienia')) ?>">← Zamówienia</a>
    <div class="af-panel-top"><div><h2><?= e($order['number']) ?></h2><p><?= e($supplier['name'].' · '.ERP_PURCHASE_STATES[$order['status']]) ?></p></div>
        <div class="af-actions">
            <a class="af-quiet" href="<?= e(salesUrl('dostawcy',['id'=>$order['supplier_id']])) ?>">Karta dostawcy</a>
            <a class="button" href="<?= e($orderUrl.'&format=pdf') ?>">Pobierz zamówienie PDF</a>
        </div>
    </div>
    <?php afSalesMetrics([['Wartość netto',money($total),''],['Płatność',ERP_PAYMENT_STATES[$order['payment']],''],
        ['Oczekiwana dostawa',$order['delivery_due']??'—',ERP_PURCHASE_SOURCES[$order['source']]]]); ?>
    <?php if ($order['notes']!==''): ?><p class="af-pre"><?= e($order['notes']) ?></p><?php endif; ?>
    <div class="table-scroll erp-separate"><table class="af-table"><thead><tr><th>Materiał</th><th>Ilość</th><th>Cena netto</th><th>Wartość netto</th></tr></thead><tbody>
        <?php foreach ($items as $line): ?><tr>
            <td><a href="<?= e(salesUrl('magazyn',['id'=>$line['item_id']])) ?>"><?= e($line['sku'].' · '.$line['name']) ?></a></td>
            <td><?= e(salesQuantity((int)$line['quantity']).' '.$line['unit']) ?></td>
            <td><?= e(money((int)$line['rate_cents'])) ?></td><td><?= e(money(salesScale((int)$line['rate_cents'],(int)$line['quantity'],1000))) ?></td>
        </tr><?php endforeach; ?>
        <?php if (!$items): ?><tr><td colspan="4">Brak pozycji. Dodaj materiał z ceną.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php if ($order['status']==='draft'): ?>
<section class="af-panel"><h2>Pozycje robocze</h2>
    <form method="post" class="af-form-grid" action="<?= e($orderUrl) ?>">
        <?php adminToken('erp-purchase-line'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int)$order['version'] ?>">
        <?php afSalesSelect('Materiał','item_id',erpStockOptions($db),'');
        afSalesText('Ilość (0 usuwa pozycję)','quantity','',18,'text',true);
        afSalesText('Cena netto (puste pole używa cennika)','rate','',14); ?>
        <div class="af-wide"><button class="button" type="submit">Zapisz pozycję</button></div>
    </form>
</section>
<?php endif; ?>
<section class="af-panel"><h2>Zatwierdzenie, dostawa i wysyłka</h2>
    <div class="erp-detail-grid">
    <?php if ($next): ?><form method="post" class="af-form-grid" action="<?= e($orderUrl) ?>">
        <?php adminToken('erp-purchase-status'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int)$order['version'] ?>">
        <?php afSalesSelect('Zmień status','status',array_intersect_key(ERP_PURCHASE_STATES,array_fill_keys($next,true)),$next[0]); ?>
        <div class="af-wide"><button class="af-quiet" type="submit">Zapisz status</button></div>
        <?php if ($order['status']==='ordered'): ?><p class="af-wide af-muted">Odbiór księguje wszystkie pozycje jedną transakcją magazynową.</p><?php endif; ?>
    </form><?php endif; ?>
    <?php if (!in_array($order['status'],['draft','cancelled'],true)): ?><form method="post" class="af-form-grid" action="<?= e($orderUrl) ?>">
        <?php adminToken('erp-purchase-payment'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int)$order['version'] ?>">
        <?php afSalesSelect('Status płatności','payment',ERP_PAYMENT_STATES,$order['payment']); ?>
        <div class="af-wide"><button class="af-quiet" type="submit">Zapisz płatność</button></div>
    </form><?php endif; ?>
    </div>
    <?php if (in_array($order['status'],['approved','ordered'],true)&&in_array($order['mail_status'],['','failed'],true)): ?>
        <form method="post" class="af-toolbar erp-separate" action="<?= e($orderUrl) ?>">
            <?php adminToken('erp-purchase-send'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php if ($supplier['email']): ?><p><?= e($supplier['email']) ?></p><?php endif; ?>
            <button type="submit" class="af-quiet">Wyślij zatwierdzony PDF przez SMTP</button>
        </form>
    <?php elseif ($order['mail_status']!==''): ?><p class="af-muted"><?= e(['sent'=>'PDF wysłany do dostawcy.','sending'=>'Wysyłka jest w toku lub oczekuje na sprawdzenie.','failed'=>'Wysyłka nie powiodła się.'][$order['mail_status']]??'') ?></p><?php endif; ?>
    <?php afSalesActivity(salesEvents($db,'purchase',$id)); ?>
</section>
<?php return; endif;
$supplier=salesId($_GET['dostawca']??null);
$job=salesId($_GET['realizacja']??null);
if (isset($_GET['nowe'])):
    $suppliers=[''=>'Wybierz dostawcę']+$db->query('SELECT id,name FROM af_erp_suppliers WHERE active=1 ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('zamowienia')) ?>">← Zamówienia</a><h2>Nowe zamówienie</h2>
    <form method="post" class="af-form-grid" action="<?= e(salesUrl('zamowienia',['nowe'=>1])) ?>">
        <?php adminToken('erp-purchase-create'); afSalesSelect('Dostawca','supplier_id',$suppliers,$supplier?:'');
        afSalesSelect('Źródło pozycji','source',ERP_PURCHASE_SOURCES,$job?'job':'manual');
        afSalesText('Numer realizacji','job_id',$job?:'',20,'number');
        afSalesText('Oczekiwana dostawa','delivery_due','',10,'date'); afSalesArea('Uwagi dla dostawcy','notes','',2400); ?>
        <p class="af-muted af-wide">Generowanie uwzględnia dostępność magazynu, rezerwacje przypisane do realizacji i otwarte zamówienia. Ceny pochodzą z cennika wybranego dostawcy.</p>
        <div class="af-wide"><button class="button" type="submit">Utwórz zamówienie</button></div>
    </form>
</section>
<?php return; endif;
$status=salesFilter('status');
[$sql,$pageNo]=salesTablePage('SELECT p.*,s.name AS vendor FROM af_erp_purchase_orders p JOIN af_erp_suppliers s ON s.id=p.supplier_id'.
    (isset(ERP_PURCHASE_STATES[$status])?' WHERE p.status=?':'').' ORDER BY p.id DESC');
$list=salesQuery($db,$sql,isset(ERP_PURCHASE_STATES[$status])?[$status]:[])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><div class="af-panel-top"><h2>Zamówienia materiałowe</h2><a class="button" href="<?= e(salesUrl('zamowienia',['nowe'=>1])) ?>">Nowe zamówienie</a></div>
    <form method="get" action="/administracja" class="af-toolbar"><input type="hidden" name="modul" value="zamowienia">
        <?php afSalesSelect('Status','status',[''=>'Wszystkie']+ERP_PURCHASE_STATES,$status); ?><button class="af-quiet" type="submit">Filtruj</button>
    </form>
    <div class="table-scroll"><table class="af-table" data-sortable><thead><tr><th>Zamówienie</th><th>Dostawca</th><th>Termin</th><th>Status</th><th>Płatność</th></tr></thead><tbody>
        <?php foreach (array_slice($list,0,40) as $row): ?><tr><td><a href="<?= e(salesUrl('zamowienia',['id'=>$row['id']])) ?>"><?= e($row['number']) ?></a></td>
            <td><?= e($row['vendor']) ?></td><td><?= e($row['delivery_due']??'—') ?></td><td><?= e(ERP_PURCHASE_STATES[$row['status']]) ?></td><td><?= e(ERP_PAYMENT_STATES[$row['payment']]) ?></td></tr><?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="5">Brak zamówień w tym widoku.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('zamowienia',$pageNo,count($list)>40,['status'=>$status]); ?>
</section>
