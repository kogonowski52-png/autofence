<?php
declare(strict_types=1);

require_once __DIR__.'/../catalog-admin-forms.php';

function afSalesNav(string $module,array $versions=[],array $access=[]): void
{
    $modules=SALES_NAV;
    foreach (ERP_MODULES as $key=>[$name,$migration]) if (in_array($migration,$versions,true)) $modules[$key]=$name;
    $groups=[
        'Klienci i sprzedaż'=>['dashboard','zapytania','lejek','klienci','oferty','zadania'],
        'Harmonogram i realizacje'=>['kalendarz','pomiary','zlecenia','ekipy','serwis','przetargi','montaz'],
        'Produkcja i zaopatrzenie'=>['rms','produkcja','warsztat','magazyn','dostawcy','zamowienia','cenniki'],
        'Finanse i dokumenty'=>['finanse','dokumenty','szablony'],
        'Ustawienia'=>['sprzedaz-ustawienia','uzytkownicy','seo-centrum','powiadomienia','konto'],
    ];
    if (($access['role']??'')==='installer') $modules['montaz']='Mój montaż';
    $modules=array_filter($modules,static fn(string $key): bool => !$access||erpAllowRoute($access,$key),ARRAY_FILTER_USE_KEY);
    ?>
    <aside class="af-nav">
        <a class="af-nav-brand" href="<?= e(salesUrl($access?erpDefaultRoute($access):'dashboard')) ?>"><?= logo() ?><span>Panel firmy</span></a>
        <?php foreach ($groups as $title=>$keys):
            $items=array_intersect_key($modules,array_fill_keys($keys,true));
            if (!$items) continue; ?>
            <details <?= isset($items[$module])?'open':'' ?>><summary><?= e($title) ?></summary>
                <nav aria-label="<?= e($title) ?>"><?php foreach ($keys as $key): if (!isset($items[$key])) continue; ?>
                    <a href="<?= e(salesUrl($key)) ?>" <?= $key===$module?'aria-current="page"':'' ?>><?= e($items[$key]) ?></a>
                <?php endforeach; ?></nav>
            </details>
        <?php endforeach; ?>
        <?php $catalog=array_filter(['produkty'=>'Produkty','galerie'=>'Media']+array_diff_key(CATALOG_ADMIN_MODULES,['dashboard'=>true]),
            static fn(string $key): bool => !$access||erpAllowRoute($access,$key),ARRAY_FILTER_USE_KEY);
        if ($catalog): ?>
        <details <?= isset($catalog[$module])?'open':'' ?>><summary>Administracja katalogu</summary>
            <nav aria-label="Narzędzia katalogu"><?php foreach ($catalog as $key=>$name): ?><a href="<?= e(salesUrl($key)) ?>" <?= $key===$module?'aria-current="page"':'' ?>><?= e($name) ?></a><?php endforeach; ?></nav>
        </details><?php endif; ?>
        <form action="/administracja" method="post"><?php adminToken('logout'); ?><button class="af-quiet" type="submit">Wyloguj</button></form>
    </aside>
    <?php
}

function afSalesPageLinks(string $module,int $page,bool $next,array $filters): void
{
    if ($page===1&&!$next) return;
    ?>
    <nav class="af-actions af-page-links" aria-label="Strony wyników">
        <?php if ($page>1): ?><a class="af-quiet" href="<?= e(salesUrl($module,['strona'=>$page-1]+$filters)) ?>">Poprzednia</a><?php endif; ?>
        <span>Strona <?= $page ?></span>
        <?php if ($next): ?><a class="af-quiet" href="<?= e(salesUrl($module,['strona'=>$page+1]+$filters)) ?>">Następna</a><?php endif; ?>
    </nav>
    <?php
}

function afSalesExportLinks(string $module,array $query=[]): void
{
    ?><div class="af-actions" aria-label="Eksport">
        <a class="af-quiet" href="<?= e(salesUrl($module,['format'=>'csv']+$query)) ?>">Pobierz CSV</a>
        <a class="af-quiet" href="<?= e(salesUrl($module,['format'=>'json']+$query)) ?>">Pobierz JSON</a>
    </div><?php
}

function afSalesDate(string $value,bool $time=true): string
{
    $d=new DateTimeImmutable($value,new DateTimeZone('UTC'));
    return $d->setTimezone(new DateTimeZone('Europe/Warsaw'))->format($time?'d.m.Y H:i':'d.m.Y');
}

