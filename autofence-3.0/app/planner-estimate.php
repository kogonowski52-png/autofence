<?php
declare(strict_types=1);

function plannerItem(array &$items,string $label,int|float $quantity,string $unit,?int $price,string $group): void
{
    if ($quantity <= 0 || ($price !== null && $price <= 0)) return;
    $line = ['label'=>$label,'quantity'=>$quantity,'unit'=>$unit,'price'=>$price ?? 0,
        'amount'=>(int)round($quantity*($price ?? 0)),'group'=>$group];
    if ($price === null) $line['unpriced'] = true;
    $items[] = $line;
}

function plannerRuns(array $project,array $p): array
{
    $points=$project['points'];
    $runs=[]; $warnings=[]; $cuts=0; $remaining=0; $openingCount=0; $equipmentCount=0;
    $inward=$project['closed']?(signedPlanArea($points)>0?1:-1):-1;
    foreach ($project['edges'] as $i=>$side) {
        $from=$points[$i]; $to=$points[($i+1)%count($points)];
        $length=edgeLength($from,$to);
        $run=['id'=>$i,'from'=>$from,'to'=>$to,'cm'=>$length,'inward'=>$inward,'enabled'=>$side['enabled'],
            'style'=>fenceSceneStyle($side,$p),'bays'=>[],'posts'=>[],'junctions'=>[],'equipment'=>[],'span_cm'=>0,'number'=>$i+1];
        if (!$side['enabled']) { $runs[]=$run; continue; }

        $openingCount+=count($side['openings']); $equipmentCount+=count($side['equipment']);
        if ($openingCount>80 || $equipmentCount>160) throw new DomainException('Projekt przekracza limit 80 otworów i 160 elementów wyposażenia.');
        if ($side['type']==='joniec') {
            $n=count($project['edges']);
            $prev=$project['edges'][$i-1]??($project['closed']?$project['edges'][$n-1]:null);
            $next=$project['edges'][$i+1]??($project['closed']?$project['edges'][0]:null);
            $priorPoint=$points[$i-1]??($project['closed']?$points[$n-1]:null);
            $nextPoint=$points[$i+2]??($project['closed']?$points[($i+2)%$n]:null);
            $leading=$priorPoint&&$prev['enabled']&&orientation($priorPoint,$from,$to)!==0;
            $trailing=$nextPoint&&$next['enabled']&&orientation($from,$to,$nextPoint)!==0;
            $setback=0;
            if ($leading && $prev['type']==='joniec') {
                $catalog=$p['joniec'];
                $previousSettings=$prev['joniec']??joniecDefaults($catalog);
                $setback=joniecCornerSetback($priorPoint,$from,$to,$previousSettings,$catalog);
            }
            try { $run=joniecLayout($side,$run,$project,$p,$leading,$trailing,$setback); }
            catch (DomainException $e) { throw new DomainException('Odcinek '.($i+1).' · '.$e->getMessage()); }
            $warnings=array_merge($warnings,$run['joniec']['warnings']);
            $remaining+=$run['span_cm'];
            $cuts+=count(array_filter($run['bays'],static fn($b)=>!empty($b['metal'])&&!empty($b['cut'])));
            $runs[]=$run;
            continue;
        }
        $openings=[];
        foreach ($side['openings'] as $j=>$opening) {
            $openings[]=$opening+['cm'=>$opening['width'],'id'=>$i.'-'.$j];
        }
        $markers=array_values(array_filter($side['equipment'],static fn($e)=>in_array($e['kind'],['special-post','masonry-post'],true)));
        $openings=withSlidingClearance($openings,$length,$p['planner']['sliding_tail_percent'],$markers);
        $combStyle=$run['style']['style']==='comb';
        $supportDepth=$combStyle&&$run['style']['comb']['post']==='masonry'?380:max(80,$side['post']);
        foreach ($openings as &$hole) {
            if ($combStyle&&in_array($hole['kind'],['sliding','swing','wicket'],true)) {
                $hole['support_depth_mm']=$supportDepth;
                $hole['lane_mm']=intdiv($supportDepth,2)+100;
                $hole['hinge_mm']=intdiv($supportDepth,2)+65;
            }
            if ($hole['kind']==='sliding'&&$hole['blocked']) {
                $warnings[]=!empty($hole['shared_track'])
                    ? 'Odcinek '.($i+1).': dwie bramy przesuwne korzystają z pokrywających się torów otwarcia.'
                    : 'Odcinek '.($i+1).': brama przesuwna potrzebuje '.meters($hole['clearance'])
                        .' wolnej linii (z przeciwwagą), dostępne '.meters(max(0,$hole['free'])).'.';
            }
            if ($hole['kind']==='sliding'&&!$hole['blocked']&&slidingTrackCollision($hole,$run,$project['objects'],$combStyle?[$hole['lane_mm']/10-5,$hole['lane_mm']/10,$hole['lane_mm']/10+5]:[8,16,24])) {
                $hole['blocked']=true;
                $warnings[]='Odcinek '.($i+1).': tor bramy przesuwnej może przecinać obiekt.';
            }
            if (in_array($hole['kind'],['swing','wicket'],true) && swingSweepCollision($hole,$run,$project,($hole['hinge_mm']??0)/10)) {
                $hole['blocked']=true;
                $warnings[]='Odcinek '.($i+1).': tor otwarcia '.($hole['kind']==='wicket'?'furtki':'bramy dwuskrzydłowej').' może przecinać sąsiedni odcinek lub obiekt.';
            }
        }
        unset($hole);
        try { $bays=fenceRunLayout($length,$side['module'],$p['planner']['minimum_span'],$openings,$markers); }
        catch (DomainException $e) { throw new DomainException('Odcinek '.($i+1).': '.$e->getMessage()); }
        $postMap=[];
        $pier=$run['style']['style']==='comb'&&$run['style']['comb']['post']==='masonry'?'masonry-post':'standard';
        foreach ($bays as $bay) {
            if ($bay['kind']==='gap') continue;
            $kind=$bay['kind'];
            if ($kind==='span') {
                $run['span_cm']+=$bay['cm'];
                if ($bay['cut']) $cuts++;
            }
            foreach ([$bay['offset'],$bay['offset']+$bay['cm']] as $offset) {
                $post=$postMap[$offset]??['offset'=>$offset,'role'=>'intermediate','kind'=>$pier,'section'=>$side['post']];
                if ($kind!=='span') {
                    $post['role']='gate';
                    $post['section']=max(80,$post['section']);
                }
                $postMap[$offset]=$post;
            }
        }
        foreach ($markers as $marker) {
            $offset=$marker['offset'];
            $post=$postMap[$offset]??null;
            if ($post===null) throw new DomainException('Odcinek '.($i+1).': w tym miejscu nie ma ogrodzenia pod wskazany słupek.');
            $postMap[$offset]['kind']=$marker['kind'];
        }
        foreach ([0,$length] as $idx=>$end) {
            if (isset($postMap[$end])&&$postMap[$end]['role']!=='gate') $postMap[$end]['role']=$idx?'end':'start';
        }
        $remaining+=$run['span_cm'];
        $run['bays']=$bays; $run['posts']=$postMap; $run['equipment']=$side['equipment'];
        $runs[]=$run;
    }

    $n=count($runs); $corners=0;
    for ($i=0;$i<($project['closed']?$n:$n-1);$i++) {
        $next=($i+1)%$n;
        $tail=$runs[$i]['cm'];
        if (!$runs[$i]['enabled']||!$runs[$next]['enabled']) continue;
        if (isset($runs[$i]['joniec'])||isset($runs[$next]['joniec'])) {
            $bends=orientation($runs[$i]['from'],$runs[$i]['to'],$runs[$next]['to'])!==0;
            $corners+=(int)$bends;
            if (!isset($runs[$i]['joniec'])&&isset($runs[$i]['posts'][$tail])) {
                $depth=$runs[$next]['posts'][0]['d_mm'];
                $runs[$i]['posts'][$tail]['inset']=-min(intdiv($tail,3),(int)ceil($depth/20)+12);
            }
            if (!isset($runs[$next]['joniec'])&&isset($runs[$next]['posts'][0])) {
                $depth=$runs[$i]['posts'][array_key_last($runs[$i]['posts'])]['d_mm'];
                $runs[$next]['posts'][0]['inset']=min(intdiv($runs[$next]['cm'],3),(int)ceil($depth/20)+12);
            }
            $warnings[]='Styk odcinków '.($i+1).' i '.($next+1).' · konstrukcja murowana ma osobne podparcie.';
            continue;
        }
        if (!isset($runs[$i]['posts'][$tail],$runs[$next]['posts'][0])) continue;
        $a=$project['edges'][$i]; $b=$project['edges'][$next];
        $end=$runs[$i]['posts'][$tail]; $start=$runs[$next]['posts'][0];
        $bends=orientation($runs[$i]['from'],$runs[$i]['to'],$runs[$next]['to'])!==0;
        $corners+=(int)$bends;
        $compatible=$a['type']===$b['type'] && $a['post']===$b['post'] && $a['height']===$b['height']
            && $a['color']===$b['color'] && $a['foundation']===$b['foundation']
            && $a['base_height']===$b['base_height'] && $end['kind']===$start['kind'];
        if ($compatible) {
            $end['section']=max($end['section'],$start['section']);
            $end['role']=in_array('gate',[$end['role'],$start['role']],true) ? 'gate' : ($bends?'corner':'intermediate');
            $runs[$i]['posts'][$tail]=$end;
            $runs[$next]['junctions'][0]=$end;
            unset($runs[$next]['posts'][0]);
        } else {
            // Different systems each keep a post. The small inset separates their physical volumes in 3D.
            $runs[$i]['posts'][$tail]['inset']=-postInset($end);
            $runs[$next]['posts'][0]['inset']=postInset($start);
            $warnings[]='Styk odcinków '.($i+1).' i '.($next+1).': uwzględniono dwa odrębne słupki dla różnych systemów.';
        }
    }
    foreach ($runs as &$run) {
        if ($run['style']['style']==='comb') {
            foreach ($run['bays'] as &$bay) {
                if ($bay['kind']!=='span') continue;
                $left=combTrim($run,$bay['offset'],1);
                $right=combTrim($run,$bay['offset']+$bay['cm'],-1);
                $bay['comb']=combFit($bay['cm']*10-$left-$right,$run['style']['comb'])+['left_mm'=>$left];
                if (!$bay['comb']['count']) throw new DomainException('Pole jest za wąskie na profil grzebieniowy po uwzględnieniu słupków.');
            }
            unset($bay);
        }
        $run['posts']=array_values($run['posts']);
    }
    unset($run);
    return ['runs'=>$runs,'span_cm'=>$remaining,'cuts'=>$cuts,'corners'=>$corners,'warnings'=>array_values(array_unique($warnings))];
}

