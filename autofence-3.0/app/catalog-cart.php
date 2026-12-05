<?php
declare(strict_types=1);

const CATALOG_CART_BYTES=245760;

function catalogCartInput(mixed $raw): array
{
    if (!is_string($raw)||strlen($raw)>CATALOG_CART_BYTES) throw new DomainException('Koszyk przekracza dopuszczalny rozmiar.');
    $decoded=catalogData($raw);
    if (!isset($decoded['items'])||!is_array($decoded['items'])||!array_is_list($decoded['items'])) {
        throw new DomainException('Nie udało się odczytać pozycji koszyka.');
    }
    return $decoded;
}

function catalogCartEstimate(array $input,array $pricing): array
{
    global $catalogSettings;
    $items=$input['items'];
    if (count($items)>40) throw new DomainException('Koszyk może zawierać do 40 pozycji.');
    $options=$pricing['catalog_store']??null;
    $distance=decimalCentimeters($input['distance']??'0',0,100000);
    if ($distance===null) throw new DomainException('Podaj długość dojazdu w kilometrach od 0 do 1000.');
    $discount=(int)($input['discount']??0);
    if (!$options?->showDemo||!isset($catalogSettings['discounts'][$discount])) $discount=0;
    $lines=[];$snapshot=[];
    foreach ($items as $index=>$item) {
        if (!is_array($item)||!is_string($item['kind']??null)) throw new DomainException('Sprawdź pozycję '.($index+1).'.');
        $qty=decimalCentimeters($item['qty']??'1',1,100000);
        if ($qty===null) throw new DomainException('Podaj ilość od 0,01 do 1000 w pozycji '.($index+1).'.');
        $qty/=100;
        $labor=($item['labor']??false)===true;
        $kind=$item['kind'];
        $line=match($kind) {
            'product'=>catalogCartProduct($item,$pricing,$labor),
            'design'=>catalogCartDesign($item,$pricing),
            'plan'=>catalogCartPlan($item,$pricing),
            default=>throw new DomainException('Nieznany rodzaj pozycji.'),
        };
        if ($line['unit']!=='m'&&$line['unit']!=='m²'&&$line['unit']!=='m³'&&floor($qty)!=(float)$qty) {
            throw new DomainException('Podaj całkowitą ilość w pozycji „'.$line['label'].'”.');
        }
        $snapshot[]=$line['data']+['kind'=>$kind,'qty'=>(string)$qty,'labor'=>$labor];
        unset($line['data']);
        foreach (['materials','labor','transport'] as $group) $line[$group]=(int)round($qty*$line[$group]);
        $lines[]=$line+['qty'=>$qty,'kind'=>$kind];
    }
    $materials=array_sum(array_column($lines,'materials'));
    $labor=array_sum(array_column($lines,'labor'));
    $deliveryRate=estimateRate($pricing,'design_rates.transport',$pricing['design_rates']['transport']);
    $transport=array_sum(array_column($lines,'transport'))+($lines?meterRate($distance,$deliveryRate??0):0);
    $rebate=intdiv(($materials+$labor)*$discount+50,100);
    $net=$materials+$labor+$transport-$rebate;
    $vatRate=$pricing['design_rates']['vat'];
    $vat=intdiv($net*$vatRate+50,100);
    return ['snapshot'=>['items'=>$snapshot,'distance'=>number_format($distance/100,2,'.',''),'discount'=>$discount],
        'items'=>$lines,'materials'=>$materials,'labor'=>$labor,'transport'=>$transport,'rebate'=>$rebate,'net'=>$net,'vat'=>$vat,
        'vat_rate'=>$vatRate,'total'=>$net+$vat,'pending'=>count(array_filter($lines,static fn($line)=>$line['pending']))+(int)($lines&&$distance>0&&$deliveryRate===null)];
}

function catalogCartProduct(array $item,array $pricing,bool $labor): array
{
    $p=catalogResolve($pricing,$item['sku']??null,$item['variant']??'');
    if (!$p) throw new DomainException('Jednego z produktów nie można już wycenić. Usuń go i wybierz aktualny wariant.');
    $price=catalogPrice($p,$pricing);
    $mount=$labor?catalogPrice($p,$pricing,'labor'):0;
    $service=($p['spec']['kind']??'')==='service';
    return ['label'=>$p['name'].($p['variant_label']?' · '.$p['variant_label']:''),'unit'=>$p['unit'],
        'materials'=>$service?0:($price??0),'labor'=>$service?($price??0):($mount??0),'transport'=>0,
        'pending'=>$price===null||$mount===null,'price'=>$price,'labor_allowed'=>!$service,
        'variants'=>array_column($pricing['catalog_store']->variants($p['sku']),'label','sku'),
        'url'=>catalogUrl($p).($p['variant']?'?wariant='.rawurlencode($p['variant']):''),
        'specification'=>$p['spec']['params']??$p['spec']['details']??[],
        'data'=>catalogReference($p)];
}

function catalogCartDesign(array $item,array $pricing): array
{
    if (!is_array($item['fields']??null)) throw new DomainException('Brakuje parametrów konfiguratora.');
    $config=fenceConfiguration(['advanced'=>'1']+$item['fields'],$pricing);
    if (!$config) throw new DomainException('Parametry konfiguracji w koszyku są nieprawidłowe.');
    $cost=detailedEstimate($config,$pricing);
    $fields=fenceFields($config);
    $caption=fenceSummary($config,$pricing)['Ogrodzenie'];
    return catalogCartProjectLine($caption,'/konfigurator?'.http_build_query($fields),$cost['items'],['fields'=>$fields]);
}

function catalogCartPlan(array $item,array $pricing): array
{
    if (!is_array($item['project']??null)) throw new DomainException('Brakuje danych planu działki.');
    $project=normalizePlanner($item['project'],$pricing);
    $estimate=plannerEstimate($project,$pricing);
    if (!$estimate['items']) throw new DomainException('Zapisz w planerze co najmniej jeden bok z ogrodzeniem.');
    return catalogCartProjectLine($project['name'],'/planer-ogrodzenia',$estimate['items'],['project'=>$project]);
}

function catalogCartProjectLine(string $label,string $url,array $items,array $data): array
{
    $totals=['materials'=>0,'labor'=>0,'transport'=>0];
    $pending=false;
    foreach ($items as $item) {
        $key=match($item['group']) {'labor','prep'=>'labor','transport'=>'transport',default=>'materials'};
        $totals[$key]+=$item['amount'];
        $pending=$pending||!empty($item['unpriced']);
    }
    return ['label'=>$label,'unit'=>'kpl.','pending'=>$pending,'price'=>$pending?null:array_sum($totals),'labor_allowed'=>false,
        'url'=>$url,'data'=>$data,'breakdown'=>$items]+$totals;
}

function catalogCartApi(array $pricing,string $method): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    try {
        if ($method!=='POST') { http_response_code(405); throw new DomainException('Użyj metody POST.'); }
        if (!str_starts_with($_SERVER['CONTENT_TYPE']??'','application/json')||($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site') {
            http_response_code(415);
            throw new DomainException('Wyślij koszyk w formacie JSON.');
        }
        $raw=file_get_contents('php://input',false,null,0,CATALOG_CART_BYTES+1);
        $cart=catalogCartEstimate(catalogCartInput($raw),$pricing);
    } catch (DomainException $e) {
        if (http_response_code()<400) http_response_code(422);
        $cart=['error'=>$e->getMessage()];
    }
    echo json_encode($cart,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}
