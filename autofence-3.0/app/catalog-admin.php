<?php
declare(strict_types=1);

require_once __DIR__.'/catalog-import.php';
require_once __DIR__.'/company.php';
require_once __DIR__.'/publication.php';

const CATALOG_ADMIN_MODULES=['dashboard'=>'Pulpit','produkty'=>'Produkty','kategorie'=>'Kategorie','producenci'=>'Producenci',
    'warianty'=>'Warianty','ceny'=>'Ceny i historia','galerie'=>'Galerie i media','realizacje'=>'Realizacje','zestawy'=>'Zestawy',
    'uslugi'=>'Usługi','seo'=>'SEO','import'=>'Import i eksport','ustawienia'=>'Ustawienia strony','migracje'=>'Migracje'];

function catalogAudit(PDO $db,string $action,string $subject): void
{
    $db->prepare('INSERT INTO af_catalog_audit(actor,action_name,subject) VALUES (?,?,?)')->execute([(int)$_SESSION['af_admin'],$action,$subject]);
}

function catalogPriceHistory(PDO $db,string $subject,mixed $before,mixed $after): void
{
    if ($before===$after) return;
    $db->prepare('INSERT INTO af_catalog_price_history(subject,old_value,new_value,actor) VALUES (?,?,?,?)')->execute([
        $subject,$before===null?null:json_encode($before,JSON_THROW_ON_ERROR),json_encode($after,JSON_THROW_ON_ERROR),(int)$_SESSION['af_admin'],
    ]);
}

function catalogPersist(PDO $db,string $table,string $field,array $row): ?array
{
    // Table and column names are supplied by the application's schemas, never by submitted fields.
    $id=$row[$field];
    $query=$db->prepare("SELECT * FROM $table WHERE $field=? FOR UPDATE");
    $query->execute([$id]);
    $existing=$query->fetch(PDO::FETCH_ASSOC)?:null;
    if ($existing) {
        unset($row[$field]);
        $assignments=implode(',',array_map(static fn($key)=>"$key=?",array_keys($row)));
        $db->prepare("UPDATE $table SET $assignments WHERE $field=?")->execute([...array_values($row),$id]);
    } else {
        $names=implode(',',array_keys($row));
        $params=implode(',',array_fill(0,count($row),'?'));
        $db->prepare("INSERT INTO $table ($names) VALUES ($params)")->execute(array_values($row));
    }
    return $existing;
}

function catalogHttps(string $url): string
{
    if ($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||parse_url($url,PHP_URL_USER)!==null)) {
        throw new DomainException('Podaj pełny adres HTTPS.');
    }
    return $url;
}

function catalogRequireKey(array $row,string $name,int $limit=65): string
{
    $value=catalogKey($row[$name]??null,$limit);
    if (!$value) throw new DomainException('Uzupełnij poprawny identyfikator w polu '.$name.'.');
    return $value;
}

function catalogIntField(mixed $value,int $min,int $max): int
{
    $number=filter_var($value,FILTER_VALIDATE_INT);
    if ($number===false||$number<$min||$number>$max) throw new DomainException('Wartość liczbowa jest poza dopuszczalnym zakresem.');
    return $number;
}

function catalogGalleryInput(mixed $raw,?PDO $db=null): array
{
    if (is_string($raw)) $raw=preg_split('/\R/u',trim($raw),-1,PREG_SPLIT_NO_EMPTY);
    if (!is_array($raw)||count($raw)>16) throw new DomainException('Galeria mieści do 16 zdjęć.');
    $out=[];
    foreach ($raw as $part) {
        $photo=catalogImage(is_string($part)?trim($part):'');
        if ($photo==='') throw new DomainException('Dodaj lokalne zdjęcie z biblioteki mediów lub istniejących realizacji.');
        if ($db&&str_starts_with($photo,'/media/')) {
            $statement=$db->prepare('SELECT id FROM af_catalog_media WHERE id=?');$statement->execute([substr($photo,7)]);
            if (!$statement->fetchColumn()) throw new DomainException('Nie znaleziono zdjęcia w bibliotece mediów.');
        }
        $out[]=$photo;
    }
    return array_values(array_unique($out));
}

function catalogParamKeys(): array
{
    return ['type','model','length','height','color','module','post','foundation','base_height','profile','spacing','labor','sliding','swing',
        'wicket','wicket_width','motor','gate_position','wicket_position','slide_direction','swing_direction','wicket_direction','intercom',
        'path_mode','plot_width','plot_depth','basis','j_system','j_post_sku','j_base_sku','j_base_layers','j_infill','j_masonry_color','j_cap_color',
        'j_post_layers','j_intercom','j_letterbox','j_lighting','c_w','c_d','c_spacing','c_rail','c_post'];
}

