<?php
$technician=$salesAdmin['access']['role']==='technician';
$ticket=$id?salesOne($db,'SELECT s.*,a.email AS owner FROM af_erp_service s LEFT JOIN af_admins a ON a.id=s.owner_id WHERE s.id=?',[$id]):null;
if ($id&&!$ticket) { echo '<p class="af-warning">Nie znaleziono zgłoszenia.</p>'; return; }
if ($ticket||(!$technician&&isset($_GET['nowe']))):
    $serviceUrl=salesUrl('serwis',$id?['id'=>$id]:['nowe'=>1]);
    $prefillJob=salesId($_GET['realizacja']??null);
    $prefillClient=salesId($_GET['klient']??null);
    $staff=erpStaffOptions($db);
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('serwis')) ?>">← Serwis</a>
    <div class="af-panel-top"><div><h2><?= e($ticket['title']??'Nowe zgłoszenie') ?></h2>
        <?php if (!empty($ticket['customer_origin'])): ?><p class="af-state">Z portalu klienta</p><?php endif; ?></div>
        <?php if ($id): ?><div class="af-actions">
            <a class="af-quiet" href="<?= e($serviceUrl.'&format=pdf&typ=usterki') ?>">Protokół usterki</a>
            <a class="button" href="<?= e($serviceUrl.'&format=pdf') ?>">Karta serwisowa PDF</a>
        </div><?php endif; ?>
    </div>
    <form method="post" class="af-form-grid" enctype="multipart/form-data" action="<?= e($serviceUrl) ?>">
        <?php adminToken('erp-service-save'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int)($ticket['version']??0) ?>">
        <?php afSalesText('Tytuł zgłoszenia','title',$ticket['title']??'',180,'text',true);
        afSalesText('Lokalizacja','address',$ticket['address']??'',300);
        afSalesSelect('Urządzenie','kind',ERP_SERVICE_KINDS,$ticket['kind']??'gate');
        afSalesSelect('Status zgłoszenia','status',ERP_SERVICE_STATES,$ticket['status']??'new');
        foreach (['maker'=>'Producent','model'=>'Model','serial_number'=>'Numer seryjny'] as $field=>$label) afSalesText($label,$field,$ticket[$field]??'',120);
        afSalesText('Data montażu','installed_on',$ticket['installed_on']??'',10,'date');
        afSalesText('Termin wizyty','next_visit',erpLocalDate($ticket['next_visit']??null),16,'datetime-local');
        afSalesText('Następny przegląd okresowy','inspection_at',erpLocalDate($ticket['inspection_at']??null),16,'datetime-local');
        if (!$technician) {
            afSalesSelect('Serwisant','owner_id',$staff,$ticket['owner_id']??'');
            afSalesText('Numer klienta','client_id',$ticket['client_id']??($prefillClient?:''),20,'number');
            afSalesText('Numer realizacji','job_id',$ticket['job_id']??($prefillJob?:''),20,'number');
        }
        afSalesText('Zatwierdzony dokument gwarancji · numer lub nazwa','warranty_reference',$ticket['warranty_reference']??'',240);
        afSalesArea('Opis usterki','problem',$ticket['problem']??'',3500); ?>
        <label>Zdjęcia i dokumenty<input type="file" name="documents[]" accept=".pdf,.jpg,.png,.webp" multiple></label>
        <div class="af-wide"><button class="button" type="submit">Zapisz zgłoszenie</button></div>
    </form>
</section>
<?php if ($id):
    $repairs=salesQuery($db,'SELECT * FROM af_erp_service_repairs WHERE service_id=? ORDER BY repaired_on DESC,id DESC LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><h2>Naprawy i materiały</h2>
        <form method="post" enctype="multipart/form-data" class="af-form-grid" action="<?= e($serviceUrl) ?>">
            <?php adminToken('erp-service-repair'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesText('Data naprawy','repaired_on',(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d'),10,'date',true);
            afSalesText('Koszt naprawy netto (PLN)','cost','0',14);
            afSalesArea('Wykonane prace','work_done','',3500); afSalesArea('Zużyte materiały','materials','',2500); ?>
            <label>Dokumentacja naprawy<input type="file" name="documents[]" accept=".pdf,.jpg,.png,.webp" multiple></label>
            <div class="af-wide"><button class="button" type="submit">Zapisz naprawę</button></div>
        </form>
        <ul class="erp-list erp-separate"><?php foreach ($repairs as $repair): ?><li>
            <div><strong><?= e($repair['repaired_on']) ?> · <?= e(money((int)$repair['cost_cents'])) ?></strong>
            <p class="af-pre"><?= e(implode("\n",array_filter([$repair['work_done'],$repair['materials']]))) ?></p></div>
        </li><?php endforeach; ?></ul>
    </section>
    <section class="af-panel"><h2>Dokumentacja i historia</h2>
        <ul class="erp-list"><?php foreach (erpFiles($db,'service',$id) as $file): ?><li>
            <a href="<?= e($serviceUrl.'&zalacznik='.$file['id']) ?>"><?= e($file['label']) ?></a></li><?php endforeach; ?></ul>
        <?php afSalesActivity(salesEvents($db,'service',$id)); ?>
    </section>
</div>
<?php endif; return; endif;
$q=salesFilter();$state=salesFilter('status');
$where=$technician?['s.owner_id=?']:[];$params=$technician?[$salesAdmin['actor']]:[];
if (isset(ERP_SERVICE_STATES[$state])) { $where[]='s.status=?'; $params[]=$state; }
if ($q!=='') { $where[]="(s.title LIKE ? ESCAPE '!' OR s.address LIKE ? ESCAPE '!' OR s.serial_number LIKE ? ESCAPE '!')"; $params=[...$params,...array_fill(0,3,salesSearch($q))]; }
[$sql,$pageNo]=salesTablePage('SELECT s.* FROM af_erp_service s'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY s.updated_at DESC,s.id DESC');
$list=salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><div class="af-panel-top"><h2>Rejestr zgłoszeń</h2><?php if (!$technician): ?><a class="button" href="<?= e(salesUrl('serwis',['nowe'=>1])) ?>">Dodaj zgłoszenie</a><?php endif; ?></div>
    <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="serwis">
        <?php afSalesText('Temat, lokalizacja lub numer seryjny','q',$q,180,'search'); afSalesSelect('Status','status',[''=>'Wszystkie']+ERP_SERVICE_STATES,$state); ?>
        <button class="af-quiet" type="submit">Filtruj</button>
    </form>
    <div class="table-scroll"><table class="af-table" data-sortable><thead><tr><th>Zgłoszenie</th><th>Urządzenie</th><th>Status</th><th>Wizyta / przegląd</th></tr></thead><tbody>
        <?php foreach (array_slice($list,0,40) as $row): ?><tr>
            <td><a href="<?= e(salesUrl('serwis',['id'=>$row['id']])) ?>"><?= e($row['title']) ?></a><small><?= e($row['address']) ?></small></td>
            <td><?= e(ERP_SERVICE_KINDS[$row['kind']]) ?><small><?= e(implode(' ',array_filter([$row['maker'],$row['model'],$row['serial_number']]))) ?></small></td>
            <td><?= e(ERP_SERVICE_STATES[$row['status']]) ?></td><td><?= e(erpLocalDate($row['next_visit'],'d.m.Y H:i')?:'—') ?>
                <small><?= e(erpLocalDate($row['inspection_at'],'d.m.Y H:i')) ?></small></td></tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="4">Brak zgłoszeń w tym widoku.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('serwis',$pageNo,count($list)>40,['q'=>$q,'status'=>$state]); ?>
</section>
