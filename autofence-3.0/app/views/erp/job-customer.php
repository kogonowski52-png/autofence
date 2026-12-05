<?php
$customerLinks=salesQuery($db,'SELECT id,expires_at,revoked_at,expires_at>UTC_TIMESTAMP() AND revoked_at IS NULL AS active
    FROM af_erp_customer_links WHERE job_id=? ORDER BY id DESC LIMIT 25',[$id])->fetchAll(PDO::FETCH_ASSOC);
$shared=salesQuery($db,'SELECT file_id FROM af_erp_customer_shares WHERE job_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN);
$threads=salesQuery($db,'SELECT subject,body,author_id,created_at FROM af_erp_customer_messages WHERE job_id=? ORDER BY id DESC LIMIT 30',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="af-dashboard-grid">
    <section class="af-panel"><h2>Prywatna strefa klienta</h2>
        <form method="post" class="af-toolbar" action="<?= e($jobUrl) ?>">
            <?php adminToken('erp-customer-link'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesText('Dostęp do','expires',(new DateTimeImmutable('+14 days',erpWarsaw()))->format('Y-m-d\TH:i'),16,'datetime-local',true); ?>
            <button type="submit" class="button">Utwórz link dla klienta</button>
        </form>
        <ul class="erp-list"><?php foreach ($customerLinks as $link): ?><li>
            <div><strong><?= e('Link #'.$link['id']) ?></strong><br><span><?= e($link['active']?'Do '.erpLocalDate($link['expires_at'],'d.m.Y H:i'):'Nieaktywny') ?></span></div>
            <?php if ($link['active']): ?><form method="post" action="<?= e($jobUrl) ?>">
                <?php adminToken('erp-customer-revoke'); ?><input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="link_id" value="<?= (int)$link['id'] ?>"><button type="submit" class="af-quiet">Unieważnij</button>
            </form><?php endif; ?>
        </li><?php endforeach; ?></ul>
        <h3>Załączniki widoczne dla klienta</h3>
        <ul class="erp-list"><?php foreach (erpFiles($db,'job',$id) as $file): $published=in_array((int)$file['id'],array_map('intval',$shared),true); ?>
            <li><span><?= e($file['label']) ?></span><form method="post" action="<?= e($jobUrl) ?>">
                <?php adminToken('erp-customer-share'); ?><input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="file_id" value="<?= (int)$file['id'] ?>"><input type="hidden" name="shared" value="<?= $published?'0':'1' ?>">
                <button class="af-quiet" type="submit"><?= $published?'Wycofaj z portalu':'Udostępnij klientowi' ?></button>
            </form></li>
        <?php endforeach; ?></ul>
    </section>
    <section class="af-panel"><h2>Korespondencja z klientem</h2>
        <form class="af-form-grid" method="post" action="<?= e($jobUrl) ?>">
            <?php adminToken('erp-customer-answer'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesText('Temat publicznej odpowiedzi','subject','',180,'text',true); afSalesArea('Treść dla klienta','body','',3500); ?>
            <div class="af-wide"><button class="af-quiet" type="submit">Przekaż odpowiedź klientowi</button></div>
        </form>
        <ol class="af-activity"><?php foreach ($threads as $thread): ?><li>
            <div><strong><?= e($thread['subject']) ?></strong><span><?= $thread['author_id']?'AutoFence':'Klient' ?></span>
                <p class="af-pre"><?= e($thread['body']) ?></p></div><time><?= e(erpLocalDate($thread['created_at'],'d.m.Y H:i')) ?></time>
        </li><?php endforeach; ?></ol>
        <a class="af-quiet" href="<?= e(salesUrl('serwis',['nowe'=>1,'realizacja'=>$id])) ?>">Dodaj zgłoszenie serwisowe</a>
    </section>
</div>
