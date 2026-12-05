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
$access=$salesAdmin['access'];
$premium=in_array('1007.6',$versions,true);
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
        <?php afSalesNav($module,$versions,$access); ?>
        <div class="af-work">
            <?php if ($premium): ?>
            <div class="erp-topbar">
                <?php if (erpAllowRoute($access,'szukaj')): ?><form class="erp-search" method="get" action="/administracja">
                    <input type="hidden" name="modul" value="szukaj">
                    <label class="sr-only" for="erp-global-search">Szukaj w panelu</label><input id="erp-global-search" type="search" name="q" maxlength="180" value="<?= e($module==='szukaj'?salesFilter():'') ?>" placeholder="Szukaj w panelu">
                    <button class="af-quiet" type="submit">Szukaj</button>
                </form><?php endif; ?>
                <div class="af-actions erp-tools">
                    <a class="af-quiet" href="<?= e(salesUrl('powiadomienia')) ?>">Powiadomienia</a>
                    <a class="af-quiet" href="<?= e(salesUrl('konto')) ?>">Moje konto</a>
                    <button type="button" class="af-quiet" data-erp-theme aria-pressed="false">Ciemny motyw</button>
                </div>
            </div><?php endif; ?>
            <section class="af-hero">
                <div><p class="af-kicker">AutoFence 3.0 · Build <?= in_array('1008', $versions, true) ? '1008' : ($erp ? '1007' : '1006') ?></p><h1><?= e($heading) ?></h1><?php if ($lead): ?><p><?= e($lead) ?></p><?php endif; ?></div>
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
