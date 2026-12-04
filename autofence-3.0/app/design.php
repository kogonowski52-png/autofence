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
        'path_mode' => ['open' => 'Otwarty przebieg', 'rectangle' => 'Zamknięty prostokąt'],
        'slide_direction' => ['right'=>'Przesuw w prawo', 'left'=>'Przesuw w lewo'],
        'swing_direction' => ['inside'=>'Brama do posesji', 'outside'=>'Brama na zewnątrz'],
        'wicket_direction' => ['inside'=>'Furtka do posesji', 'outside'=>'Furtka na zewnątrz'],
        'intercom' => [0 => 'Bez wideodomofonu', 1 => 'Wideodomofon'],
        'ground' => array_map(static fn($v) => $v[0], $p['ground']),
        'basis' => ['spans' => 'Długość samych przęseł', 'total' => 'Długość razem z otworami'],
    ];
}

function normalizeDesign(array $input, array $c, array $p): ?array
{
    $legacy = ($input['direction'] ?? '') === 'outside';
    $defaults = ['module'=>250,'profile'=>40,'spacing'=>40,'post'=>60,'base_height'=>20,'wicket_width'=>100,
        'gate_position'=>'middle','wicket_position'=>'end','path_mode'=>'open','intercom'=>0,'ground'=>'level','basis'=>'spans',
        'slide_direction'=>$legacy?'left':'right','swing_direction'=>$legacy?'outside':'inside','wicket_direction'=>$legacy?'outside':'inside'];
    if ($c['type']==='joniec') {
        $defaults['basis']='total';
        $defaults['profile']=80;
        $defaults['spacing']=20;
    }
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
    $plotWidth=decimalCentimeters($input['plot_width']??'10',100,125000);
    $plotDepth=decimalCentimeters($input['plot_depth']??'10',100,125000);
    if ($plotWidth===null||$plotDepth===null) return null;
    $d['plot_width']=number_format($plotWidth/100,2,'.','');
    $d['plot_depth']=number_format($plotDepth/100,2,'.','');
    if ($d['path_mode']==='rectangle') {
        $c['length_cm']=2*($plotWidth+$plotDepth);
        $d['basis']='total';
        $d['corners']=3;
    }
    $d['measurement_cm'] = $c['length_cm'];
    if ($d['basis'] === 'total') $c['length_cm'] -= $open;
    if ($c['length_cm'] < 100 || $c['length_cm'] > 500000) return null;
    $segments = $input['segments'] ?? '';
    if (!is_string($segments) || strlen($segments)>40) return null;
    $d['segments']='';
    if ($d['path_mode']==='open' && trim($segments)!=='') {
        $legs=array_map(static fn($v)=>decimalCentimeters($v,100,500000),explode(';',$segments));
        if (count($legs)>4 || in_array(null,$legs,true) || array_sum($legs)!==$c['length_cm']) return null;
        $d['segments']=implode(';',array_map(static fn($cm)=>number_format($cm/100,2,'.',''),$legs));
        $d['corners']=count($legs)-1;
    }
    $c['design'] = $d;
    try {
        if ($c['type']==='joniec') {
            $joniec = [];
            foreach (joniecDefaults($p['joniec']) as $key=>$value) {
                if (isset($input['j_'.$key])) $joniec[$key]=$input['j_'.$key];
            }
            if ($d['intercom']&&!isset($joniec['intercom'])) $joniec['intercom']=1;
            $c['joniec']=normalizeJoniec($joniec,$p['joniec']);
        }
        if (hasComb($c)) {
            $comb=[];
            foreach (combDefaults($p,$c['model']) as $field=>$value) {
                if (isset($input['c_'.$field])) $comb[$field]=$input['c_'.$field];
            }
            $c['comb']=normalizeComb($comb,$p,$c['model']);
        }
        $project=studioProperty($c,$p);
        plannerRuns($project,$p);
    } catch (DomainException) { return null; }
    return $c;
}

