<?php
$actor = $salesAdmin['actor'];
$staff = erpStaffOptions($db);
$jobTasks = in_array('1007.2',$versions,true);
$jobId = $jobTasks && $id ? (int)salesQuery($db,'SELECT job_id FROM af_erp_job_tasks WHERE task_id=?',[$id])->fetchColumn()
    : ($jobTasks ? salesId($_GET['realizacja']??null) : 0);
$task = $id ? salesOne($db, 'SELECT t.*,a.email AS owner FROM af_crm_tasks t LEFT JOIN af_admins a ON a.id=t.owner_id WHERE t.id=?', [$id]) : null;
if ($id && !$task) { echo '<p class="af-warning">Nie znaleziono zadania.</p>'; return; }
if ($task || isset($_GET['nowe'])):
    $checklist = $task ? salesReadJson($task['checklist']) : [];
    $done = $task['completed_at'] ?? null;
    $repeat = $done ? salesOne($db,'SELECT id,due_at FROM af_crm_tasks WHERE previous_id=?',[$id]) : null;
    $fromQuote = !$id ? salesId($_GET['zapytanie']??null) : null;
    $fromClient = !$id ? salesId($_GET['klient']??null) : null;
?>
<section class="af-panel">
    <a class="af-back" href="<?= e(salesUrl('zadania')) ?>">← Zadania</a>
    <div class="af-panel-top"><div><h2><?= e($task['title']??'Nowe zadanie') ?></h2>
        <?php if ($done): ?><p class="af-state">Wykonano <?= e(afSalesDate($done)) ?></p><?php endif; ?></div>
        <div class="af-actions">
            <?php if ($jobId): ?><a class="af-quiet" href="<?= e(salesUrl('zlecenia',['id'=>$jobId])) ?>">Realizacja</a><?php endif; ?>
            <?php if ($task['client_id']??$fromClient): ?><a class="af-quiet" href="<?= e(salesUrl('klienci',['id'=>$task['client_id']??$fromClient])) ?>">Karta klienta</a><?php endif; ?>
            <?php if ($task['quote_id']??$fromQuote): ?><a class="af-quiet" href="<?= e(salesUrl('lejek',['id'=>$task['quote_id']??$fromQuote])) ?>">Karta lejka</a><?php endif; ?>
        </div>
    </div>
    <?php if ($done): ?>
        <dl class="af-data af-data-grid">
            <div><dt>Rodzaj</dt><dd><?= e(CRM_TASK_KINDS[$task['kind']]) ?></dd></div>
            <div><dt>Termin</dt><dd><?= e(afSalesDate($task['due_at'])) ?></dd></div>
            <div><dt>Odpowiedzialny</dt><dd><?= e($task['owner']??'—') ?></dd></div>
            <?php if ($repeat): ?><div><dt>Następne wystąpienie</dt><dd><a href="<?= e(salesUrl('zadania',['id'=>$repeat['id']])) ?>"><?= e(afSalesDate($repeat['due_at'])) ?></a></dd></div><?php endif; ?>
        </dl>
        <?php if ($task['notes'] !== ''): ?><p class="af-pre"><?= e($task['notes']) ?></p><?php endif; ?>
        <?php if ($checklist): ?><h3>Wykonane pozycje</h3><ul><?php foreach ($checklist as $item): ?><li><?= e($item['label']) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <?php else:
        $values = ($_SERVER['REQUEST_METHOD']==='POST'?$_POST:[])+($task??[]);
        $submitted = isset($values['action']) && $values['action']==='erp-task-save';
    ?>
        <form method="post" class="af-form-grid" action="<?= e(salesUrl('zadania',$id?['id'=>$id]:['nowe'=>1])) ?>">
            <?php adminToken('erp-task-save'); ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="version" value="<?= (int)($task['version']??0) ?>">
            <?php
            afSalesText('Nazwa zadania','title',setupText($values,'title'),180,'text',true);
            afSalesSelect('Rodzaj','kind',CRM_TASK_KINDS,$values['kind']??'other');
            afSalesSelect('Odpowiedzialny','owner_id',$staff,$values['owner_id']??$actor);
            afSalesSelect('Priorytet','priority',ERP_PRIORITIES,$values['priority']??'normal');
            afSalesText('Termin','due_at',$submitted?setupText($values,'due_at'):erpLocalDate($task['due_at']??null),16,'datetime-local',true);
            afSalesText('Przypomnienie w panelu','reminder_at',$submitted?setupText($values,'reminder_at'):erpLocalDate($task['reminder_at']??null),16,'datetime-local');
            afSalesSelect('Cykliczność','frequency',CRM_FREQUENCY,$values['frequency']??'');
            afSalesText('Numer karty klienta','client_id',(is_scalar($values['client_id']??null)?$values['client_id']:null)??($fromClient?:''),20,'number');
            afSalesText('Numer zapytania','quote_id',(is_scalar($values['quote_id']??null)?$values['quote_id']:null)??($fromQuote?:''),20,'number');
            if ($jobTasks) afSalesText('Numer realizacji','job_id',(is_scalar($values['job_id']??null)?$values['job_id']:null)??($jobId?:''),20,'number');
            afSalesArea('Opis','notes',setupText($values,'notes'));
            afSalesArea('Lista kontrolna · po jednej pozycji w wierszu','checklist',$submitted?setupText($values,'checklist'):implode("\n",array_column($checklist,'label')),3000);
            ?>
            <?php if ($checklist): ?><fieldset class="af-wide erp-checklist"><legend>Wykonane pozycje</legend>
                <?php foreach ($checklist as $item): ?><label class="af-check"><input type="checkbox" name="checked[]" value="<?= e(hash('sha256',$item['label'])) ?>" <?= $item['done']?'checked':'' ?>><?= e($item['label']) ?></label><?php endforeach; ?>
            </fieldset><?php endif; ?>
            <div class="af-wide"><button class="button" type="submit">Zapisz zadanie</button></div>
        </form>
        <?php if ($id): ?>
            <form method="post" class="erp-separate" action="<?= e(salesUrl('zadania',['id'=>$id])) ?>">
                <?php adminToken('erp-task-complete'); ?>
                <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int)$task['version'] ?>">
                <button type="submit" class="af-quiet">Zakończ zadanie</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php if ($id): ?><section class="af-panel"><h2>Historia zadania</h2><?php afSalesActivity(salesEvents($db,'task',$id)); ?></section><?php endif; ?>
