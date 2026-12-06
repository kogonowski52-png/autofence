<?php
require_once __DIR__.'/catalog-admin-forms.php';
$store=$catalogAdmin['store'];$module=$catalogAdmin['module'];$db=$store->db;
$self='/administracja?modul='.$module;$categories=$store->categories();$brands=$store->brands();
$filter=catalogKey($_GET['edytuj']??'');
?>
<div class="wrap catalog-container admin-layout">
    <?php if (!empty($salesEnabled)): require_once __DIR__.'/sales/components.php'; afSalesNav($module,$admin['versions'],$admin['access']); else: ?><aside class="admin-sidebar">
        <nav aria-label="Zarządzanie AutoFence">
            <?php foreach (CATALOG_ADMIN_MODULES as $key=>$label): ?><a href="/administracja?modul=<?= e($key) ?>" <?= $module===$key?'aria-current="page"':'' ?>><?= e($label) ?></a><?php endforeach; ?>
        </nav>
        <form action="/administracja" method="post"><?php adminToken('logout'); ?><button class="button" type="submit">Wyloguj</button></form>
    </aside><?php endif; ?>
    <section class="tool-card admin-module">
        <h2><?= e(CATALOG_ADMIN_MODULES[$module]) ?></h2>
        <?php if ($catalogAdmin['message']): ?><p class="notice" role="status"><?= e($catalogAdmin['message']) ?></p><?php endif; ?>
        <?php if ($catalogAdmin['error']): ?><p class="notice notice-error" role="alert"><?= e($catalogAdmin['error']) ?></p><?php endif; ?>
        <?php if ($module==='dashboard'): ?>
            <div class="planner-metrics">
                <?php foreach (['af_catalog_products'=>'Produkty','af_catalog_variants'=>'Warianty','af_catalog_categories'=>'Kategorie','af_catalog_brands'=>'Producenci'] as $table=>$label): ?>
                    <div><strong><?= (int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn() ?></strong><span><?= e($label) ?></span></div>
                <?php endforeach; ?>
            </div>
            <h3>Ostatnie zmiany</h3>
            <div class="table-scroll admin-audit"><table><thead><tr><th>Data UTC</th><th>Autor</th><th>Zmiana</th><th>Pozycja</th></tr></thead><tbody>
                <?php foreach ($db->query('SELECT * FROM af_catalog_audit ORDER BY id DESC LIMIT 50') as $log): ?><tr><td><?= e($log['created_at']) ?></td><td><?= (int)$log['actor'] ?></td><td><?= e($log['action_name']) ?></td><td><?= e($log['subject']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php elseif (in_array($module,['produkty','zestawy','uslugi'],true)):
            $editing=$filter?$store->product($filter,true):null;
            $rows=catalogAdminListing($store,$module,$_GET);
            ?>
            <form method="get" class="admin-controls"><input type="hidden" name="modul" value="<?= e($module) ?>">
                <label>Szukaj <input name="q" type="search" value="<?= e($rows['q']) ?>"></label>
                <label>Status <select name="status"><?php optionList([''=>'Wszystkie']+CATALOG_STATUSES,$_GET['status']??''); ?></select></label>
                <button class="studio-button" type="submit">Szukaj</button> <a class="button" href="<?= e($self.'&nowy=1') ?>#edytor">Dodaj pozycję</a>
            </form>
            <form method="post" action="<?= e($self.'&'.http_build_query(['q'=>$rows['q'],'status'=>catalogKey($_GET['status']??''),'strona'=>$rows['page']])) ?>">
                <?php adminToken('product-publish-batch'); ?>
                <div class="table-scroll"><table><thead><tr><th scope="col">Publikuj</th><th>SKU</th><th>Nazwa</th><th>Kategoria</th><th>Status</th><th>Cena netto</th><th>Edycja</th></tr></thead><tbody>
                <?php $ready = false; foreach ($rows['rows'] as $p): $publish = catalogProductPublication($p,$store); $ready = $ready || $publish; ?>
                    <tr><td><?php if ($publish): ?><input type="checkbox" name="publish[]" aria-label="<?= e('Opublikuj '.$p['name']) ?>" value="<?= e(publicationSelection('product',$p['sku'],$p)) ?>"><?php endif; ?></td>
                        <td><?= e($p['sku']) ?></td>
                        <td><?= e($p['name']) ?>
                            <?php if ($publish): ?><details><summary>Podgląd przed publikacją</summary>
                                <p><?= e($p['intro']) ?></p><p><?= nl2br(e($p['description'])) ?></p>
                                <p>Producent <?= e($brands[$p['brand']]['name'] ?? $p['brand']) ?></p>
                                <?php $image = catalogImage(catalogData($p['gallery'])[0] ?? null); if ($image): ?>
                                    <img src="<?= e($image) ?>" alt="" width="120" loading="lazy">
                                <?php endif; ?>
                                <p>Robocizna netto <?= $p['labor_net']===null?'według wyceny':e(money((int)$p['labor_net'])) ?></p>
                                <?php foreach (catalogData($p['spec'])['details'] ?? [] as $label=>$value): ?>
                                    <p><?= e($label) ?> · <?= e($value) ?></p>
                                <?php endforeach; ?>
                            </details><?php endif; ?>
                        </td>
                        <td><?= e($categories[$p['category']]['label']??$p['category']) ?></td>
                        <td><?= e(CATALOG_STATUSES[$p['status']]) ?></td>
                        <td><?= $p['price_net']!==null?e(money((int)$p['price_net'])):'—' ?></td>
                        <td><a href="<?= e($self.'&edytuj='.$p['sku']) ?>#edytor">Edytuj</a> · <a href="/administracja?modul=warianty&amp;produkt=<?= e($p['sku']) ?>">Warianty</a></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
                <?php if ($ready): ?><p>Sprawdź dane w podglądzie. Publikacja zatwierdza również zapisane ceny pozycji.</p>
                    <button class="button" type="submit">Zatwierdź i opublikuj zaznaczone produkty</button>
                <?php endif; ?>
            </form>
            <?php if ($rows['pages']>1): ?><nav class="catalog-pages" aria-label="Strony panelu">
                <?php foreach (range(max(1,$rows['page']-2),min($rows['pages'],$rows['page']+2)) as $i): ?>
                    <a href="<?= e($self.'&'.http_build_query(['strona'=>$i,'q'=>$rows['q'],'status'=>catalogKey($_GET['status']??'')])) ?>" <?= $i===$rows['page']?'aria-current="page"':'' ?>><?= $i ?></a>
                <?php endforeach; ?>
            </nav><?php endif; ?>
            <?php if ($editing||isset($_GET['nowy'])):
                $row=$editing??array_replace(catalogProductDefaults(),['category'=>$module==='zestawy'||$module==='uslugi'?$module:'panelowe-3d']);
                $spec=$row['spec'];$details=[];
                foreach ($spec['details']??[] as $key=>$val) $details[]=$key.': '.$val;
                $parts=array_map(static fn($entry)=>implode('; ',$entry),$spec['parts']??[]);
                ?>
                <form id="edytor" class="admin-section" action="<?= e($self.($editing?'&edytuj='.$row['sku']:'&nowy=1')) ?>#edytor" method="post">
                    <h3><?= $editing?'Edycja produktu':'Nowy produkt' ?></h3><?php adminToken('product-save'); ?>
                    <div class="admin-grid">
                        <?php if ($editing): ?><input type="hidden" name="sku" value="<?= e($row['sku']) ?>"><p>Kod <strong><?= e($row['sku']) ?></strong></p><?php else: adminField('Kod SKU','sku','','text',true,65);endif;
                        adminField('Adres produktu (slug)','slug',$row['slug'],'text',true,90);
                        adminField('Nazwa','name',$row['name'],'text',true,150);
                        adminSelect('Status','status',CATALOG_STATUSES,$row['status']);
                        adminSelect('Kategoria','category',array_column($categories,'label','slug'),$row['category']);
                        adminSelect('Producent','brand',array_column($brands,'name','slug'),$row['brand']);
                        adminField('Krótki opis','intro',$row['intro'],'textarea',true,300);
                        adminField('Opis produktu','description',$row['description'],'textarea',false,12000);
                        adminField('Materiał','material',$row['material']);adminField('Zastosowanie','usage_text',$row['usage_text']);
                        adminSelect('Prywatność','privacy',[''=>'Nie dotyczy']+CATALOG_PRIVACY,$row['privacy']);
                        adminSelect('Jednostka ceny','unit',CATALOG_UNITS,$row['unit']);
                        adminMoneyField('Cena netto (PLN)','price_net',$row['price_net']);adminMoneyField('Montaż netto (PLN)','labor_net',$row['labor_net']);
                        ?>
                        <label class="admin-field"><span><input name="approved" value="1" type="checkbox" <?= $row['approved']?'checked':'' ?>> Zatwierdzam ceny do publikacji</span></label>
                        <?php adminField('Kolejność (mniejsza liczba wyżej)','sort_order',$row['sort_order'],'number');
                        adminField('Tytuł SEO','seo_title',$row['seo_title']);adminField('Opis SEO','seo_description',$row['seo_description'],'textarea',false,300);
                        adminField('Dokumentacja HTTPS','document_url',$row['document_url'],'url',false,400);
                        adminField('Galeria · jeden adres zdjęcia w wierszu, główne jako pierwsze','gallery',implode("\n",$row['gallery']),'textarea',false,2400);
                        adminField('Pasujące akcesoria · kody SKU','compatible',implode("\n",$spec['compatible']??[]),'textarea',false,1200);
                        adminField('Dodatkowe parametry · Nazwa: wartość','details',implode("\n",$details),'textarea',false,4000);
                        adminSelect('Narzędzie','tool',['item'=>'Pozycja do koszyka','studio'=>'Konfigurator 3D','planner'=>'Planer działki','basket'=>'Zestaw w koszyku'],$spec['tool']??'item');
                        adminSelect('Typ pozycji','kind',['item'=>'Produkt','service'=>'Usługa','fence'=>'Ogrodzenie lub przęsło','sliding'=>'Brama przesuwna','swing'=>'Brama dwuskrzydłowa','wicket'=>'Furtka','kit'=>'Gotowy zestaw'],$spec['kind']??($module==='uslugi'?'service':'item'));
                        adminSelect('Szablon działki','preset',[''=>'Działka startowa','joniec-front'=>'Front JONIEC i boki panelowe'],$spec['preset']??'');
                        adminField('Elementy zestawu koszyka · SKU; ilość','parts',implode("\n",$parts),'textarea',false,3000);
                        adminParams($spec,$pricing); ?>
                    </div>
                    <button class="button" type="submit">Zapisz produkt</button>
                    <?php if ($editing): ?><a href="<?= e(catalogUrl($row)) ?>" class="text-link">Karta produktu</a><?php endif; ?>
                </form>
            <?php endif; ?>
        <?php elseif ($module==='warianty'):
            $parent=catalogKey($_GET['produkt']??'');$parentProduct=$parent?$store->product($parent,true):null;
            ?>
            <form class="admin-controls" method="get"><input type="hidden" name="modul" value="warianty"><label>SKU produktu <input type="text" name="produkt" value="<?= e($parent) ?>" required></label><button class="button">Otwórz warianty</button></form>
            <?php if ($parentProduct): $variants=$store->variants($parent);$row=$variants[$filter]??catalogVariantDefaults(); ?>
                <h3><?= e($parentProduct['name']) ?></h3>
                <div class="table-scroll"><table><thead><tr><th>Kod SKU</th><th>Nazwa</th><th>Cena netto</th><th></th></tr></thead><tbody>
                    <?php foreach ($variants as $v): ?><tr><td><?= e($v['sku']) ?></td><td><?= e($v['label']) ?></td><td><?= $v['price_net']!==null?e(money($v['price_net'])):'Z produktu' ?></td><td><a href="<?= e($self.'&produkt='.$parent.'&edytuj='.$v['sku']) ?>#wariant-edytor">Edytuj</a></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <form id="wariant-edytor" class="admin-section" method="post" action="<?= e($self.'&produkt='.$parent.($filter?'&edytuj='.$filter:'')) ?>">
                    <?php adminToken('variant-save'); ?><input type="hidden" name="product_sku" value="<?= e($parent) ?>">
                    <h3><?= $filter?'Edycja wariantu':'Dodaj wariant' ?></h3><div class="admin-grid">
                        <?php adminField('Kod wariantu','sku',$row['sku'],'text',true,65);adminField('Nazwa wariantu','label',$row['label'],'text',true,130);
                        adminMoneyField('Cena netto (PLN)','price_net',$row['price_net']);adminMoneyField('Montaż netto (PLN)','labor_net',$row['labor_net']);
                        adminField('Kolejność','sort_order',$row['sort_order'],'number');adminParams($row['spec'],$pricing,true); ?>
                    </div><button class="button">Zapisz wariant</button>
                </form>
            <?php endif; ?>
        <?php elseif ($module==='kategorie'||$module==='producenci'):
            $isCategory=$module==='kategorie'; $collection=$isCategory?$categories:$brands; $entry=$collection[$filter]??[];
            ?>
            <div class="catalog-categories" aria-label="Pozycje do edycji"><?php foreach ($collection as $key=>$row): ?><a class="<?= $filter===$key?'current':'' ?>" href="<?= e($self.'&edytuj='.$key) ?>"><?= e($row[$isCategory?'label':'name']) ?></a><?php endforeach; ?><a href="<?= e($self) ?>">Dodaj nową</a></div>
            <form class="admin-section" method="post" action="<?= e($self.($filter?'&edytuj='.$filter:'')) ?>">
                <?php adminToken($isCategory?'category-save':'brand-save'); ?>
                <div class="admin-grid">
                    <?php adminField('Identyfikator URL','slug',$entry['slug']??'','text',true,65);
                    if ($isCategory) {
                        adminField('Nazwa','label',$entry['label']??'','text',true,100);
                        adminField('Dział','section',$entry['section']??'','text',true,60);
                        adminField('Opis kategorii','description',$entry['description']??'','textarea',true,2600);
                        adminField('Pytanie FAQ','question',$entry['question']??'');adminField('Odpowiedź FAQ','answer',$entry['answer']??'','textarea',false,3000);
                        adminSelect('Typ do konfiguratora','family',[''=>'Bez przypisania']+array_map(static fn($r)=>$r[0],$pricing['types']),$entry['family']??'');
                        adminField('Motyw lokalnego zdjęcia (np. product-panel)','image',$entry['image']??'');adminField('Kolejność','sort_order',$entry['sort_order']??100,'number');
                    } else {
                        adminField('Nazwa producenta','name',$entry['name']??'','text',true,100);
                        adminField('Strona producenta HTTPS','website',$entry['website']??'','url',false,254);
                        adminField('Informacje i źródła','notes',$entry['notes']??'','textarea',false,300);
                    } ?>
                </div><button class="button">Zapisz <?= $isCategory?'kategorię':'producenta' ?></button>
            </form>
        <?php elseif ($module==='ceny'):
            $rates=catalogRatePaths($pricing);
            $selectedRate=is_string($_GET['stawka']??null)&&isset($rates[$_GET['stawka']])?$_GET['stawka']:array_key_first($rates);
            ?>
            <form method="post" action="<?= e($self) ?>" class="admin-section">
                <?php adminToken('rate-save'); ?><h3>Centralny cennik</h3><p class="admin-help">Kwoty podawaj w PLN. Zmiana trafia do kolejnych kosztorysów, a zapisane oferty zachowują dotychczasowe wartości.</p>
                <label class="admin-field">Stawka<select name="rate_key" id="admin-rate-key"><?php foreach ($rates as $key=>$value):
                    $unit=catalogRateUnit($key);$amount=$unit==='cents'?number_format($value/100,2,'.',''):$value; ?>
                    <option value="<?= e($key) ?>" data-unit="<?= e($unit) ?>" data-value="<?= $amount ?>" <?= $key===$selectedRate?'selected':'' ?>><?= e(catalogRateName($key,$pricing)) ?></option>
                <?php endforeach; ?></select></label>
                <?php $unit=catalogRateUnit($selectedRate);$value=$unit==='cents'?number_format($rates[$selectedRate]/100,2,'.',''):$rates[$selectedRate]; ?>
                <label class="admin-field"><span id="admin-rate-unit"><?= $unit==='percent'?'Stawka (%)':'Wartość w PLN' ?></span>
                    <input type="number" name="amount" step="<?= $unit==='cents'?'0.01':'1' ?>" min="0" value="<?= $value ?>" required>
                </label>
                <button class="button">Zapisz stawkę</button>
            </form>
            <h3>Historia cen</h3><div class="table-scroll admin-audit"><table><thead><tr><th>Data UTC</th><th>Pozycja</th><th>Przed</th><th>Po</th></tr></thead><tbody>
                <?php foreach ($db->query('SELECT * FROM af_catalog_price_history ORDER BY id DESC LIMIT 60') as $log): ?><tr><td><?= e($log['created_at']) ?></td><td><?= e($log['subject']) ?></td><td><?= e($log['old_value']??'—') ?></td><td><?= e($log['new_value']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php elseif ($module==='galerie'): ?>
            <form class="admin-section" method="post" enctype="multipart/form-data" action="<?= e($self) ?>"><?php adminToken('media-upload'); ?>
                <div class="admin-grid"><label class="admin-field">Zdjęcie JPG, PNG lub WebP<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
                    <?php adminField('Tekst alternatywny','alt_text','','text',true,220); ?></div><button class="button">Wgraj zdjęcie</button>
            </form>
            <p class="admin-help">Skopiuj adres pod zdjęciem do galerii produktu lub realizacji. Pierwszy adres jest zdjęciem głównym. Zmień kolejność, przesuwając wiersze.</p>
            <div class="admin-media-grid"><?php foreach ($db->query('SELECT * FROM af_catalog_media ORDER BY created_at DESC LIMIT 80') as $media): $url='/media/'.$media['id']; ?>
                <form method="post" action="<?= e($self) ?>" class="admin-section"><?php adminToken('media-alt'); ?><input type="hidden" name="id" value="<?= e($media['id']) ?>">
                    <a href="<?= e($url) ?>"><img src="<?= e($url) ?>/miniatura" alt="<?= e($media['alt_text']) ?>" loading="lazy"></a>
                    <button class="studio-button" type="button" data-copy-media="<?= e($url) ?>">Skopiuj adres</button><input value="<?= e($url) ?>" readonly aria-label="Adres zdjęcia">
                    <?php adminField('Tekst ALT','alt_text',$media['alt_text'],'text',false,220); ?><button class="studio-button">Zapisz ALT</button>
                </form>
            <?php endforeach; ?></div>
        <?php elseif ($module==='realizacje'): $entry=$projects[$filter]??[]; ?>
            <div class="catalog-categories"><?php foreach ($projects as $slug=>$projectOption): ?><a class="<?= $slug===$filter?'current':'' ?>" href="<?= e($self.'&edytuj='.$slug) ?>"><?= e($projectOption['title']) ?></a><?php endforeach; ?><a href="<?= e($self) ?>">Dodaj realizację</a></div>
            <form class="admin-section" method="post" action="<?= e($self.($filter?'&edytuj='.$filter:'')) ?>"><?php adminToken('project-save'); ?><div class="admin-grid">
                <?php adminField('Identyfikator URL','slug',$filter,'text',true,90);adminField('Tytuł realizacji','title',$entry['title']??'','text',true);
                adminField('Opis','description',$entry['description']??'','textarea',false,3000);adminField('Galeria · jeden adres zdjęcia w wierszu','photos',implode("\n",$entry['photos']??[]),'textarea',false,2400);
                adminSelect('Kategoria','category',['palisadowe'=>'Palisadowe','zaluzjowe'=>'Żaluzjowe','murowane'=>'Murowane'],$entry['category']??'palisadowe');
                adminSelect('Usługa','service',['ogrodzenie'=>'Ogrodzenie','brama'=>'Brama','furtka'=>'Furtka','wideodomofon'=>'Wideodomofon'],$entry['service']??'ogrodzenie');
                adminSelect('Technologia','kind',array_map(static fn($r)=>$r[0],$pricing['types']),$entry['kind']??'grzebieniowe');
                adminSelect('Status','status',['draft'=>'Szkic','review'=>'Do weryfikacji','published'=>'Opublikowana','archived'=>'Archiwalna'],$entry['status']??($entry?'published':'draft'));
                adminSelect('Potwierdzona miejscowość','town',[''=>'Bez miejscowości']+array_column($towns,'name','slug'),$entry['town']??'');
                adminField('Materiały','materials',$entry['materials']??'','text',false,150);
                adminField('Kolor','color',$entry['color']??'','text',false,150);
                adminField('Rodzaj bramy','gate',$entry['gate']??'','text',false,150);
                adminField('Automatyka','automation',$entry['automation']??'','text',false,150); ?>
                <label class="catalog-compare"><input type="checkbox" name="locality_ok" value="1" <?= !empty($entry['locality_ok'])?'checked':'' ?>> Właściciel zgodził się na podanie samej miejscowości</label>
            </div><button class="button">Zapisz realizację</button></form>
        <?php elseif ($module==='seo'):
            $choices=$store->options('site:seo:');$seoPath=is_string($_GET['adres']??null)?$_GET['adres']:'/katalog';$seo=$choices['site:seo:'.$seoPath]??[];
            ?>
            <p>Indywidualne metadane produktu zapisuje się na jego karcie w module Produkty.</p>
            <div class="catalog-categories"><?php foreach ($choices as $key=>$old): $url=substr($key,9); ?><a href="<?= e($self.'&adres='.rawurlencode($url)) ?>"><?= e($url) ?></a><?php endforeach; ?></div>
            <form class="admin-section" action="<?= e($self) ?>" method="post"><?php adminToken('seo-save'); ?><div class="admin-grid">
                <?php adminField('Adres strony','path',$seoPath,'text',true,160);adminField('Tytuł SEO','title',$seo['title']??'', 'text',false,140);adminField('Opis SEO','description',$seo['description']??'','textarea',false,300); ?>
            </div><button class="button">Zapisz metadane</button></form>
        <?php elseif ($module==='ustawienia'): ?>
            <form class="admin-section" action="<?= e($self) ?>" method="post"><?php adminToken('settings-save'); ?>
                <h3>Dane firmy</h3>
                <div class="admin-grid">
                    <?php adminField('Nazwa firmy','company_name',$config['company_name'],'text',true,100);
                    adminField('Telefon','phone',$config['phone'],'tel',true,32);
                    adminField('E-mail','email',$config['email'],'email',true,254); ?>
                    <label class="admin-field">Promień obsługi z Łomży (km)<input type="number" name="service_radius" min="1" max="300" required value="<?= (int)$config['service_radius'] ?>"></label>
                </div>
                <h3>Widget kontaktowy</h3>
                <div class="admin-grid">
                    <?php adminField('Etykieta','contact_widget_label',$config['contact_widget_label'],'text',true,45); ?>
                    <label class="catalog-compare"><input type="checkbox" name="contact_widget" value="1" <?= $config['contact_widget']?'checked':'' ?>> Włącz widget</label>
                    <label class="catalog-compare"><input type="checkbox" name="contact_widget_actions" value="1" <?= $config['contact_widget_actions']?'checked':'' ?>> Pokaż rozwijane opcje wyceny i e-maila</label>
                </div>
                <button class="button">Zapisz ustawienia</button>
            </form>
        <?php elseif ($module==='import'): $stage=$_SESSION['catalog_import']??null; ?>
            <div class="admin-controls"><a class="button outline" href="<?= e($self.'&export=1') ?>">Eksportuj katalog CSV</a></div>
            <form class="admin-section" action="<?= e($self) ?>" method="post" enctype="multipart/form-data"><?php adminToken('csv-preview'); ?>
                <label class="admin-field">Plik CSV <input type="file" name="csv" accept=".csv,text/csv" required></label>
                <p class="admin-help">Format jak w eksporcie, rozdzielany średnikami, do 6 MB. Istniejący SKU aktualizuje pozycję.</p><button class="button">Sprawdź plik przed importem</button>
            </form>
            <?php if ($stage): ?><div class="admin-section"><h3>Raport CSV</h3><p>Pozycje w pliku <?= (int)$stage['total'] ?> · sprawdzone <?= count($stage['invalid']) ?> z błędami · zapisane <?= (int)$stage['saved'] ?> · przetworzone <?= (int)$stage['done'] ?></p>
                <div class="table-scroll"><table><thead><tr><th>SKU</th><th>Nazwa</th><th>Operacja</th></tr></thead><tbody>
                    <?php foreach ($stage['samples'] as $v): ?><tr><td><?= e($v['sku']) ?></td><td><?= e($v['name']) ?></td><td><?= e($v['mode']) ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <?php if ($stage['errors']): ?><ul><?php foreach ($stage['errors'] as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
                <?php if (!$stage['finished']): ?><form action="<?= e($self) ?>" method="post"><?php adminToken('csv-batch'); ?><button class="button">Zapisz następną partię (do 25 wierszy)</button></form><?php else: ?><p>Import zakończony. Odrzucone pozycje: <?= (int)$stage['failed'] ?>.</p><?php endif; ?>
            </div><?php endif; ?>
        <?php else: ?>
            <p>Wersje zainstalowane <?= e(implode(', ',$admin['versions'])) ?>.</p>
            <form action="/administracja?modul=migracje" method="post"><?php adminToken('migrate'); ?><button class="button">Zastosuj oczekujące migracje</button></form>
        <?php endif; ?>
    </section>
</div>
