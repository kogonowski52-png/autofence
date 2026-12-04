<?php
declare(strict_types=1);

require_once __DIR__.'/joniec-layout.php';
require_once __DIR__.'/joniec-bill.php';

function joniecDefaults(array $catalog, string $system = 'horizon'): array
{
    $s = $catalog['systems'][$system];
    return [
        'system'=>$system, 'post_sku'=>$s['posts'][0], 'base_sku'=>$s['base'][0], 'orientation'=>'along',
        'masonry_color'=>$s['colors'][0], 'cap_color'=>'matched', 'post_cap'=>'catalog', 'base_cap'=>'catalog',
        'post_layers'=>max(5,(int)ceil(1980/$catalog['blocks'][$s['posts'][0]][2])), 'base_layers'=>1,
        'infill'=>'horizontal', 'gate_infill'=>'horizontal', 'gate_support'=>'auto',
        'footing'=>'strip', 'footing_width'=>450, 'footing_depth'=>900,
        'vertical_rods'=>4, 'horizontal_rods'=>4, 'vertical_diameter'=>12, 'horizontal_diameter'=>12,
        'post_litres'=>'', 'base_litres'=>'', 'intercom'=>0, 'letterbox'=>0, 'lighting'=>0,
    ];
}

function joniecColorChoices(array $catalog, array $settings, bool $caps = false): array
{
    $system = $catalog['systems'][$settings['system']];
    $colors = $system['colors'];
    $skus = [$settings['post_sku'], $settings['base_sku']];
    foreach ($skus as $sku) {
        $limit = $caps
            ? ($catalog['cap_colors'][$catalog['blocks'][$sku][3]] ?? $colors)
            : ($catalog['limited_colors'][$sku] ?? $colors);
        $colors = array_values(array_intersect($colors,$limit));
    }
    return array_intersect_key(array_map(static fn($v)=>$v[0],$catalog['colors']),array_flip($colors));
}

/** The two configured masonry pieces may have different depths, but share a selected finish. */
function normalizeJoniec(array $input, array $catalog): array
{
    $system = $input['system'] ?? 'horizon';
    if (!allowedKey($system,$catalog['systems'])) {
        throw new DomainException('Wybierz system bloczków JONIEC z katalogu.');
    }
    $defaults = joniecDefaults($catalog,$system);
    $s = $catalog['systems'][$system];
    $settings = $defaults;
    $choices = [
        'post_sku'=>array_flip($s['posts']), 'base_sku'=>array_flip($s['base']),
        'orientation'=>['along'=>1,'across'=>1], 'infill'=>$catalog['infills'],
        'gate_infill'=>array_filter($catalog['infills'],static fn($infill)=>$infill[1]!==null),
        'post_cap'=>['catalog'=>1,'none'=>1], 'base_cap'=>['catalog'=>1,'none'=>1],
        'gate_support'=>['auto'=>1,'masonry'=>1,'steel'=>1], 'footing'=>['strip'=>1,'pads'=>1],
    ];
    foreach ($choices as $key=>$options) {
        $value = $input[$key] ?? $defaults[$key];
        if (!allowedKey($value,$options)) {
            throw new DomainException('Sprawdź kompatybilność elementów JONIEC.');
        }
        $settings[$key] = $value;
    }
    foreach (['post_layers'=>[2,22],'base_layers'=>[0,12],'footing_width'=>[200,1400],'footing_depth'=>[400,2000],
        'vertical_rods'=>[0,12],'horizontal_rods'=>[0,12],'vertical_diameter'=>[6,20],'horizontal_diameter'=>[6,20],
        'intercom'=>[0,1],'letterbox'=>[0,1],'lighting'=>[0,1]] as $key=>[$min,$max]) {
        $value = $input[$key] ?? $defaults[$key];
        if ((!is_int($value)&&(!is_string($value)||!preg_match('/\A[0-9]+\z/D',$value))) || (int)$value<$min || (int)$value>$max) {
            throw new DomainException('Sprawdź liczbę warstw, średnicę prętów i wymiary fundamentu.');
        }
        $settings[$key] = (int)$value;
    }
    $colors = joniecColorChoices($catalog,$settings);
    $color = $input['masonry_color'] ?? $defaults['masonry_color'];
    $settings['masonry_color'] = allowedKey($color,$colors) ? $color : array_key_first($colors);
    $caps = joniecColorChoices($catalog,$settings,true);
    $cap = $input['cap_color'] ?? 'matched';
    $settings['cap_color'] = allowedKey($cap,$caps) ? $cap : 'matched';
    foreach (['post_litres','base_litres'] as $key) {
        $volume = $input[$key] ?? '';
        if ($volume!=='' && ((!is_numeric($volume))||(float)$volume<=0||(float)$volume>100)) {
            throw new DomainException('Podaj objętość komory w litrach lub zostaw puste pole.');
        }
        $settings[$key] = $volume==='' ? '' : (float)$volume;
    }

    if ($settings['base_layers'] || $settings['infill']==='wall') {
        $settings['footing'] = 'strip';
    }
    return $settings;
}

function joniecFrontPreset(array $pricing, string $system='horizon', array $overrides=[]): array
{
    $catalog = $pricing['joniec'];
    return normalizeJoniec(array_replace(joniecDefaults($catalog,$system),$overrides),$catalog);
}

function joniecPresets(): array
{
    return [
        'grafit'=>['Horizon grafit i palisada antracytowa','horizon',[],[]],
        'onyx'=>['Horizon onyx i palisada pozioma','horizon',['masonry_color'=>'onyx'],[]],
        'bialy'=>['Horizon biały i czarne przęsła','horizon',['masonry_color'=>'bialy'],['color'=>'9005']],
        'mega'=>['ROMA Mega i szerokie profile','mega',['infill'=>'wide'],['model'=>'premium','height'=>125]],
        'gorc'=>['GORC de Luxe i palisada pionowa','gorc-deluxe',['infill'=>'vertical','post_sku'=>'GUD+GAD'],['height'=>125,'color'=>'8017']],
        'wjazd'=>['Wjazd z furtką i automatyką','horizon',['letterbox'=>1,'lighting'=>1,'intercom'=>1],['sliding'=>400,'wicket'=>1,'motor'=>'standard','labor'=>1,'slide_direction'=>'left']],
        'wysoka'=>['Horizon z wysoką podmurówką','horizon',['base_layers'=>4,'post_layers'=>11],['height'=>100]],
        'bez'=>['Horizon bez podmurówki','horizon',['base_layers'=>0,'footing'=>'pads'],[]],
        'mur'=>['Pełny mur z bloczków','horizon',['infill'=>'wall','post_layers'=>10],[]],
    ];
}

function mmLabel(int $mm): string
{
    return rtrim(rtrim(number_format($mm/1000,3,',',''),'0'),',').' m';
}
