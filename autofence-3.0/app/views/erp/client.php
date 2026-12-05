<?php
$tags = salesQuery($db, 'SELECT tag FROM af_crm_client_tags WHERE client_id=? ORDER BY tag', [$id])->fetchAll(PDO::FETCH_COLUMN);
$sites = salesQuery($db, 'SELECT * FROM af_crm_client_sites WHERE client_id=? ORDER BY id DESC LIMIT 100', [$id])->fetchAll(PDO::FETCH_ASSOC);
$contacts = salesQuery($db, 'SELECT c.*,a.email FROM af_crm_contacts c JOIN af_admins a ON a.id=c.actor
    WHERE c.client_id=? ORDER BY c.occurred_at DESC,c.id DESC LIMIT 100', [$id])->fetchAll(PDO::FETCH_ASSOC);
$tasks = salesQuery($db,'SELECT id,title,due_at,completed_at FROM af_crm_tasks WHERE client_id=? ORDER BY completed_at IS NOT NULL,due_at LIMIT 30',[$id])->fetchAll(PDO::FETCH_ASSOC);
$clientUrl = salesUrl('klienci',['id'=>$id]);
$active = !$client['archived_at'];
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><div class="af-panel-top"><h2>Kontakt i notatki</h2></div>
        <?php if ($active): ?><form method="post" class="af-form-grid" action="<?= e($clientUrl) ?>">
            <?php adminToken('erp-client-contact'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesSelect('Rodzaj kontaktu','kind',CRM_INTERACTIONS,'call');
            afSalesText('Data i godzina','occurred_at',(new DateTimeImmutable('now',erpWarsaw()))->format('Y-m-d\TH:i'),16,'datetime-local',true);
            afSalesArea('Treść','body'); ?>
            <div class="af-wide"><button class="af-quiet" type="submit">Dodaj wpis</button></div>
        </form><?php endif; ?>
        <ol class="af-activity"><?php foreach ($contacts as $row): ?>
            <li><div><strong><?= e(CRM_INTERACTIONS[$row['kind']]) ?></strong><span><?= e($row['email']) ?></span><p class="af-pre"><?= e($row['body']) ?></p></div>
                <time><?= e(afSalesDate($row['occurred_at'])) ?></time></li>
        <?php endforeach; ?></ol>
        <?php if (!$contacts): ?><p>Brak zapisanych kontaktów i notatek.</p><?php endif; ?>
    </section>
    <section class="af-panel"><h2>Adresy inwestycji</h2>
        <?php if ($client['site_address'] !== ''): ?><p class="af-meta">Adres główny: <?= e($client['site_address']) ?></p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($sites as $site): ?>
            <li><div><strong><?= e($site['label']) ?></strong><br><?= e($site['address']) ?></div>
                <?php if ($active): ?><form method="post" action="<?= e($clientUrl) ?>">
                    <?php adminToken('erp-client-site-delete'); ?><input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="site_id" value="<?= (int)$site['id'] ?>">
                    <button class="af-quiet" type="submit" aria-label="Usuń adres <?= e($site['label']) ?>">Usuń</button>
                </form><?php endif; ?>
            </li>
        <?php endforeach; ?></ul>
        <?php if ($active): ?><form method="post" class="af-form-grid erp-separate" action="<?= e($clientUrl) ?>">
            <?php adminToken('erp-client-site'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesText('Nazwa inwestycji','label','',100,'text',true); afSalesText('Adres inwestycji','address','',300,'text',true); ?>
            <div class="af-wide"><button class="af-quiet" type="submit">Dodaj adres</button></div>
        </form><?php endif; ?>
    </section>
    <section class="af-panel"><div class="af-panel-top"><h2>Zadania klienta</h2>
        <?php if ($active): ?><a class="af-quiet" href="<?= e(salesUrl('zadania',['nowe'=>1,'klient'=>$id])) ?>">Dodaj zadanie</a><?php endif; ?>
    </div>
        <?php if (!$tasks): ?><p>Brak przypisanych zadań.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($tasks as $task): ?><li><a href="<?= e(salesUrl('zadania',['id'=>$task['id']])) ?>"><?= e($task['title']) ?></a><span><?= e($task['completed_at']?'Wykonane':afSalesDate($task['due_at'])) ?></span></li><?php endforeach; ?></ul>
    </section>
    <section class="af-panel"><h2>Tagi i archiwum</h2>
        <?php if ($active): ?><form method="post" class="af-toolbar" action="<?= e($clientUrl) ?>">
            <?php adminToken('erp-client-tags'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesText('Tagi oddzielone przecinkiem','tags',implode(', ',$tags),650); ?><button type="submit" class="af-quiet">Zapisz tagi</button>
        </form><?php elseif ($tags): ?><p><?= e(implode(' · ',$tags)) ?></p><?php endif; ?>
        <form method="post" class="erp-separate" action="<?= e($clientUrl) ?>">
            <?php adminToken($active?'erp-client-archive':'erp-client-restore'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="af-quiet"><?= $active?'Archiwizuj kartę':'Przywróć kartę' ?></button>
        </form>
        <?php if ($mergeCandidates): ?>
            <details class="af-details"><summary>Scal z kartą docelową</summary>
                <form method="post" class="af-form-grid" action="<?= e($clientUrl) ?>">
                    <?php adminToken('erp-client-merge'); ?><input type="hidden" name="id" value="<?= $id ?>">
                    <?php afSalesSelect('Zachowaj jako główną kartę','target_id',[''=>'Wybierz kartę']+$mergeCandidates,''); ?>
                    <label class="af-check af-wide"><input type="checkbox" name="confirm" value="1" required> Przenieś powiązania i zarchiwizuj tę kartę</label>
                    <div class="af-wide"><button class="af-quiet" type="submit">Scal karty</button></div>
                </form>
            </details>
        <?php endif; ?>
    </section>
</div>
<?php if (in_array('1007.2',$versions,true)):
    $measurements=salesQuery($db,'SELECT id,title,address,measured_at FROM af_erp_measurements WHERE client_id=? ORDER BY id DESC LIMIT 40',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $jobs=salesQuery($db,'SELECT id,number,title,status FROM af_erp_jobs WHERE client_id=? ORDER BY id DESC LIMIT 40',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><div class="af-panel-top"><h2>Pomiary i dokumenty</h2>
        <?php if ($active): ?><a class="af-quiet" href="<?= e(salesUrl('pomiary',['nowy'=>1,'klient'=>$id])) ?>">Dodaj pomiar</a><?php endif; ?></div>
        <?php if (!$measurements): ?><p>Brak pomiarów.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($measurements as $item): ?><li>
            <a href="<?= e(salesUrl('pomiary',['id'=>$item['id']])) ?>"><?= e($item['title']) ?></a><span><?= e(afSalesDate($item['measured_at'])) ?></span>
        </li><?php endforeach; ?></ul>
    </section>
    <section class="af-panel"><h2>Realizacje</h2>
        <?php if (!$jobs): ?><p>Brak realizacji.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($jobs as $item): ?><li>
            <a href="<?= e(salesUrl('zlecenia',['id'=>$item['id']])) ?>"><?= e($item['number'].' · '.$item['title']) ?></a><span><?= e(ERP_JOB_STAGES[$item['status']]) ?></span>
        </li><?php endforeach; ?></ul>
    </section>
</div>
<?php endif; ?>
<?php if (in_array('1007.5',$versions,true)):
    $service=salesQuery($db,'SELECT id,title,status FROM af_erp_service WHERE client_id=? ORDER BY id DESC LIMIT 50',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><div class="af-panel-top"><h2>Zgłoszenia serwisowe</h2>
    <?php if ($active): ?><a href="<?= e(salesUrl('serwis',['nowe'=>1,'klient'=>$id])) ?>" class="af-quiet">Dodaj zgłoszenie</a><?php endif; ?></div>
    <?php if (!$service): ?><p>Brak zgłoszeń.</p><?php endif; ?>
    <ul class="erp-list"><?php foreach ($service as $ticket): ?><li><a href="<?= e(salesUrl('serwis',['id'=>$ticket['id']])) ?>"><?= e($ticket['title']) ?></a>
        <span><?= e(ERP_SERVICE_STATES[$ticket['status']]) ?></span></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
<section class="af-panel"><h2>Aktywność klienta</h2><?php afSalesActivity(salesEvents($db,'client',$id)); ?></section>