function postInset(array $post): int
{
    return $post['kind']==='masonry-post'?31:(int)ceil($post['section']/10*.8)+3;
}

function obstructionFootprints(array $objects): array
{
    $footprints=[];
    foreach ($objects as $o) {
        if (!in_array($o['kind'],['house','garage','shed','tree','shrub'],true)) continue;
        // A circumscribed rectangle is conservative for irregular vegetation and building footprints.
        $angle=deg2rad($o['rotation']);
        $points=[];
        foreach ([[-1,-1],[1,-1],[1,1],[-1,1]] as [$sx,$sy]) {
            $a=$sx*$o['width']/2;
            $b=$sy*$o['depth']/2;
            $points[]=[(int)round($o['x']+$a*cos($angle)-$b*sin($angle)),(int)round($o['y']+$a*sin($angle)+$b*cos($angle))];
        }
        $footprints[]=$points;
    }
    return $footprints;
}

function footprintContains(array $polygon, array $point): bool
{
    for ($i=0;$i<4;$i++) {
        if (orientation($polygon[$i],$polygon[($i+1)%4],$point)<0) return false;
    }
    return true;
}

function slidingTrackCollision(array $hole,array $run,array $objects,array $guides=[8,16,24]): bool
{
    [$x,$y]=$run['from'];
    [$endX,$endY]=$run['to'];
    $dx=($endX-$x)/$run['cm'];
    $dy=($endY-$y)/$run['cm'];
    $toward=$hole['direction']==='left'?-1:1;
    $start=$hole['offset']+($toward>0?$hole['cm']:0);
    $end=$start+$toward*$hole['clearance'];
    foreach (obstructionFootprints($objects) as $polygon) {
        // Check the guide strip slightly inside the boundary and both sides of the leaf.
        foreach ($guides as $guide) {
            $shift=$run['inward']*$guide;
            $first=[(int)round($x+$dx*$start-$dy*$shift),(int)round($y+$dy*$start+$dx*$shift)];
            $last=[(int)round($x+$dx*$end-$dy*$shift),(int)round($y+$dy*$end+$dx*$shift)];
            if (footprintContains($polygon,$first)||footprintContains($polygon,$last)) return true;
            for ($i=0;$i<4;$i++) {
                if (fenceSegmentsCross($first,$last,$polygon[$i],$polygon[($i+1)%4])) return true;
            }
        }
    }
    return false;
}

