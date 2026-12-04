<?php
declare(strict_types=1);

function decimalCentimeters(mixed $value, int $min, int $max): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    if (!preg_match('/\A([0-9]{1,5})(?:[.,]([0-9]{1,2}))?\z/', trim((string)$value), $matches)) {
        return null;
    }
    $centimeters = (int)$matches[1] * 100 + (int)str_pad($matches[2] ?? '', 2, '0');
    return $centimeters >= $min && $centimeters <= $max ? $centimeters : null;
}

function allowedKey(mixed $value, array $choices): bool
{
    return (is_string($value) || is_int($value)) && array_key_exists($value, $choices);
}

function fenceConfiguration(array $input, array $pricing): ?array
{
    $selection=null;
    if (!empty($input['produkt'])) {
        $product=catalogResolve($pricing,$input['produkt'],$input['wariant']??'');
        if (!$product||($product['spec']['tool']??'')!=='studio') return null;
        $input=catalogStudioBinding($input,$product);
        if (($product['spec']['kind']??'')!=='kit') $selection=catalogReference($product);
    }
    $type = $input['type'] ?? 'panelowe-3d';
    if (!allowedKey($type, $pricing['types'])) {
        return null;
    }

    $fields = [
        'model' => ['standard', $pricing['models'][$type]],
        'height' => ['150', $pricing['heights']],
        'color' => ['7016', $pricing['colors']],
        'foundation' => ['none', $pricing['foundations']],
        'sliding' => ['0', [0 => 0] + $pricing['gates']['sliding'][1]],
        'swing' => ['0', [0 => 0] + $pricing['gates']['swing'][1]],
        'wicket' => ['0', [0 => false, 1 => true]],
        'motor' => ['none', ['none' => null] + $pricing['motors']],
        'labor' => ['0', [0 => false, 1 => true]],
    ];
    $configuration = ['type' => $type];
    if ($selection) $configuration['catalog_ref']=$selection;
    foreach ($fields as $name => [$default, $choices]) {
        $value = $input[$name] ?? $default;
        if (!allowedKey($value, $choices)) {
            return null;
        }
        $configuration[$name] = $value;
    }

    $length = decimalCentimeters($input['length'] ?? '50', 100, 500000);
    if ($length === null || ($configuration['motor'] !== 'none' && !(int)$configuration['sliding'] && !(int)$configuration['swing'])) {
        return null;
    }
    $configuration['length_cm'] = $length;
    foreach (['height', 'sliding', 'swing', 'wicket', 'labor'] as $name) {
        $configuration[$name] = (int)$configuration[$name];
    }
    return ($input['advanced'] ?? null) === '1'||in_array($type,['joniec','grzebieniowe'],true) ? normalizeDesign($input, $configuration, $pricing) : $configuration;
}

function fenceFields(array $configuration): array
{
    $fields = $configuration;
    $fields['length'] = number_format($configuration['length_cm'] / 100, 2, '.', '');
    unset($fields['length_cm']);
    if (isset($fields['catalog_ref'])) {
        $fields['produkt']=$fields['catalog_ref']['sku'];
        $fields['wariant']=$fields['catalog_ref']['variant'];
        unset($fields['catalog_ref']);
    }
    if (isset($fields['joniec'])) {
        foreach ($fields['joniec'] as $name=>$value) $fields['j_'.$name]=$value;
        unset($fields['joniec']);
    }
    if (isset($fields['comb'])) {
        foreach ($fields['comb'] as $name=>$value) $fields['c_'.$name]=$value;
        unset($fields['comb']);
    }
    if (isset($fields['design'])) {
        $design = $fields['design'];
        unset($fields['design'], $design['measurement_cm']);
        $fields += $design + ['advanced'=>'1'];
        $fields['length'] = number_format($configuration['design']['measurement_cm']/100, 2, '.', '');
    }
    return $fields;
}

function meterRate(int $centimeters, int $centsPerMeter): int
{
    return intdiv($centimeters * $centsPerMeter + 50, 100);
}

