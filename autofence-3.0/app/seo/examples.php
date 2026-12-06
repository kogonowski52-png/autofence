<?php
declare(strict_types=1);

function seoExamplePresets(): array
{
    $panel = ['type'=>'panelowe-3d','module'=>'250','height'=>'150'];
    return [
        'panel-25'=>['Panel 3D · 25 m',$panel+['length'=>'25'],true],
        'panel-50'=>['Panel 3D · 50 m',$panel+['length'=>'50'],false],
        'panel-100'=>['Panel 3D · 100 m',$panel+['length'=>'100'],false],
        'palisade-20'=>['Palisada pozioma · 20 m',['type'=>'palisadowe-poziome','length'=>'20'],true],
        'vertical-20'=>['Palisada pionowa · 20 m',['type'=>'palisadowe-pionowe','length'=>'20'],true],
        'comb-20'=>['Ogrodzenie grzebieniowe · 20 m',['type'=>'grzebieniowe','length'=>'20'],true],
        'joniec-16'=>['ROMA Horizon · 16 m z wjazdem',['type'=>'joniec','j_system'=>'horizon','length'=>'16','sliding'=>'400','wicket'=>'1'],true],
        'sliding-4'=>['Brama przesuwna · 4 m z napędem',['type'=>'palisadowe-poziome','length'=>'15','sliding'=>'400','motor'=>'standard'],true],
        'swing-350'=>['Brama dwuskrzydłowa · 3,50 m',['type'=>'palisadowe-pionowe','length'=>'12','swing'=>'350','wicket'=>'1'],true],
        'slope'=>['Panel 3D z podmurówką · rysunek odcinka',['type'=>'panelowe-3d','length'=>'12','foundation'=>'prefab','ground'=>'slope'],true],
        'plot-20-30'=>['Działka 20 × 30 m',[],false],
    ];
}

function seoServiceExamples(string $slug): array
{
    return match ($slug) {
        'ogrodzenia-panelowe','ogrodzenia-panelowe-3d'=>['panel-25'],
        'ogrodzenia-palisadowe','ogrodzenia-palisadowe-poziome'=>['palisade-20'],
        'ogrodzenia-palisadowe-pionowe'=>['vertical-20'],
        'ogrodzenia-grzebieniowe'=>['comb-20'],
        'ogrodzenia-joniec','joniec-horizon'=>['joniec-16'],
        'bramy-przesuwne','automatyka-bramowa'=>['sliding-4'],
        'bramy-dwuskrzydlowe','furtki-na-wymiar'=>['swing-350'],
        'fundamenty-pod-ogrodzenia'=>['slope'],
        'monitoring'=>['camera-plan'],
        'wideodomofony','kontrola-wjazdu'=>['conduit'],
        default=>[],
    };
}

function seoBuildExample(string $key,array $pricing,array $approved,bool $drawing): ?array
{
    $preset = seoExamplePresets()[$key] ?? null;
    if (!$preset) return null;
    [$title,$query,$draw] = $preset;
    $pricing['demo'] = false;
    $pricing['public_rates'] = $approved;
    $distance = 20;
    $svg = '';
    if ($key === 'plot-20-30') {
        $project = plannerStarter();
        $project['distance'] = $distance*100;
        $editor = '/planer-ogrodzenia';
    } else {
        $query += ['advanced'=>'1','basis'=>'total','labor'=>'1','distance'=>(string)$distance];
        $config = fenceConfiguration($query,$pricing);
        if (!$config) return null;
        $project = studioProperty($config,$pricing);
        if ($drawing && $draw) $svg = fenceElevation(fenceScene($config,$pricing),$config['type']);
        $editor = '/konfigurator?'.http_build_query($query);
    }
    $estimate = plannerEstimate($project,$pricing);
    $materials = ['materials','foundation'];
    $labor = ['labor','prep'];
    $equipment = ['access','motor','equipment'];
    $groups = ['Materiały i fundament'=>$materials,'Robocizna'=>$labor,'Wyposażenie i wjazd'=>$equipment,'Transport'=>['transport']];
    $costs = [];
    foreach ($groups as $label=>$keys) {
        $items = array_filter($estimate['items'],static fn(array $item): bool => in_array($item['group'],$keys,true));
        if (!$items) { $costs[$label] = '—'; continue; }
        $pending = array_filter($items,static fn(array $item): bool => !empty($item['unpriced']));
        $costs[$label] = $pending ? 'Indywidualna wycena' : money(array_sum(array_column($items,'amount')));
    }
    foreach (['net'=>'Netto','vat'=>'VAT','total'=>'Brutto'] as $name=>$label) {
        $costs[$label] = $estimate['pending'] ? 'Po pełnej wycenie' : money($estimate[$name]);
    }
    $materials = array_filter($estimate['items'],static fn(array $item): bool => in_array($item['group'],['materials','foundation','access','motor','equipment'],true));
    return compact('title','distance','svg','editor','costs','materials');
}
