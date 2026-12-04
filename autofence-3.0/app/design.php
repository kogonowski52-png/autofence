<?php
declare(strict_types=1);

function designOptions(array $p): array
{
    return [
        'module' => [200 => '2 m', 250 => '2,5 m', 300 => '3 m'],
        'profile' => [20 => '20 mm', 40 => '40 mm', 80 => '80 mm'],
        'spacing' => [20 => '20 mm', 40 => '40 mm', 60 => '60 mm'],
        'post' => [60 => 'Stal 60 mm', 80 => 'Stal 80 mm', 120 => 'Wzmocniony 120 mm'],
        'base_height' => [20 => '20 cm', 30 => '30 cm', 40 => '40 cm'],
        'wicket_width' => [90 => '90 cm', 100 => '100 cm', 120 => '120 cm'],
        'gate_position' => ['start' => 'Początek', 'middle' => 'Środek', 'end' => 'Koniec'],
        'wicket_position' => ['start' => 'Początek', 'middle' => 'Środek', 'end' => 'Koniec'],
        'direction' => ['inside' => 'Do posesji / przesuw w prawo', 'outside' => 'Na zewnątrz / przesuw w lewo'],
        'intercom' => [0 => 'Bez wideodomofonu', 1 => 'Wideodomofon'],
        'ground' => array_map(static fn($v) => $v[0], $p['ground']),
        'basis' => ['spans' => 'Długość samych przęseł', 'total' => 'Długość razem z otworami'],
    ];
}

function normalizeDesign(array $input, array $c, array $p): ?array
{
    $defaults = ['module'=>250,'profile'=>40,'spacing'=>40,'post'=>60,'base_height'=>20,'wicket_width'=>100,
        'gate_position'=>'middle','wicket_position'=>'end','direction'=>'inside','intercom'=>0,'ground'=>'level','basis'=>'spans'];
    $d = [];
    foreach (designOptions($p) as $key => $choices) {
        $value = $input[$key] ?? $defaults[$key];
        if (!allowedKey($value, $choices)) return null;
        $d[$key] = is_int($defaults[$key]) ? (int)$value : $value;
    }
    $distance = decimalCentimeters($input['distance'] ?? '0', 0, 100000);
    $corners = $input['corners'] ?? '0';
    if (!allowedKey($corners, [0,1,2,3]) || $distance === null) return null;
    $d['corners'] = (int)$corners;
    $d['distance'] = number_format($distance / 100, 2, '.', '');
    $open = $c['sliding'] + $c['swing'] + $c['wicket'] * $d['wicket_width'];
    $d['measurement_cm'] = $c['length_cm'];
    if ($d['basis'] === 'total') $c['length_cm'] -= $open;
    if ($c['length_cm'] < 100 || $c['length_cm'] > 500000) return null;
    $segments = $input['segments'] ?? '';
    if (!is_string($segments) || strlen($segments)>40) return null;
    $d['segments']='';
    if (trim($segments)!=='') {
        $legs=array_map(static fn($v)=>decimalCentimeters($v,100,500000),explode(';',$segments));
        if (count($legs)>4 || in_array(null,$legs,true) || array_sum($legs)!==$c['length_cm']) return null;
        $d['segments']=implode(';',array_map(static fn($cm)=>number_format($cm/100,2,'.',''),$legs));
        $d['corners']=count($legs)-1;
    }
    $c['design'] = $d;
    return $c;
}

function designPlan(array $c, array $p): array
{
    $d = $c['design'] ?? ['module'=>250, 'corners'=>0, 'wicket_width'=>$p['wicket']['width'], 'gate_position'=>'middle', 'wicket_position'=>'end'];
    $openings = ['start'=>[], 'middle'=>[], 'end'=>[]];
    foreach (['sliding'=>$c['sliding'], 'swing'=>$c['swing'], 'wicket'=>$c['wicket'] * $d['wicket_width']] as $type => $cm) {
        if ($cm) $openings[$d[$type === 'wicket' ? 'wicket_position' : 'gate_position']][] = ['kind'=>$type,'cm'=>$cm];
    }
    $bays = [];
    $runs = $d['corners'] + 1;
    $legs = !empty($d['segments']) ? array_map(static fn($length)=>decimalCentimeters($length,100,500000),explode(';',$d['segments'])) : [];
    for ($i=0; $i<$runs; $i++) {
        $length = $legs[$i] ?? (intdiv($c['length_cm'], $runs) + ($i < $c['length_cm'] % $runs ? 1 : 0));
        $run = $i === 0 ? $openings['start'] : [];
        $pieces = $i === 0 && $openings['middle'] ? [intdiv($length,2), $length-intdiv($length,2)] : [$length];
        foreach ($pieces as $offset => $piece) {
            if ($offset === 1) array_push($run, ...$openings['middle']);
            for ($left=$piece; $left>0; $left-=$d['module']) $run[] = ['kind'=>'span','cm'=>min($d['module'],$left)];
        }
        if ($i === $runs-1) array_push($run, ...$openings['end']);
        $bays[] = $run;
    }
    return $bays;
}

