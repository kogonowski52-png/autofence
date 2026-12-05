<?php
$record=$id?salesOne($db,'SELECT p.*,j.number AS job_number FROM af_erp_production_orders p JOIN af_erp_jobs j ON j.id=p.job_id WHERE p.id=?',[$id]):null;
if ($id&&!$record) { echo '<p class="af-warning">Nie znaleziono zlecenia produkcyjnego.</p>'; return; }
if ($record):
    $snapshot=salesReadJson($record['snapshot']);
    $computed=$snapshot['result'];
    $stages=salesQuery($db,'SELECT * FROM af_erp_production_steps WHERE production_id=?',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $stages=array_column($stages,null,'stage');
    $staff=erpStaffOptions($db);
    $workshopUrl=salesUrl('warsztat',['id'=>$id]);
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('warsztat')) ?>">← Produkcja</a>
    <div class="af-panel-top"><div><h2><?= e($record['title']) ?></h2><p><?= e($computed['product'].' · '.$record['job_number']) ?></p></div>
        <div class="af-actions"><a class="af-quiet" href="<?= e(salesUrl('zlecenia',['id'=>$record['job_id']]).'#materialy') ?>">Materiały realizacji</a>
            <?php if (in_array('1007.4',$versions,true)): ?>
                <a class="af-quiet" href="<?= e(salesUrl('dokumenty',['typ'=>'rozkroj','id'=>$id,'format'=>'pdf'])) ?>">Karta rozkroju</a>
                <a class="af-quiet" href="<?= e(salesUrl('dokumenty',['typ'=>'zlecenie-produkcyjne','id'=>$id])) ?>">Dokument zlecenia</a>
            <?php endif; ?>
            <a class="button" href="<?= e($workshopUrl.'&format=pdf') ?>">Karta produkcyjna PDF</a></div>
    </div>
    <?php afSalesMetrics([['Liczba detali',$computed['totals']['pieces'],''],['Odcinki handlowe',$computed['totals']['bars'],''],
        ['Stal do zakupu',number_format($computed['totals']['stock_weight'],2,',',' ').' kg','Według planu rozkroju']]); ?>
    <?php if ($record['fittings']!==''): ?><h3>Okucia</h3><p class="af-pre"><?= e($record['fittings']) ?></p><?php endif; ?>
    <h3>Profile i dokumentacja</h3>
    <ul class="erp-list">
        <?php foreach ($computed['profiles'] as $i=>$profile): ?><li>
            <strong><?= e(($i+1).'. '.$profile['section'].' · '.$profile['dimensions']) ?></strong>
            <span><?= e(count($profile['bars']).' × '.($profile['stock']/10).' mm · '.number_format($profile['stock_weight'],2,',',' ').' kg') ?></span>
        </li><?php endforeach; ?>
        <?php foreach (erpFiles($db,'production',$id) as $file): ?><li><a href="<?= e($workshopUrl.'&zalacznik='.$file['id']) ?>"><?= e($file['label']) ?></a></li><?php endforeach; ?>
    </ul>
</section>
<section class="af-panel"><h2>Etapy produkcji</h2>
    <div class="erp-detail-grid">
        <?php foreach (ERP_WORKSHOP_STAGES as $key=>$name): $step=$stages[$key]; ?>
        <details class="af-details"><summary><?= e($name.' · '.ERP_STEP_STATES[$step['status']]) ?></summary>
            <form method="post" class="af-form-grid erp-separate" action="<?= e($workshopUrl) ?>">
                <?php adminToken('erp-workshop-stage'); ?><input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="stage" value="<?= e($key) ?>"><input type="hidden" name="version" value="<?= (int)$step['version'] ?>">
                <?php afSalesSelect('Status etapu','status',ERP_STEP_STATES,$step['status']);
                afSalesSelect('Odpowiedzialny','owner_id',$staff,$step['owner_id']??'');
                afSalesText('Termin etapu','due_at',erpLocalDate($step['due_at']),16,'datetime-local'); afSalesArea('Uwagi','notes',$step['notes'],2400,2); ?>
                <div class="af-wide"><button class="af-quiet" type="submit">Zapisz etap</button></div>
            </form>
        </details>
        <?php endforeach; ?>
    </div>
</section>
<section class="af-panel"><h2>Historia produkcji</h2><?php afSalesActivity(salesEvents($db,'workshop',$id)); ?></section>
<?php return; endif;
$job=salesId($_GET['realizacja']??null);
$sheet=salesId($_GET['arkusz']??null);
[$sql,$pageNo]=salesTablePage("SELECT p.id,p.title,p.job_id,j.number,
    (SELECT COUNT(*) FROM af_erp_production_steps s WHERE s.production_id=p.id AND s.status IN ('done','skipped')) AS finished
    FROM af_erp_production_orders p JOIN af_erp_jobs j ON j.id=p.job_id".($job?' WHERE p.job_id=?':'').' ORDER BY p.id DESC');
$list=salesQuery($db,$sql,$job?[$job]:[])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><div class="af-panel-top"><h2>Produkcja ogrodzeń</h2><a class="af-quiet" href="<?= e(salesUrl('produkcja')) ?>">Kalkulator produkcji</a></div>
    <form method="post" enctype="multipart/form-data" action="<?= e(salesUrl('warsztat')) ?>" class="af-form-grid">
        <?php adminToken('erp-workshop-create'); ?>
        <?php afSalesText('Numer realizacji','job_id',$job?:'',20,'number',true);
        afSalesText('Numer zapisanego rozkroju','worksheet_id',$sheet?:'',20,'number',true);
        afSalesArea('Okucia i wyposażenie','fittings','',3500,2); ?>
        <label>Dokumentacja techniczna<input type="file" name="technical[]" accept=".pdf,.jpg,.png,.webp" multiple></label>
        <div class="af-wide"><button class="button" type="submit">Utwórz zlecenie produkcyjne</button></div>
    </form>
    <ul class="erp-list erp-separate"><?php foreach (array_slice($list,0,40) as $row): ?>
        <li><a href="<?= e(salesUrl('warsztat',['id'=>$row['id']])) ?>"><?= e('#'.$row['id'].' · '.$row['title']) ?></a>
            <span><?= e($row['number'].' · '.$row['finished'].' z '.count(ERP_WORKSHOP_STAGES).' etapów') ?></span></li>
    <?php endforeach; ?></ul>
    <?php if (!$list): ?><p>Brak zleceń produkcyjnych.</p><?php endif; ?>
    <?php afSalesPageLinks('warsztat',$pageNo,count($list)>40,['realizacja'=>$job?:null]); ?>
</section>
