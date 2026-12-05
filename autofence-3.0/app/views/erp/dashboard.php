<?php
$period = salesFilter('okres') ?: 'miesiac';
$overview = erpDashboard($db,$period,$salesAdmin['actor']);
$numbers = $overview['metrics'];
$moneyMax = max(1,...array_map(static fn(array $bucket): int => (int)$bucket['waiting_value']+(int)$bucket['accepted_value'],$overview['trend']));
?>
<section class="af-panel erp-summary">
    <div class="af-panel-top">
        <div><h2>Przegląd firmy</h2><p><?= e($overview['start']->format('d.m.Y').' – '.$overview['end']->modify('-1 day')->format('d.m.Y')) ?></p></div>
        <form method="get" class="af-toolbar" action="/administracja">
            <input type="hidden" name="modul" value="dashboard">
            <?php afSalesSelect('Okres','okres',['miesiac'=>'Miesiąc','kwartal'=>'Kwartał','rok'=>'Rok'],$period); ?>
            <button type="submit" class="af-quiet">Zastosuj</button>
        </form>
    </div>
    <?php afSalesMetrics([
        ['Nowe zapytania',(int)$numbers['new'],'Z bieżącego okresu'],
        ['Klienci do kontaktu',(int)$numbers['contact'],'Otwarta kolejka'],
        ['Umówione pomiary',(int)$numbers['measurements'],'Z terminem w okresie'],
        ['Wysłane oferty',(int)$numbers['sent'],'Zarejestrowano wysłanie w okresie'],
        ['Zaakceptowane oferty',(int)$numbers['accepted'],'Zarejestrowano akceptację w okresie'],
        ['Wartość ofert oczekujących',money((int)$numbers['waiting_value']),'Netto · oferty z okresu'],
        ['Wartość przyjętych ofert',money((int)$numbers['accepted_value']),'Netto · oferty z okresu'],
        ['Planowany zysk z przyjętych ofert',money((int)$numbers['forecast_profit']),'Netto minus planowany koszt'],
        ['Zaległe zadania',(int)$numbers['late'],'Otwarte, po terminie'],
    ]); ?>
</section>
<div class="af-dashboard-grid">
    <section class="af-panel"><h2>Wartość ofert według okresu</h2>
        <p class="af-muted">Netto według daty utworzenia i bieżącego statusu.</p>
        <ul class="erp-trend">
            <?php foreach ($overview['trend'] as $bucket): ?>
                <li><h3><?= e($bucket['label']) ?></h3>
                    <label>Oczekujące <meter max="<?= $moneyMax ?>" value="<?= (int)$bucket['waiting_value'] ?>"></meter><span><?= e(money((int)$bucket['waiting_value'])) ?></span></label>
                    <label>Przyjęte <meter max="<?= $moneyMax ?>" value="<?= (int)$bucket['accepted_value'] ?>"></meter><span><?= e(money((int)$bucket['accepted_value'])) ?></span></label>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="af-panel"><div class="af-panel-top"><h2>Moje przypomnienia</h2><a class="af-quiet" href="<?= e(salesUrl('zadania',['moje'=>1,'status'=>'reminders'])) ?>">Zadania</a></div>
        <?php if (!$overview['reminders']): ?><p>Brak przypomnień i zaległych zadań przypisanych do tego konta.</p><?php endif; ?>
        <ul class="erp-list"><?php foreach ($overview['reminders'] as $item): ?>
            <li><a href="<?= e(salesUrl('zadania',['id'=>$item['id']])) ?>"><?= e($item['title']) ?></a><span><?= e(afSalesDate($item['due_at'])) ?></span></li>
        <?php endforeach; ?></ul>
        <h3>Szybkie akcje</h3>
        <div class="af-actions">
            <a href="<?= e(salesUrl('klienci',['nowy'=>1])) ?>" class="af-quiet">Dodaj klienta</a>
            <a href="<?= e(salesUrl('zadania',['nowe'=>1])) ?>" class="af-quiet">Dodaj zadanie</a>
            <a href="<?= e(salesUrl('lejek')) ?>" class="af-quiet">Otwórz lejek</a>
        </div>
    </section>
</div>
<section class="af-panel"><div class="af-panel-top"><h2>Ostatnia aktywność</h2><a class="af-quiet" href="<?= e(salesUrl('zapytania')) ?>">Zapytania</a></div>
    <?php afSalesActivity(salesDashboard($db)['events']); ?>
</section>
