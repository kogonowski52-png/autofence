<?php
declare(strict_types=1);

function hasComb(array $side): bool
{
    return $side['type']==='grzebieniowe' || ($side['type']==='joniec' &&
        in_array('comb',[$side['joniec']['infill']??null,$side['joniec']['gate_infill']??null],true));
}

function combDefaults(array $pricing,string $model): array
{
    [,$w,$d,$spacing,$rail,$post]=$pricing['comb']['models'][$model]??$pricing['comb']['models']['standard'];
    return compact('w','d','spacing','rail','post');
}

function normalizeComb(array $raw,array $pricing,string $model): array
{
    $settings=array_replace(combDefaults($pricing,$model),array_intersect_key($raw,array_flip(['w','d','spacing','rail','post'])));
    foreach (['w'=>[20,120],'d'=>[20,140],'spacing'=>[15,150]] as $key=>[$lo,$hi]) {
        $value=filter_var($settings[$key],FILTER_VALIDATE_INT);
        if ($value===false || $value<$lo || $value>$hi) throw new DomainException('Sprawdź szerokość, głębokość i prześwit profilu grzebieniowego.');
        $settings[$key]=$value;
    }
    if (!in_array($settings['rail'],['visible','hidden'],true)||!in_array($settings['post'],['steel','masonry'],true)) {
        throw new DomainException('Wybierz belkę dolną i materiał słupka.');
    }
    return $settings;
}

/** An array of identical profiles measured from the inner face of the left support. */
function combFit(int $width,array $comb): array
{
    $step=$comb['w']+$comb['spacing'];
    $count=max(0,intdiv(max(0,$width)+$comb['spacing'],$step));
    $used=$count>0?$count*$step-$comb['spacing']:0;
    return ['width_mm'=>$width,'count'=>$count,'step_mm'=>$step,'start_mm'=>($width-$used)/2];
}

function combTrim(array $run,int $offset,int $direction): int
{
    $post=$run['posts'][$offset]??$run['junctions'][$offset]??null;
    if (!$post) return 55;
    $half=match($post['kind']) {
        'masonry-post'=>190,
        'special-post'=>max(60,$post['section']/2),
        default=>$post['section']/2,
    };
    return (int)max(5,$half+10*$direction*($post['inset']??0)+5);
}

function combParts(array $fit,int $height,array $style,array $pricing): array
{
    $comb=$style['comb'];
    $rates=$pricing['comb']['rates'];
    $profileRate=estimateRate($pricing,'comb.rates.profile_40x60',(int)round($rates['profile_40x60']*($comb['w']+$comb['d'])/100));
    $profileMeters=$fit['count']*$height/100;
    return [
        ['Profile grzebieniowe · '.$comb['w'].' × '.$comb['d'].' mm · '.$fit['count'].' szt.',$profileMeters,'m',$profileRate],
        [$comb['rail']==='hidden'?'Dolna belka ukryta':'Dolna belka widoczna',$fit['width_mm']/1000,'m',estimateRate($pricing,'comb.rates.rail_'.$comb['rail'],$rates['rail_'.$comb['rail']])],
        ['Mocowania konstrukcji dolnej',2,'szt.',estimateRate($pricing,'comb.rates.end_fixing',$rates['end_fixing'])],
    ];
}
