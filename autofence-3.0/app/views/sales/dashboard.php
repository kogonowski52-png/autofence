<?php $stats=salesDashboard($db); ?>
<?php afSalesMetrics([
    ['Nowe zapytania',$stats['new'],'Do przejrzenia'],
    ['Oferty',$stats['offers'],'Wszystkie zarejestrowane'],
    ['Oferty oczekujące',money($stats['open']),'Netto · wariant główny lub wybrany'],
    ['Oferty zaakceptowane',money($stats['accepted']),'Netto · po potwierdzeniu przez zespół'],
    ['Przewidywany wynik',money($stats['profit']),$stats['revenue']?'Marża portfela '.number_format(100*$stats['profit']/$stats['revenue'],2,',',' ').'%':'Zysk przed podatkiem dochodowym'],
]); ?>
<div class="af-dashboard-grid">
    <section class="af-panel"><div class="af-panel-top"><h2>Ostatnia aktywność</h2><a class="text-link" href="<?= e(salesUrl('zapytania')) ?>">Przejdź do zapytań</a></div>
        <?php afSalesActivity($stats['events']); ?>
    </section>
    <section class="af-panel"><h2>Statusy ofert</h2>
        <div class="af-pipeline">
        <?php foreach (SALES_OFFER_STATES as $key=>$label): $count=$stats['states'][$key]['n']??0; ?>
            <div><a href="<?= e(salesUrl('oferty',['status'=>$key])) ?>"><?= e($label) ?></a><strong><?= $count ?></strong>
                <meter min="0" max="<?= max(1,$stats['offers']) ?>" value="<?= $count ?>" aria-label="<?= e($label) ?>"></meter></div>
        <?php endforeach; ?>
        </div>
    </section>
</div>
