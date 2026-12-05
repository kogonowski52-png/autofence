<?php
$actor=$salesAdmin['actor'];
$access=$salesAdmin['access'];
$only=($_GET['status']??'')==='nowe';
$alerts=erpAlertList($db,$actor,$access,$only);
$url=salesUrl('powiadomienia');
?>
<section class="af-panel"><div class="af-panel-top"><h2>Centrum powiadomień</h2>
    <div class="af-actions"><a class="af-quiet" href="<?= e($only?$url:$url.'&status=nowe') ?>"><?= $only?'Wszystkie':'Nieprzeczytane' ?></a>
        <form method="post" action="<?= e($url) ?>"><?php adminToken('erp-alert-refresh'); ?><button class="af-quiet" type="submit">Odśwież</button></form>
    </div></div>
    <?php if (!$alerts): ?><p>Brak powiadomień w tym widoku.</p><?php endif; ?>
    <ul class="erp-list"><?php foreach ($alerts as $alert): ?>
        <li><div><a href="<?= e($alert['path']) ?>"><?= e($alert['label']) ?></a><br><span><?= e(erpLocalDate($alert['created_at'],'d.m.Y H:i')) ?></span></div>
        <?php if (!$alert['read_at']): ?><form method="post" action="<?= e($url) ?>"><?php adminToken('erp-alert-read'); ?>
            <input type="hidden" name="alert_id" value="<?= (int)$alert['id'] ?>"><button class="af-quiet" type="submit">Przeczytane</button></form><?php endif; ?></li>
    <?php endforeach; ?></ul>
    <div class="af-actions erp-separate">
        <form method="post" action="<?= e($url) ?>"><?php adminToken('erp-alert-all'); ?><button class="af-quiet" type="submit">Oznacz wszystkie jako przeczytane</button></form>
        <form method="post" action="<?= e($url) ?>"><?php adminToken('erp-alert-mail'); ?><button class="af-quiet" type="submit">Wyślij podsumowanie na mój e-mail</button></form>
    </div>
</section>
