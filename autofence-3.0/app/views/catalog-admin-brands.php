<?php
$listing = catalogBrandListing($store,$_GET);
$entry = $brands[$filter] ?? [];
$metadata = $entry ? catalogBrandMetadata($db,$filter) : ['status'=>'active','logo'=>''];
?>
<form method="get" class="admin-controls">
    <input type="hidden" name="modul" value="producenci">
    <label>Nazwa lub identyfikator <input type="search" name="q" value="<?= e($listing['q']) ?>"></label>
    <label>Status <select name="status"><?php optionList([''=>'Wszystkie']+CATALOG_BRAND_STATES,$listing['state']); ?></select></label>
    <label>Sortowanie <select name="sort"><?php optionList([''=>'Nazwa A–Z','products'=>'Liczba produktów','updated'=>'Ostatnia zmiana'],$listing['sort']); ?></select></label>
    <button class="studio-button" type="submit">Szukaj</button>
    <a class="button" href="<?= e($self.'&nowy=1#edytor-producenta') ?>">Dodaj producenta</a>
</form>
<div class="table-scroll">
    <table><thead><tr><th scope="col">Producent</th><th scope="col">Identyfikator</th><th scope="col">Strona</th><th scope="col">Produkty</th><th scope="col">Status</th><th scope="col">Aktualizacja</th><th scope="col">Edycja</th></tr></thead>
        <tbody>
        <?php foreach ($listing['rows'] as $brand): ?>
            <tr>
                <th scope="row">
                    <?php if ($image=catalogImage($brand['logo'])): ?><img class="af-catalog-thumbnail" src="<?= e($image) ?>" alt="" width="44" height="44" loading="lazy"><?php endif; ?>
                    <?= e($brand['name']) ?>
                </th>
                <td><?= e($brand['slug']) ?></td>
                <td><?php if ($brand['website']): ?><a href="<?= e($brand['website']) ?>" target="_blank" rel="noopener noreferrer"><?= e(parse_url($brand['website'],PHP_URL_HOST)) ?></a><?php else: ?>—<?php endif; ?></td>
                <td><a href="<?= e(salesUrl('produkty',['marka'=>$brand['slug']])) ?>"><?= $brand['count'] ?></a></td>
                <td><span class="af-state" data-status="<?= e($brand['status']) ?>"><?= e(CATALOG_BRAND_STATES[$brand['status']]) ?></span></td>
                <td><?= $brand['updated_at'] ? e(afSalesDate($brand['updated_at'])) : '—' ?></td>
                <td><a href="<?= e($self.'&edytuj='.$brand['slug'].'#edytor-producenta') ?>">Edytuj</a></td>
            </tr>
        <?php endforeach; if (!$listing['rows']): ?><tr><td colspan="7">Brak producentów dla wybranych filtrów.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php afSalesPageLinks('producenci',$listing['page'],$listing['page'] < $listing['pages'],
    ['q'=>$listing['q'],'status'=>$listing['state'],'sort'=>$listing['sort']]); ?>
<?php if ($entry || isset($_GET['nowy'])): ?>
    <form id="edytor-producenta" class="admin-section af-list-heading" method="post" action="<?= e($self.($entry?'&edytuj='.$filter:'&nowy=1')) ?>">
        <?php adminToken('brand-save'); ?>
        <h3><?= $entry?'Edycja producenta':'Nowy producent' ?></h3>
        <div class="admin-grid">
            <?php if ($entry): ?><input type="hidden" name="slug" value="<?= e($entry['slug']) ?>">
            <?php else: ?><input type="hidden" name="new_brand" value="1"><?php adminField('Identyfikator URL','slug','','text',true,65); endif;
            adminField('Nazwa producenta','name',$entry['name']??'','text',true,100);
            adminField('Strona producenta HTTPS','website',$entry['website']??'','url',false,254);
            adminField('Informacje i źródła','notes',$entry['notes']??'','textarea',false,300);
            adminField('Adres logo z biblioteki mediów','brand_logo',$metadata['logo'],'text',false,125); ?>
            <label class="catalog-compare"><input type="checkbox" name="logo_rights" value="1"> Mam prawo użyć nowo wybranego logo</label>
        </div>
        <button class="button">Zapisz producenta</button>
    </form>
    <?php if ($entry): ?>
        <form class="af-actions" method="post" action="<?= e($self.'&edytuj='.$filter) ?>">
            <?php adminToken('brand-status'); ?>
            <input type="hidden" name="slug" value="<?= e($filter) ?>">
            <?php if ($metadata['status'] === 'archived'): ?>
                <button class="af-quiet" name="brand_status" value="active" type="submit">Przywróć producenta</button>
            <?php else: ?>
                <button class="af-quiet" name="brand_status" value="archived" type="submit" data-admin-confirm="Zarchiwizować producenta? Przypisane produkty zachowają dotychczasowe dane.">Archiwizuj producenta</button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
<?php endif; ?>
