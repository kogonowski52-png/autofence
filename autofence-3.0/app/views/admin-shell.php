<?php
declare(strict_types=1);

require_once __DIR__.'/catalog-admin-forms.php';

function afAdminGroups(array $versions, array $access, bool $sales): array
{
    $modules = $sales ? SALES_NAV : [];
    if ($sales) {
        foreach (ERP_MODULES as $key=>[$name,$migration]) if (in_array($migration,$versions,true)) $modules[$key] = $name;
        if (($access['role'] ?? '') === 'installer') $modules['montaz'] = 'Mój montaż';
    }
    $catalog = ['galerie'=>'Media','ceny'=>'Ceny i historia'] + CATALOG_ADMIN_MODULES;
    if ($sales) unset($catalog['dashboard']);
    $labels = $modules + $catalog;
    $groups = [
        ['Klienci i sprzedaż','intercom',['dashboard','zapytania','lejek','klienci','oferty','zadania']],
        ['Kalendarz i realizacje','pin',['kalendarz','pomiary','zlecenia','ekipy','serwis','przetargi','montaz']],
        ['Produkcja i zaopatrzenie','factory',['rms','produkcja','warsztat','magazyn','dostawcy','zamowienia','cenniki']],
        ['Finanse i dokumenty','calc',['finanse','dokumenty','szablony']],
        ['Katalog i realizacje','panel',array_keys($catalog)],
        ['Ustawienia i SEO','tools',['sprzedaz-ustawienia','uzytkownicy','seo-centrum','powiadomienia','konto']],
    ];
    if (!$sales) $groups = [$groups[4]];
    foreach ($groups as &$group) {
        $items = [];
        foreach ($group[2] as $key) {
            if (isset($labels[$key]) && (!$access || erpAllowRoute($access,$key))) $items[$key] = $labels[$key];
        }
        $group[2] = $items;
    }
    unset($group);
    return array_values(array_filter($groups,static fn(array $group): bool => (bool)$group[2]));
}

function afAdminStart(string $module, string $heading, string $lead, array $versions, array $access, bool $sales): void
{
    $groups = afAdminGroups($versions,$access,$sales);
    $home = salesUrl($sales && $access ? erpDefaultRoute($access) : 'dashboard');
    $accountTools = $sales && in_array('1007.6',$versions,true);
    $groupName = '';
    foreach ($groups as [$label,,$items]) if (isset($items[$module])) { $groupName = $label; break; }
    ?>
    <div class="af-backoffice af-admin">
        <div class="af-admin-topbar">
            <a class="af-admin-home" href="<?= e($home) ?>" aria-label="AutoFence – panel firmy"><?= logo() ?></a>
            <button type="button" class="af-admin-icon" data-admin-nav aria-controls="af-admin-menu" aria-expanded="true" aria-label="Menu modułów"><?= icon('menu') ?><span>Moduły</span></button>
            <?php if ($accountTools && erpAllowRoute($access,'szukaj')): ?>
                <form class="erp-search" method="get" action="/administracja">
                    <input type="hidden" name="modul" value="szukaj">
                    <label class="sr-only" for="erp-global-search">Szukaj w panelu</label><input id="erp-global-search" type="search" name="q" maxlength="180" value="<?= e($module==='szukaj'?salesFilter():'') ?>" placeholder="Szukaj klienta, oferty lub produktu">
                    <button class="af-quiet" type="submit">Szukaj</button>
                </form>
            <?php endif; ?>
            <div class="af-admin-tools">
                <?php if ($accountTools && erpAllowRoute($access,'powiadomienia')): ?><a class="af-admin-icon" href="<?= e(salesUrl('powiadomienia')) ?>"><?= icon('bolt') ?><span>Powiadomienia</span></a><?php endif; ?>
                <?php if ($accountTools && erpAllowRoute($access,'konto')): ?><a class="af-admin-icon" href="<?= e(salesUrl('konto')) ?>"><?= icon('shield') ?><span>Moje konto</span></a><?php endif; ?>
                <button type="button" class="af-admin-icon" data-erp-theme aria-pressed="false">Ciemny motyw</button>
                <a class="af-admin-icon" href="/"><?= icon('arrow') ?><span>Witryna</span></a>
            </div>
        </div>
        <div class="af-shell">
            <aside class="af-nav" id="af-admin-menu">
                <?php foreach ($groups as [$label,$symbol,$items]): ?>
                    <details <?= isset($items[$module])?'open':'' ?>>
                        <summary><?= icon($symbol) ?><span><?= e($label) ?></span><?= icon('chevron','af-nav-caret') ?></summary>
                        <nav aria-label="<?= e($label) ?>">
                            <?php foreach ($items as $key=>$name): ?><a href="<?= e(salesUrl($key)) ?>" <?= $key===$module?'aria-current="page"':'' ?>><?= e($name) ?></a><?php endforeach; ?>
                        </nav>
                    </details>
                <?php endforeach; ?>
                <form action="/administracja" method="post"><?php adminToken('logout'); ?><button class="af-quiet" type="submit">Wyloguj</button></form>
                <small class="af-build">AutoFence 3.0 · Build 1010</small>
            </aside>
            <div class="af-work">
                <nav class="af-admin-crumbs" aria-label="Ścieżka w panelu">
                    <a href="<?= e($home) ?>">Panel</a>
                    <?php if ($groupName): ?><span><?= e($groupName) ?></span><?php endif; ?>
                    <span aria-current="page"><?= e($heading) ?></span>
                </nav>
                <section class="af-hero af-admin-title">
                    <div><h1><?= e($heading) ?></h1><?php if ($lead): ?><p><?= e($lead) ?></p><?php endif; ?></div>
                    <?php if ($sales && $module === 'dashboard' && erpAllowRoute($access,'oferty')): ?>
                        <div class="af-actions"><a class="button" href="<?= e(salesUrl('oferty',['nowa'=>1])) ?>">Nowa oferta <?= icon('arrow') ?></a></div>
                    <?php endif; ?>
                </section>
    <?php
}

function afAdminEnd(): void
{
    echo '</div></div></div>';
}
