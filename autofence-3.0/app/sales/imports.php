<?php
declare(strict_types=1);

const SALES_TEMPLATE_NAMES=[
    'panel'=>'Ogrodzenie panelowe','slat'=>'Ogrodzenie palisadowe','comb'=>'Ogrodzenie grzebieniowe','joniec'=>'Ogrodzenie JONIEC',
    'concrete'=>'Ogrodzenie betonowe','sliding'=>'Brama przesuwna','swing'=>'Brama dwuskrzydłowa','automation'=>'Montaż automatyki',
    'barrier'=>'Montaż szlabanu','intercom'=>'Montaż wideodomofonu','camera'=>'Monitoring','earth'=>'Roboty ziemne','paving'=>'Kostka brukowa',
    'plot'=>'Kompleksowe ogrodzenie działki','subcontract'=>'Zlecenie podwykonawcze','tender'=>'Kosztorys przetargowy',
];

function salesBlankLine(string $name='',string $unit='szt.',string $vat='23'): array
{
    return ['name'=>$name,'unit'=>$unit,'quantity'=>'1','vat'=>$vat,'sale'=>'','demo'=>false,'pending'=>false,'rms'=>[]];
}

function salesTemplate(PDO $db,string $key): array
{
    $saved=salesOne($db,'SELECT label,contents FROM af_sales_templates WHERE template_key=?',[$key]);
    if ($saved) return ['label'=>$saved['label']]+catalogData($saved['contents']);
    if (!isset(SALES_TEMPLATE_NAMES[$key])) throw new DomainException('Wybierz szablon ofertowy.');
    $label=SALES_TEMPLATE_NAMES[$key];
    $names=match($key) {
        'automation','barrier','intercom','camera'=>[$label,'Okablowanie i uruchomienie'],
        'paving'=>['Przygotowanie podbudowy','Dostawa kostki i obrzeży','Ułożenie nawierzchni'],
        'earth'=>['Wykopy','Wywóz i zagospodarowanie urobku'],
        'subcontract','tender'=>['Materiały i dostawa','Roboty montażowe','Odbiór i dokumentacja'],
        default=>[$label,'Elementy montażowe i wyposażenie','Montaż i odbiór'],
    };
    return ['label'=>$label,'scope'=>'Dostawa oraz zakres czynności zgodnie z poniższym zestawieniem.',
        'lines'=>array_map(static fn(string $name)=>array_replace(salesBlankLine($name,'kpl.'),['demo'=>true,'pending'=>true]),$names)];
}

function salesImportLines(array $estimate,bool $demo): array
{
    $lines=[];
    $vat=(string)($estimate['vat_rate']??23);
    foreach ($estimate['items']??[] as $item) {
        if (!empty($item['included'])) continue;
        $pending=!empty($item['pending'])||!empty($item['unpriced']);
        $group=$item['group']??'';
        $name=$item['label']??'Pozycja projektu';
        $edge=empty($item['edge'])?'':'Odcinek '.(int)$item['edge'];
        if (isset($item['price'],$item['quantity'])||$group!=='') {
            $quantity=(float)($item['quantity']??1);
            if ($quantity<=0) continue;
            $unit=(int)($item['price']??0);
            $lines[]=array_replace(salesBlankLine($name,$item['unit']??'szt.',$vat),[
                'description'=>$edge,'sku'=>$item['sku']??'','resource'=>match($group) {'labor','prep'=>'labor','transport'=>'',default=>'material'},'quantity'=>salesQuantity((int)round($quantity*1000)),
                'sale'=>$pending?'':salesPrice($unit),'demo'=>$demo,'pending'=>$pending,'review_costs'=>true,
            ]);
        } elseif (isset($item['qty'])) {
            $quantity=max(0.001,(float)$item['qty']);
            $total=(int)($item['materials']??0)+(int)($item['labor']??0);
            $lines[]=array_replace(salesBlankLine($name,$item['unit']??'kpl.',$vat),[
                'quantity'=>salesQuantity((int)round($quantity*1000)),'sale'=>$total>0||!$pending?salesPrice($total/$quantity):'',
                'discount'=>(string)($estimate['snapshot']['discount']??0),'resource'=>empty($item['materials'])?'labor':'material',
                'demo'=>$demo,'pending'=>$pending&&$total===0,'review_costs'=>true,
            ]);
            if ($pending&&$total>0) $lines[]=array_replace(salesBlankLine($name.' · pozostały zakres','kpl.',$vat),[
                'pending'=>true,'review_costs'=>true,'demo'=>$demo,
            ]);
            if (!empty($item['transport'])) $lines[]=array_replace(salesBlankLine('Transport · '.$name,'usługa',$vat),[
                'sale'=>salesPrice((int)$item['transport']),'review_costs'=>true,'demo'=>$demo,
            ]);
        }
    }
    $transport=(int)($estimate['transport']??0)-array_sum(array_column($estimate['items']??[],'transport'));
    if ($transport>0) $lines[]=array_replace(salesBlankLine('Transport zamówienia','usługa',$vat),['sale'=>salesPrice($transport),'demo'=>$demo,'review_costs'=>true]);
    if (!$lines) throw new DomainException('Projekt nie zawiera pozycji do zaimportowania.');
    // Consolidate identical item/rate combinations across longer property plans.
    if (count($lines)>100) {
        $grouped=[];
        foreach ($lines as $line) {
            $line['description']='';
            $qty=salesDecimal($line['quantity'],3,100000000,'Ilość',1);
            $key=salesJson(array_diff_key($line,['quantity'=>true]));
            if (!isset($grouped[$key])) $grouped[$key]=[$line,0];
            $grouped[$key][1]+=$qty;
        }
        $lines=array_map(static fn($v)=>array_replace($v[0],['quantity'=>salesQuantity($v[1])]),array_values($grouped));
    }
    if (count($lines)>100) throw new DomainException('Projekt przekracza limit 100 różnych pozycji w jednym wariancie. Podziel zakres na osobne oferty.');
    return $lines;
}

