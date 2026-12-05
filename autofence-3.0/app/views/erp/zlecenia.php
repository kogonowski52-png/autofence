<?php
$job = $id ? erpJob($db,$id) : null;
if ($id&&!$job) { echo '<p class="af-warning">Nie znaleziono realizacji.</p>'; return; }
if ($job):
    $jobUrl=salesUrl('zlecenia',['id'=>$id]);
    $frozen=salesReadJson($job['snapshot']);
    $variant=$frozen['data']['variants'][$frozen['variant']??0]??null;
    $checklist=salesReadJson($job['checklist']);
    $dates=salesQuery($db,'SELECT id,title,kind,starts_at,ends_at FROM af_erp_calendar
        WHERE job_id=? AND cancelled_at IS NULL ORDER BY starts_at DESC LIMIT 25',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $crewStaff=$job['crew_id']?salesQuery($db,'SELECT e.id,e.name FROM af_erp_employees e JOIN af_erp_crew_members m
        ON m.employee_id=e.id WHERE m.crew_id=? AND e.active=1 ORDER BY e.name',[$job['crew_id']])->fetchAll(PDO::FETCH_KEY_PAIR):[];
    $logs=salesQuery($db,'SELECT l.*,e.name FROM af_erp_job_logs l LEFT JOIN af_erp_employees e ON e.id=l.employee_id
        WHERE l.job_id=? ORDER BY l.entry_date DESC,l.id DESC LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $tasks=salesQuery($db,'SELECT t.id,t.title,t.due_at,t.completed_at FROM af_crm_tasks t JOIN af_erp_job_tasks jt
        ON jt.task_id=t.id WHERE jt.job_id=? ORDER BY t.completed_at IS NOT NULL,t.due_at LIMIT 30',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel">
    <a class="af-back" href="<?= e(salesUrl('zlecenia')) ?>">← Realizacje</a>
    <div class="af-panel-top"><div><h2><?= e($job['title']) ?></h2>
        <p><?= e($job['number'].' · '.$job['address']) ?></p></div>
        <div class="af-actions">
            <?php if (in_array('1007.4',$versions,true)&&erpAllowRoute($access,'finanse')): ?><a class="af-quiet" href="<?= e(salesUrl('finanse',['id'=>$id])) ?>">Rozliczenie</a><?php endif; ?>
            <?php if ($job['offer_id']): ?><a class="af-quiet" href="<?= e(salesUrl('oferty',['id'=>$job['offer_id'],'rewizja'=>$job['offer_revision']])) ?>">Oferta v<?= (int)$job['offer_revision'] ?></a><?php endif; ?>
            <?php if ($job['client_id']): ?><a class="af-quiet" href="<?= e(salesUrl('klienci',['id'=>$job['client_id']])) ?>">Klient</a><?php endif; ?>
            <?php if ($job['measurement_id']): ?><a class="af-quiet" href="<?= e(salesUrl('pomiary',['id'=>$job['measurement_id']])) ?>">Pomiar</a><?php endif; ?>
            <?php if (salesReadJson($job['project_json'])): ?><a class="af-quiet" href="<?= e($jobUrl.'&format=json') ?>">Pobierz projekt JSON</a><?php endif; ?>
        </div>
    </div>
    <?php afSalesMetrics([
        ['Etap',ERP_JOB_STAGES[$job['status']],$job['crew']??'Bez ekipy'],
        ['Realizacja',$job['progress'].'%',''],
        ...(erpRight($access,'finance')?[
            ['Wartość umowy',money((int)$job['contract_net']),'Netto · przyjęta wersja'],
            ['Planowany koszt',money((int)$job['planned_cost']),'Z przyjętej wersji'],
        ]:[]),
    ]); ?>
    <form method="post" class="af-form-grid erp-separate" action="<?= e($jobUrl) ?>">
        <?php adminToken('erp-job-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="version" value="<?= (int)$job['version'] ?>">
        <?php afSalesText('Nazwa realizacji','title',$job['title'],180,'text',true);
        afSalesText('Adres realizacji','address',$job['address'],300,'text',true);
        afSalesSelect('Etap realizacji','status',ERP_JOB_STAGES,$job['status']);
        afSalesText('Realizacja (%)','progress',$job['progress'],3,'number',true);
        afSalesSelect('Ekipa','crew_id',erpCrewOptions($db),$job['crew_id']??'');
        afSalesText('Numer powiązanego pomiaru','measurement_id',$job['measurement_id'],20,'number');
        afSalesArea('Zakres prac','scope',$job['work_scope'],8000);
        afSalesArea('Pozycje odbioru · jeden punkt w wierszu','checklist',implode("\n",array_column($checklist,'label')),3000); ?>
        <fieldset class="af-wide erp-checklist"><legend>Wykonano przy odbiorze</legend>
            <?php foreach ($checklist as $item): ?><label class="af-check"><input type="checkbox" name="checked[]" value="<?= e(hash('sha256',$item['label'])) ?>" <?= $item['done']?'checked':'' ?>><?= e($item['label']) ?></label><?php endforeach; ?>
        </fieldset>
        <div class="af-wide"><button class="button" type="submit">Zapisz realizację</button></div>
    </form>
</section>
<div class="af-dashboard-grid">
    <section class="af-panel"><div class="af-panel-top"><h2>Harmonogram realizacji</h2><a class="af-quiet" href="<?= e(salesUrl('kalendarz',['nowy'=>1,'realizacja'=>$id,'ekipa'=>$job['crew_id']])) ?>">Dodaj termin</a></div>
        <?php if (!$dates): ?><p>Brak terminów.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($dates as $date): ?><li>
            <a href="<?= e(salesUrl('kalendarz',['id'=>$date['id']])) ?>"><?= e($date['title']) ?></a><span><?= e(afSalesDate($date['starts_at'])) ?></span></li><?php endforeach; ?></ul>
        <div class="af-panel-top erp-separate"><h2>Zadania</h2><a class="af-quiet" href="<?= e(salesUrl('zadania',['nowe'=>1,'realizacja'=>$id])) ?>">Dodaj zadanie</a></div>
        <?php if (!$tasks): ?><p>Brak zadań.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($tasks as $task): ?><li><a href="<?= e(salesUrl('zadania',['id'=>$task['id']])) ?>"><?= e($task['title']) ?></a>
            <span><?= e($task['completed_at']?'Wykonane':afSalesDate($task['due_at'])) ?></span></li><?php endforeach; ?></ul>
    </section>
    <section class="af-panel"><h2>Pozycje przyjętego zakresu</h2>
        <?php if ($variant): ?><p><?= e($variant['name']) ?></p><ul class="erp-list">
            <?php foreach ($variant['lines'] as $line): ?><li><strong><?= e($line['name']) ?></strong><span><?= e(salesQuantity($line['quantity']).' '.$line['unit']) ?></span></li><?php endforeach; ?>
        </ul><?php else: ?><p>Zakres znajduje się w karcie realizacji.</p><?php endif; ?>
        <h3>Dokumentacja i zdjęcia</h3>
        <?php $files=erpFiles($db,'job',$id); if (!$files): ?><p>Brak załączników.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($files as $file): ?><li><a href="<?= e($jobUrl.'&zalacznik='.$file['id']) ?>"><?= e($file['label']) ?></a></li><?php endforeach; ?></ul>
    </section>
</div>
<?php if (in_array('1007.3',$versions,true)) require __DIR__.'/job-materials.php'; ?>
<section class="af-panel"><h2>Dziennik robót</h2>
    <form method="post" enctype="multipart/form-data" action="<?= e($jobUrl) ?>" class="af-form-grid">
        <?php adminToken('erp-job-log'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <?php afSalesSelect('Typ wpisu','kind',ERP_JOB_LOG_TYPES,'stage'); afSalesSelect('Pracownik','employee_id',[''=>'—']+$crewStaff,'');
        afSalesText('Data wpisu','entry_date',(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d'),10,'date',true);
        afSalesText('Czas pracy (min)','minutes','',6,'number');
        afSalesText('Koszt netto podwykonawcy (PLN)','cost','',14);
        afSalesArea('Opis wpisu','body','',3500); ?>
        <label>Dokumentacja (JPEG, PNG, WebP, PDF)<input type="file" name="documents[]" accept="image/jpeg,image/png,image/webp,application/pdf" multiple></label>
        <div class="af-wide"><button class="button" type="submit">Dodaj wpis</button></div>
    </form>
    <div class="table-scroll erp-separate"><table class="af-table"><thead><tr><th>Data</th><th>Rodzaj i opis</th><th>Osoba</th><th>Czas</th><th>Koszt</th></tr></thead><tbody>
        <?php foreach ($logs as $log): ?><tr><td><?= e($log['entry_date']) ?></td>
            <td><strong><?= e(ERP_JOB_LOG_TYPES[$log['kind']]) ?></strong><small class="af-pre"><?= e($log['body']) ?></small></td>
            <td><?= e($log['name']??'—') ?></td><td><?= e($log['minutes']===null?'—':$log['minutes'].' min') ?></td>
            <td><?= e($log['cost_cents']===null?'—':money((int)$log['cost_cents'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$logs): ?><tr><td colspan="5">Brak wpisów wykonawczych.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php if (in_array('1007.4',$versions,true)): ?>
<section class="af-panel"><h2>Dokumenty realizacji</h2><div class="af-actions">
    <?php foreach (ERP_DOCUMENTS as $type=>[$label,$scope]): if ($scope!=='job') continue; ?>
        <a class="af-quiet" href="<?= e(salesUrl('dokumenty',['typ'=>$type,'id'=>$id])) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div></section>
<?php endif; ?>
<?php if (in_array('1007.5',$versions,true)&&erpRight($access,'customers')) require __DIR__.'/job-customer.php'; ?>
<section class="af-panel"><h2>Historia realizacji</h2><?php afSalesActivity(salesEvents($db,'job',$id)); ?></section>
<?php return; endif;
$q=salesFilter();
$status=salesFilter('status');
$where=[];
$params=[];
if ($q!=='') { $where[]="(j.number LIKE ? ESCAPE '!' OR j.title LIKE ? ESCAPE '!' OR j.address LIKE ? ESCAPE '!')"; $params=array_fill(0,3,salesSearch($q)); }
if (isset(ERP_JOB_STAGES[$status])) { $where[]='j.status=?'; $params[]=$status; }
[$sql,$pageNo]=salesTablePage('SELECT j.id,j.number,j.title,j.address,j.status,j.progress,c.name AS crew FROM af_erp_jobs j
    LEFT JOIN af_erp_crews c ON c.id=j.crew_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY j.id DESC');
$jobs=salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><div class="af-panel-top"><h2>Zlecenia realizacyjne</h2>
    <a class="af-quiet" href="<?= e(salesUrl('oferty',['status'=>'accepted'])) ?>">Zaakceptowane oferty</a></div>
    <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="zlecenia">
        <?php afSalesText('Numer, nazwa lub adres','q',$q,180,'search'); afSalesSelect('Status','status',[''=>'Wszystkie']+ERP_JOB_STAGES,$status); ?>
        <button type="submit" class="af-quiet">Filtruj</button>
    </form>
    <div class="table-scroll"><table class="af-table" data-sortable><thead><tr><th>Realizacja</th><th>Inwestycja</th><th>Ekipa</th><th>Etap</th><th>Postęp</th></tr></thead><tbody>
        <?php foreach (array_slice($jobs,0,40) as $row): ?><tr>
            <td><a href="<?= e(salesUrl('zlecenia',['id'=>$row['id']])) ?>"><?= e($row['number']) ?></a><small><?= e($row['title']) ?></small></td>
            <td><?= e($row['address']) ?></td><td><?= e($row['crew']??'—') ?></td>
            <td><?= e(ERP_JOB_STAGES[$row['status']]) ?></td><td><?= (int)$row['progress'] ?>%</td></tr><?php endforeach; ?>
        <?php if (!$jobs): ?><tr><td colspan="5">Brak realizacji w tym widoku.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('zlecenia',$pageNo,count($jobs)>40,['q'=>$q,'status'=>$status]); ?>
</section>