function catalogCheckedSpec(array $spec,array $pricing,bool $variant=false): array
{
    $params=$spec['params']??[];
    if (!is_array($params)) throw new DomainException('Parametry wariantu muszą mieć poprawną strukturę.');
    $safe=[];
    foreach (array_intersect_key($params,array_flip(catalogParamKeys())) as $name=>$value) {
        if ((!is_string($value)&&!is_int($value))||strlen((string)$value)>64) throw new DomainException('Nieprawidłowa wartość parametru '.$name.'.');
        if ($value!=='') $safe[$name]=$value;
    }
    if ($variant) return ['params'=>$safe];
    $tool=$spec['tool']??'item';
    $kind=$spec['kind']??'item';
    $toolKinds=['item'=>['item','service'],'studio'=>['fence','sliding','swing','wicket','kit'],'planner'=>['kit'],'basket'=>['kit']];
    if (!is_string($tool)||!isset($toolKinds[$tool])||!in_array($kind,$toolKinds[$tool],true)) throw new DomainException('Wybierz pasujące narzędzie i typ produktu.');
    $out=['tool'=>$tool,'kind'=>$kind];
    if ($tool==='studio') {
        if (!fenceConfiguration($safe+['advanced'=>'1','length'=>'16'],$pricing)) throw new DomainException('Parametry produktu nie tworzą poprawnego projektu 3D.');
        $key=$kind==='wicket'?'wicket':$kind;
        if (in_array($kind,['wicket','swing','sliding'],true)&&empty($safe[$key])) throw new DomainException('Wybierz szerokość właściwego otworu.');
        $out['params']=$safe;
    }
    if ($tool==='planner') $out['preset']=($spec['preset']??'')==='joniec-front'?'joniec-front':'';
    if ($tool==='basket') {
        if (!is_array($spec['parts']??null)||count($spec['parts'])<1||count($spec['parts'])>30) throw new DomainException('Zestaw powinien zawierać od 1 do 30 pozycji.');
        foreach ($spec['parts'] as $part) {
            if (!is_array($part)||!catalogKey($part[0]??null,65)) throw new DomainException('Sprawdź kody produktów zestawu.');
            $out['parts'][]=[$part[0],catalogIntField($part[1]??null,1,1000)];
        }
    }
    if (is_array($spec['details']??null)) {
        foreach (array_slice($spec['details'],0,24,true) as $key=>$value) {
            if (is_string($key)&&is_string($value)&&strlen($key)<=100&&strlen($value)<=200) $out['details'][$key]=$value;
        }
    }
    $installation = catalogText($spec,'installation',2000);
    if ($installation !== '') $out['installation'] = $installation;
    if (is_array($spec['faqs'] ?? null)) {
        foreach (array_slice($spec['faqs'],0,8,true) as $question=>$answer) {
            if (is_string($question) && strlen($question) <= 180 && is_string($answer) && strlen($answer) <= 1200) {
                $out['faqs'][$question] = $answer;
            }
        }
    }
    if (isset($spec['compatible'])) {
        if (!is_array($spec['compatible'])||count($spec['compatible'])>12) throw new DomainException('Przypisz do 12 powiązanych akcesoriów.');
        foreach ($spec['compatible'] as $sku) {
            if (!catalogKey($sku,65)) throw new DomainException('Sprawdź SKU akcesorium.');
            $out['compatible'][]=$sku;
        }
        $out['compatible']??=[];
    }
    $allowedRates=catalogRatePaths($pricing);
    foreach (['rate','labor_rate'] as $key) {
        $path=$spec[$key]??null;
        if (is_string($path)&&array_key_exists($path,$allowedRates)) {
            $out[$key]=$path;
            $out[$key.'_factor']=catalogIntField($spec[$key.'_factor']??1,1,1000);
            if ($key==='rate') $out['base_rate']=$allowedRates[$path];
        }
    }
    return $out;
}