function detailedEstimate(array $c, array $p): array
{
    $d=$c['design'];
    $s=$p['design_rates'];
    $runs=designPlan($c,$p);
    $flat=array_merge(...$runs);
    $spans=array_values(array_filter($flat, static fn($b)=>$b['kind']==='span'));
    $posts=count($flat)+1;
    if (count($runs)===4) {
        $legs=array_map(static fn($run)=>array_sum(array_column($run,'cm')),$runs);
        if ($legs[0]===$legs[2] && $legs[1]===$legs[3]) $posts--;
    }
    $type=$c['type'];
    $kind=$p['types'][$type][2];
    $isBlock=$kind==='block';
    $isMesh=str_starts_with($kind,'mesh');
    $items=[];
    $add=static function(string $label,float $quantity,string $unit,int $price,string $group='materials') use (&$items): void {
        if ($quantity>0) $items[]=['label'=>$label,'quantity'=>$quantity,'unit'=>$unit,'price'=>$price,'amount'=>(int)round($quantity*$price),'group'=>$group];
    };
    $meter=$p['types'][$type][1]*$p['heights'][$c['height']]+100*($p['models'][$type][$c['model']][1]+$p['colors'][$c['color']][2]);
    $profileFactor=in_array($kind,['horizontal','vertical','louver'],true) ? (100+intdiv($d['profile']-40,4)+intdiv(40-$d['spacing'],4))/100 : 1;
    if ($isBlock) {
        $blockWidth=$s['block_widths'][$c['model']];
        $blocks=array_sum(array_map(static fn($b)=>(int)ceil($b['cm']/$blockWidth),$spans))*(int)ceil($c['height']/$s['block_height']);
        $add('Bloczki modułowe',$blocks,'szt.',$s['block']+($c['model']==='premium'?$s['block_premium']:0));
    } else {
        $add($isMesh?'Panele z zapasem na docinki':'Przęsła z zapasem na docinki',count($spans),'szt.',(int)round($meter*$d['module']/100*$profileFactor));
    }
    $add('Słupki (w tym narożne i końcowe)',$posts,'szt.',$s['posts'][$d['post']]);
    $add($isMesh?'Obejmy panelowe':'Zestawy mocowań',count($spans)*($isMesh?6:4),'szt.',$isMesh?$s['clamp']:$s['fastener']);
    if ($c['foundation']!=='none') $add('Podmurówki',count($spans),'szt.',(int)round($p['foundations'][$c['foundation']][1]*$d['module']*$d['base_height']/20),'foundation');
    $add('Beton do osadzenia słupków',ceil($posts*$s['concrete_per_post']*100)/100,'m³',$s['concrete']);
    foreach ($p['gates'] as $gate=>[$label,$widths,$installation]) {
        if (!$c[$gate]) continue;
        $add('Brama '.strtolower($label).' · '.meters($c[$gate]),1,'szt.',$widths[$c[$gate]]*100,'access');
        if ($c['motor']!=='none') {
            $add('Napęd · '.strtolower($label),1,'kpl.',$p['motors'][$c['motor']][1][$gate]*100,'motor');
            if ($c['labor']) $add('Montaż napędu',1,'kpl.',$p['motors'][$c['motor']][2][$gate]*100,'labor');
        }
        if ($c['labor']) $add('Montaż bramy',1,'szt.',$installation*100,'labor');
    }
    $add('Furtka · '.meters($d['wicket_width']),$c['wicket'],'szt.',(int)round($p['wicket']['rate']*$d['wicket_width']),'access');
    $add('Wideodomofon',$d['intercom'],'kpl.',$s['intercom'],'access');
    if ($c['labor']) {
        $add('Montaż linii przęseł',$c['length_cm']/100,'m',$p['mounting'][$type]*100,'labor');
        $add('Przygotowanie terenu',$c['length_cm']/100,'m',$s['prep'][$d['ground']],'labor');
        $add('Montaż furtki',$c['wicket'],'szt.',$p['wicket']['mounting']*100,'labor');
        $add('Montaż wideodomofonu',$d['intercom'],'kpl.',$s['intercom_install'],'labor');
    }
    $add('Transport w jedną stronę',(float)$d['distance'],'km',$s['transport'],'labor');
    $costs=['fence'=>0,'foundation'=>0,'access'=>0,'motor'=>0,'materials'=>0,'labor'=>0];
    foreach ($items as $item) {
        $group=$item['group'];
        if ($group==='labor') $costs['labor']+=$item['amount'];
        else {
            if ($group!=='materials') $costs[$group]+=$item['amount'];
            else $costs['fence']+=$item['amount'];
            $costs['materials']+=$item['amount'];
        }
    }
    $costs['net']=$costs['materials']+$costs['labor'];
    $costs['vat']=(int)round($costs['net']*$s['vat']/100);
    $costs['total']=$costs['net']+$costs['vat'];
    return $costs+['items'=>$items,'posts'=>$posts,'spans'=>count($spans),'vat_rate'=>$s['vat']];
}