function swingSweepCollision(array $hole,array $run,array $project,float $hinge=0): bool
{
    [$x,$y]=$run['from']; [$endX,$endY]=$run['to'];
    $dx=($endX-$x)/$run['cm']; $dy=($endY-$y)/$run['cm'];
    $relation=$run['inward']*($hole['direction']==='inside'?1:-1);
    $tests=[];
    foreach ($project['edges'] as $i=>$edge) {
        if ($i===$run['id']||!$edge['enabled']) continue;
        $tests[]=[$project['points'][$i],$project['points'][($i+1)%count($project['points'])]];
    }
    $footprints=obstructionFootprints($project['objects']);
    foreach ($footprints as $polygon) {
        for ($i=0;$i<4;$i++) $tests[]=[$polygon[$i],$polygon[($i+1)%4]];
    }
    $leafCount=$hole['kind']==='swing'?2:1;
    for ($leaf=0;$leaf<$leafCount;$leaf++) {
        $radius=$hole['cm']/$leafCount;
        $length=$hole['offset']+($leaf?$hole['cm']:0);
        $pivot=[$x+$dx*$length-$dy*$hinge*$relation,$y+$dy*$length+$dx*$hinge*$relation];
        $sign=$leaf?-1:1;
        // Include the tip sweep between angular samples as well as the leaves themselves.
        $previous=null;
        for ($step=0;$step<=8;$step++) {
            $theta=M_PI_2*$step/8;
            $vx=$dx*cos($theta)*$sign-$dy*sin($theta)*$relation;
            $vy=$dy*cos($theta)*$sign+$dx*sin($theta)*$relation;
            $near=[(int)round($pivot[0]+$vx*18),(int)round($pivot[1]+$vy*18)];
            $tip=[(int)round($pivot[0]+$vx*$radius),(int)round($pivot[1]+$vy*$radius)];
            foreach ($footprints as $polygon) {
                if (footprintContains($polygon,$near)||footprintContains($polygon,$tip)) return true;
            }
            foreach ($tests as [$a,$b]) {
                if (fenceSegmentsCross($near,$tip,$a,$b)||($previous!==null&&fenceSegmentsCross($previous,$tip,$a,$b))) return true;
            }
            $previous=$tip;
        }
    }
    return false;
}