function catalogSaveProduct(CatalogStore $catalog,array $raw,array $pricing,array $config = []): array
{
    $row=catalogProductDefaults();
    foreach (['name'=>150,'intro'=>300,'description'=>12000,'material'=>100,'usage_text'=>160,'seo_title'=>140,'seo_description'=>300] as $field=>$limit) {
        $row[$field]=catalogText($raw,$field,$limit);
    }
    if ($row['name']===''||$row['intro']==='') throw new DomainException('Podaj nazwę i krótki opis produktu.');
    foreach (['sku'=>65,'slug'=>90,'category'=>80,'brand'=>65] as $key=>$limit) $row[$key]=catalogRequireKey($raw,$key,$limit);
    if (!isset($catalog->categories()[$row['category']],$catalog->brands()[$row['brand']])) throw new DomainException('Wybierz kategorię i producenta.');
    foreach (['status'=>CATALOG_STATUSES,'unit'=>CATALOG_UNITS,'privacy'=>[''=>'']+CATALOG_PRIVACY] as $field=>$choices) {
        $value=$raw[$field]??$row[$field];
        if (!allowedKey($value,$choices)) throw new DomainException('Wybierz poprawną wartość pola '.$field.'.');
        $row[$field]=$value;
    }
    $spec=catalogCheckedSpec(is_array($raw['spec']??null)?$raw['spec']:[], $pricing);
    $params=$spec['params']??[];
    $row['height_mm']=catalogIntField($raw['height_mm']??($params['height']??0)*10,0,5000);
    $row['color']=catalogText($raw,'color',12)?:((string)($params['color']??''));
    if ($row['color']!==''&&!preg_match('/\A[0-9]{4}\z/',$row['color'])) throw new DomainException('Kolor RAL musi mieć cztery cyfry.');
    $row['price_net']=catalogMoneyInput($raw['price_net']??null);
    $row['labor_net']=catalogMoneyInput($raw['labor_net']??null);
    $row['approved']=(int)(($raw['approved']??'')==='1');
    $row['sort_order']=catalogIntField($raw['sort_order']??100,0,5000);
    $row['document_url']=catalogHttps(catalogText($raw,'document_url',400));
    $row['gallery']=json_encode(catalogGalleryInput($raw['gallery']??[],$catalog->db),JSON_THROW_ON_ERROR);
    $row['spec']=json_encode($spec,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $peek=$catalog->db->prepare('SELECT sku FROM af_catalog_products WHERE slug=?');$peek->execute([$row['slug']]);
    $same=$peek->fetchColumn();
    if ($same&&strcasecmp($same,$row['sku'])!==0) throw new DomainException('Ten adres URL jest już zajęty przez inny produkt.');
    if ($row['status'] === 'published' && $row['approved'] && isset($config['seo_quality_corpus'])) {
        if (!seoProductEligible(array_replace($row,['spec'=>$spec,'gallery'=>catalogData($row['gallery'])]),$catalog)) {
            throw new DomainException('Zatwierdzony produkt wymaga opisu, specyfikacji i dostępnego zdjęcia.');
        }
        seoQualityAssert($config,catalogUrl($row),seoQualityProduct($row));
    }
    $before=catalogPersist($catalog->db,'af_catalog_products','sku',$row);
    $chain=static fn(array $p): array => ['price_net'=>$p['price_net']===null?null:(int)$p['price_net'],
        'labor_net'=>$p['labor_net']===null?null:(int)$p['labor_net'],'approved'=>(int)$p['approved']];
    catalogPriceHistory($catalog->db,$row['sku'],$before?$chain($before):null,$chain($row));
    catalogAudit($catalog->db,$before?'Edycja produktu':'Nowy produkt',$row['sku']);
    return $row;
}

function catalogSaveVariant(CatalogStore $catalog,array $raw,array $pricing): array
{
    $sku=catalogRequireKey($raw,'sku');$parent=catalogRequireKey($raw,'product_sku');
    $product=$catalog->product($parent,true);
    if (!$product) throw new DomainException('Wybierz istniejący produkt dla wariantu.');
    $query=$catalog->db->prepare('SELECT product_sku FROM af_catalog_variants WHERE sku=?');$query->execute([$sku]);
    $current=$query->fetchColumn();
    if ($current&&strcasecmp($current,$parent)!==0) throw new DomainException('Kod wariantu jest już przypisany do innego produktu.');
    $label=catalogText($raw,'label',130);
    if (!$label) throw new DomainException('Podaj nazwę wariantu.');
    $spec=catalogCheckedSpec(is_array($raw['spec']??null)?$raw['spec']:[],$pricing,true);
    $spec['params']=array_intersect_key($spec['params'],array_flip(['model','height','color','module','profile','spacing','c_w','c_d','c_spacing','c_rail','c_post','j_infill','j_masonry_color']));
    $merged=array_replace_recursive($product['spec'],$spec);
    catalogCheckedSpec($merged,$pricing);
    $color=catalogText($raw,'color',12)?:((string)($spec['params']['color']??''));
    if ($color!==''&&!preg_match('/\A[0-9]{4}\z/',$color)) throw new DomainException('Kolor RAL musi mieć cztery cyfry.');
    $row=array_replace(catalogVariantDefaults(),['sku'=>$sku,'product_sku'=>$parent,'label'=>$label,
        'height_mm'=>catalogIntField($raw['height_mm']??($spec['params']['height']??0)*10,0,5000),'color'=>$color,
        'price_net'=>catalogMoneyInput($raw['price_net']??null),'labor_net'=>catalogMoneyInput($raw['labor_net']??null),
        'sort_order'=>catalogIntField($raw['sort_order']??100,0,5000),'spec'=>json_encode($spec,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    $before=catalogPersist($catalog->db,'af_catalog_variants','sku',$row);
    $values=static fn(array $r)=>[$r['price_net']===null?null:(int)$r['price_net'],$r['labor_net']===null?null:(int)$r['labor_net']];
    catalogPriceHistory($catalog->db,$sku,$before?$values($before):null,$values($row));
    catalogAudit($catalog->db,'Zapis wariantu',$sku);
    return $row;
}

function catalogProductPublication(array $row, CatalogStore $catalog): bool
{
    if (!in_array($row['status'], ['draft','published'], true) || ($row['status'] === 'published' && (int)$row['approved'])) return false;
    $row['spec'] = catalogData($row['spec']);
    $row['gallery'] = catalogData($row['gallery']);
    return seoProductEligible(array_replace($row,['status'=>'published','approved'=>1]), $catalog);
}

function catalogPublishBatch(CatalogStore $catalog, array $post,array $config = []): string
{
    $selected = publicationBatch($post['publish'] ?? null);
    $db = $catalog->db;
    foreach ($selected as $sku=>$proof) {
        $row = salesOne($db,'SELECT * FROM af_catalog_products WHERE sku=? FOR UPDATE',[$sku]);
        if (!$row || !hash_equals(publicationSelection('product',(string)$sku,$row),$proof) || !catalogProductPublication($row,$catalog)) {
            throw new DomainException('Produkt '.$sku.' zmienił się lub wymaga uzupełnienia. Sprawdź bieżący podgląd.');
        }
        if (isset($config['seo_quality_corpus'])) seoQualityAssert($config,catalogUrl($row),seoQualityProduct(array_replace($row,['status'=>'published'])));
        $prices = [
            'price_net'=>$row['price_net'] === null ? null : (int)$row['price_net'],
            'labor_net'=>$row['labor_net'] === null ? null : (int)$row['labor_net'],
        ];
        salesQuery($db,"UPDATE af_catalog_products SET status='published',approved=1 WHERE sku=?",[$sku]);
        catalogPriceHistory($db,(string)$sku,$prices+['approved'=>(int)$row['approved']],$prices+['approved'=>1]);
        catalogAudit($db,'Zbiorcza publikacja produktu',(string)$sku);
    }
    return 'Opublikowano produkty: '.count($selected).'.';
}

function catalogAdminWrite(CatalogStore $catalog,array $pricing,array $post,array $files,array $projects,array $config = []): string
{
    $db=$catalog->db;
    $action=setupText($post,'action');
    if ($action==='csv-preview') {
        catalogCsvPreview($catalog,$files['csv']??[],$pricing);
        return 'Wczytano podgląd CSV. Sprawdź raport przed zastosowaniem partii.';
    }
    if ($action==='csv-batch') {
        catalogCsvBatch($catalog,$pricing,$config);
        return 'Przetworzono kolejną partię CSV.';
    }
    if ($action==='media-upload') {
        $media=catalogUploadMedia($db,$files['photo']??[],catalogText($post,'alt_text',220));
        catalogAudit($db,'Dodanie zdjęcia',$media['id']);
        return 'Dodano zdjęcie '.$media['url'].'.';
    }
    $db->beginTransaction();
    try {
        if (isset($config['seo_quality_corpus']) && in_array($action,['product-save','product-publish-batch'],true)) seoSettingsLock($db);
        $message=match($action) {
            'product-publish-batch'=>catalogPublishBatch($catalog,$post,$config),
            'product-save'=>catalogAdminSaveForm($catalog,$pricing,$post,false,$config),
            'variant-save'=>catalogAdminSaveForm($catalog,$pricing,$post,true),
            'category-save'=>catalogAdminCategory($db,$pricing,$post),
            'brand-save'=>catalogAdminBrand($db,$post),
            'brand-status'=>catalogAdminBrandStatus($db,$post),
            'rate-save'=>catalogAdminRate($db,$pricing,$post),
            'project-save'=>catalogAdminProject($db,$projects,$pricing,$post),
            'seo-save'=>catalogAdminSEO($db,$post),
            'settings-save'=>catalogAdminSettings($db,$post),
            'media-alt'=>catalogAdminAlt($db,$post),
            default=>throw new DomainException('Nieznana operacja panelu.'),
        };
        $db->commit();
        return $message;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function catalogAdminSaveForm(CatalogStore $catalog,array $pricing,array $post,bool $variant,array $config = []): string
{
    $data=$post;
    $sku=catalogRequireKey($post,'sku');
    if ($variant) {
        $data['spec']=['params'=>$post['params']??[]];
        catalogSaveVariant($catalog,$data,$pricing);
        return 'Zapisano wariant '.$sku.'.';
    }
    $current=$catalog->product($sku,true);
    $spec=$current['spec']??[];
    $spec['tool']=setupText($post,'tool');
    $spec['kind']=setupText($post,'kind');
    $spec['params']=$post['params']??[];
    $spec['preset']=setupText($post,'preset');
    $spec['details']=[];
    foreach (preg_split('/\R/u',setupText($post,'details'),-1,PREG_SPLIT_NO_EMPTY) as $line) {
        [$key,$value]=array_pad(explode(':',$line,2),2,'');
        if (trim($key)!==''&&trim($value)!=='') $spec['details'][trim($key)]=trim($value);
    }
    if (!empty($post['compatible'])) {
        $spec['compatible']=preg_split('/[\s,;]+/',trim(setupText($post,'compatible')),-1,PREG_SPLIT_NO_EMPTY);
        foreach ($spec['compatible'] as $accessory) if (!$catalog->product($accessory,true)) throw new DomainException('Nie znaleziono akcesorium '.$accessory.'.');
    } else unset($spec['compatible']);
    $spec['installation'] = catalogText($post,'installation',2000);
    $spec['faqs'] = [];
    foreach (preg_split('/\R/u',catalogText($post,'product_faqs',3500),-1,PREG_SPLIT_NO_EMPTY) as $line) {
        [$question,$answer] = array_pad(array_map('trim',explode('|',$line,2)),2,'');
        if ($question === '' || $answer === '' || isset($spec['faqs'][$question])) throw new DomainException('Użyj formatu „Pytanie | odpowiedź”.');
        $spec['faqs'][$question] = $answer;
    }
    $spec['parts']=[];
    foreach (preg_split('/\R/u',setupText($post,'parts'),-1,PREG_SPLIT_NO_EMPTY) as $part) {
        $values=array_map('trim',explode(';',$part,2));
        if (count($values)!==2) throw new DomainException('Wpisz kod SKU i ilość oddzielone średnikiem.');
        $component=$catalog->product($values[0],true);
        if (!$component||($component['spec']['kind']??'item')==='kit') throw new DomainException('Wybierz istniejącą pozycję inną niż zestaw.');
        $spec['parts'][]=$values;
    }
    $data['spec']=$spec;
    catalogSaveProduct($catalog,$data,$pricing,$config);
    return 'Zapisano produkt '.$sku.'.';
}

function catalogAdminCategory(PDO $db,array $pricing,array $post): string
{
    $slug=catalogRequireKey($post,'slug',80);
    $row=['slug'=>$slug];
    foreach (['label'=>100,'section'=>60,'description'=>2600,'question'=>180,'answer'=>3000,'image'=>100] as $key=>$limit) $row[$key]=catalogText($post,$key,$limit);
    if (!$row['label']||!$row['section']||!$row['description']) throw new DomainException('Uzupełnij nazwę, dział i opis kategorii.');
    if ($row['image']&&!catalogImage('/assets/'.$row['image'].'-640.webp')) throw new DomainException('Wybierz istniejący motyw zdjęcia kategorii.');
    $row['family']=allowedKey($post['family']??'',[''=>'']+$pricing['types'])?$post['family']:'';
    $row['sort_order']=catalogIntField($post['sort_order']??100,0,5000);
    catalogPersist($db,'af_catalog_categories','slug',$row);
    catalogAudit($db,'Zapis kategorii',$slug);
    return 'Zapisano kategorię.';
}

const CATALOG_BRAND_STATES = ['active'=>'Aktywny','archived'=>'Archiwalny'];

function catalogBrandMetadata(PDO $db, string $slug): array
{
    $row = salesOne($db,'SELECT value_json FROM af_catalog_options WHERE option_key=?',['brand:metadata:'.$slug]);
    return catalogData($row['value_json'] ?? '') + ['status'=>'active','updated_at'=>null,'logo'=>''];
}

function catalogAdminBrand(PDO $db,array $post): string
{
    $slug = catalogRequireKey($post,'slug',65);
    $name = catalogText($post,'name',100);
    if ($name === '') throw new DomainException('Podaj nazwę producenta.');
    $row = compact('slug','name') + [
        'website'=>catalogHttps(catalogText($post,'website',254)), 'notes'=>catalogText($post,'notes',300),
    ];
    $existing = salesOne($db,'SELECT slug FROM af_catalog_brands WHERE slug=? FOR UPDATE',[$slug]);
    if (($post['new_brand'] ?? '') === '1' && $existing) throw new DomainException('Identyfikator producenta jest już używany.');
    $metadata = catalogBrandMetadata($db,$slug);
    $logo = catalogText($post,'brand_logo',125);
    if ($logo !== '' && $logo !== $metadata['logo']) {
        if (($post['logo_rights'] ?? '') !== '1' || !catalogGalleryInput([$logo],$db)) {
            throw new DomainException('Wskaż istniejące zdjęcie i potwierdź prawo do użycia logo.');
        }
    }
    catalogPersist($db,'af_catalog_brands','slug',$row);
    $metadata['logo'] = $logo;
    $metadata['updated_at'] = gmdate('Y-m-d H:i:s');
    catalogSaveOption($db,'brand:metadata:'.$slug,$metadata,'Zapis producenta');
    return 'Zapisano producenta.';
}

function catalogAdminBrandStatus(PDO $db,array $post): string
{
    $slug = catalogRequireKey($post,'slug',65);
    $state = catalogKey($post['brand_status'] ?? '');
    if (!isset(CATALOG_BRAND_STATES[$state]) || !salesOne($db,'SELECT slug FROM af_catalog_brands WHERE slug=? FOR UPDATE',[$slug])) {
        throw new DomainException('Wybierz istniejącego producenta i poprawny status.');
    }
    $metadata = catalogBrandMetadata($db,$slug);
    $metadata['status'] = $state;
    $metadata['updated_at'] = gmdate('Y-m-d H:i:s');
    catalogSaveOption($db,'brand:metadata:'.$slug,$metadata,$state==='archived'?'Archiwizacja producenta':'Przywrócenie producenta');
    return $state === 'archived' ? 'Zarchiwizowano producenta.' : 'Przywrócono producenta.';
}

function catalogBrandListing(CatalogStore $store,array $input): array
{
    $brands = $store->brands();
    $options = $store->options('brand:metadata:');
    $counts = $store->db->query('SELECT brand,COUNT(*) AS total FROM af_catalog_products GROUP BY brand')->fetchAll(PDO::FETCH_KEY_PAIR);
    $q = catalogFilters(['q'=>$input['q']??''])['q'];
    $state = catalogKey($input['status'] ?? '');
    $sort = catalogKey($input['sort'] ?? '');
    $entries = [];
    foreach ($brands as $slug=>$brand) {
        $entry = $brand + ($options['brand:metadata:'.$slug] ?? []) + ['status'=>'active','updated_at'=>null,'logo'=>''];
        if ($q !== '' && !preg_match('/'.preg_quote($q,'/').'/iu',$brand['name'].' '.$slug)) continue;
        if (isset(CATALOG_BRAND_STATES[$state]) && $entry['status'] !== $state) continue;
        $entry['count'] = (int)($counts[$slug] ?? 0);
        $entries[] = $entry;
    }
    usort($entries, static fn(array $a,array $b): int => match ($sort) {
        'products'=>$b['count'] <=> $a['count'],
        'updated'=>strcmp($b['updated_at'] ?? '',$a['updated_at'] ?? ''),
        default=>strcasecmp($a['name'],$b['name']),
    } ?: strcmp($a['slug'],$b['slug']));
    $pages = max(1,(int)ceil(count($entries)/20));
    $page = min($pages,max(1,(int)catalogKey($input['strona']??'',5)));
    return ['rows'=>array_slice($entries,($page-1)*20,20),'q'=>$q,'state'=>$state,'sort'=>$sort,'pages'=>$pages,'page'=>$page];
}

function catalogRateUnit(string $key): string
{
    if ($key==='design_rates.vat') return 'percent';
    $root=strtok($key,'.');
    return in_array($root,['design_rates','planner','joniec','comb'],true)?'cents':'zloty';
}

function catalogRateName(string $key,array $pricing): string
{
    [$group,$facet,$option,$detail]=array_pad(explode('.',$key),4,'');
    return match($group) {
        'types'=>'Materiał, stawka podstawowa · '.$pricing['types'][$facet][0],
        'mounting'=>'Montaż / m · '.$pricing['types'][$facet][0],
        'models'=>'Dopłata za model · '.$pricing['models'][$facet][$option][0],
        'colors'=>'Dopłata RAL '.$facet,
        'foundations'=>'Podmurówka / m · '.$pricing['foundations'][$facet][0],
        'gates'=>($option==='1'?'Brama '.meters((int)$detail):'Montaż bramy').' · '.$pricing['gates'][$facet][0],
        'motors'=>($option==='1'?'Napęd':'Montaż napędu').' · '.$pricing['motors'][$facet][0].' · '.$pricing['gates'][$detail][0],
        'wicket'=>$facet==='rate'?'Furtka, materiał / m':'Montaż furtki',
        'design_rates'=>match($facet) {
            'vat'=>'VAT', 'transport'=>'Transport / km','concrete'=>'Beton / m³','posts'=>'Słupek stalowy '.$option.' mm',
            'clamp'=>'Obejma panelowa','fastener'=>'Mocowanie przęsła','intercom'=>'Wideodomofon','intercom_install'=>'Montaż wideodomofonu',
            'prep'=>'Przygotowanie gruntu · '.$pricing['ground'][$option][0], default=>$key,
        },
        'joniec'=>$facet==='blocks'?'Bloczek JONIEC '.$option:($facet==='caps'?'Daszek JONIEC '.$option:
            (['steel_support'=>'Wspornik stalowy bramy','mount'=>'Mocowanie przęsła JONIEC','chemical'=>'Kotwa chemiczna','glue'=>'Klej montażowy',
            'waterproof'=>'Izolacja fundamentu / m²','treatment'=>'Impregnat do bloczków / l','rebar_kg'=>'Zbrojenie / kg','earthworks'=>'Roboty ziemne / m³',
            'footing_labor'=>'Wykonanie fundamentu / m','masonry_labor'=>'Murowanie / moduł'][$option]??$key)),
        'comb'=>['profile_40x60'=>'Profil grzebieniowy 40 × 60 / m','rail_visible'=>'Belka dolna widoczna / m',
            'rail_hidden'=>'Belka dolna ukryta / m','end_fixing'=>'Mocowanie belki grzebieniowej'][$option]??$key,
        'planner'=>match($facet) {'equipment'=>PLANNER_EQUIPMENT[$option],'equipment_install'=>'Montaż · '.PLANNER_EQUIPMENT[$option],
            'barrier'=>'Szlaban '.meters((int)$option),'barrier_install'=>'Montaż szlabanu',default=>$key},
        default=>$key,
    };
}

function catalogAdminRate(PDO $db,array $pricing,array $post): string
{
    $key=setupText($post,'rate_key');
    $paths=catalogRatePaths($pricing);
    if (!isset($paths[$key])) throw new DomainException('Wybierz stawkę z listy centralnego cennika.');
    $unit=catalogRateUnit($key);
    if ($unit==='cents') {
        $amount=decimalCentimeters($post['amount']??null,0,9999999);
        if ($amount===null) throw new DomainException('Podaj stawkę w PLN z dokładnością do grosza.');
    } else {
        $amount=catalogIntField($post['amount']??null,0,$unit==='percent'?100:99999);
    }
    $before=catalogPersist($db,'af_catalog_rates','rate_key',['rate_key'=>$key,'amount'=>$amount]);
    catalogPriceHistory($db,$key,$before?(int)$before['amount']:$paths[$key],$amount);
    catalogAudit($db,'Zmiana stawki',$key);
    return 'Zapisano stawkę '.$key.'.';
}

function catalogSaveOption(PDO $db,string $key,array $value,string $action): void
{
    catalogPersist($db,'af_catalog_options','option_key',['option_key'=>$key,'value_json'=>json_encode($value,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    catalogAudit($db,$action,$key);
}

function catalogAdminProject(PDO $db,array $projects,array $pricing,array $post): string
{
    $slug=catalogRequireKey($post,'slug',90);
    $title=catalogText($post,'title',150);
    if (!$title) throw new DomainException('Podaj tytuł realizacji.');
    $photos=catalogGalleryInput($post['photos']??[],$db);
    if (!$photos&&!isset($projects[$slug])) throw new DomainException('Dodaj przynajmniej jedno zdjęcie dla nowej realizacji.');
    $category=setupText($post,'category');$service=setupText($post,'service');$kind=setupText($post,'kind');
    if (!in_array($category,['palisadowe','zaluzjowe','murowane'],true)||!in_array($service,['ogrodzenie','brama','furtka','wideodomofon'],true)||!isset($pricing['types'][$kind])) {
        throw new DomainException('Zaznacz typ i usługę realizacji.');
    }
    $status = catalogKey($post['status'] ?? 'published');
    if (!isset(SEO_TOWN_STATUSES[$status])) throw new DomainException('Wybierz prawidłowy status realizacji.');
    $town = catalogKey($post['town'] ?? '');
    $localityOk = ($post['locality_ok'] ?? '') === '1';
    if ($town !== '' && !isset(seoTowns(new CatalogStore($db,false))[$town])) {
        throw new DomainException('Wybierz potwierdzoną miejscowość z centrum SEO.');
    }
    $details = [];
    foreach (['materials','color','gate','automation'] as $key) $details[$key] = catalogText($post,$key,150);
    catalogSaveOption($db,'project:'.$slug,compact('title','photos','category','service','kind','status','town')+$details+[
        'description'=>catalogText($post,'description',3000),'published'=>$status==='published','locality_ok'=>$localityOk,
    ],'Zapis realizacji');
    return 'Zapisano realizację.';
}

function catalogAdminSEO(PDO $db,array $post): string
{
    $path=setupText($post,'path');
    if (!preg_match('~\A/(?:[a-z0-9-]+/){0,4}[a-z0-9-]*\z~D',$path)||strlen($path)>160||preg_match('~^/(api|administracja|instalator|media)(/|$)~',$path)) {
        throw new DomainException('Wpisz adres lokalnej strony w postaci /katalog.');
    }
    $values=array_filter(['title'=>catalogText($post,'title',140),'description'=>catalogText($post,'description',300)]);
    catalogSaveOption($db,'site:seo:'.$path,$values,'Zapis SEO');
    return 'Zapisano metadane strony.';
}

function catalogAdminSettings(PDO $db,array $post): string
{
    $values = [
        'email'=>catalogText($post,'email',254), 'phone'=>catalogText($post,'phone',32),
    ];
    if ($values['email'] && !filter_var($values['email'],FILTER_VALIDATE_EMAIL)) throw new DomainException('Wpisz poprawny adres e-mail.');
    if ($values['phone'] && (!preg_match('/\A[0-9 +()-]{7,32}\z/D',$values['phone'])
        || !preg_match('/\A\+?[0-9]{7,15}\z/D',companyPhoneUri($values['phone'])))) {
        throw new DomainException('Wpisz poprawny numer telefonu.');
    }
    if (isset($post['company_name'])) {
        $values['company_name'] = catalogText($post,'company_name',100);
        $values['service_radius'] = catalogIntField($post['service_radius'] ?? null,1,300);
        $values['contact_widget'] = ($post['contact_widget'] ?? '') === '1';
        $values['contact_widget_actions'] = ($post['contact_widget_actions'] ?? '') === '1';
        $values['contact_widget_label'] = catalogText($post,'contact_widget_label',45);
    }
    $previous = salesOne($db,"SELECT value_json FROM af_catalog_options WHERE option_key='site:settings' FOR UPDATE");
    catalogSaveOption($db,'site:settings',$values + catalogData($previous['value_json'] ?? ''),'Zapis ustawień');
    return 'Zapisano dane kontaktowe i ustawienia widgetu.';
}

function catalogAdminAlt(PDO $db,array $post): string
{
    $id=setupText($post,'id');
    if (!preg_match('/\A[0-9a-f]{32}\z/D',$id)) throw new DomainException('Nie znaleziono zdjęcia.');
    $db->prepare('UPDATE af_catalog_media SET alt_text=? WHERE id=?')->execute([catalogText($post,'alt_text',220),$id]);
    catalogAudit($db,'Zapis tekstu ALT',$id);
    return 'Zapisano tekst alternatywny zdjęcia.';
}

function catalogAdmin(CatalogStore $catalog,array $pricing,array $projects,array $config,string $method,array $access=[]): array
{
    $module=catalogKey($_GET['modul']??'');
    if (!isset(CATALOG_ADMIN_MODULES[$module])) $module='dashboard';
    if ($access&&$access['enforced']) {
        $action=setupText($_POST,'action');
        $settings=in_array($module,['ustawienia','migracje'],true)||in_array($action,['site-save','settings-save','migrate'],true);
        if (!erpRight($access,$settings?'settings':'catalog')) {
            http_response_code(403);
            return ['responded'=>true];
        }
    }
    if ($module==='import'&&($_GET['export']??'')==='1'&&$method==='GET') {
        catalogCsvExport($catalog->db);
        return ['responded'=>true];
    }
    $message=$_SESSION['catalog_flash']??'';unset($_SESSION['catalog_flash']);$error='';
    if ($method==='POST'&&!in_array(setupText($_POST,'action'),['login','logout','migrate'],true)) {
        try {
            setupProtection();
            $_SESSION['catalog_flash']=catalogAdminWrite($catalog,$pricing,$_POST,$_FILES,$projects,$config);
            $next=['modul'=>$module];
            foreach (['edytuj','produkt'] as $field) if ($value=catalogKey($_GET[$field]??'')) $next[$field]=$value;
            if (in_array(setupText($_POST,'action'),['product-save','variant-save'],true)) $next['edytuj']=catalogKey($_POST['sku']??'');
            if (setupText($_POST,'action')==='rate-save') $next['stawka']=setupText($_POST,'rate_key');
            if (setupText($_POST,'action')==='seo-save') $next['adres']=setupText($_POST,'path');
            header('Location: /administracja?'.http_build_query($next),true,303);
            return ['responded'=>true];
        } catch (DomainException $e) {
            http_response_code(422);
            $error=$e->getMessage();
        } catch (Throwable $e) {
            if (http_response_code()!==403) http_response_code(422);
            error_log('AutoFence catalog admin: '.get_class($e).' '.$e->getCode());
            $error='Nie zapisano zmian. Sprawdź unikatowe kody i uprawnienia MySQL.';
        }
    }
    return ['responded'=>false,'store'=>$catalog,'module'=>$module,'message'=>$message,'error'=>$error];
}

function catalogAdminListing(CatalogStore $store,string $module,array $input): array
{
    $query=[];$params=[];
    if (in_array($module,['zestawy','uslugi'],true)) { $query[]='p.category=?';$params[]=$module; }
    if (isset($input['status'])&&allowedKey($input['status'],CATALOG_STATUSES)) { $query[]='p.status=?';$params[]=$input['status']; }
    $brand = catalogKey($input['marka']??'');
    if ($brand !== '' && isset($store->brands()[$brand])) { $query[] = 'p.brand=?'; $params[] = $brand; }
    $sort = catalogKey($input['sort']??'');
    $order = match ($sort) {
        'name'=>'p.name ASC, p.sku ASC','price'=>'p.price_net IS NULL, p.price_net ASC, p.sku ASC',
        default=>'p.updated_at DESC, p.sku ASC',
    };
    $search=catalogFilters(['q'=>$input['q']??''])['q'];
    if ($search!=='') { $query[]='(p.name LIKE ? OR CONVERT(p.sku USING utf8mb4) LIKE ?)';array_push($params,'%'.$search.'%','%'.$search.'%'); }
    $where=$query?' WHERE '.implode(' AND ',$query):'';
    $statement=$store->db->prepare('SELECT COUNT(*) FROM af_catalog_products p'.$where);$statement->execute($params);
    $pages=max(1,(int)ceil((int)$statement->fetchColumn()/20));
    $page=min($pages,max(1,(int)catalogKey($input['strona']??'',5)));
    $offset=($page-1)*20;
    $statement=$store->db->prepare('SELECT p.* FROM af_catalog_products p'.$where.' ORDER BY '.$order.' LIMIT 20 OFFSET '.$offset);
    $statement->execute($params);
    return ['rows'=>$statement->fetchAll(PDO::FETCH_ASSOC),'pages'=>$pages,'page'=>$page,'q'=>$search,'brand'=>$brand,'sort'=>$sort];
}