function afSalesText(string $label,string $name,mixed $value='',int $max=254,string $type='text',bool $required=false): void
{
    ?><label><?= e($label) ?><input type="<?= e($type) ?>" name="<?= e($name) ?>" maxlength="<?= $max ?>" value="<?= e($value) ?>" <?= $required?'required':'' ?>></label><?php
}

function afSalesArea(string $label,string $name,string $value='',int $max=3500,int $rows=4): void
{
    ?><label class="af-wide"><?= e($label) ?><textarea name="<?= e($name) ?>" rows="<?= $rows ?>" maxlength="<?= $max ?>"><?= e($value) ?></textarea></label><?php
}

function afSalesSelect(string $label,string $name,array $options,mixed $value): void
{
    ?><label><?= e($label) ?><select name="<?= e($name) ?>"><?php optionList($options,$value); ?></select></label><?php
}

function afSalesActivity(array $rows): void
{
    if (!$rows) { echo '<p class="af-muted">Brak zapisanej aktywności.</p>';return; }
    ?>
    <ol class="af-activity">
        <?php foreach ($rows as $item): $context=$item['context']??catalogData($item['context_json']); ?>
            <li><div><strong><?= e(salesEventName($item['event_key'])) ?></strong>
            <?php if (!empty($item['number'])): ?><a href="<?= e(salesUrl('oferty',['id'=>$item['entity_id']])) ?>"><?= e($item['number']) ?></a><?php endif; ?>
            <?php if (!empty($item['reference'])): ?><a href="<?= e(salesUrl('zapytania',['id'=>$item['entity_id']])) ?>"><?= e($item['reference']) ?></a><?php endif; ?>
            <?php if ($context): ?>
                <span><?= e(implode(' · ',array_filter([$context['reply']??'',$context['status']??'',$context['variant']??'',
                    isset($context['revision'])?'Wersja '.$context['revision']:'',$context['source']??'']))) ?></span>
                <?php if (!empty($context['message'])): ?><blockquote class="af-pre"><?= e($context['message']) ?></blockquote><?php endif; ?>
            <?php endif; ?>
            </div><time><?= e(afSalesDate($item['created_at'])) ?></time></li>
        <?php endforeach; ?>
    </ol><?php
}

function afSalesMetrics(array $metrics): void
{
    ?><div class="af-metrics">
        <?php foreach ($metrics as [$label,$value,$hint]): ?>
        <article class="af-metric"><span><?= e($label) ?></span><strong><?= e($value) ?></strong><?php if ($hint): ?><small><?= e($hint) ?></small><?php endif; ?></article>
        <?php endforeach; ?>
    </div><?php
}

function afSalesConfiguration(array $row,array $pricing): void
{
    $data=$row['configuration'];
    if (!$data) { echo '<p class="af-muted">Zapytanie zawiera opis inwestycji.</p>';return; }
    $id=(int)$row['id'];
    if (!empty($data['planner_project'])) {
        $p=$data['planner_project'];
        ?>
        <p><strong><?= e($p['name']) ?></strong> · <?= count($p['edges']) ?> odcinków</p>
        <ul><?php foreach ($data['estimate_details']['sides']??[] as $side): ?><li><?= e('Odcinek '.$side['number'].' · '.$side['label'].' · '.meters($side['cm'])) ?></li><?php endforeach; ?></ul>
        <a class="af-quiet" href="<?= e(salesUrl('zapytania',['id'=>$id,'format'=>'json','projekt'=>1])) ?>">Pobierz projekt działki</a>
        <?php
    } elseif (!empty($data['catalog_cart'])) {
        ?><ul><?php foreach ($data['estimate_details']['items']??[] as $item): ?><li><?= e($item['label'].' · '.$item['qty'].' '.$item['unit']) ?></li><?php endforeach; ?></ul>
        <a class="af-quiet" href="<?= e(salesUrl('zapytania',['id'=>$id,'format'=>'json','projekt'=>1])) ?>">Pobierz koszyk JSON</a><?php
    } elseif (!empty($data['length_cm'])) {
        $fields=fenceFields(array_diff_key($data,['estimate_details'=>true]));
        $configuration=fenceConfiguration($fields,$pricing);
        if ($configuration) {
            ?><dl class="af-data"><?php foreach (fenceSummary($configuration,$pricing) as $label=>$value): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?></dl>
            <a class="af-quiet" href="<?= e(salesUrl('zapytania',['id'=>$id,'format'=>'json','projekt'=>1])) ?>">Pobierz konfigurację JSON</a><?php
        }
    }
    ?><details class="af-details"><summary>Zapis techniczny i pozycje wyceny</summary><pre><?= e(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_INVALID_UTF8_SUBSTITUTE)) ?></pre></details><?php
}