function fenceMaterialBill(array $side, array $run,array $p): array
{
    $selection=isset($side['catalog_ref'])?catalogSelected($p,$side['catalog_ref']):null;
    $fenceProduct=$selection&&($selection['spec']['kind']??'')==='fence'?$selection:null;
    $s=$p['design_rates']; $type=$side['type']; $model=$side['model']; $style=$p['types'][$type][2];
    $items=[]; $counts=[];
    $publicRate=static fn(string $key,int $amount): ?int => estimateRate($p,$key,$amount);
    $add=static function(string $label,int|float $qty,string $unit,?int $price,string $group='materials') use (&$items): void {
        plannerItem($items,$label,$qty,$unit,$price,$group);
    };
    if (isset($run['joniec'])) {
        [$items,$counts]=joniecMaterialBill($side,$run,$p);
    } else {
        $spans=array_values(array_filter($run['bays'],static fn($b)=>$b['kind']==='span'));
        $mesh=str_starts_with($style,'mesh');
        $count=count($spans);
        $meter=fenceMeterPrice($p,$type,$model,$side['color'],$side['height']);
        $factor=in_array($style,['horizontal','vertical','louver'],true)
            ? (100+intdiv(($side['profile']??40)-40,4)+intdiv(40-($side['spacing']??40),4))/100 : 1;
        $catalogRate=$fenceProduct?catalogPrice($fenceProduct,$p):null;
        $fixed=$fenceProduct&&($catalogRate!==null||$fenceProduct['status']==='published');
        if ($fixed) {
            $quantity=$fenceProduct['unit']==='m'?$run['span_cm']/100:$count;
            catalogBillLine($items,$fenceProduct,$quantity,0,0,false,'materials',$p);
        }
        if ($style==='comb') {
            $parts=[];
            foreach ($spans as $bay) {
                $counts['comb_profiles']=($counts['comb_profiles']??0)+$bay['comb']['count'];
                foreach (combParts($bay['comb'],$side['height'],$run['style'],$p) as [$label,$qty,$unit,$rate]) {
                    $key=$label.'|'.$unit;
                    if (!isset($parts[$key])) $parts[$key]=[$label,0,$unit,$rate];
                    $parts[$key][1]+=$qty;
                }
            }
            foreach ($parts as $part) {
                if ($fixed) $items[]=['label'=>$part[0].' · w cenie pozycji','quantity'=>$part[1],'unit'=>$part[2],'price'=>0,'amount'=>0,'group'=>'materials','included'=>true];
                else $add(...$part);
            }
        } elseif (!$fixed) {
            $add($mesh?'Panele (w tym docinane)':'Przęsła (w tym docinane)',$count,'szt.',$meter===null?null:(int)round($meter*$side['module']/100*$factor));
        }
        $counts['spans']=$count;
        $counts['cuts']=count(array_filter($spans,static fn($b)=>$b['cut']??false));
        $counts['clamps']=$mesh?$count*6:0;
        $counts['connectors']=$mesh||$style==='comb'?0:$count*4;
        $counts['foundations']=$side['foundation']==='none'?0:$count;
        $add($mesh?'Obejmy panelowe':'Zestawy mocowań',$mesh?$counts['clamps']:$counts['connectors'],'szt.',$mesh?$publicRate('design_rates.clamp',$s['clamp']):$publicRate('design_rates.fastener',$s['fastener']));
        if ($counts['foundations']) $add('Podmurówki',$count,'szt.',$publicRate('foundations.'.$side['foundation'].'.1',(int)round($p['foundations'][$side['foundation']][1]*$side['module']*$side['base_height']/20)),'foundation');
        $postLabels=['start'=>'Słupki początkowe','end'=>'Słupki końcowe','intermediate'=>'Słupki pośrednie','corner'=>'Wspólne słupki narożne','gate'=>'Słupki przy otworach'];
        $groups=[];
        foreach ($run['posts'] as $post) {
            $role=$post['role'];
            $counts[$role]=($counts[$role]??0)+1;
            $key=$role.':'.$post['section'].':'.$post['kind'];
            $groups[$key]['post']=$post;
            $groups[$key]['qty']=($groups[$key]['qty']??0)+1;
        }
        $postConcrete=0.0;
        foreach ($groups as ['post'=>$post,'qty'=>$qty]) {
            $special=$post['kind']!=='standard';
            $add($special?PLANNER_EQUIPMENT[$post['kind']].' · '.$postLabels[$post['role']]:$postLabels[$post['role']].' · '.$post['section'].' mm',
                $qty,'szt.',$special?$publicRate('planner.equipment.'.$post['kind'],$p['planner']['equipment'][$post['kind']]):$publicRate('design_rates.posts.'.$post['section'],$s['posts'][$post['section']]));
            if ($special&&$side['labor']) $add('Osadzenie słupków specjalnych',$qty,'szt.',$publicRate('planner.equipment_install.'.$post['kind'],$p['planner']['equipment_install'][$post['kind']]),'labor');
            $postConcrete+=$qty*$s['concrete_per_post']*($post['kind']==='masonry-post'?2.4:$post['section']/60);
        }
        $counts['concrete']=ceil($postConcrete*100)/100;
        $add('Beton do osadzenia słupków',$counts['concrete'],'m³',$publicRate('design_rates.concrete',$s['concrete']));
    }
    foreach ($run['bays'] as $bay) {
        $kind=$bay['kind'];
        if ($kind==='span'||$kind==='gap') continue;
        $counts[$kind]=($counts[$kind]??0)+1;
        $width=(int)$bay['cm'];
        $openingProduct=isset($bay['catalog_ref'])?catalogSelected($p,$bay['catalog_ref']):$selection;
        $params=$openingProduct?catalogFenceParameters($openingProduct):[];
        if (($openingProduct['spec']['kind']??'')!==$kind||(int)($params[$kind==='wicket'?'wicket_width':$kind]??0)!==$width) $openingProduct=null;
        if (isset($p['gates'][$kind])) {
            [, $prices, $labor]=$p['gates'][$kind];
            if ($openingProduct) {
                catalogBillLine($items,$openingProduct,1,$prices[$width]*100,0,false,'access',$p);
                if ($side['labor']) catalogBillLine($items,$openingProduct,1,$labor*100,0,true,'labor',$p);
            } else {
                $add(PLANNER_APERTURES[$kind].' · '.meters($width),1,'szt.',$publicRate('gates.'.$kind.'.1.'.$width,$prices[$width]*100),'access');
                if ($side['labor']) $add('Montaż bramy',1,'szt.',$publicRate('gates.'.$kind.'.2',$labor*100),'labor');
            }
            if (($bay['motor']??'none')!=='none') {
                $motor=$p['motors'][$bay['motor']];
                $counts['motor']=($counts['motor']??0)+1;
                $add('Napęd · '.PLANNER_APERTURES[$kind],1,'kpl.',$publicRate('motors.'.$bay['motor'].'.1.'.$kind,$motor[1][$kind]*100),'motor');
                if ($side['labor']) $add('Montaż napędu',1,'kpl.',$publicRate('motors.'.$bay['motor'].'.2.'.$kind,$motor[2][$kind]*100),'labor');
            }
        } elseif ($kind==='wicket') {
            if ($openingProduct) {
                catalogBillLine($items,$openingProduct,1,$p['wicket']['rate']*$width,0,false,'access',$p);
                if ($side['labor']) catalogBillLine($items,$openingProduct,1,$p['wicket']['mounting']*100,0,true,'labor',$p);
            } else {
                $add('Furtka · '.meters($width),1,'szt.',$publicRate('wicket.rate',$p['wicket']['rate']*$width),'access');
                if ($side['labor']) $add('Montaż furtki',1,'szt.',$publicRate('wicket.mounting',$p['wicket']['mounting']*100),'labor');
            }
        } else {
            $add('Szlaban · '.meters($width),1,'kpl.',$publicRate('planner.barrier.'.$width,$p['planner']['barrier'][$width]),'access');
            if ($side['labor']) $add('Montaż szlabanu',1,'kpl.',$publicRate('planner.barrier_install',$p['planner']['barrier_install']),'labor');
        }
    }
    foreach ($run['equipment'] as $entry) {
        $kind=$entry['kind'];
        if (in_array($kind,['special-post','masonry-post'],true)) continue;
        $counts[$kind]=($counts[$kind]??0)+1;
        $add(PLANNER_EQUIPMENT[$kind],1,'kpl.',$publicRate('planner.equipment.'.$kind,$p['planner']['equipment'][$kind]),'equipment');
        if ($side['labor']) $add('Montaż · '.PLANNER_EQUIPMENT[$kind],1,'kpl.',$publicRate('planner.equipment_install.'.$kind,$p['planner']['equipment_install'][$kind]),'labor');
    }
    foreach ($side['extras']??[] as $extra) {
        $product=catalogSelected($p,$extra);
        if (!$product) continue;
        $group=($product['spec']['kind']??'')==='service'?'labor':'equipment';
        catalogBillLine($items,$product,$extra['qty'],0,0,false,$group,$p);
    }
    if ($side['labor']&&!isset($run['joniec'])) {
        if ($fenceProduct&&(catalogPrice($fenceProduct,$p,'labor')!==null||$fenceProduct['status']==='published')) {
            catalogBillLine($items,$fenceProduct,$fenceProduct['unit']==='m'?$run['span_cm']/100:$counts['spans'],
                $p['mounting'][$type]*100,0,true,'labor',$p);
        } else {
            $add('Montaż ogrodzenia',$run['span_cm']/100,'m',$publicRate('mounting.'.$type,$p['mounting'][$type]*100),'labor');
        }
        $add('Przygotowanie terenu',$run['span_cm']/100,'m',estimateRate($p,'design_rates.prep.'.$side['ground'],$s['prep'][$side['ground']],true),'prep');
    }
    return [$items,$counts];
}