function salesCatalogImport(PDO $db,array $pricing,array $post): array
{
    $sku=catalogKey($post['sku']??'',65);
    $variant=catalogKey($post['variant']??'',65);
    $group=catalogKey($post['group']??'standard',60);
    $tier=salesChoice($post,'tier',SALES_TIERS);
    $store=$pricing['catalog_store']??null;
    $rawVariant=$post['variant']??'';
    $product=$sku&&$store&&($rawVariant===''||$variant)?$store->selection($sku,$variant,true):null;
    if (!$product) throw new DomainException('Sprawdź SKU produktu i wariantu w katalogu.');
    $stored=salesOne($db,'SELECT rates,approved FROM af_sales_rates WHERE sku=? AND group_key=? AND variant IN (?,\'\') ORDER BY variant=? DESC LIMIT 1',[$sku,$group,$variant,$variant]);
    $rates=catalogData($stored['rates']??null);
    $sale=$rates[$tier]??($tier==='retail'?catalogPrice($product,$pricing):null);
    $demo=$stored&&isset($rates[$tier])?!$stored['approved']:$product['status']!=='published'||!$product['approved'];
    $label=$product['name'].($product['variant_label']?' · '.$product['variant_label']:'');
    $vat=(string)$pricing['design_rates']['vat'];
    $line=array_replace(salesBlankLine($label,$product['unit'],$vat),[
        'sku'=>$variant?:$sku,'resource'=>($product['spec']['kind']??'')==='service'?'labor':'material','material'=>salesPrice($rates['purchase']??null),'production'=>salesPrice($rates['production']??null),
        'sale'=>salesPrice($sale),'pending'=>$sale===null,'demo'=>$demo||($stored&&!$stored['approved']),
        'review_costs'=>!isset($rates['purchase'])&&!isset($rates['production']),
    ]);
    $lines=[$line];
    if (($post['installation']??false)===true) {
        $selling=$rates['install']??catalogPrice($product,$pricing,'labor');
        $lines[]=array_replace(salesBlankLine('Montaż · '.$label,$product['unit'],$vat),[
            'labor'=>salesPrice($rates['labor']??null),'resource'=>'labor','sale'=>salesPrice($selling),'pending'=>$selling===null,'demo'=>$line['demo'],'review_costs'=>!isset($rates['labor']),
        ]);
    }
    return ['lines'=>$lines,'label'=>$label];
}

