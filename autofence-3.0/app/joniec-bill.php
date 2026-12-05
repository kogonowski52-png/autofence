<?php
declare(strict_types=1);

function joniecMaterialBill(array $side,array $run,array $pricing): array
{
    $catalog = $pricing['joniec'];
    $g = $run['joniec'];
    $j = $g['settings'];
    $rates = $catalog['rates'];
    $items = [];
    $stats = [];
    $price = static fn(string $key,int $amount): ?int => estimateRate($pricing,$key,$amount);
    $add = static function(string $label,int|float $quantity,string $unit,?int $rate,string $group='materials') use (&$items): void {
        plannerItem($items,$label,$quantity,$unit,$rate,$group);
    };

    $postPieces = $pierCaps = $steel = $masonryPosts = 0;
    $sealedArea = 0.0;
    $verticalLength = 0.0;
    foreach ($run['posts'] as $post) {
        $stats[$post['role']] = ($stats[$post['role']]??0)+1;
        if ($post['kind']==='steel') {
            $steel++;
            continue;
        }
        $masonryPosts++;
        $postPieces+=$post['layers'];
        $pierCaps+=$post['cap']['count']??0;
        $sealedArea += ($post['w_mm']+$post['d_mm'])*2*$post['h_mm']/1000000;
        $verticalLength += ($post['h_mm']+$j['footing_depth'])/1000*$j['vertical_rods'];
    }
    $stats['post_blocks']=$postPieces;
    $stats['post_caps']=$pierCaps;
    $stats['steel_supports']=$steel;
    $postUnit = str_contains($j['post_sku'],'+')?'kpl.':'szt.';
    $add('Bloczki słupkowe · '.$j['post_sku'],$postPieces,$postUnit,$price('joniec.blocks.'.$j['post_sku'].'.4',$catalog['blocks'][$j['post_sku']][4]));
    if ($pierCaps) {
        $sku=$catalog['blocks'][$j['post_sku']][3];
        $add('Daszki słupkowe · '.$sku,$pierCaps,'szt.',$price('joniec.caps.'.$sku.'.3',$catalog['caps'][$sku][3]));
    }
    $add('Niezależne stalowe słupki bramowe',$steel,'szt.',$price('joniec.rates.steel_support',$rates['steel_support']));

    $product=isset($side['catalog_ref'])?catalogSelected($pricing,$side['catalog_ref']):null;
    if (($product['spec']['kind']??'')!=='fence') $product=null;
    $fixed=$product&&(catalogPrice($product,$pricing)!==null||$product['status']==='published');
    $base = $g['base'];
    $wall = $j['infill']==='wall';
    $wallPieces = $basePieces = $baseCaps = 0;
    $infill = $catalog['infills'][$j['infill']][1] ?? null;
    $metalLength = $masonryLength = 0.0;
    $cutCount = 0;
    $infillCount = 0;
    $byWidth = [];
    $chamberLitres = 0.0;
    $missing = [];
    $postLitres = $catalog['chambers'][$j['post_sku']]??($j['post_litres']===''?null:$j['post_litres']);
    if ($postPieces && $postLitres===null) {
        $missing[$j['post_sku']]=true;
    } elseif ($postPieces) {
        $chamberLitres += $postPieces*$postLitres;
    }
    $baseLitres = $catalog['chambers'][$base['sku']]??($j['base_litres']===''?null:$j['base_litres']);
    foreach ($run['bays'] as $bay) {
        if ($bay['kind']!=='span') {
            continue;
        }
        $width = $bay['to_mm']-$bay['from_mm'];
        if ($bay['courses']) {
            $pieces = (int)ceil($width/$base['w'])*$bay['courses'];
            if ($wall) {
                $wallPieces+=$pieces;
            } else {
                $basePieces+=$pieces;
            }
            $baseCaps += $base['cap']?(int)ceil($width/$base['cap']['w']):0;
            $masonryLength += $width/1000;
            $sealedArea += $bay['courses']*$base['h']*$width*2/1000000;
            if ($baseLitres===null) {
                $missing[$base['sku']]=true;
            } else {
                $chamberLitres += ($width/$base['w'])*$bay['courses']*$baseLitres;
            }
        }
        if ($infill!==null) {
            $metalLength += $width/1000;
            $infillCount++;
            $cutCount+=(int)$bay['cut'];
            if ($infill==='grzebieniowe') {
                $fit=combFit($width-46,$g['infill']['comb']);
                $stats['comb_profiles']=($stats['comb_profiles']??0)+$fit['count'];
                foreach (combParts($fit,$side['height'],$g['infill'],$pricing) as $part) {
                    if ($fixed) $items[]=['label'=>$part[0].' · w cenie pozycji','quantity'=>$part[1],'unit'=>$part[2],'price'=>0,'amount'=>0,'group'=>'materials','included'=>true];
                    else $add(...$part);
                }
            } else {
                $byWidth[$width] = ($byWidth[$width]??0)+1;
            }
        }
    }
    if ($fixed&&$infillCount) {
        catalogBillLine($items,$product,$product['unit']==='m'?$metalLength:$infillCount,0,0,false,'materials',$pricing);
    } elseif ($byWidth) {
        $meter = fenceMeterPrice($pricing,$infill,$side['model'],$side['color'],$side['height']);
        $factor = str_starts_with($g['infill']['style'],'mesh') ? 1
            : (100+intdiv($g['infill']['profile']-40,4)+intdiv(40-$g['infill']['spacing'],4))/100;
        foreach ($byWidth as $width=>$count) {
            $add('Przęsło metalowe · '.mmLabel($width),$count,'szt.',$meter===null?null:(int)round($meter*$width/1000*$factor));
        }
    }
    $stats += ['blocks'=>$postPieces+$wallPieces+$basePieces,'base_blocks'=>$basePieces,'wall_blocks'=>$wallPieces,
        'wall_caps'=>$baseCaps,'spans'=>$infillCount,'cuts'=>$cutCount];
    $add('Bloczki podmurówki · '.$base['sku'],$basePieces,'szt.',$price('joniec.blocks.'.$base['sku'].'.4',$catalog['blocks'][$base['sku']][4]),'foundation');
    $add('Bloczki muru · '.$base['sku'],$wallPieces,'szt.',$price('joniec.blocks.'.$base['sku'].'.4',$catalog['blocks'][$base['sku']][4]));
    if ($baseCaps) {
        $add('Daszki murkowe · '.$base['cap']['sku'],$baseCaps,'szt.',$price('joniec.caps.'.$base['cap']['sku'].'.3',$catalog['caps'][$base['cap']['sku']][3]),'foundation');
    }

    $jointArea = $masonryLength*$base['d']/1000+($pierCaps? $masonryPosts*$catalog['blocks'][$j['post_sku']][0]*$catalog['blocks'][$j['post_sku']][1]/1000000:0);
    $add('Klej montażowy do daszków i połączeń',ceil($stats['blocks']/14+($baseCaps+$pierCaps)/8),'kart.',$price('joniec.rates.glue',$rates['glue']));
    $add('Kotwy chemiczne do mocowań',$infillCount*4,'szt.',$price('joniec.rates.chemical',$rates['chemical']));
    $add('Uchwyty i mocowania przęseł',$infillCount*4,'szt.',$price('joniec.rates.mount',$rates['mount']));
    $gateCount=count(array_filter($run['bays'],static fn($b)=>in_array($b['kind'],['sliding','swing','wicket'],true)));
    $add('Mocowania bram i furtek',$gateCount,'kpl.',$price('joniec.rates.mount',$rates['mount']*7));
    if ($gateCount && !$steel) {
        $add('Kotwy chemiczne w słupkach przy otworach',$gateCount*4,'szt.',$price('joniec.rates.chemical',$rates['chemical']));
    }

    $width = $j['footing_width']/1000;
    $depth = $j['footing_depth']/1000;
    $footingLength = array_sum(array_map(static fn(array $a)=>$a[1]-$a[0],$g['footings']))/1000;
    $foundation = $footingLength*$width*$depth;
    $stats['concrete']=round($foundation+$chamberLitres/1000,3);
    $stats['foundations']=count($g['footings']);
    $stats['fill_litres']=round($chamberLitres,2);
    $add('Beton fundamentowy',round($foundation,3),'m³',$price('design_rates.concrete',$pricing['design_rates']['concrete']),'foundation');
    $fillLabel = $j['post_litres']===''&&$j['base_litres']==='' ? 'Beton do zalewania bloczków' : 'Beton do zalewania · część wg podanej pojemności';
    $add($fillLabel,round($chamberLitres/1000,3),'m³',$price('design_rates.concrete',$pricing['design_rates']['concrete']),'foundation');
    foreach (array_keys($missing) as $sku) {
        $items[] = ['label'=>'Beton do zalewania · '.$sku.' · ilość do potwierdzenia',
            'quantity'=>0,'unit'=>'m³','price'=>0,'amount'=>0,'group'=>'foundation'];
    }
    $add('Izolacja pozioma fundamentu',round($footingLength*$width,2),'m²',$price('joniec.rates.waterproof',$rates['waterproof']),'foundation');
    $add('Impregnat do bloczków i daszków',round(($sealedArea+$jointArea)*.22,2),'l',$price('joniec.rates.treatment',$rates['treatment']));
    $unitWeight = static fn(int $diameter): float => M_PI*($diameter/2000)**2*7850;
    $add('Zbrojenie pionowe Ø'.$j['vertical_diameter'],round($verticalLength*$unitWeight($j['vertical_diameter']),2),'kg',$price('joniec.rates.rebar_kg',$rates['rebar_kg']),'foundation');
    $horizontal = $footingLength*$j['horizontal_rods'];
    $add('Zbrojenie poziome Ø'.$j['horizontal_diameter'],round($horizontal*$unitWeight($j['horizontal_diameter']),2),'kg',$price('joniec.rates.rebar_kg',$rates['rebar_kg']),'foundation');
    if ($side['labor']) {
        $add('Roboty ziemne',round($foundation,3),'m³',$price('joniec.rates.earthworks',$rates['earthworks']),'prep');
        $add('Wykonanie fundamentu',round($footingLength,2),'m',$price('joniec.rates.footing_labor',$rates['footing_labor']),'labor');
        $add('Murowanie · słupki, podmurówka i mur',$stats['blocks'],'moduł',$price('joniec.rates.masonry_labor',$rates['masonry_labor']),'labor');
        if ($product&&$infillCount&&(catalogPrice($product,$pricing,'labor')!==null||$product['status']==='published')) {
            catalogBillLine($items,$product,$product['unit']==='m'?$metalLength:$infillCount,0,0,true,'labor',$pricing);
        } else {
            $add('Montaż przęseł',round($metalLength,2),'m',$price('mounting.'.($infill??'joniec'),$pricing['mounting'][$infill??'joniec']*100),'labor');
        }
        $add('Utrudnienia terenowe',$footingLength,'m',estimateRate($pricing,'design_rates.prep.'.$side['ground'],$pricing['design_rates']['prep'][$side['ground']],true),'prep');
    }
    return [$items,$stats];
}
