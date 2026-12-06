<?php
declare(strict_types=1);

function catalogDataForClient(array $p,array $pricing,?CatalogStore $store=null): array
{
    $features=$p['spec']['details']??[];
    $params=$p['spec']['params']??[];
    if (!empty($params['type'])) $features['Technologia']=$pricing['types'][$params['type']][0]??'';
    if (!empty($p['height_mm'])) $features['Wysokość']=mmLabel((int)$p['height_mm']);
    if (!empty($params['module'])) $features['Rozstaw osiowy']=meters((int)$params['module']);
    if (!empty($p['color'])) $features['Kolor']='RAL '.$p['color'];
    if (($params['type']??'')==='grzebieniowe'||($params['j_infill']??'')==='comb') {
        $shape=normalizeComb(array_combine(['w','d','spacing','rail','post'],array_map(static fn($field)=>$params['c_'.$field]??combDefaults($pricing,$params['model']??'standard')[$field],['w','d','spacing','rail','post'])),$pricing,$params['model']??'standard');
        $features['Profil']=$shape['w'].' × '.$shape['d'].' mm';
        $features['Prześwit']=$shape['spacing'].' mm';
        $features['Konstrukcja dolna']=$shape['rail']==='hidden'?'Ukryta':'Widoczna';
        $features['Górna poprzeczka']='Brak';
    }
    if ($p['material']) $features['Materiał']=$p['material'];
    if ($p['privacy']) $features['Prywatność']=CATALOG_PRIVACY[$p['privacy']]??'';
    if ($p['usage_text']) $features['Zastosowanie']=$p['usage_text'];
    if ($store) {
        $choices=$store->variants($p['sku']);
        if ($choices) $features['Warianty']=implode(' · ',array_column($choices,'label'));
    }
    $amount=catalogPrice($p,$pricing);
    $labor=catalogPrice($p,$pricing,'labor');
    $tax=$pricing['design_rates']['vat'];
    return ['sku'=>$p['sku'],'variant'=>$p['variant']??'','name'=>$p['name'],'brand'=>$p['brand_name'],'url'=>catalogUrl($p),
        'image'=>catalogPhotoUrl($p,true),'alt'=>catalogMediaAlt($store,$p['gallery'][0]??'', $p['name']),'intro'=>$p['intro'],'features'=>array_filter($features),
        'net'=>$amount,'gross'=>$amount===null?null:$amount+intdiv($amount*$tax+50,100),'labor'=>$labor,'unit'=>$p['unit'],
        'demo'=>$p['status']==='demo','tool'=>catalogToolUrl($p,false,true),'kind'=>$p['spec']['kind']??'item'];
}

function catalogMediaAlt(?CatalogStore $store,mixed $source,string $fallback): string
{
    if (!$store||!is_string($source)||!preg_match('~\A/media/([0-9a-f]{32})\z~D',$source,$match)) return $fallback;
    return ($store->media($match[1])['alt_text'] ?? '') ?: $fallback;
}

function catalogImageSize(?CatalogStore $store, string $url): array
{
    if (str_starts_with($url, '/media/')) {
        $entry = $store?->media(substr($url, 7));
        return [(int)($entry['width'] ?? 640), (int)($entry['height'] ?? 420)];
    }
    $file = __DIR__.'/../public'.$url;
    $sizes = is_file($file) ? getimagesize($file) : false;
    return $sizes ? array_slice($sizes, 0, 2) : [640,420];
}

function catalogResponsiveSet(string $url, bool $large = false): string
{
    if (!preg_match('~\A/assets/([A-Za-z0-9_-]+)-640\.webp\z~D',$url,$match)) return '';
    $stem = '/assets/'.$match[1];
    $sizes = [];
    foreach ($large ? [320,640,1200] : [320,640] as $width) {
        $path = $stem.'-'.$width.'.webp';
        if (is_file(__DIR__.'/../public'.$path)) $sizes[] = $path.' '.$width.'w';
    }
    return count($sizes)>1 ? implode(', ',$sizes) : '';
}