function salesSaveRates(PDO $db,array $post,int $actor): void
{
    $settings=salesSettings($db);
    $sku=catalogKey($post['sku']??'',65);
    $variant=catalogKey($post['variant']??'',65);
    $group=salesChoice($post,'group',$settings['groups']);
    if (!$sku||(($post['variant']??'')!==''&&!$variant)) throw new DomainException('Wpisz poprawny kod SKU.');
    $values=[];
    foreach (SALES_RATE_FIELDS as $key=>$label) $values[$key]=($post[$key]??'')===''?null:salesAmount($post[$key],$label);
    salesQuery($db,'INSERT INTO af_sales_rates(sku,variant,group_key,label,rates,approved,updated_at) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE label=VALUES(label),rates=VALUES(rates),approved=VALUES(approved),updated_at=VALUES(updated_at)',
        [$sku,$variant,$group,salesText($post,'label',150),salesJson($values),($post['approved']??'')==='1'?1:0]);
    salesEvent($db,'settings',0,'rate_saved',$actor,['sku'=>$sku,'group'=>$group]);
}

function salesPlotSvg(array $project,array $estimate): string
{
    $points=$project['points'];
    $xs=array_column($points,0);$ys=array_column($points,1);
    $minX=min($xs);$minY=min($ys);
    $scale=min(750/max(1,max($xs)-$minX),340/max(1,max($ys)-$minY));
    $coords=static fn(array $p)=>[round(45+($p[0]-$minX)*$scale,2),round(55+($p[1]-$minY)*$scale,2)];
    $svg='<svg xmlns="http://www.w3.org/2000/svg" width="840" height="450" viewBox="0 0 840 450"><rect width="840" height="450" fill="#f3f6f7"/>';
    $svg.='<g font-family="sans-serif" font-size="17" fill="#172532">';
    foreach ($estimate['layout']['runs'] as $i=>$run) {
        $a=$points[$i];$b=$points[($i+1)%count($points)];
        [$x1,$y1]=$coords($a);[$x2,$y2]=$coords($b);
        $stroke=$run['enabled']?'#263c4b':'#8c9ca8';
        $svg.='<line x1="'.$x1.'" y1="'.$y1.'" x2="'.$x2.'" y2="'.$y2.'" stroke="'.$stroke.'" stroke-width="4"/>';
        $svg.='<circle cx="'.$x1.'" cy="'.$y1.'" r="5" fill="#f7691b"/>';
        $svg.='<text x="'.(($x1+$x2)/2+7).'" y="'.(($y1+$y2)/2-10).'" stroke="#f3f6f7" stroke-width="4" paint-order="stroke">'.($i+1).' · '.e(meters($run['cm'])).'</text>';
        foreach ($project['edges'][$i]['openings'] as $opening) {
            $position=((int)($opening['offset']??0)+(int)($opening['width']??0)/2)/max(1,$run['cm']);
            $svg.='<circle cx="'.round($x1+($x2-$x1)*$position,2).'" cy="'.round($y1+($y2-$y1)*$position,2).'" r="8" fill="#f7691b" stroke="white" stroke-width="2"/>';
        }
    }
    return $svg.'<text x="45" y="426">Rzut ogrodzenia · pomarańczowe znaczniki wskazują słupki i otwory</text></g></svg>';
}

function salesImportProject(PDO $db,array $pricing,array $data,int $actor): array
{
    $label='Projekt ogrodzenia';
    $images=[];
    $estimate=is_array($data['estimate_details']??null)?$data['estimate_details']:null;
    $plan=$data['planner_project']??$data['project']??(isset($data['points'])?$data:null);
    $cart=$data['catalog_cart']??(isset($data['items'])?$data:null);
    if (is_array($plan)) {
        $project=normalizePlanner($plan,$pricing);
        $label=$project['name'];
        $fresh=plannerEstimate($project,$pricing);
        $estimate??=$fresh;
        $images[]=['kind'=>'plan','label'=>'Rzut działki.svg','mime'=>'image/svg+xml','content'=>salesPlotSvg($project,$fresh)];
    } elseif (is_array($cart)) {
        $label='Koszyk klienta';
        $estimate??=catalogCartEstimate($cart,$pricing);
        foreach (array_slice($cart['items']??[],0,5) as $entry) {
            if (($entry['kind']??'')==='design'&&is_array($entry['fields']??null)) {
                $c=fenceConfiguration(['advanced'=>'1']+$entry['fields'],$pricing);
                if ($c) $images[]=['kind'=>'elevation','label'=>'Elewacja ogrodzenia.svg','mime'=>'image/svg+xml','content'=>fenceElevation(fenceScene($c,$pricing),$c['type'])];
            }
            if (($entry['kind']??'')==='plan'&&is_array($entry['project']??null)) {
                $project=normalizePlanner($entry['project'],$pricing);
                $images[]=['kind'=>'plan','label'=>'Rzut działki.svg','mime'=>'image/svg+xml','content'=>salesPlotSvg($project,plannerEstimate($project,$pricing))];
            }
        }
    } else {
        $fields=$data['fields']??(isset($data['length_cm'])?fenceFields(array_diff_key($data,['estimate_details'=>true])):$data);
        if (!is_array($fields)) throw new DomainException('Brak parametrów konfiguratora.');
        $c=fenceConfiguration(['advanced'=>'1']+$fields,$pricing);
        if (!$c) throw new DomainException('Sprawdź parametry zaimportowanej konfiguracji.');
        $label=fenceSummary($c,$pricing)['Ogrodzenie'];
        $estimate??=detailedEstimate($c,$pricing);
        $images[]=['kind'=>'elevation','label'=>'Elewacja ogrodzenia.svg','mime'=>'image/svg+xml','content'=>fenceElevation(fenceScene($c,$pricing),$c['type'])];
    }
    $lines=salesImportLines($estimate,(bool)($estimate['sales_demo']??$pricing['demo']));
    $ids=salesAtomic($db,static function()use($db,$images,$actor): array {
        return array_map(static fn(array $file)=>salesStoreFile($db,$file,null,$actor,$file['kind']),$images);
    });
    return ['lines'=>$lines,'label'=>$label,'visuals'=>salesVisualMetadata($db,$ids)];
}

