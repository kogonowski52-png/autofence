<?php
declare(strict_types=1);

const SALES_PRODUCTS=[
    'horizontal'=>'Przęsło palisadowe poziome','vertical'=>'Przęsło palisadowe pionowe','comb'=>'Przęsło grzebieniowe',
    'shutter'=>'Przęsło żaluzjowe','sliding'=>'Brama przesuwna','swing'=>'Brama dwuskrzydłowa','wicket'=>'Furtka',
    'post'=>'Słupki','custom'=>'Konstrukcja indywidualna',
];
const SALES_PRODUCTION_OPERATIONS=[
    'cutting'=>'Cięcie','welding'=>'Spawanie','grinding'=>'Szlifowanie','galvanizing'=>'Cynkowanie','coating'=>'Malowanie proszkowe',
    'fittings'=>'Okucia','hinges'=>'Zawiasy','locks'=>'Zamki','automation'=>'Automatyka','installation'=>'Montaż',
];
const SALES_SECTIONS=['rhs'=>'Profil prostokątny / kwadratowy','round'=>'Rura okrągła','flat'=>'Przekrój pełny prostokątny'];

function salesMillimeters(mixed $value,int $max,string $label,int $min=0): int
{
    return salesDecimal($value,1,10*$max,$label,10*$min);
}

function salesProductionProfiles(array $input): array
{
    $type=$input['product']??'horizontal';
    if (!is_string($type)||!isset(SALES_PRODUCTS[$type])||$type==='custom') {
        throw new DomainException('Wybierz typowy wyrób do wygenerowania listy lub dodaj własne profile.');
    }
    $width=salesMillimeters($input['width']??null,15000,'Szerokość',100);
    $height=salesMillimeters($input['height']??null,5000,'Wysokość',100);
    $qty=salesDecimal($input['batches']??'1',1,2000,'Liczba wyrobów',10);
    if ($qty%10!==0) throw new DomainException('Podaj całkowitą liczbę wyrobów.');
    $qty=intdiv($qty,10);
    $frame=400; $fill=200;
    $stock=$input['stock']??'6000';
    $kg=$input['steel_rate']??'';
    $part=static fn(string $name,string $section,int $a,int $b,string $wall,int $length,int $count): array=>[
        'name'=>$name,'section'=>$section,'a'=>(string)$a,'b'=>(string)$b,'wall'=>$wall,
        'length'=>(string)($length/10),'count'=>(string)$count,'stock'=>$stock,'kg_rate'=>$kg,
    ];
    if ($type==='post') return [$part('Słupek','rhs',80,80,'3',$height,$qty)];
    $leaves=$type==='swing'?2:1;
    $counter=$type==='sliding'?salesMillimeters($input['counterweight']??null,6000,'Przeciwwaga',100):0;
    $leaf=intdiv($width,$leaves);
    $clearWidth=$leaf-2*$frame;
    $clearHeight=$height-2*$frame;
    if ($clearWidth<100||$clearHeight<100) throw new DomainException('Wymiar pola po odjęciu ramy jest zbyt mały.');
    if ($type==='comb') {
        $pitch=salesMillimeters($input['pitch']??null,500,'Rozstaw osiowy profili',25);
        return [$part('Dolna belka mocująca','rhs',60,40,'3',$leaf,$qty),
            $part('Pionowy profil grzebieniowy','rhs',40,20,'2',$height,max(1,intdiv($leaf+$pitch-1,$pitch))*$qty)];
    }
    if ($type==='sliding') {
        $profiles=[
            $part('Górna rama skrzydła','rhs',40,40,'2',$leaf,$qty),
            $part('Dolna rama z przeciwwagą','rhs',60,40,'3',$leaf+$counter,$qty),
            $part('Piony skrzydła','rhs',40,40,'2',$clearHeight,2*$qty),
            $part('Skos przeciwwagi','rhs',40,40,'2',(int)round(hypot($counter,$clearHeight)),$qty),
        ];
    } else {
        $profiles=[$part('Rama · poziom','rhs',40,40,'2',$leaf,2*$qty*$leaves),
            $part('Rama · pion','rhs',40,40,'2',$clearHeight,2*$qty*$leaves)];
    }
    $horizontal=in_array($type,['horizontal','shutter','sliding'],true);
    $label=$type==='shutter'?'Profil żaluzjowy':($horizontal?'Profil poziomy':'Profil pionowy');
    $pitch=salesMillimeters($input['pitch']??null,500,'Rozstaw osiowy profili',25);
    $minimumPitch=$horizontal?($type==='shutter'?600:400):400;
    if ($pitch<$minimumPitch) throw new DomainException('Rozstaw osiowy musi mieścić szerokość profilu wypełnienia.');
    $dimension=$horizontal?$clearHeight:$clearWidth;
    $profiles[]=$part($label,'rhs',$type==='shutter'?60:40,intdiv($fill,10),'1.5',$horizontal?$clearWidth:$clearHeight,
        max(1,intdiv($dimension+$pitch-1,$pitch))*$qty*$leaves);
    return $profiles;
}

