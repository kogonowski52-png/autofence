<?php
$stage = salesFilter('etap');
$q = salesFilter();
$by = salesFilter('owner');
$owners = erpStaffOptions($db);
if ($id):
    $card = salesOne($db, crmDealSelect().' WHERE q.id=?', [$id]);
    if (!$card) { echo '<p class="af-warning">Nie znaleziono karty.</p>'; return; }
?>
<section class="af-panel">
    <div class="af-panel-top"><div><a class="af-back" href="<?= e(salesUrl('lejek')) ?>">← Lejek</a><h2><?= e($card['customer']) ?></h2>
        <p><?= e($card['reference'].' · '.$card['locality']) ?></p></div>
        <div class="af-actions">
            <a class="af-quiet" href="<?= e(salesUrl('zapytania',['id'=>$id])) ?>">Zapytanie</a>
            <?php if ($card['client_id']): ?><a class="af-quiet" href="<?= e(salesUrl('klienci',['id'=>$card['client_id']])) ?>">Klient</a><?php endif; ?>
            <?php if (in_array('1007.2',$versions,true)): ?><a class="af-quiet" href="<?= e(salesUrl('pomiary',['nowy'=>1,'zapytanie'=>$id])) ?>">Dodaj pomiar</a><?php endif; ?>
            <a class="button" href="<?= e(salesUrl('zadania',['nowe'=>1,'zapytanie'=>$id])) ?>">Dodaj zadanie</a>
        </div>
    </div>
    <div class="erp-detail-grid">
        <form method="post" class="af-form-grid" action="<?= e(salesUrl('lejek',['id'=>$id])) ?>">
            <?php adminToken('erp-deal-save'); ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="from" value="<?= e($card['stage']) ?>">
            <input type="hidden" name="card_version" value="<?= e($card['card_version']) ?>">
            <?php afSalesSelect('Osoba odpowiedzialna','owner_id',$owners,$card['owner_id']??'');
            afSalesSelect('Priorytet','priority',ERP_PRIORITIES,$card['priority']);
            afSalesText('Termin','due_at',erpLocalDate($card['due_at']),16,'datetime-local'); ?>
            <div class="af-wide"><button class="button" type="submit">Zapisz szczegóły</button></div>
        </form>
        <form method="post" class="af-form-grid" action="<?= e(salesUrl('lejek',['id'=>$id])) ?>">
            <?php adminToken('erp-deal-move'); ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="from" value="<?= e($card['stage']) ?>">
            <input type="hidden" name="detail" value="1">
            <?php afSalesSelect('Etap lejka','stage',CRM_STAGES,$card['stage']); ?>
            <div class="af-wide"><button class="af-quiet" type="submit">Zmień etap</button></div>
        </form>
    </div>
</section>
<div class="af-dashboard-grid">
    <section class="af-panel"><h2>Historia zmian</h2><?php afSalesActivity(salesEvents($db,'inquiry',$id)); ?></section>
    <section class="af-panel"><h2>Zadania</h2>
        <?php $tasks = salesQuery($db, 'SELECT id,title,due_at,completed_at FROM af_crm_tasks WHERE quote_id=? ORDER BY completed_at IS NOT NULL,due_at LIMIT 30', [$id])->fetchAll(PDO::FETCH_ASSOC); ?>
        <?php if (!$tasks): ?><p>Brak zadań dla tego zapytania.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($tasks as $task): ?><li><a href="<?= e(salesUrl('zadania',['id'=>$task['id']])) ?>"><?= e($task['title']) ?></a><span><?= e($task['completed_at']?'Zakończone':afSalesDate($task['due_at'])) ?></span></li><?php endforeach; ?></ul>
    </section>