function salesWorksheet(PDO $db,int $id,string $kind): ?array
{
    $row=salesOne($db,'SELECT * FROM af_sales_worksheets WHERE id=? AND kind=?',[$id,$kind]);
    if ($row) {
        $row['inputs']=salesReadJson($row['inputs']);
        $row['result']=salesReadJson($row['result']);
    }
    return $row;
}

function salesWorksheetCalculate(string $kind,array $input): array
{
    if ($kind==='production') return salesProduction($input);
    $sector=salesChoice($input,'sector',SALES_RMS_WORK);
    $computed=salesCalculate(['variants'=>[['name'=>SALES_RMS_WORK[$sector],'lines'=>$input['lines']??[]]],'policy'=>$input['policy']??[]]);
    if (!$computed['variants'][0]['lines']) throw new DomainException('Dodaj pozycję kosztorysową.');
    return $computed['variants'][0]+['sector'=>$sector,'rms'=>salesRmsTotals($computed['variants'][0]['lines'])];
}

function salesSaveWorksheet(PDO $db,string $kind,array $input,int $actor): array
{
    $title=salesText($input,'title',180,true);
    $result=salesWorksheetCalculate($kind,$input);
    $id=salesId($input['id']??null);
    return salesAtomic($db,static function()use($db,$kind,$input,$actor,$id,$title,$result): array {
        if ($id) {
            if (!salesOne($db,'SELECT id FROM af_sales_worksheets WHERE id=? AND kind=? FOR UPDATE',[$id,$kind])) throw new DomainException('Brak kosztorysu.');
            salesQuery($db,'UPDATE af_sales_worksheets SET title=?,inputs=?,result=?,updated_at=UTC_TIMESTAMP() WHERE id=?',
                [$title,salesJson($input),salesJson($result),$id]);
        } else {
            salesQuery($db,'INSERT INTO af_sales_worksheets(kind,title,inputs,result,updated_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',
                [$kind,$title,salesJson($input),salesJson($result)]);
            $id=(int)$db->lastInsertId();
        }
        salesEvent($db,$kind,$id,'worksheet_saved',$actor);
        return ['id'=>$id,'result'=>$result];
    });
}

function salesImportWorksheet(PDO $db,array $post): array
{
    $kind=salesChoice($post,'kind',['rms'=>1,'production'=>1]);
    $row=salesWorksheet($db,salesId($post['id']??null),$kind);
    if (!$row) throw new DomainException('Nie znaleziono zapisanego kosztorysu.');
    if ($kind==='rms') return ['lines'=>$row['inputs']['lines'],'label'=>$row['title']];
    $facts=$row['result'];
    return ['label'=>$row['title'],'lines'=>[array_replace(salesBlankLine($row['title'],'kpl.'),[
        'material'=>salesPrice($facts['totals']['steel']),'production'=>salesPrice($facts['factory']),
        'labor'=>salesPrice($facts['installation']),'demo'=>$facts['demo'],
    ])]];
}
