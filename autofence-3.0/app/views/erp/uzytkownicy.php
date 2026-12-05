<?php
$account=$id?salesOne($db,'SELECT a.id,a.email,r.role_key,r.permissions,r.disabled_at FROM af_admins a
    LEFT JOIN af_erp_user_access r ON r.user_id=a.id WHERE a.id=?',[$id]):null;
if ($id&&!$account) { echo '<p class="af-warning">Nie znaleziono konta.</p>'; return; }
if ($account||isset($_GET['nowy'])):
    $access=$id?erpAccount($db,$id):null;
    $roles=array_diff_key(ERP_ROLES,['owner'=>1,'installer'=>1,'customer'=>1]);
    $url=salesUrl('uzytkownicy',$id?['id'=>$id]:['nowy'=>1]);
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('uzytkownicy')) ?>">← Użytkownicy</a><h2><?= e($account['email']??'Nowy użytkownik') ?></h2>
    <?php if (!$id||!in_array($access['role'],['owner','installer','customer'],true)): ?>
        <form method="post" class="af-form-grid" action="<?= e($url) ?>">
            <?php adminToken('erp-user-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesText('Adres e-mail','email',$account['email']??'',254,'email',true);
            afSalesSelect('Rola','role',$roles,$access['role']??'sales'); ?>
            <label><?= $id?'Nowe hasło (opcjonalne)':'Hasło początkowe' ?><input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" <?= $id?'':'required' ?>></label>
            <label class="af-check"><input type="checkbox" name="disabled" value="1" <?= !empty($access['disabled'])?'checked':'' ?>> Zablokuj konto</label>
            <fieldset class="af-wide erp-checklist"><legend>Uprawnienia indywidualne</legend>
                <label class="af-check"><input type="checkbox" name="custom" value="1" <?= isset($account['permissions'])?'checked':'' ?>> Zastosuj wybrane uprawnienia zamiast domyślnych uprawnień roli</label>
                <div class="erp-detail-grid"><?php foreach (ERP_RIGHTS as $key=>$label): ?><label class="af-check">
                    <input type="checkbox" name="rights[]" value="<?= e($key) ?>" <?= in_array($key,$access['rights']??[],true)?'checked':'' ?>><?= e($label) ?></label>
                <?php endforeach; ?></div>
            </fieldset>
            <div class="af-wide"><button class="button" type="submit">Zapisz konto</button></div>
        </form>
    <?php else: ?><p><?= e(ERP_ROLES[$access['role']]) ?></p><?php endif; ?>
    <?php if ($id&&!$access['disabled']): ?><form method="post" class="erp-separate" action="<?= e($url) ?>">
        <?php adminToken('erp-reset-issue'); ?><input type="hidden" name="id" value="<?= $id ?>"><button class="af-quiet" type="submit">Utwórz jednorazowy link do hasła</button>
    </form><?php endif; ?>
</section>
<?php if ($account): ?>
<section class="af-panel"><h2>Rejestr działań na koncie</h2><?php afSalesActivity(salesEvents($db,'user',$id)); ?></section>
<?php endif; return; endif;
$list=$db->query('SELECT a.id,a.email,r.role_key,r.disabled_at FROM af_admins a LEFT JOIN af_erp_user_access r ON r.user_id=a.id ORDER BY a.email')->fetchAll(PDO::FETCH_ASSOC);
$logins=$db->query('SELECT h.outcome,h.created_at,a.email FROM af_erp_login_history h LEFT JOIN af_admins a ON a.id=h.user_id ORDER BY h.id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><div class="af-panel-top"><h2>Konta zespołu</h2><a class="button" href="<?= e(salesUrl('uzytkownicy',['nowy'=>1])) ?>">Dodaj konto</a></div>
        <ul class="erp-list"><?php foreach ($list as $row): $permissions=erpAccount($db,(int)$row['id']); ?>
            <li><a href="<?= e(salesUrl('uzytkownicy',['id'=>$row['id']])) ?>"><?= e($row['email']) ?></a>
                <span><?= e(ERP_ROLES[$permissions['role']].($permissions['disabled']?' · zablokowane':'')) ?></span></li><?php endforeach; ?></ul>
        <p>Monterów dodawaj w kartach pracowników. Klienci otrzymują indywidualne linki z karty inwestycji.</p>
    </section>
    <section class="af-panel"><h2>Ostatnie logowania</h2><ul class="erp-list"><?php foreach ($logins as $item): ?><li>
        <strong><?= e($item['email']??'Niezidentyfikowane konto') ?></strong>
        <span><?= e((['success'=>'Zalogowano','denied'=>'Odmowa','limited'=>'Limit'][$item['outcome']]??$item['outcome']).' · '.erpLocalDate($item['created_at'],'d.m.Y H:i')) ?></span>
    </li><?php endforeach; ?></ul></section>
</div>