</div>
<?php return; endif;
$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(q.reference LIKE ? ESCAPE '!' OR q.full_name LIKE ? ESCAPE '!' OR q.locality LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!')";
    $params = array_fill(0,5,salesSearch($q));
}
if (salesId($by) && isset($owners[$by])) { $where[] = 'd.owner_id=?'; $params[] = $by; }
if (isset(CRM_STAGES[$stage])) { $where[] = '('.crmStageExpression().')=?'; $params[] = $stage; }
[$sql,$pageNo] = salesTablePage(crmDealSelect().($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY activity_at DESC,q.id DESC');
$rows = salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
$lanes = array_fill_keys(array_keys(isset(CRM_STAGES[$stage])?[$stage=>true]:CRM_STAGES), []);
foreach (array_slice($rows,0,40) as $card) $lanes[$card['stage']][] = $card;
?>
<section class="af-panel">
    <div class="af-panel-top"><h2>Karty zapytań</h2><a href="<?= e(salesUrl('zapytania',['nowe'=>1])) ?>" class="button">Dodaj zapytanie</a></div>
    <form method="get" class="af-toolbar" action="/administracja">
        <input type="hidden" name="modul" value="lejek">
        <?php afSalesText('Klient, numer lub miejscowość','q',$q,180,'search');
        afSalesSelect('Etap','etap',[''=>'Wszystkie']+CRM_STAGES,$stage);
        afSalesSelect('Osoba odpowiedzialna','owner',[''=>'Wszystkie']+$owners,$by); ?>
        <button type="submit" class="af-quiet">Filtruj</button>
    </form>
    <div class="erp-kanban" data-kanban tabindex="0" aria-label="Etapy lejka sprzedażowego">
        <?php foreach ($lanes as $key=>$cards): ?>
            <section class="erp-lane" data-stage="<?= e($key) ?>" aria-label="<?= e(CRM_STAGES[$key]) ?>">
                <h3><?= e(CRM_STAGES[$key]) ?> <span><?= count($cards) ?></span></h3>
                <?php if (!$cards): ?><p class="af-muted">Brak kart na tej stronie.</p><?php endif; ?>
                <?php foreach ($cards as $card): ?>
                    <article class="erp-deal" data-deal="<?= (int)$card['id'] ?>" draggable="true">
                        <a class="erp-card-link" href="<?= e(salesUrl('lejek',['id'=>$card['id']])) ?>"><?= e($card['customer']) ?></a>
                        <small><?= e($card['reference'].' · '.$card['locality']) ?></small>
                        <dl>
                            <?php if ($card['offer_value']!==null): ?><div><dt>Oferta netto</dt><dd><?= e(money((int)$card['offer_value'])) ?></dd></div>
                            <?php elseif ($card['total_cents']!==null): ?><div><dt>Szacunek brutto</dt><dd><?= e(money((int)$card['total_cents'])) ?></dd></div><?php endif; ?>
                            <div><dt>Termin</dt><dd><?= e(erpLocalDate($card['due_at'],'d.m.Y H:i') ?: '—') ?></dd></div>
                            <div><dt>Odpowiedzialny</dt><dd><?= e($card['owner'] ?? '—') ?></dd></div>
                            <div><dt>Priorytet</dt><dd><span class="erp-priority" data-priority="<?= e($card['priority']) ?>"><?= e(ERP_PRIORITIES[$card['priority']]) ?></span></dd></div>
                            <div><dt>Aktywność</dt><dd><?= e(afSalesDate($card['activity_at'])) ?></dd></div>
                        </dl>
                        <form method="post" action="<?= e(salesUrl('lejek')) ?>" data-move>
                            <?php adminToken('erp-deal-move'); ?>
                            <input type="hidden" name="id" value="<?= (int)$card['id'] ?>">
                            <input type="hidden" name="from" value="<?= e($key) ?>">
                            <?php afSalesSelect('Przenieś do','stage',CRM_STAGES,$key); ?>
                            <button type="submit" class="af-quiet">Przenieś</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <?php afSalesPageLinks('lejek',$pageNo,count($rows)>40,['q'=>$q,'etap'=>$stage,'owner'=>$by]); ?>
</section>