function estimateFence(array $configuration, array $pricing): array
{
    if (isset($configuration['design'])) return detailedEstimate($configuration,$pricing);
    $type = $configuration['type'];
    $length = $configuration['length_cm'];
    $height = $pricing['heights'][$configuration['height']];
    $model = $pricing['models'][$type][$configuration['model']][1];
    $color = $pricing['colors'][$configuration['color']][2];
    $fence = meterRate($length, $pricing['types'][$type][1] * $height + ($model + $color) * 100);
    $foundation = meterRate($length, $pricing['foundations'][$configuration['foundation']][1] * 100);
    $access = $configuration['wicket'] ? $pricing['wicket']['rate'] : 0;
    $accessLabor = $configuration['wicket'] ? $pricing['wicket']['mounting'] : 0;
    $motor = 0;
    foreach ($pricing['gates'] as $gate => [, $widths, $mounting]) {
        $width = $configuration[$gate];
        if ($width === 0) {
            continue;
        }
        $access += $widths[$width];
        $accessLabor += $mounting;
        if ($configuration['motor'] !== 'none') {
            $automation = $pricing['motors'][$configuration['motor']];
            $motor += $automation[1][$gate];
            $accessLabor += $automation[2][$gate];
        }
    }

    $materials = $fence + $foundation + ($access + $motor) * 100;
    $labor = $configuration['labor'] ? meterRate($length, $pricing['mounting'][$type] * 100) + $accessLabor * 100 : 0;
    return [
        'fence' => $fence, 'foundation' => $foundation, 'access' => $access * 100, 'motor' => $motor * 100,
        'materials' => $materials, 'labor' => $labor, 'total' => $materials + $labor,
    ];
}

function meters(int $centimeters): string
{
    return rtrim(rtrim(number_format($centimeters / 100, 2, ',', ' '), '0'), ',') . ' m';
}

function money(int $cents): string
{
    return number_format($cents / 100, 2, ',', ' ') . ' zł';
}

function fenceSummary(array $configuration, array $pricing): array
{
    $type = $configuration['type'];
    $summary = [
        'Ogrodzenie' => $pricing['types'][$type][0] . ' · ' . $pricing['models'][$type][$configuration['model']][0],
        'Długość przęseł' => meters($configuration['length_cm']),
        'Wysokość' => meters($configuration['height']),
        'Kolor' => 'RAL ' . $configuration['color'] . ' · ' . $pricing['colors'][$configuration['color']][0],
        'Podmurówka' => $pricing['foundations'][$configuration['foundation']][0],
    ];
    if (isset($configuration['joniec'])) {
        $j=$configuration['joniec'];
        $layout=plannerRuns(studioProperty($configuration,$pricing),$pricing);
        $summary['Ogrodzenie']=$pricing['joniec']['systems'][$j['system']]['name'].' · '.$pricing['joniec']['infills'][$j['infill']][0];
        unset($summary['Długość przęseł']);
        $summary['Długość całkowita']=mmLabel(array_sum(array_column($layout['runs'],'cm'))*10);
        $summary['Światła pól między słupkami']=mmLabel(array_sum(array_map(static fn($run)=>$run['joniec']['clear_mm'],$layout['runs'])));
        $summary['Bloczki słupkowe']=$j['post_sku'].' · '.$j['post_layers'].' warstw';
        $summary['Podmurówka']=$j['infill']==='wall'?'Mur z bloczków '.$j['base_sku']:($j['base_layers']?$j['base_layers'].' warstw · '.$j['base_sku']:'Bez podmurówki');
    }
    if ($configuration['sliding']) {
        $summary['Brama przesuwna'] = meters($configuration['sliding']);
    }
    if ($configuration['swing']) {
        $summary['Brama dwuskrzydłowa'] = meters($configuration['swing']);
    }
    if ($configuration['wicket']) {
        $summary['Furtka'] = meters($configuration['design']['wicket_width'] ?? $pricing['wicket']['width']);
    }
    if ($configuration['motor'] !== 'none') {
        $summary['Automatyka'] = $pricing['motors'][$configuration['motor']][0];
    }
    if (isset($configuration['design'])) {
        $d=$configuration['design'];
        $summary['Cała linia z otworami']=meters($configuration['length_cm']+$configuration['sliding']+$configuration['swing']+$configuration['wicket']*$d['wicket_width']);
        $summary['Rozstaw słupków']=meters($d['module']);
        $summary['Narożniki']=$d['path_mode']==='rectangle'?'4':(string)$d['corners'];
        if ($d['path_mode']==='rectangle') {
            $summary['Wymiary działki']=meters(decimalCentimeters($d['plot_width'],100,125000)).' × '.meters(decimalCentimeters($d['plot_depth'],100,125000));
        }
        if ($d['segments']!=='') $summary['Odcinki przęseł']=str_replace(';',' + ',str_replace('.',',',$d['segments'])).' m';
        $summary['Dojazd']=str_replace('.',',',$d['distance']).' km';
    }
    $summary['Montaż'] = $configuration['labor'] ? 'Z montażem' : 'Same materiały';
    return $summary;
}