function plannerEstimate(array $project,array $p): array
{
    $layout=plannerRuns($project,$p);
    $items=[]; $stats=[]; $sides=[]; $byType=[];
    foreach ($layout['runs'] as $i=>$run) {
        $side=$project['edges'][$i];
        [$lines,$counts]=$run['enabled']?fenceMaterialBill($side,$run,$p):[[],[]];
        foreach ($counts as $key=>$value) $stats[$key]=($stats[$key]??0)+$value;
        $net=array_sum(array_column($lines,'amount'));
        foreach ($lines as $item) $items[]=$item+['edge'=>$i+1];
        $label=$p['types'][$side['type']][0];
        $sides[]=['number'=>$i+1,'label'=>$label,'cm'=>$run['cm'],'span_cm'=>$run['span_cm'],'net'=>$net,'enabled'=>$run['enabled']];
        if (isset($run['joniec'])) {
            $j=$run['joniec'];
            $sides[$i]['construction']=$j['name'].' · '.$j['settings']['post_sku'].' / '.$j['base']['sku']
                .' · '.$p['joniec']['infills'][$j['settings']['infill']][0];
            $sides[$i]['light_m']=mmLabel($j['clear_mm']);
        }
        if (!$run['enabled']) continue;
        $byType[$label]['cm']=($byType[$label]['cm']??0)+$run['span_cm'];
        $byType[$label]['net']=($byType[$label]['net']??0)+$net;
    }
    $transport=[];
    if ($items) plannerItem($transport,'Transport w jedną stronę',$project['distance']/100,'km',estimateRate($p,'design_rates.transport',$p['design_rates']['transport']),'transport');
    foreach ($transport as $line) $items[]=$line+['edge'=>0];
    $groups=['materials'=>0,'foundation'=>0,'access'=>0,'motor'=>0,'equipment'=>0,'labor'=>0,'prep'=>0,'transport'=>0];
    foreach ($items as $item) $groups[$item['group']]+=$item['amount'];
    $net=array_sum($groups);
    $rate=$p['design_rates']['vat'];
    $vat=intdiv($net*$rate+50,100);
    $pending=count(array_filter($items,static fn($item)=>!empty($item['unpriced'])));
    return [
        'project'=>$project,'layout'=>$layout,'sides'=>$sides,'by_type'=>$byType,'items'=>$items,'groups'=>$groups,'stats'=>$stats,
        'perimeter_cm'=>array_sum(array_column($layout['runs'],'cm')),
        'fence_cm'=>array_sum(array_column(array_filter($layout['runs'],static fn($r)=>$r['enabled']),'cm')),
        'area_m2'=>$project['closed']?abs(signedPlanArea($project['points']))/20000:null,
        'net'=>$net,'vat'=>$vat,'vat_rate'=>$rate,'total'=>$net+$vat,'pending'=>$pending,
    ];
}

function plannerVariants(array $project,array $p): array
{
    $choices=[];
    foreach ($p['planner']['variants'] as $key=>$label) {
        $option=$project;
        foreach ($option['edges'] as &$edge) {
            if ($key==='economy') $edge=array_replace($edge,['model'=>'standard','foundation'=>'none','labor'=>false]);
            if ($key==='standard') $edge['model']='standard';
            if ($key==='premium') $edge['model']='premium';
            if (in_array($key,['installed','materials'],true)) $edge['labor']=$key==='installed';
        }
        unset($edge);
        $cost=plannerEstimate($option,$p);
        $choices[$key]=['label'=>$label,'net'=>$cost['net'],'vat'=>$cost['vat'],'total'=>$cost['total'],'pending'=>$cost['pending']];
    }
    return $choices;
}