<?php return; endif;
$state = salesFilter('status') ?: 'open';
$states = ['open'=>'Otwarte','late'=>'Zaległe','reminders'=>'Przypomnienia','done'=>'Wykonane','all'=>'Wszystkie'];
$onlyMine = ($_GET['moje']??'')==='1';
$q = salesFilter();
$where = match ($state) {
    'late'=>['t.completed_at IS NULL AND t.due_at<UTC_TIMESTAMP()'],
    'reminders'=>['t.completed_at IS NULL AND t.reminder_at<=UTC_TIMESTAMP()'],
    'done'=>['t.completed_at IS NOT NULL'],
    'all'=>[],
    default=>['t.completed_at IS NULL'],
};
$params = [];
if ($onlyMine) { $where[]='t.owner_id=?'; $params[]=$actor; }
if ($q!=='') { $where[]="(t.title LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!')"; $params=[...$params,...array_fill(0,3,salesSearch($q))]; }
[$sql,$pageNo] = salesTablePage("SELECT t.*,a.email AS owner,COALESCE(NULLIF(c.company,''),c.name) AS customer
    FROM af_crm_tasks t LEFT JOIN af_admins a ON a.id=t.owner_id LEFT JOIN af_sales_clients c ON c.id=t.client_id"
    .($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY t.completed_at IS NOT NULL,t.due_at,t.id');
$rows = salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel">
    <div class="af-panel-top"><h2>Terminarz zadań</h2><a class="button" href="<?= e(salesUrl('zadania',['nowe'=>1])) ?>">Dodaj zadanie</a></div>
    <form method="get" action="/administracja" class="af-toolbar"><input type="hidden" name="modul" value="zadania">
        <?php afSalesText('Zadanie lub klient','q',$q,180,'search'); afSalesSelect('Status','status',$states,$state); ?>
        <label class="af-check"><input type="checkbox" name="moje" value="1" <?= $onlyMine?'checked':'' ?>> Tylko moje</label>
        <button type="submit" class="af-quiet">Filtruj</button>
    </form>
    <div class="table-scroll"><table class="af-table" data-sortable>
        <thead><tr><th>Zadanie</th><th>Termin</th><th>Priorytet</th><th>Odpowiedzialny</th><th>Stan</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($rows,0,40) as $row): ?>
            <tr><td><a href="<?= e(salesUrl('zadania',['id'=>$row['id']])) ?>"><?= e($row['title']) ?></a>
                <small><?= e(implode(' · ',array_filter([CRM_TASK_KINDS[$row['kind']],$row['customer']]))) ?></small></td>
                <td><?= e(afSalesDate($row['due_at'])) ?></td><td><span class="erp-priority" data-priority="<?= e($row['priority']) ?>"><?= e(ERP_PRIORITIES[$row['priority']]) ?></span></td>
                <td><?= e($row['owner']??'—') ?></td><td><?= $row['completed_at']?'Wykonane':($row['due_at']<gmdate('Y-m-d H:i:s')?'Zaległe':'Otwarte') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5">Brak zadań w tym widoku.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php afSalesPageLinks('zadania',$pageNo,count($rows)>40,['q'=>$q,'status'=>$state,'moje'=>$onlyMine?'1':null]); ?>
</section>
