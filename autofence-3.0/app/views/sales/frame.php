<?php
require_once __DIR__.'/components.php';
$db=$salesAdmin['db'];
$module=$salesAdmin['module'];
$settings=$salesAdmin['settings'];
$flash=$salesAdmin['flash'];
$error=$salesAdmin['error'];
$id=$salesAdmin['id'];
$versions=$salesAdmin['versions'];
$erp=in_array('1007',$versions,true);
$titles=[
    'montaz'=>['Mój montaż',''],
    'dashboard'=>['Centrum sprzedaży','Zapytania, przygotowane wyceny i rentowność zleceń.'],
    'zapytania'=>['Zapytania klientów','Zgłoszenia z formularzy, konfiguratora, planera i koszyka.'],
    'oferty'=>['Oferty handlowe','Wersje ofert, warianty, dokumenty i odpowiedzi klientów.'],
    'klienci'=>['Baza klientów','Dane kontaktowe, historia zapytań i ofert.'],
    'rms'=>['Kosztorysy RMS','Robocizna, materiały i sprzęt w oparciu o własne nakłady.'],
    'produkcja'=>['Kalkulator produkcji','Profile, rozkrój stali i koszty wytworzenia ogrodzeń.'],
    'cenniki'=>['Cenniki wewnętrzne','Koszty i ceny sprzedaży w grupach handlowych, powiązane z katalogiem.'],
    'szablony'=>['Szablony dokumentów','Szablony ofert i zakresów, które można wczytać w kreatorze.'],
    'sprzedaz-ustawienia'=>['Ustawienia sprzedaży','Numeracja, zasady rentowności, dane firmy i wysyłka SMTP.'],
];
[$heading,$lead]=$titles[$module]??[ERP_MODULES[$module][0],''];
?>
<div class="af-backoffice">
    <div class="af-shell">
        <?php if (isset($salesAdmin['installer'])): ?>
        <aside class="af-nav"><a class="af-nav-brand" href="<?= e(salesUrl('montaz')) ?>"><?= logo() ?><span><?= e($salesAdmin['installer']['name']) ?></span></a>
            <form action="/administracja" method="post"><?php adminToken('logout'); ?><button class="af-quiet" type="submit">Wyloguj</button></form>
        </aside>
        <?php else: afSalesNav($module,$versions); endif; ?>
        <div class="af-work">
            <section class="af-hero">
                <div><p class="af-kicker">AutoFence 3.0 · Build <?= $erp?'1007':'1006' ?></p><h1><?= e($heading) ?></h1><?php if ($lead): ?><p><?= e($lead) ?></p><?php endif; ?></div>
                <?php if ($module==='dashboard'): ?><div class="af-actions"><a class="button" href="<?= e(salesUrl('oferty',['nowa'=>1])) ?>">Nowa oferta <?= icon('arrow') ?></a></div><?php endif; ?>
            </section>
            <?php if ($error): ?><p class="af-warning" role="alert"><?= e($error) ?></p><?php endif; ?>
            <?php if (!empty($flash['message'])): ?><div class="<?= empty($flash['error'])?'af-success':'af-warning' ?>" role="status"><?= e($flash['message']) ?>
                <?php if (!empty($flash['link'])): ?>
                    <div class="af-form-grid"><label>Prywatny adres<input id="af-private-link" data-private-path readonly value="<?= e($flash['link']) ?>"></label>
                        <a class="af-quiet" href="<?= e($flash['link']) ?>" target="_blank" rel="noopener noreferrer">Otwórz ofertę</a></div>
                <?php endif; ?>
            </div><?php endif; ?>
            <?php if ($module==='montaz'||erpModuleReady($module,$versions)): require __DIR__.'/../erp/'.$module.'.php';
            elseif ($erp&&$module==='dashboard'): require __DIR__.'/../erp/dashboard.php';
            else: require __DIR__.'/'.match($module) {
                'dashboard'=>'dashboard','zapytania'=>'inquiries','klienci'=>'clients','oferty'=>'offers','rms','produkcja'=>'workshop',
                'cenniki'=>'rates','szablony'=>'templates','sprzedaz-ustawienia'=>'settings',
            }.'.php'; endif; ?>
        </div>
    </div>
</div>
