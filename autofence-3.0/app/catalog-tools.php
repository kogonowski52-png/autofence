<?php
declare(strict_types=1);

function catalogResolve(array $pricing,mixed $sku,mixed $variant=''): ?array
{
    $store=$pricing['catalog_store']??null;
    if (!$store || !catalogKey($sku,65)||($variant!==''&&!catalogKey($variant,65))) return null;
    return $store->selection($sku,$variant);
}

function catalogReference(array $product): array
{
    return ['sku'=>$product['sku'],'variant'=>$product['variant']??''];
}

function catalogSelected(array $pricing,mixed $ref): ?array
{
    return is_array($ref)?catalogResolve($pricing,$ref['sku']??null,$ref['variant']??''):null;
}

function catalogFenceParameters(array $product): array
{
    return $product['spec']['params']??[];
}

/** Catalog geometry is authoritative while the customer keeps the selected variant attached. */
function catalogStudioBinding(array $input,array $product): array
{
    $params=catalogFenceParameters($product);
    unset($params['length'],$params['labor']);
    if (($product['spec']['kind']??'')==='fence') unset($params['sliding'],$params['swing'],$params['wicket'],$params['motor']);
    return array_replace($input,$params,['advanced'=>'1']);
}

function catalogPlannerChoice(array $product,array $pricing): ?array
{
    $tool=$product['spec']['tool']??'item';
    $label=$product['name'].($product['variant_label']?' · '.$product['variant_label']:'');
    if ($tool==='item') return ['extras'=>[catalogReference($product)+['qty'=>1]],'side'=>[],'opening'=>null,'label'=>$label];
    if ($tool==='basket') {
        $parts=[];
        foreach ($product['spec']['parts'] as [$sku,$qty]) {
            $part=catalogResolve($pricing,$sku);
            if (!$part) return null;
            $parts[]=catalogReference($part)+['qty'=>$qty];
        }
        return ['extras'=>$parts,'side'=>[],'opening'=>null,'label'=>$label];
    }
    if ($tool!=='studio') return null;
    $config=fenceConfiguration(catalogFenceParameters($product)+['advanced'=>'1'],$pricing);
    if (!$config) return null;
    $side=studioProperty($config,$pricing)['edges'][0];
    $kind=$product['spec']['kind']??'fence';
    $opening=null;
    if (!in_array($kind,['fence','kit'],true)) {
        $opening=current(array_filter($side['openings'],static fn($hole)=>$hole['kind']===$kind))?:null;
        if (!$opening) return null;
        $opening['catalog_ref']=catalogReference($product);
    } elseif ($kind==='fence') {
        $side['catalog_ref']=catalogReference($product);
    }
    unset($side['openings'],$side['equipment'],$side['enabled'],$side['labor'],$side['ground']);
    return ['side'=>$side,'opening'=>$opening,'extras'=>[],'label'=>$label];
}

function catalogApplyPlannerSide(array $raw,array $product,array $pricing): array
{
    $choice=catalogPlannerChoice($product,$pricing);
    if (!$choice||$choice['opening']||$choice['extras']) throw new DomainException('Ten produkt nie jest przęsłem do przypisania na całym boku.');
    return array_replace($raw,$choice['side']);
}

function catalogBillLine(array &$items,array $product,int|float $quantity,int $defaultRate,int $manualRate,bool $labor,string $group,array $pricing): void
{
    if ($quantity<=0) return;
    $label=($labor?'Montaż · ':'').$product['name'].(!empty($product['variant_label'])?' · '.$product['variant_label']:'');
    $rate=catalogPrice($product,$pricing,$labor?'labor':'price');
    if ($rate===null&&$product['status']==='published') {
        $items[]=['label'=>$label.' · wycena indywidualna','quantity'=>$quantity,'unit'=>$product['unit'],'price'=>0,'amount'=>0,'group'=>$group,'unpriced'=>true];
    } else {
        plannerItem($items,$label,$quantity,$rate!==null?$product['unit']:($group==='access'?'szt.':'m'),$rate??($manualRate?:$defaultRate),$group);
    }
}
