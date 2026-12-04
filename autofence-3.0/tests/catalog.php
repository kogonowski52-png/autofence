<?php
declare(strict_types=1);

foreach (['estimates','design','fence-geometry','planner','planner-estimate','fence-scene','catalog','catalog-tools'] as $module) {
    require __DIR__.'/../app/'.$module.'.php';
}
require __DIR__.'/../app/views/components.php';
$p=require __DIR__.'/../config/pricing.php';

function catalogTest(mixed $actual,mixed $expected): void
{
    if ($actual!==$expected) throw new RuntimeException('Otrzymano '.var_export($actual,true).', oczekiwano '.var_export($expected,true));
}

$cfg=fenceConfiguration(['type'=>'grzebieniowe','model'=>'standard','length'=>'10'],$p);
$estimate=plannerEstimate(studioProperty($cfg,$p),$p);
$first=$estimate['layout']['runs'][0]['bays'][0]['comb'];
catalogTest($first['width_mm'],2430);
catalogTest($first['count'],26);
catalogTest($first['start_mm'],7.5);
catalogTest($estimate['stats']['comb_profiles'],104);
catalogTest($estimate['total'],$estimate['net']+$estimate['vat']);
$scene=fenceScene($cfg,$p);
$svg=fenceElevation($scene,'grzebieniowe');
catalogTest(substr_count($svg,'data-comb-profile='),104);
catalogTest(substr_count($svg,'data-bottom-rail="visible"'),4);
echo "OK — przekrój, prześwit, liczba profili i 2D zgodne z przedmiarem\n";

foreach ($p['comb']['models'] as $model=>$preset) {
    $cfg=fenceConfiguration(['type'=>'grzebieniowe','model'=>$model,'length'=>'16','sliding'=>'400','wicket'=>'1'],$p);
    if (!$cfg) throw new RuntimeException('Nieprawidłowy wariant '.$model);
    catalogTest($cfg['comb']['w'],$preset[1]);
    catalogTest((int)estimateFence($cfg,$p)['pending'],0);
}
$j=fenceConfiguration(['type'=>'joniec','j_infill'=>'comb','length'=>'16','swing'=>'350'],$p);
$mix=fenceScene($j,$p)['runs'][0];
catalogTest($mix['joniec']['infill']['style'],'comb');
catalogTest($mix['joniec']['gate']['style'],'comb');
echo "OK — osiem wariantów, wjazdy i mieszane przęsła JONIEC\n";

$product=catalogProductDefaults();
$product['price_net']=12000;
$product['status']='published';
catalogTest(catalogPrice($product,$p),null);
$product['approved']=1;
catalogTest(catalogPrice($product,$p),12000);
$rates=catalogApplyRates($p,['design_rates.transport'=>444,'design_rates.vat'=>19,'joniec.blocks.BH28.4'=>3000,
    'comb.rates.rail_hidden'=>10200,'wicket.width'=>130,'types.panelowe-3d.2'=>10]);
catalogTest($rates['design_rates']['transport'],444);
catalogTest($rates['design_rates']['vat'],19);
catalogTest($rates['joniec']['blocks']['BH28'][4],3000);
catalogTest($rates['comb']['rates']['rail_hidden'],10200);
catalogTest($rates['wicket']['width'],100);
catalogTest($rates['types']['panelowe-3d'][2],'mesh3d');
catalogTest(count(catalogKits()),20);
echo "OK — status cen, centralne stawki i 20 zestawów\n";
