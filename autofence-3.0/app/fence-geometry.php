<?php
declare(strict_types=1);
require_once __DIR__.'/joniec.php';
require_once __DIR__.'/comb.php';

/** All plan dimensions are integer centimeters. */
function edgeLength(array $a, array $b): int
{
    return (int) round(hypot($b[0] - $a[0], $b[1] - $a[1]));
}

function signedPlanArea(array $points): int
{
    $twiceArea = 0;
    foreach ($points as $i => $point) {
        $next = $points[($i + 1) % count($points)];
        $twiceArea += $point[0] * $next[1] - $next[0] * $point[1];
    }
    return $twiceArea;
}

function orientation(array $a, array $b, array $c): int
{
    return (($b[0]-$a[0])*($c[1]-$a[1]) - ($b[1]-$a[1])*($c[0]-$a[0])) <=> 0;
}

function onFenceSegment(array $a, array $b, array $point): bool
{
    return $point[0] >= min($a[0],$b[0]) && $point[0] <= max($a[0],$b[0])
        && $point[1] >= min($a[1],$b[1]) && $point[1] <= max($a[1],$b[1])
        && orientation($a,$b,$point) === 0;
}

function fenceSegmentsCross(array $a, array $b, array $c, array $d): bool
{
    $abC=orientation($a,$b,$c); $abD=orientation($a,$b,$d);
    $cdA=orientation($c,$d,$a); $cdB=orientation($c,$d,$b);
    return ($abC*$abD<0 && $cdA*$cdB<0)
        || onFenceSegment($a,$b,$c) || onFenceSegment($a,$b,$d)
        || onFenceSegment($c,$d,$a) || onFenceSegment($c,$d,$b);
}

function checkFencePath(array $points, bool $closed): void
{
    $n = count($points);
    if ($n < ($closed ? 3 : 2)) throw new DomainException('Dodaj punkty potrzebne do wyznaczenia ogrodzenia.');
    $count = $closed ? $n : $n-1;
    for ($i=0; $i<$count; $i++) {
        $a=$points[$i]; $b=$points[($i+1)%$n];
        if (edgeLength($a,$b)<50) throw new DomainException('Odcinek musi mieć co najmniej 0,50 m.');
        for ($j=$i+1; $j<$count; $j++) {
            $c=$points[$j]; $d=$points[($j+1)%$n];
            $next=$j===$i+1;
            $wrap=$closed && $i===0 && $j===$count-1;
            if ($next || $wrap) {
                if (($next && (onFenceSegment($a,$b,$d)||onFenceSegment($c,$d,$a)))
                    || ($wrap && (onFenceSegment($a,$b,$c)||onFenceSegment($c,$d,$b)))) {
                    throw new DomainException('Sąsiednie odcinki zachodzą na siebie.');
                }
            } elseif (fenceSegmentsCross($a,$b,$c,$d)) {
                throw new DomainException('Odcinki przecinają się lub dotykają poza sąsiednim narożnikiem.');
            }
        }
    }
    if ($closed && signedPlanArea($points)===0) throw new DomainException('Zamknięty obwód musi mieć powierzchnię.');
}

function splitFenceSpan(int $length, int $module, int $minimum): array
{
    if ($length === 0) return [];
    if ($length < $minimum) throw new DomainException('Zostaw co najmniej '.meters($minimum).' na każde pole między otworami lub słupkami.');
    $n=(int)ceil($length/$module);
    $parts=array_fill(0,$n,$module);
    $last=$length-($n-1)*$module;
    if ($n>1 && $last<$minimum) {
        $parts[$n-2]-=$minimum-$last;
        $last=$minimum;
    }
    $parts[$n-1]=$last;
    return $parts;
}

/** Lay out openings and reserved posts before placing whole or cut spans. */
function fenceRunLayout(int $length, int $module, int $minimum, array $openings, array $markers=[]): array
{
    $breaks=$openings;
    foreach ($markers as $marker) $breaks[]=['kind'=>'marker','offset'=>$marker['offset'],'cm'=>0];
    usort($breaks,static fn($a,$b)=>[$a['offset'],$a['cm']]<=>[$b['offset'],$b['cm']]);
    $bays=[]; $cursor=0;
    $spans=static function(int $end) use (&$bays,&$cursor,$module,$minimum): void {
        foreach (splitFenceSpan($end-$cursor,$module,$minimum) as $cm) {
            $bays[]=['kind'=>'span','offset'=>$cursor,'cm'=>$cm,'cut'=>$cm<$module];
            $cursor+=$cm;
        }
    };
    foreach ($breaks as $opening) {
        $start=$opening['offset']; $end=$start+$opening['cm'];
        if ($start<$cursor || $end>$length || $start<0) throw new DomainException('Otwory lub słupki nachodzą na siebie albo wychodzą poza odcinek.');
        $spans($start);
        if ($opening['cm']>0) $bays[]=$opening;
        $cursor=$end;
    }
    $spans($length);
    return $bays;
}

function withSlidingClearance(array $openings, int $length, int $tailPercent, array $markers=[]): array
{
    usort($openings,static fn($a,$b)=>$a['offset']<=>$b['offset']);
    foreach ($openings as $i=>&$gate) {
        if ($gate['kind']!=='sliding') continue;
        $gate['tail']=(int)ceil($gate['cm']*$tailPercent/100);
        $gate['clearance']=$gate['cm']+$gate['tail'];
        $gate['free']=$gate['direction']==='left'
            ? $gate['offset']-(isset($openings[$i-1]) ? $openings[$i-1]['offset']+$openings[$i-1]['cm'] : 0)
            : ($openings[$i+1]['offset']??$length)-$gate['offset']-$gate['cm'];
        foreach ($markers as $marker) {
            $extra=$marker['kind']==='masonry-post'?32:15;
            $distance=$gate['direction']==='left'?$gate['offset']-$marker['offset']:$marker['offset']-$gate['offset']-$gate['cm'];
            if ($distance>=0) $gate['free']=max(0,min($gate['free'],$distance-$extra));
        }
        $gate['blocked']=$gate['free']<$gate['clearance'];
    }
    unset($gate);
    for ($i=1;$i<count($openings);$i++) {
        $left=$openings[$i-1]; $right=$openings[$i];
        if ($left['kind']!=='sliding'||$right['kind']!=='sliding'||$left['direction']!=='right'||$right['direction']!=='left') continue;
        if ($left['blocked']||$right['blocked']||$left['clearance']+$right['clearance']<=$left['free']) continue;
        $openings[$i-1]['blocked']=$openings[$i]['blocked']=true;
        $openings[$i-1]['shared_track']=$openings[$i]['shared_track']=true;
    }
    return $openings;
}

function fenceSceneStyle(array $configuration,array $pricing): array
{
    return [
        'comb'=>$configuration['comb']??combDefaults($pricing,$configuration['model']),
        'height'=>$configuration['height'],
        'foundation'=>$configuration['foundation']==='none' ? 0 : ($configuration['base_height']??$configuration['design']['base_height']??$pricing['foundations'][$configuration['foundation']][2]),
        'style'=>$pricing['types'][$configuration['type']][2],
        'density'=>$pricing['models'][$configuration['type']][$configuration['model']][2],
        'color'=>$pricing['colors'][$configuration['color']][1],
        'post'=>$configuration['post']??$configuration['design']['post']??60,
        'profile'=>$configuration['profile']??$configuration['design']['profile']??40,
        'spacing'=>$configuration['spacing']??$configuration['design']['spacing']??40,
        'ground'=>$configuration['ground']??$configuration['design']['ground']??'level',
    ];
}