function catalogPublicApi(?CatalogStore $store,array $pricing,string $method,string $path): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');
    if ($method!=='GET') { http_response_code(405); echo '{"error":"Użyj metody GET."}'; return; }
    $response=[];
    if ($store&&$path==='/api/katalog/podpowiedzi') {
        $filters=catalogFilters($_GET);
        if (strlen($filters['q'])>=2) {
            $response=array_map(static fn($p)=>['name'=>$p['name'],'url'=>catalogUrl($p),'sku'=>$p['sku']],$store->listing($filters,7)['rows']);
        }
    } elseif ($store) {
        $ids=is_string($_GET['produkty']??null)?explode(',',substr($_GET['produkty'],0,1800)):[];
        foreach (array_slice(array_unique($ids),0,24) as $sku) {
            $product=$store->product($sku);
            if ($product) $response[]=catalogDataForClient($product,$pricing,$store);
        }
    }
    echo json_encode($response,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

function catalogCategoryTool(array $category): array
{
    if (!empty($category['family'])) return ['Otwórz konfigurator 3D','/konfigurator?type='.$category['family']];
    return match ($category['slug']) {
        'bramy-przesuwne'=>['Skonfiguruj bramę przesuwną','/konfigurator?length=16&sliding=400'],
        'bramy-dwuskrzydlowe'=>['Skonfiguruj bramę dwuskrzydłową','/konfigurator?length=16&swing=400'],
        'furtki'=>['Skonfiguruj wejście na posesję','/konfigurator?length=16&wicket=1'],
        'napedy'=>['Dobierz napęd w kalkulatorze','/kalkulatory/automatyka'],
        'monitoring'=>['Zaplanuj wycenę monitoringu','/wycena?temat=monitoring'],
        'wideodomofony'=>['Zaplanuj wycenę wideodomofonu','/wycena?temat=wideodomofon'],
        'uslugi'=>['Oblicz koszt montażu','/kalkulatory/montaz'],
        default=>['Zaplanuj układ na działce','/planer-ogrodzenia'],
    };
}

function catalogAccessories(CatalogStore $store,array $product): array
{
    $configured=$product['spec']['compatible']??null;
    if (is_array($configured)) {
        $ids=array_slice($configured,0,6);
    } else {
        $type=$product['spec']['params']['type']??'';
        $kind=$product['spec']['kind']??'';
        $ids=match (true) {
            $type==='panelowe-2d'||$type==='panelowe-3d'=>['AF-OBEJMA','AF-SLUPEK-80','AF-PODMUROWKA-20'],
            $kind==='sliding'=>['AF-NAPED-PRZESUWNY','AF-FOTOKOMORKI'],
            $kind==='swing'=>['AF-NAPED-SKRZYDLOWY','AF-FOTOKOMORKI'],
            $kind==='wicket'=>['AF-WIDEODOMOFON'],
            $type==='joniec'&&($product['spec']['params']['j_system']??'')==='horizon'=>['AF-DASZEK-CH28','AF-MOCOWANIE'],
            $type==='grzebieniowe'||str_starts_with($type,'palisadowe')=>['AF-MOCOWANIE','AF-SLUPEK-120'],
            $product['category']==='monitoring'=>['AF-REJESTRATOR','AF-PRZEWODY-MONITORINGU'],
            default=>[],
        };
    }
    $results=[];
    foreach ($ids as $sku) if ($sku!==$product['sku']&&($found=$store->product($sku))) $results[]=$found;
    return $results;
}

function catalogPage(?CatalogStore $store,string $path,array $pricing,array $config): array
{
    $slug=explode('/',trim($path,'/'));
    $categorySlug=$slug[1]??'';
    $productSlug=$slug[2]??'';
    $categories=$store?$store->categories():[];
    $category=$categories[$categorySlug]??null;
    $data=['view'=>'catalog','title'=>'Katalog ogrodzeń, bram i wyposażenia','heading'=>'Katalog produktów',
        'description'=>'Porównaj rozwiązania ogrodzeniowe, dobierz wyposażenie i przygotuj koszyk do indywidualnej wyceny.',
        'crumbs'=>[['Katalog produktów','/katalog']]];
    if (count($slug)>3||($categorySlug!==''&&!$category)) return ['view'=>'error','title'=>'Nie znaleziono kategorii'];
    if ($category) {
        $data=array_replace($data,['title'=>$category['label'].' · katalog ogrodzeń i wyposażenia','heading'=>$category['label'],
            'description'=>$category['description'],'lead'=>$category['description'],'image'=>$category['image'].'-640',
            'crumbs'=>[...$data['crumbs'],[$category['label'],'/katalog/'.$categorySlug]]]);
    }
    $filters=catalogFilters($_GET,$categorySlug);
    if ($productSlug!=='') {
        $base=$store?->product($productSlug,false,true);
        if (!$base||$categorySlug!==$base['category']) return ['view'=>'error','title'=>'Nie znaleziono produktu'];
        $variant=catalogKey($_GET['wariant']??'',65);
        $product=$store->selection($base['sku'],$variant);
        if (!$product) return ['view'=>'error','title'=>'Nie znaleziono wariantu'];
        $values=catalogDataForClient($product,$pricing,$store);
        $eligible = seoProductEligible($base, $store);
        $data['noindex'] = !$eligible;
        $data['no_schema'] = !$eligible || (bool)$_GET;
        $data['canonical_path'] = catalogUrl($base);
        $data['share_image'] = seoPublicImage($product['gallery'][0] ?? null, $store);
        $related=$store->listing(catalogFilters([],$product['category']),4)['rows'];
        $access=catalogAccessories($store,$product);
        $data=array_replace($data,['view'=>'catalog-product','title'=>$product['seo_title']?:$product['name'],
            'heading'=>$product['name'],'description'=>$product['seo_description']?:seoExcerpt($product['name'].'. '.$product['intro'],165),'crumbs'=>[...$data['crumbs'],[$product['name'],catalogUrl($product)]]]);
        if (!empty($base['spec']['faqs'])) $data['faqs'] = $base['spec']['faqs'];
        if (!$data['no_schema']) {
            $schema=['@type'=>'Product','name'=>$product['name'],'description'=>$product['intro'],'sku'=>$product['sku'],
                'brand'=>['@type'=>'Brand','name'=>$product['brand_name']]];
            if ($values['gross']!==null) $schema['offers']=['@type'=>'Offer','price'=>number_format($values['gross']/100,2,'.',''),'priceCurrency'=>'PLN'];
            $data['product_schema']=$schema;
        }
        return $data+compact('product','base','category','values','related','access');
    }
    $results=$store?$store->listing($filters):['rows'=>[],'pages'=>1,'total'=>0,'page'=>1];
    $availability=$store?$store->availability():[];
    if ($config['seo_state']['index']) {
        $groups = seoSitemapGroups([], [], $store, $config['seo_redirects_active'], $config['gone'], [], $config['seo_pages']);
        $data['noindex'] = !array_key_exists($path, $groups['produkty'] ?? []);
    }
    return $data+compact('filters','category','categories','results','availability');
}
