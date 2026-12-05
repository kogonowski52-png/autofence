<?php
$employee=$salesAdmin['installer'];
$job=$salesAdmin['job'];
if ($job):
    $frozen=salesReadJson($job['snapshot']);
    $materials=$frozen['data']['variants'][$frozen['variant']??0]['lines']??[];
    $stockNeeds=in_array('1007.3',$versions,true)?erpJobRequirements($db,(int)$job['id']):[];
    $tasks=salesQuery($db,'SELECT t.title,t.due_at,t.completed_at FROM af_crm_tasks t JOIN af_erp_job_tasks jt ON jt.task_id=t.id
        WHERE jt.job_id=? ORDER BY t.due_at LIMIT 40',[$job['id']])->fetchAll(PDO::FETCH_ASSOC);
    $dates=salesQuery($db,'SELECT title,starts_at FROM af_erp_calendar WHERE job_id=? AND cancelled_at IS NULL
        AND kind IN (\'delivery\',\'installation\',\'service\') ORDER BY starts_at LIMIT 25',[$job['id']])->fetchAll(PDO::FETCH_ASSOC);
    $logs=salesQuery($db,'SELECT kind,entry_date,body FROM af_erp_job_logs WHERE job_id=? AND actor=? ORDER BY id DESC LIMIT 25',[$job['id'],$salesAdmin['actor']])->fetchAll(PDO::FETCH_ASSOC);
    $jobUrl=salesUrl('montaz',['id'=>$job['id']]);
    $myFiles=salesQuery($db,"SELECT id,label FROM af_erp_files WHERE scope='job' AND record_id=? AND uploaded_by=? ORDER BY id DESC LIMIT 30",
        [$job['id'],$salesAdmin['actor']])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('montaz')) ?>">← Mój montaż</a><h2><?= e($job['title']) ?></h2>
    <dl class="af-data af-data-grid"><div><dt>Realizacja</dt><dd><?= e($job['number']) ?></dd></div><div><dt>Adres</dt><dd><?= e($job['address']) ?></dd></div>
        <div><dt>Ekipa</dt><dd><?= e($job['crew']) ?></dd></div><div><dt>Etap</dt><dd><?= e(ERP_JOB_STAGES[$job['status']]) ?></dd></div></dl>
    <?php if ($job['work_scope']!==''): ?><h3>Zakres prac</h3><p class="af-pre"><?= e($job['work_scope']) ?></p><?php endif; ?>
    <?php if (salesReadJson($job['project_json'])): ?><a class="af-quiet" href="<?= e($jobUrl.'&format=json') ?>">Pobierz projekt JSON</a><?php endif; ?>
</section>
<div class="af-dashboard-grid">
    <section class="af-panel"><h2>Terminy i zadania</h2>
        <ul class="erp-list"><?php foreach ($dates as $date): ?><li><?= e($date['title']) ?><span><?= e(afSalesDate($date['starts_at'])) ?></span></li><?php endforeach; ?>
        <?php foreach ($tasks as $task): ?><li><?= e($task['title']) ?><span><?= e($task['completed_at']?'Wykonane':afSalesDate($task['due_at'])) ?></span></li><?php endforeach; ?></ul>
        <?php if (!$tasks&&!$dates): ?><p>Brak terminów i zadań.</p><?php endif; ?>
    </section>
    <section class="af-panel"><h2>Zestawienie zakresu</h2>
        <ul class="erp-list"><?php foreach ($materials as $line): ?><li><?= e($line['name']) ?><span><?= e(salesQuantity($line['quantity']).' '.$line['unit']) ?></span></li><?php endforeach; ?></ul>
        <?php if (!$materials): ?><p>Sprawdź zakres w karcie realizacji.</p><?php endif; ?>
        <?php if ($stockNeeds): ?><h3>Materiały magazynowe</h3><ul class="erp-list">
            <?php foreach ($stockNeeds as $need): ?><li><?= e($need['name']) ?><span><?= e(salesQuantity((int)$need['needed']).' '.$need['unit']) ?></span></li><?php endforeach; ?>
        </ul><?php endif; ?>
    </section>
</div>
<section class="af-panel"><h2>Wykonane prace i zgłoszenia</h2>
    <form method="post" enctype="multipart/form-data" action="<?= e($jobUrl) ?>" class="af-form-grid">
        <?php adminToken('erp-installer-log'); ?>
        <?php afSalesSelect('Rodzaj wpisu','kind',array_intersect_key(ERP_JOB_LOG_TYPES,['work'=>1,'stage'=>1,'issue'=>1,'note'=>1]),'stage');
        afSalesText('Data','entry_date',(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d'),10,'date',true);
        afSalesText('Czas pracy (min)','minutes','',6,'number');
        afSalesArea('Opis','body','',3500); ?>
        <label>Zdjęcia z realizacji<input type="file" name="documents[]" accept="image/jpeg,image/png,image/webp" capture="environment"></label>
        <div class="af-wide"><button class="button" type="submit">Dodaj wpis</button></div>
    </form>
    <?php if ($myFiles): ?><h3>Moje załączniki</h3><ul class="erp-list">
        <?php foreach ($myFiles as $file): ?><li><a href="<?= e($jobUrl.'&zalacznik='.$file['id']) ?>"><?= e($file['label']) ?></a></li><?php endforeach; ?>
    </ul><?php endif; ?>
    <ul class="erp-list"><?php foreach ($logs as $log): ?><li><div><strong><?= e(ERP_JOB_LOG_TYPES[$log['kind']]) ?></strong><p class="af-pre"><?= e($log['body']) ?></p></div><span><?= e($log['entry_date']) ?></span></li><?php endforeach; ?></ul>
</section>
<?php return; endif;
$list=salesQuery($db,"SELECT j.id,j.title,j.number,j.address,j.status,j.progress FROM af_erp_jobs j
    JOIN af_erp_crew_members m ON m.crew_id=j.crew_id JOIN af_erp_crews c ON c.id=j.crew_id AND c.active=1
    WHERE m.employee_id=? AND j.status NOT IN ('closed','cancelled') ORDER BY j.updated_at DESC LIMIT 100",[$employee['id']])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><h2>Przydzielone realizacje</h2>
    <ul class="erp-list"><?php foreach ($list as $item): ?><li><div>
        <a href="<?= e(salesUrl('montaz',['id'=>$item['id']])) ?>"><?= e($item['number'].' · '.$item['title']) ?></a><br><?= e($item['address']) ?></div>
        <span><?= e(ERP_JOB_STAGES[$item['status']].' · '.$item['progress'].'%') ?></span>
    </li><?php endforeach; ?></ul>
    <?php if (!$list): ?><p>Brak przydzielonych realizacji.</p><?php endif; ?>
</section>
