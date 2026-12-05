<?php
$tender=$id?salesOne($db,'SELECT * FROM af_erp_tenders WHERE id=?',[$id]):null;
if ($id&&!$tender) { echo '<p class="af-warning">Nie znaleziono postępowania.</p>'; return; }
if ($tender||isset($_GET['nowy'])):
    $tenderUrl=salesUrl('przetargi',$id?['id'=>$id]:['nowy'=>1]);
    $checks=$tender?salesReadJson($tender['checklist']):[];
    $rivals=$tender?salesReadJson($tender['rivals']):[];
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('przetargi')) ?>">← Przetargi</a>
    <div class="af-panel-top"><div><h2><?= e($tender['title']??'Nowe postępowanie') ?></h2>
        <?php if (!empty($tender['ref_number'])): ?><p><?= e($tender['ref_number']) ?></p><?php endif; ?></div>
        <?php if (!empty($tender['external_url'])): ?><a class="af-quiet" href="<?= e($tender['external_url']) ?>" rel="noreferrer noopener" target="_blank">Otwórz ogłoszenie</a><?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data" class="af-form-grid" action="<?= e($tenderUrl) ?>">
        <?php adminToken('erp-tender-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="version" value="<?= (int)($tender['version']??0) ?>">
        <?php foreach (['title'=>['Nazwa inwestycji',180,true],'buyer'=>['Zamawiający',180,true],'contractor'=>['Generalny wykonawca',180,false],
            'locality'=>['Lokalizacja',180,true],'ref_number'=>['Numer postępowania',120,false],'external_url'=>['Link do ogłoszenia',1000,false]] as $field=>[$label,$max,$required]) {
            afSalesText($label,$field,$tender[$field]??'',$max,$field==='external_url'?'url':'text',$required);
        }
        afSalesSelect('Branża','industry',ERP_TENDER_INDUSTRIES,$tender['industry']??'fences');
        afSalesSelect('Status','status',ERP_TENDER_STATES,$tender['status']??'review');
        afSalesText('Termin składania ofert','deadline',erpLocalDate($tender['deadline']??null),16,'datetime-local',true);
        afSalesText('Numer klienta','person_id',$tender['person_id']??'',20,'number');
        afSalesText('Numer kosztorysu RMS','worksheet_id',$tender['worksheet_id']??'',20,'number');
        foreach (['deposit_cents'=>'Wadium','quote_net'=>'Wartość netto','quote_gross'=>'Wartość brutto','expected_cost'=>'Planowany koszt netto'] as $field=>$label) {
            afSalesText($label.' (PLN)',$field,salesPrice(isset($tender[$field])?(int)$tender[$field]:null),14);
        }
        afSalesArea('Zakres prac','scope',$tender['scope']??'',6000);
        afSalesArea('Przedmiar','bill',$tender['bill']??'',3500);
        afSalesArea('Wymagania','requirements',$tender['requirements']??'',5000);
        afSalesArea('Oferty konkurencyjne · firma | netto PLN','rivals',implode("\n",array_map(
            static fn(array $r): string => $r['name'].' | '.salesPrice((int)$r['net']),$rivals)),3500);
        afSalesArea('Lista dokumentów · jeden punkt w wierszu','checklist',implode("\n",array_column($checks,'label')),3000);
        afSalesArea('Notatki','notes',$tender['notes']??'',3500); ?>
        <?php if ($checks): ?><fieldset class="af-wide erp-checklist"><legend>Gotowe dokumenty</legend>
            <?php foreach ($checks as $check): ?><label class="af-check"><input type="checkbox" name="checked[]" value="<?= e(hash('sha256',$check['label'])) ?>" <?= $check['done']?'checked':'' ?>><?= e($check['label']) ?></label><?php endforeach; ?>
        </fieldset><?php endif; ?>
        <label>Dokumentacja postępowania<input type="file" name="documents[]" accept=".pdf,.jpg,.png,.webp" multiple></label>
        <div class="af-wide"><button class="button" type="submit">Zapisz postępowanie</button></div>
    </form>
</section>
<?php if ($id): ?>
<section class="af-panel"><h2>Kosztorys i realizacja</h2>
    <?php if ((int)$tender['quote_net']>0): ?><p>Planowana marża <?= e(number_format(100*((int)$tender['quote_net']-(int)$tender['expected_cost'])/(int)$tender['quote_net'],2,',',' ').'%') ?></p><?php endif; ?>
    <?php if ($tender['worksheet_id']): ?><a class="af-quiet" href="<?= e(salesUrl('rms',['id'=>$tender['worksheet_id']])) ?>">Otwórz kosztorys RMS</a><?php endif; ?>
    <ul class="erp-list"><?php foreach (erpFiles($db,'tender',$id) as $file): ?>
        <li><a href="<?= e($tenderUrl.'&zalacznik='.$file['id']) ?>"><?= e($file['label']) ?></a></li><?php endforeach; ?></ul>
    <?php if ($tender['job_id']): ?><a class="button" href="<?= e(salesUrl('zlecenia',['id'=>$tender['job_id']])) ?>">Otwórz realizację</a>
    <?php elseif ($tender['status']==='won'): ?><form method="post" action="<?= e($tenderUrl) ?>">
        <?php adminToken('erp-tender-job'); ?><input type="hidden" name="id" value="<?= $id ?>"><button class="button" type="submit">Utwórz realizację</button>
    </form><?php endif; ?>
    <?php afSalesActivity(salesEvents($db,'tender',$id)); ?>
</section>
<?php endif; return; endif;
$q=salesFilter();$state=salesFilter('status');$where=[];$params=[];
if (isset(ERP_TENDER_STATES[$state])) { $where[]='status=?';$params[]=$state; }
if ($q!=='') { $where[]="(title LIKE ? ESCAPE '!' OR buyer LIKE ? ESCAPE '!' OR ref_number LIKE ? ESCAPE '!')";$params=[...$params,...array_fill(0,3,salesSearch($q))]; }
[$sql,$pageNo]=salesTablePage('SELECT * FROM af_erp_tenders'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY deadline,id');
$list=salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><div class="af-panel-top"><h2>Przetargi i generalni wykonawcy</h2><a class="button" href="<?= e(salesUrl('przetargi',['nowy'=>1])) ?>">Dodaj postępowanie</a></div>
    <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="przetargi">
        <?php afSalesText('Nazwa, zamawiający lub numer','q',$q,180,'search'); afSalesSelect('Status','status',[''=>'Wszystkie']+ERP_TENDER_STATES,$state); ?>
        <button class="af-quiet" type="submit">Filtruj</button>
    </form>
    <div class="table-scroll"><table class="af-table" data-sortable><thead><tr><th>Postępowanie</th><th>Termin</th><th>Netto</th><th>Status</th></tr></thead><tbody>
        <?php foreach (array_slice($list,0,40) as $row): ?><tr><td><a href="<?= e(salesUrl('przetargi',['id'=>$row['id']])) ?>"><?= e($row['title']) ?></a>
            <small><?= e($row['buyer'].' · '.$row['locality'].' · '.ERP_TENDER_INDUSTRIES[$row['industry']]) ?></small></td>
            <td><?= e(erpLocalDate($row['deadline'],'d.m.Y H:i')) ?></td><td><?= e(money((int)$row['quote_net'])) ?></td><td><?= e(ERP_TENDER_STATES[$row['status']]) ?></td></tr><?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="4">Brak postępowań w tym widoku.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('przetargi',$pageNo,count($list)>40,['q'=>$q,'status'=>$state]); ?>
</section>
