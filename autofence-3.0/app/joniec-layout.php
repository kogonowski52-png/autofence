<?php
declare(strict_types=1);

function joniecCap(array $catalog, string $sku, int $length, int $depth, bool $rotated, bool $post): array
{
    $code = $catalog['blocks'][$sku][3];
    [$w,$d,$h] = $catalog['caps'][$code];
    $parts = $post ? (int)ceil(($rotated?$depth:$length)/$w) : 1;
    if ($rotated) {
        [$w,$d] = [$d,$w];
    }
    return ['sku'=>$code,'w'=>$w,'d'=>$d,'h'=>$h,'count'=>$parts,'along'=>!$rotated,
        'envelope'=>max($length,$w*($rotated?1:$parts)),'depth_envelope'=>max($depth,$d*($rotated?$parts:1))];
}

function joniecCornerSetback(array $a,array $b,array $c,array $previous,array $catalog): int
{
    $dx=$b[0]-$a[0]; $dy=$b[1]-$a[1];
    $nextX=$c[0]-$b[0]; $nextY=$c[1]-$b[1];
    $norm=hypot($dx,$dy)*hypot($nextX,$nextY);
    $cos=($dx*$nextX+$dy*$nextY)/$norm;
    $sin=abs($dx*$nextY-$dy*$nextX)/$norm;
    [$w,$d]=$catalog['blocks'][$previous['post_sku']];
    $rotated=$previous['orientation']==='across';
    if ($rotated) [$w,$d]=[$d,$w];
    if ($previous['post_cap']!=='none') {
        $cap=joniecCap($catalog,$previous['post_sku'],$w,$d,$rotated,true);
        $w=$cap['envelope'];
        $d=$cap['depth_envelope'];
    }
    return (int)ceil(max(0,-$cos)*$w+$sin*$d/2)+55;
}

function joniecBankPositions(array $openings, int $start, int $end, int $support, int $postWidth): array
{
    usort($openings,static fn($a,$b)=>$a['offset']<=>$b['offset']);
    $banks = [];
    $previous = null;
    $minimum = 260;
    foreach ($openings as $hole) {
        $at = $hole['offset']*10;
        if ($previous!==null && $at<$previous) {
            throw new DomainException('Otwory nachodzą na siebie.');
        }
        if (!$banks || $at-$previous>=2*$support+$minimum) {
            $banks[] = ['wanted'=>$at-$support,'width'=>$support,'holes'=>[]];
        }
        $i = array_key_last($banks);
        $banks[$i]['width'] += $hole['cm']*10+$support;
        $banks[$i]['holes'][] = $hole;
        $previous = $at+$hole['cm']*10;
    }
    $total = array_sum(array_column($banks,'width'))+max(0,count($banks)-1)*$minimum;
    if ($end-$start<$total) {
        throw new DomainException('Brakuje miejsca na światła otworów i słupki. Zwiększ długość boku lub zmień układ wjazdu.');
    }
    $cursor = $start;
    foreach ($banks as $i=>&$bank) {
        $latest = $end-$total;
        $pos = min($latest,max($cursor,$bank['wanted']));
        $edgeBay=$postWidth+$minimum;
        if ($i===0 && $pos-$cursor<$edgeBay) {
            $pos=$cursor;
        }
        if ($i===count($banks)-1 && $latest-$pos<$edgeBay && ($i!==0||$latest-$cursor>=$edgeBay)) {
            $pos=$latest;
        }
        $bank['start']=$pos;
        $cursor=$pos+$bank['width']+$minimum;
        $total-=$bank['width']+$minimum;
    }
    unset($bank);
    return $banks;
}

function joniecInfillStyle(array $side, array $p, string $infill): array
{
    $family = $p['joniec']['infills'][$infill][1] ?? 'palisadowe-poziome';
    $appearance = array_replace($side,['type'=>$family,'foundation'=>'none']);
    if ($infill==='wide') {
        $appearance['profile']=max(80,$side['profile']??40);
    } elseif ($infill==='slim') {
        $appearance['profile']=min(20,$side['profile']??40);
    }
    return fenceSceneStyle($appearance,$p)+['family'=>$family,'profile_layout'=>true];
}

