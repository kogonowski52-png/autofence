<?php
$type = ($_GET['typ']??'')==='pracownik'?'pracownik':'ekipa';
$employees = $db->query('SELECT * FROM af_erp_employees ORDER BY active DESC,name,id LIMIT 300')->fetchAll(PDO::FETCH_ASSOC);
$edit = $type==='pracownik'
    ? ($id?salesOne($db,'SELECT * FROM af_erp_employees WHERE id=?',[$id]):null)
    : ($id?salesOne($db,'SELECT * FROM af_erp_crews WHERE id=?',[$id]):null);
if ($id && !$edit) { echo '<p class="af-warning">Nie znaleziono karty zespołu.</p>'; return; }
if ($edit || isset($_GET['nowy'])):
    $records = $edit&&$type==='ekipa' ? salesQuery($db,'SELECT employee_id FROM af_erp_crew_members WHERE crew_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN) : [];
    $selected = array_map('intval',$records);
    $crewLink = $type==='ekipa';
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('ekipy')) ?>">← Ekipy i pracownicy</a>
    <div class="af-panel-top"><h2><?= e($edit['name']??($crewLink?'Nowa ekipa':'Nowy pracownik')) ?></h2>
        <?php if ($id&&$crewLink): ?><a class="af-quiet" href="<?= e(salesUrl('kalendarz',['ekipa'=>$id])) ?>">Harmonogram ekipy</a><?php endif; ?>
    </div>
    <form class="af-form-grid" method="post" action="<?= e(salesUrl('ekipy',['typ'=>$type,'id'=>$id?:null,'nowy'=>$id?null:1])) ?>">
        <?php adminToken($crewLink?'erp-crew-save':'erp-employee-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <?php afSalesText($crewLink?'Nazwa ekipy':'Imię i nazwisko','name',$edit['name']??'', $crewLink?100:150,'text',true); ?>
        <label class="af-check"><input type="checkbox" name="active" value="1" <?= ($edit['active']??true)?'checked':'' ?>> Aktywny</label>
        <?php if ($crewLink): afSalesArea('Uwagi','notes',$edit['notes']??'',2400); ?>
            <fieldset class="af-wide erp-checklist"><legend>Skład ekipy</legend>
                <?php foreach ($employees as $member): ?><label class="af-check">
                    <input type="checkbox" name="members[]" value="<?= (int)$member['id'] ?>" <?= in_array((int)$member['id'],$selected,true)?'checked':'' ?>>
                    <?= e($member['name'].($member['active']?'':' · nieaktywny')) ?></label><?php endforeach; ?>
                <?php if (!$employees): ?><p><a class="af-quiet" href="<?= e(salesUrl('ekipy',['typ'=>'pracownik','nowy'=>1])) ?>">Dodaj pracownika</a></p><?php endif; ?>
            </fieldset>
        <?php else:
            afSalesSelect('Typ współpracy','kind',ERP_EMPLOYEE_TYPES,$edit['kind']??'employee');
            afSalesText('E-mail','email',$edit['email']??'',254,'email');
            afSalesText('Telefon','phone',$edit['phone']??'',32,'tel');
            afSalesText('Koszt godziny netto (PLN)','rate',salesPrice($edit['rate_cents']??null),12);
        endif; ?>
        <div class="af-wide"><button class="button" type="submit"><?= $crewLink?'Zapisz ekipę':'Zapisz pracownika' ?></button></div>
    </form>
</section>
<?php if ($id&&!$crewLink): ?>
<section class="af-panel"><h2>Dostęp do panelu montera</h2>
    <p><?= $edit['account_id']?'Dostęp jest przypisany do konta pracownika. Zmiana hasła wyloguje bieżące sesje.':'Utwórz konto montera z adresu e-mail zapisanego na karcie pracownika.' ?></p>
    <?php if ($edit['active']): ?><form class="af-toolbar" method="post" action="<?= e(salesUrl('ekipy',['typ'=>'pracownik','id'=>$id])) ?>">
        <?php adminToken('erp-employee-account'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <label>Hasło montera<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        <button class="af-quiet" type="submit"><?= $edit['account_id']?'Ustaw nowe hasło':'Utwórz konto montera' ?></button>
    </form><?php endif; ?>
</section>
<?php
    $hours = salesQuery($db,'SELECT l.job_id,l.entry_date,l.minutes,l.cost_cents,l.kind,j.number FROM af_erp_job_logs l
        JOIN af_erp_jobs j ON j.id=l.job_id WHERE l.employee_id=? AND l.cost_cents IS NOT NULL ORDER BY l.entry_date DESC,l.id DESC LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><h2>Roboczogodziny i rozliczenia</h2>
    <div class="table-scroll"><table class="af-table"><thead><tr><th>Data</th><th>Realizacja</th><th>Czas</th><th>Koszt</th></tr></thead><tbody>
        <?php foreach ($hours as $hour): ?><tr><td><?= e($hour['entry_date']) ?></td><td><a href="<?= e(salesUrl('zlecenia',['id'=>$hour['job_id']])) ?>"><?= e($hour['number']) ?></a>
            <small><?= e(ERP_JOB_LOG_TYPES[$hour['kind']]) ?></small></td><td><?= e($hour['minutes']===null?'—':$hour['minutes'].' min') ?></td><td><?= e(money((int)$hour['cost_cents'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$hours): ?><tr><td colspan="4">Brak zapisów dla tej osoby.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<?php return; endif;
$crews = $db->query('SELECT c.id,c.name,c.active,(SELECT COUNT(*) FROM af_erp_crew_members m WHERE m.crew_id=c.id) AS members
    FROM af_erp_crews c ORDER BY c.active DESC,c.name LIMIT 300')->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><div class="af-panel-top"><h2>Ekipy</h2><a class="button" href="<?= e(salesUrl('ekipy',['typ'=>'ekipa','nowy'=>1])) ?>">Dodaj ekipę</a></div>
        <ul class="erp-list"><?php foreach ($crews as $crew): ?><li>
            <a href="<?= e(salesUrl('ekipy',['typ'=>'ekipa','id'=>$crew['id']])) ?>"><?= e($crew['name']) ?></a>
            <span><?= e($crew['members'].' osób'.($crew['active']?'':' · nieaktywna')) ?></span>
        </li><?php endforeach; ?></ul>
        <?php if (!$crews): ?><p>Brak zapisanych ekip.</p><?php endif; ?>
    </section>
    <section class="af-panel"><div class="af-panel-top"><h2>Pracownicy i podwykonawcy</h2><a class="button" href="<?= e(salesUrl('ekipy',['typ'=>'pracownik','nowy'=>1])) ?>">Dodaj osobę</a></div>
        <ul class="erp-list"><?php foreach ($employees as $employee): ?><li>
            <a href="<?= e(salesUrl('ekipy',['typ'=>'pracownik','id'=>$employee['id']])) ?>"><?= e($employee['name']) ?></a>
            <span><?= e(ERP_EMPLOYEE_TYPES[$employee['kind']].($employee['active']?'':' · nieaktywny')) ?></span>
        </li><?php endforeach; ?></ul>
        <?php if (!$employees): ?><p>Brak zapisanych osób.</p><?php endif; ?>
    </section>
</div>