/** Convert the studio fields into the same plan the property editor uses. */
function studioProperty(array $c,array $p): array
{
    $d=$c['design'];
    $rectangle=$d['path_mode']==='rectangle';
    $n=$rectangle?4:$d['corners']+1;
    $legs=$d['segments']!=='' ? array_map(static fn($v)=>decimalCentimeters($v,100,500000),explode(';',$d['segments'])) : [];
    if ($rectangle) {
        $width=decimalCentimeters($d['plot_width'],100,125000);
        $depth=decimalCentimeters($d['plot_depth'],100,125000);
        $legs=[$width,$depth,$width,$depth];
    }
    $placed=array_fill(0,$n,['start'=>[],'middle'=>[],'end'=>[]]);
    foreach (['sliding'=>$c['sliding'],'swing'=>$c['swing'],'wicket'=>$c['wicket']*$d['wicket_width']] as $kind=>$width) {
        if (!$width) continue;
        $place=$kind==='wicket'?$d['wicket_position']:$d['gate_position'];
        $i=$place==='end'?$n-1:0;
        $placed[$i][$place][]=[
            'kind'=>$kind,'width'=>$width,
            'direction'=>$d[match($kind){'sliding'=>'slide_direction','swing'=>'swing_direction','wicket'=>'wicket_direction'}],
            'motor'=>$kind==='wicket'?'none':$c['motor'],
        ];
    }
    $points=[[0,0]];
    $directions=$rectangle?[[1,0],[0,1],[-1,0],[0,-1]]:[[1,0],[0,1],[-1,0],[0,1]];
    $edges=[];
    for ($i=0;$i<$n;$i++) {
        $span=$legs[$i]??(intdiv($c['length_cm'],$n)+($i<$c['length_cm']%$n?1:0));
        $open=array_sum(array_column(array_merge(...array_values($placed[$i])),'width'));
        $length=$rectangle?$span:$span+$open;
        $usable=$length-$open;
        if ($usable<0||$length<50) throw new DomainException('Otwory nie mieszczą się na boku prostokąta.');
        $positions=[
            'start'=>0,
            'middle'=>array_sum(array_column($placed[$i]['start'],'width'))+intdiv($usable,2),
            'end'=>$length-array_sum(array_column($placed[$i]['end'],'width')),
        ];
        $openings=[];
        foreach ($placed[$i] as $place=>$group) {
            $offset=$positions[$place];
            foreach ($group as $opening) {
                $openings[]=$opening+['offset'=>$offset];
                $offset+=$opening['width'];
            }
        }
        $equipment=[];
        if ($i===0&&$d['intercom']&&$c['type']!=='joniec') $equipment[]=['kind'=>'intercom','offset'=>$openings[0]['offset']??0];
        $edges[]=array_replace(plannerSideDefaults(),array_intersect_key($c+$d,plannerSideDefaults()),
            ['labor'=>(bool)$c['labor'],'openings'=>$openings,'equipment'=>$equipment,'profile'=>$d['profile'],'spacing'=>$d['spacing']]);
        if (isset($c['catalog_ref'])) $edges[$i]['catalog_ref']=$c['catalog_ref'];
        if (isset($c['comb'])) $edges[$i]['comb']=$c['comb'];
        if (isset($c['joniec'])) {
            $edges[$i]['joniec']=$c['joniec'];
            if ($i!==0 && !$openings) $edges[$i]['joniec']=array_replace($c['joniec'],['intercom'=>0,'letterbox'=>0,'lighting'=>0]);
        }
        [$x,$y]=$points[$i]; [$dx,$dy]=$directions[$i];
        if (!$rectangle||$i<$n-1) $points[]=[$x+$dx*$length,$y+$dy*$length];
    }
    return ['version'=>PLANNER_VERSION,'name'=>'Konfigurator ogrodzeń','closed'=>$rectangle,'points'=>$points,'edges'=>$edges,
        'objects'=>[],'distance'=>decimalCentimeters($d['distance'],0,100000)];
}

function designPlan(array $c, array $p): array
{
    if (isset($c['design'])) {
        $layout=plannerRuns(studioProperty($c,$p),$p);
        return array_column($layout['runs'],'bays');
    }
    return [array_map(static fn($cm)=>['kind'=>'span','cm'=>$cm],splitFenceSpan($c['length_cm'],250,50))];
}

function detailedEstimate(array $c, array $p): array
{
    $estimate=plannerEstimate(studioProperty($c,$p),$p);
    $g=$estimate['groups']; $stats=$estimate['stats'];
    return [
        'fence'=>$g['materials'],'foundation'=>$g['foundation'],'access'=>$g['access']+$g['equipment'],'motor'=>$g['motor'],
        'materials'=>$g['materials']+$g['foundation']+$g['access']+$g['motor']+$g['equipment'],
        'labor'=>$g['labor']+$g['prep']+$g['transport'],
        'net'=>$estimate['net'],'vat'=>$estimate['vat'],'total'=>$estimate['total'],'pending'=>$estimate['pending'],'items'=>$estimate['items'],'vat_rate'=>$estimate['vat_rate'],
        'posts'=>array_sum(array_intersect_key($stats,array_flip(['start','end','corner','intermediate','gate']))),
        'spans'=>$stats['spans']??0,'warnings'=>$estimate['layout']['warnings'],
    ];
}