function joniecFootings(array $posts,array $bays,array $settings,int $length): array
{
    $strip=$settings['footing']==='strip';
    $intervals=[];
    foreach ($posts as $post) {
        $extra=$strip?0:max(0,$settings['footing_width']-$post['w_mm'])/2;
        $intervals[]=[max(0,(int)floor($post['x_mm']-$extra)),min($length,(int)ceil($post['x_mm']+$post['w_mm']+$extra))];
    }
    if ($strip) {
        foreach ($bays as $bay) {
            if ($bay['kind']==='span') $intervals[]=[$bay['from_mm'],$bay['to_mm']];
        }
    }
    sort($intervals);
    $footings=[];
    foreach ($intervals as [$from,$to]) {
        $last=array_key_last($footings);
        if ($last!==null && $footings[$last][1]>=$from) {
            $footings[$last][1]=max($footings[$last][1],$to);
        } else {
            $footings[]=[$from,$to];
        }
    }
    return $footings;
}

function joniecLayout(array $side,array $run,array $project,array $pricing,bool $leadingCorner,bool $trailingCorner,int $setback): array
{
    $catalog = $pricing['joniec'];
    $j = $side['joniec'] ?? joniecDefaults($catalog);
    [$postW,$postD,$postH] = $catalog['blocks'][$j['post_sku']];
    [$baseW,$baseD,$baseH] = $catalog['blocks'][$j['base_sku']];
    $rotation = $j['orientation']==='across';
    if ($rotation) {
        [$postW,$postD] = [$postD,$postW];
    }
    $postCap = $j['post_cap']==='none' ? null : joniecCap($catalog,$j['post_sku'],$postW,$postD,$rotation,true);
    $baseCap = $j['base_cap']==='none' ? null : joniecCap($catalog,$j['base_sku'],$baseW,$baseD,false,false);
    $mortarColor = $catalog['colors'][$j['masonry_color']][1];
    $capColors = joniecColorChoices($catalog,$j,true);
    $capKey = $j['cap_color']==='matched'
        ? (isset($capColors[$j['masonry_color']])?$j['masonry_color']:array_key_first($capColors))
        : $j['cap_color'];
    $capColor = $catalog['colors'][$capKey][1];
    $normalHeight = $postH*$j['post_layers'];
    $masonryBase = $baseH*$j['base_layers'];
    $wall = $j['infill']==='wall';
    $noInfill = $j['infill']==='none';
    $wallCourses = max(1,(int)ceil($normalHeight/$baseH));
    $top = $wall ? $wallCourses*$baseH : $masonryBase;
    if ($top > 0) {
        $top += $baseCap['h']??0;
    }
    $infillStyle = joniecInfillStyle($side,$pricing,$j['infill']);
    $gateStyle = joniecInfillStyle($side,$pricing,$wall||$noInfill?$j['gate_infill']:$j['infill']);
    $steel = $j['gate_support']==='steel' || min($postW,$postD)<280;
    $support = $steel ? max(120,$side['post']) : $postW;
    $gateDepth = $steel ? $support : $postD;
    $gateLeafTop=$side['height']*10+26+($masonryBase&&(!$wall&&!$noInfill)?$masonryBase+($baseCap['h']??0):0);
    $gateHeight = max($normalHeight,$gateLeafTop+70);
    $gateHeight = $steel ? $gateHeight : (int)(ceil($gateHeight/$postH)*$postH);
    $margin = (int)ceil(max(0,($postCap['envelope']??$postW)-$postW)/2);
    $length = $run['cm']*10;
    $start = $margin + $setback;
    $end = $length - $margin;
    if ($end-$start<2*$postW+200 && !$side['openings']) {
        throw new DomainException('Odcinek jest za krótki na dwa wybrane słupki JONIEC.');
    }

    $openings = [];
    foreach ($side['openings'] as $i=>$hole) {
        $openings[] = $hole+['cm'=>$hole['width'],'id'=>$run['id'].'-'.$i];
    }
    $banks = joniecBankPositions($openings,$start,$end,$support,$postW);
    $posts = [];
    $bays = [];
    $last = null;
    $makePost = static function(int $x,string $role) use (&$posts,$postW,$postD,$normalHeight,$gateHeight,$steel,$support,$gateDepth,$postH,$j,$postCap): array {
        $gate = $role==='gate';
        $metal = $gate&&$steel;
        $width = $gate?$support:$postW;
        $height = $gate?$gateHeight:$normalHeight;
        $post = ['x_mm'=>$x,'w_mm'=>$width,'d_mm'=>$gate?$gateDepth:$postD,'h_mm'=>$height,'role'=>$role,
            'kind'=>$metal?'steel':'masonry','layers'=>$metal?0:intdiv($height,$postH),
            'sku'=>$metal?null:$j['post_sku'],'cap'=>$metal?null:$postCap];
        $posts[] = $post;
        return $post;
    };
    $addSpans = static function(array $left,array $right) use (&$bays,$makePost,$side,$postW,$wall,$noInfill,$wallCourses,$j,$top): void {
        $a = $left['x_mm']+$left['w_mm']/2;
        $b = $right['x_mm']+$right['w_mm']/2;
        $axis = (int)round($b-$a);
        $module = $side['module']*10;
        $minimum = min(intdiv($module,2),$postW+400);
        $parts = $axis<$minimum?[$axis]:splitFenceSpan($axis,$module,$minimum);
        foreach ($parts as $i=>$part) {
            $more = $i<count($parts)-1;
            $next = $more?$makePost((int)round($a+$part-$postW/2),'intermediate'):$right;
            $from = $left['x_mm']+$left['w_mm'];
            $to = $next['x_mm'];
            $clear = $to-$from;
            if ($clear<=0) {
                throw new DomainException('Brakuje światła między słupkami JONIEC.');
            }
            $axisFrom=$left['x_mm']+$left['w_mm']/2;
            $axisTo=$next['x_mm']+$next['w_mm']/2;
            $measured=(int)round($axisTo-$axisFrom);
            $bays[] = ['kind'=>'span','offset'=>$from/10,'cm'=>$clear/10,'from_mm'=>$from,'to_mm'=>$to,
                'axis_mm'=>$measured,'axis_from_mm'=>$axisFrom,'axis_to_mm'=>$axisTo,
                'cut'=>$measured<$module,'metal'=>!$wall&&!$noInfill,'courses'=>$wall?$wallCourses:$j['base_layers'],'base_top_mm'=>$top];
            $a += $part;
            $left=$next;
        }
    };
    $startRole = $leadingCorner?'corner':'start';
    $endRole = $trailingCorner?'corner':'end';
    foreach ($banks as $bank) {
        $x = $bank['start'];
        if ($last===null && $x>$start) {
            $last=$makePost($start,$startRole);
        }
        $first = $makePost($x,'gate');
        if ($last!==null) {
            $addSpans($last,$first);
        }
        foreach ($bank['holes'] as $hole) {
            $a = $x+$support;
            $x = $a+$hole['cm']*10;
            $last=$makePost($x,'gate');
            $bays[] = array_replace($hole,['from_mm'=>$a,'to_mm'=>$x,'offset'=>$a/10,'requested_offset'=>$hole['offset'],
                'axis_mm'=>$x-$a+$support,'axis_from_mm'=>$a-$support/2,'axis_to_mm'=>$x+$support/2]);
        }
    }
    if ($last===null) {
        $last=$makePost($start,$startRole);
    }
    $space=$end-$last['x_mm']-$last['w_mm'];
    if ($space>0) {
        if ($space<$postW+200) {
            throw new DomainException('Przy końcu odcinka brakuje miejsca na słupek i światło pola. Zmień położenie otworu lub długość odcinka.');
        }
        $lastPost=$makePost($end-$postW,$endRole);
        $addSpans($last,$lastPost);
    }

    usort($posts,static fn($a,$b)=>$a['x_mm']<=>$b['x_mm']);
    usort($bays,static fn($a,$b)=>$a['from_mm']<=>$b['from_mm']);
    $edge=0;
    foreach ($posts as $post) {
        if ($post['x_mm']<$edge || $post['x_mm']+$post['w_mm']>$length) {
            throw new DomainException('Słupki JONIEC nachodzą na siebie lub wychodzą poza odcinek.');
        }
        $edge=$post['x_mm']+$post['w_mm'];
    }
    $warnings = [];
    if ($steel && array_filter($openings,static fn($o)=>$o['kind']!=='gap') && $j['gate_support']!=='steel') {
        $warnings[]='Odcinek '.$run['number'].' · zastosowano niezależne słupki bramowe, ponieważ wybrany bloczek ma bok poniżej 28 cm.';
    }
    if (!$wall && !$noInfill && $top+$side['height']*10>$normalHeight) {
        $warnings[]='Odcinek '.$run['number'].' · wypełnienie wystaje nad słupki. Zwiększ liczbę warstw albo obniż przęsło.';
    }
    if ($j['footing_width']<max($postD,$baseD)) {
        $warnings[]='Odcinek '.$run['number'].' · szerokość fundamentu jest mniejsza niż szerokość elementów murowanych.';
    }
    if (array_filter($side['equipment'],static fn($e)=>in_array($e['kind'],['special-post','masonry-post'],true))) {
        $warnings[]='Odcinek '.$run['number'].' · pozycje słupków JONIEC wynikają z rozstawu i świateł otworów.';
    }
    $leafLaneMm = (int)ceil(max($postD,$baseD,$postCap['depth_envelope']??0,$baseCap['d']??0,$gateDepth)/2)+85;
    $trueOpenings = array_values(array_filter($bays,static fn($b)=>$b['kind']!=='span'));
    $checks = withSlidingClearance($trueOpenings,$run['cm'],$pricing['planner']['sliding_tail_percent']);
    $checks = array_column($checks,null,'id');
    foreach ($bays as &$bay) {
        if ($bay['kind']==='span') {
            continue;
        }
        $existing = $checks[$bay['id']];
        $bay += $existing;
        $bay['leaf_height_mm'] = $gateLeafTop;
        $bay['lane_mm']=$leafLaneMm;
        $bay['hinge_mm']=intdiv($gateDepth,2)+55;
        $bay['support_depth_mm']=$gateDepth;
        // The sliding plane clears the back of the piers and their caps.
        if ($bay['kind']==='sliding' && empty($bay['blocked'])) {
            $bay['track_obstacle'] = slidingTrackCollision($bay,$run,$project['objects'],[$leafLaneMm/10-6,$leafLaneMm/10,$leafLaneMm/10+6]);
            $bay['blocked'] = $bay['track_obstacle'];
        }
        if (in_array($bay['kind'],['swing','wicket'],true)) {
            $bay['blocked'] = swingSweepCollision($bay,$run,$project,$bay['hinge_mm']/10);
        }
        if (!empty($bay['blocked'])) {
            if ($bay['kind']==='sliding') {
                $cause=match (true) {
                    !empty($bay['track_obstacle'])=>' przeszkoda na torze za słupkami.',
                    !empty($bay['shared_track'])=>' tor nakłada się na tor sąsiedniej bramy.',
                    default=>' wymagane '.meters($bay['clearance']).' za słupkami, dostępne '.mmLabel((int)round($bay['free']*10)).'.',
                };
                $warnings[]='Odcinek '.$run['number'].' · brama przesuwna:'.$cause;
            } else {
                $warnings[]='Odcinek '.$run['number'].' · skrzydło może kolidować z sąsiednim bokiem lub obiektem.';
            }
        }
    }
    unset($bay);
    $clearMm = array_sum(array_map(static fn($b)=>$b['kind']==='span'?$b['to_mm']-$b['from_mm']:0,$bays));
    $hardware = [];
    $gatePosts = array_values(array_filter($posts,static fn($post)=>$post['role']==='gate'));
    $devicePost = current(array_filter($gatePosts,static fn($post)=>$post['kind']==='masonry')) ?: $posts[0];
    $wicket = current(array_filter($bays,static fn($bay)=>$bay['kind']==='wicket'));
    if ($wicket) {
        foreach ($posts as $post) {
            if ($post['kind']==='masonry' && $post['x_mm']===$wicket['to_mm']) {
                $devicePost=$post;
                break;
            }
        }
    }
    foreach (['intercom','letterbox','lighting'] as $type) {
        if ($j[$type]) {
            $hardware[]=['kind'=>$type,'offset'=>($devicePost['x_mm']+$devicePost['w_mm']/2)/10,
                'depth_mm'=>$devicePost['d_mm'],'height_mm'=>$devicePost['h_mm']];
        }
    }
    $run['bays']=$bays;
    $run['posts']=array_map(static fn($p)=>$p+['offset'=>($p['x_mm']+$p['w_mm']/2)/10,'section'=>$p['w_mm']],$posts);
    $run['span_cm']=round($clearMm/10,1);
    $run['style']['foundation']=$top/10;
    $run['equipment']=array_merge(array_values(array_filter($side['equipment'],static fn($e)=>!in_array($e['kind'],['special-post','masonry-post'],true))),$hardware);
    $run['joniec']=[
        'settings'=>$j,'name'=>$catalog['systems'][$j['system']]['name'],'texture'=>$catalog['systems'][$j['system']]['texture'],
        'color'=>$mortarColor,'cap_color'=>$capColor,'cap_color_key'=>$capKey,'clear_mm'=>$clearMm,
        'base'=>['sku'=>$j['base_sku'],'w'=>$baseW,'d'=>$baseD,'h'=>$baseH,'cap'=>$baseCap,'top_mm'=>$top],
        'footings'=>joniecFootings($posts,$bays,$j,$length),
        'post_h_mm'=>$postH,'post_cap_height_mm'=>$postCap['h']??0,
        'max_height_mm'=>max($wall||$noInfill?$top:$top+$side['height']*10+26,$gateHeight+($postCap['h']??0)),
        'infill'=>$infillStyle,'gate'=>$gateStyle,'warnings'=>$warnings,'separation_mm'=>$setback,
    ];
    return $run;
}