/** Best-fit decreasing, grouped by exactly the same material, section and stock length. */
function salesCut(array $pieces,int $stock,int $kerf): array
{
    usort($pieces,static fn($a,$b)=>$b['length']<=>$a['length']);
    $bars=[];
    foreach ($pieces as $piece) {
        $best=-1;
        $smallest=PHP_INT_MAX;
        foreach ($bars as $index=>$bar) {
            $rest=$bar['remaining']-$piece['length'];
            if ($rest<0||($rest>0&&$rest<$kerf)) continue;
            $remainder=$rest===0?0:$rest-$kerf;
            if ($remainder<$smallest) {
                $best=$index;
                $smallest=$remainder;
                if ($smallest===0) break;
            }
        }
        if ($best===-1) {
            $best=count($bars);
            $bars[]=['remaining'=>$stock,'kerf'=>0,'cuts'=>[]];
        }
        $rest=$bars[$best]['remaining']-$piece['length'];
        if ($rest<0||($rest>0&&$rest<$kerf)) throw new DomainException('Detal z rzazem nie mieści się w odcinku handlowym. Skoryguj długość.');
        $used=$rest===0?0:$kerf;
        $bars[$best]['remaining']=$rest-$used;
        $bars[$best]['kerf']+=$used;
        $bars[$best]['cuts'][]=$piece;
    }
    return $bars;
}

function salesProduction(array $input): array
{
    $kind=$input['product']??'custom';
    if (!is_string($kind)||!isset(SALES_PRODUCTS[$kind])) throw new DomainException('Wybierz wyrób.');
    $rows=salesRows($input['profiles']??[],45);
    $kerf=salesMillimeters($input['kerf']??'3',20,'Rzaz');
    if (!$rows) throw new DomainException('Wygeneruj lub wpisz listę profili i długości cięcia.');
    $groups=[];
    $count=0;
    foreach ($rows as $profile) {
        $name=salesText($profile,'name',120,true);
        $section=$profile['section']??'rhs';
        if (!is_string($section)||!isset(SALES_SECTIONS[$section])) throw new DomainException('Wybierz przekrój profilu.');
        $a=salesMillimeters($profile['a']??null,350,'Wymiar A / średnica',1);
        $b=$section==='round'?$a:salesMillimeters($profile['b']??null,350,'Wymiar B',1);
        $wall=$section==='flat'?0:salesMillimeters($profile['wall']??null,50,'Ścianka');
        if ($section!=='flat'&&($wall===0||$wall*2>=min($a,$b))) throw new DomainException('Grubość ścianki musi być dodatnia i mniejsza od połowy wymiaru przekroju.');
        $length=salesMillimeters($profile['length']??null,18000,'Długość detalu',10);
        $stock=salesMillimeters($profile['stock']??null,18000,'Odcinek handlowy',100);
        $rate=salesAmount($profile['kg_rate']??null,'Stal za kg');
        $qty=salesDecimal($profile['count']??null,1,12000,'Liczba detali',10);
        if ($qty%10!==0||($count+=intdiv($qty,10))>1200) throw new DomainException('Wpisz całkowite ilości. Jeden plan obsługuje maksymalnie 1200 detali.');
        $crossSection=$section==='round'?M_PI*($a**2-($a-2*$wall)**2)/4:$a*$b-($section==='rhs'?($a-2*$wall)*($b-2*$wall):0);
        $kgPerMeter=$crossSection/100*0.00785;
        $key=salesJson([$section,$a,$b,$wall,$stock,$rate,salesText($profile,'material',60)]);
        $groups[$key]??=[
            'section'=>SALES_SECTIONS[$section],'dimensions'=>($a/10).($section==='round'?' Ø':' × '.($b/10)).($wall?' × '.($wall/10):'').' mm',
            'material'=>salesText($profile,'material',60),'stock'=>$stock,'rate'=>$rate,'kg_per_m'=>$kgPerMeter,'pieces'=>[],
        ];
        array_push($groups[$key]['pieces'],...array_fill(0,intdiv($qty,10),['name'=>$name,'length'=>$length]));
    }
    $totals=['pieces'=>$count,'bars'=>0,'length'=>0,'purchased'=>0,'scrap'=>0,'kerf'=>0,'steel'=>0,'weight'=>0.0,'stock_weight'=>0.0];
    foreach ($groups as &$group) {
        $group['bars']=salesCut($group['pieces'],$group['stock'],$kerf);
        $group['length']=array_sum(array_column($group['pieces'],'length'));
        $group['purchased']=count($group['bars'])*$group['stock'];
        $group['scrap']=array_sum(array_column($group['bars'],'remaining'));
        $group['kerf']=array_sum(array_column($group['bars'],'kerf'));
        $group['weight']=$group['length']/10000*$group['kg_per_m'];
        $group['stock_weight']=$group['purchased']/10000*$group['kg_per_m'];
        $group['steel']=(int)round($group['stock_weight']*$group['rate']);
        foreach (['length','purchased','scrap','kerf','weight','stock_weight','steel'] as $key) $totals[$key]+=$group[$key];
        $totals['bars']+=count($group['bars']);
        unset($group['pieces']);
    }
    unset($group);
    $totals['waste']=$totals['scrap']+$totals['kerf'];
    $operations=[];
    foreach (SALES_PRODUCTION_OPERATIONS as $key=>$label) {
        $quantity=salesDecimal($input['operations'][$key]['qty']??null,3,100000000,$label);
        $rate=salesAmount($input['operations'][$key]['rate']??null,$label);
        $unit=salesText(is_array($input['operations'][$key]??null)?$input['operations'][$key]:[],'unit',32);
        $operations[$key]=['name'=>$label,'qty'=>$quantity,'rate'=>$rate,'unit'=>$unit,'cost'=>salesScale($rate,$quantity,1000)];
    }
    $factory=array_sum(array_column($operations,'cost'))-$operations['installation']['cost'];
    return ['product'=>SALES_PRODUCTS[$kind],'profiles'=>array_values($groups),'totals'=>$totals,'operations'=>$operations,'kerf'=>$kerf,
        'factory'=>$factory,'installation'=>$operations['installation']['cost'],'cost'=>$factory+$totals['steel']+$operations['installation']['cost'],
        'demo'=>($input['approved']??false)!==true];
}
