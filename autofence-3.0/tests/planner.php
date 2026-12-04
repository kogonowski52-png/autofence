<?php
declare(strict_types=1);

require __DIR__.'/../app/estimates.php';
require __DIR__.'/../app/design.php';
require __DIR__.'/../app/fence-geometry.php';
require __DIR__.'/../app/planner.php';
require __DIR__.'/../app/planner-estimate.php';
require __DIR__.'/../app/fence-scene.php';

$pricing = require __DIR__.'/../config/pricing.php';

function eq(mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('Otrzymano '.var_export($actual,true).', oczekiwano '.var_export($expected,true));
    }
}

function rejects(callable $run, string $contains): void
{
    try {
        $run();
    } catch (DomainException $error) {
        eq(str_contains($error->getMessage(), $contains), true);
        return;
    }
    throw new RuntimeException('Nie odrzucono nieprawidłowego projektu.');
}

function property(array $points, bool $closed = true): array
{
    return ['version'=>1,'name'=>'Projekt testowy','closed'=>$closed,'points'=>$points,
        'edges'=>array_fill(0,count($points)-($closed?0:1),plannerSideDefaults()),'objects'=>[],'distance'=>0];
}

function aperture(string $kind, int $offset, int $width, string $direction = 'inside', string $motor = 'none'): array
{
    return compact('kind','offset','width','direction','motor');
}

function bill(array $project): array
{
    global $pricing;
    return plannerEstimate(normalizePlanner($project,$pricing),$pricing);
}

function checkLayout(array $cost): void
{
    foreach ($cost['layout']['runs'] as $side) {
        if (!$side['enabled']) continue;
        eq($side['cm'], array_sum(array_column($side['bays'],'cm')));
        $cursor=0;
        foreach ($side['bays'] as $bay) {
            eq($bay['offset'],$cursor);
            if ($bay['kind']==='span') eq($bay['cm']>=50,true);
            $cursor+=$bay['cm'];
        }
    }
}

$tests = [
    'Prostokąt 20 × 30 m i powierzchnia 600 m²' => function () {
        $cost=bill(property([[0,0],[2000,0],[2000,3000],[0,3000]]));
        eq($cost['perimeter_cm'],10000);
        eq((float)$cost['area_m2'],600.0);
        eq($cost['stats']['spans'],40);
        eq($cost['stats']['corner'],4);
        eq($cost['stats']['intermediate'],36);
        checkLayout($cost);
    },
    'Kwadrat 10 × 10 m z bramą 4 m: obwód 40 m, przęsła 36 m' => function () {
        $project=property([[0,0],[1000,0],[1000,1000],[0,1000]]);
        $before=bill($project);
        $project['edges'][0]['openings']=[aperture('sliding',300,400,'right')];
        $cost=bill($project);
        eq($cost['project']['points'],$before['project']['points']);
        eq($cost['perimeter_cm'],4000);
        eq($cost['layout']['span_cm'],3600);
        eq($cost['stats']['sliding'],1);
        eq($cost['groups']['access'],445000);
        eq($cost['stats']['corner'],4);
        checkLayout($cost);
    },
    'Prostokąt 10 × 10 m w dotychczasowym konfiguratorze' => function () use ($pricing) {
        $fields=['advanced'=>'1','path_mode'=>'rectangle','plot_width'=>'10','plot_depth'=>'10','sliding'=>400];
        $config=fenceConfiguration($fields,$pricing);
        eq($config['length_cm'],3600);
        eq(array_column(fenceScene($config,$pricing)['runs'],'cm'),[1000,1000,1000,1000]);
        eq(fenceSummary($config,$pricing)['Narożniki'],'4');
        eq(fenceConfiguration(fenceFields($config),$pricing),$config);
    },
    'Prostokąt z furtką na końcu ostatniego boku zachowuje domknięcie' => function () use ($pricing) {
        $config=fenceConfiguration(['advanced'=>'1','path_mode'=>'rectangle','wicket'=>1,'wicket_position'=>'end'],$pricing);
        $scene=fenceScene($config,$pricing);
        eq($scene['runs'][3]['bays'][4]['kind'],'wicket');
        eq($scene['runs'][3]['to'],$scene['runs'][0]['from']);
        eq(count($scene['runs'][0]['junctions']),1);
    },
    'Działka w kształcie L' => function () {
        $cost=bill(property([[0,0],[2000,0],[2000,1000],[1200,1000],[1200,2000],[0,2000]]));
        eq($cost['layout']['corners'],6);
        eq((float)$cost['area_m2'],320.0);
        eq($cost['perimeter_cm'],8000);
    },
    'Nieregularny wielokąt i kąty nieproste' => function () {
        $plan=property([[0,500],[980,0],[1510,550],[1250,1700],[0,1300]]);
        $cost=bill($plan);
        eq($cost['layout']['corners'],5);
        eq($cost['area_m2'],177.675);
        checkLayout($cost);
    },
    'Otwarta linia 100 m' => function () {
        $cost=bill(property([[0,0],[10000,0]],false));
        eq($cost['area_m2'],null);
        eq($cost['layout']['span_cm'],10000);
        eq($cost['stats']['spans'],40);
        eq($cost['stats']['start']+$cost['stats']['end']+$cost['stats']['intermediate'],41);
    },
    'Otwarta linia 500 m' => function () {
        $cost=bill(property([[0,0],[50000,0]],false));
        eq($cost['perimeter_cm'],50000);
        eq($cost['stats']['spans'],200);
        eq($cost['stats']['intermediate'],199);
        checkLayout($cost);
    },
    'Odrębne słupki przy czterech niekompatybilnych technologiach' => function () {
        $plan=property([[0,0],[2000,0],[2000,3000],[0,3000]]);
        foreach (['palisadowe-poziome','panelowe-3d','betonowe','joniec'] as $i=>$type) $plan['edges'][$i]['type']=$type;
        $cost=bill($plan);
        eq(count($cost['by_type']),4);
        eq($cost['layout']['corners'],4);
        eq($cost['stats']['corner']??0,0);
        eq($cost['stats']['start']+$cost['stats']['end'],8);
        eq(count($cost['layout']['warnings']),4);
    },
    'Dwie bramy, dwie furtki i jeden napęd trafiają do cennika raz' => function () {
        $plan=property([[0,0],[3000,0]],false);
        $plan['edges'][0]['openings']=[
            aperture('sliding',200,400,'right','standard'),aperture('wicket',1350,90),
            aperture('swing',1750,400,'outside'),aperture('wicket',2600,100),
        ];
        $cost=bill($plan);
        eq($cost['layout']['span_cm'],2010);
        eq($cost['stats']['motor'],1);
        eq($cost['stats']['wicket'],2);
        eq($cost['groups']['access'],996200);
        checkLayout($cost);
    },
    'Przerwa technologiczna zostaje otworem bez bramy' => function () {
        $plan=property([[0,0],[1000,0]],false);
        $plan['edges'][0]['openings']=[aperture('gap',400,150)];
        $cost=bill($plan);
        eq($cost['layout']['span_cm'],850);
        eq($cost['groups']['access'],0);
        eq($cost['stats']['gate']??0,0);
    },
    'Szlaban i dodatkowe wyposażenie' => function () {
        $plan=property([[0,0],[1200,0]],false);
        $plan['edges'][0]['openings']=[aperture('barrier',300,300)];
        $plan['edges'][0]['equipment']=[
            ['kind'=>'intercom','offset'=>300],['kind'=>'photocells','offset'=>306],
            ['kind'=>'lighting','offset'=>606],['kind'=>'masonry-post','offset'=>200],['kind'=>'special-post','offset'=>850],
        ];
        $cost=bill($plan);
        eq($cost['stats']['barrier'],1);
        eq($cost['groups']['access'],320000);
        eq($cost['groups']['equipment'],159900);
        eq($cost['stats']['intercom'],1);
        eq(count(array_filter($cost['layout']['runs'][0]['posts'],static fn($post)=>$post['kind']!=='standard')),2);
    },
    'Brama na narożniku zachowuje ogrodzenie i raportuje kolizję' => function () {
        $plan=property([[0,0],[500,0],[500,1000],[0,1000]]);
        $plan['edges'][0]['openings']=[aperture('sliding',0,400,'right')];
        $run=bill($plan)['layout']['runs'][0];
        $gate=$run['bays'][0];
        eq($gate['blocked'],true);
        eq($gate['free'],100);
        eq($gate['clearance'],532);
        eq($run['span_cm'],100);
    },
    'Otwieranie zależne od kierunku bramy przesuwnej' => function () {
        $plan=property([[0,0],[2000,0]],false);
        $plan['edges'][0]['openings']=[aperture('sliding',300,400,'right')];
        $bay=static fn(array $p)=>current(array_filter(bill($p)['layout']['runs'][0]['bays'],static fn($b)=>$b['kind']==='sliding'));
        eq($bay($plan)['blocked'],false);
        $plan['edges'][0]['openings'][0]['direction']='left';
        eq($bay($plan)['blocked'],true);
        $plan['edges'][0]['openings'][0]['direction']='right';
        $plan['edges'][0]['equipment']=[['kind'=>'masonry-post','offset'=>1050]];
        eq($bay($plan)['blocked'],true);
    },
    'Dwie bramy przesuwne nie animują pokrywających się torów' => function () {
        $plan=property([[0,0],[2400,0]],false);
        $plan['edges'][0]['openings']=[aperture('sliding',300,400,'right'),aperture('sliding',1500,400,'left')];
        $layout=bill($plan)['layout'];
        eq(count(array_filter($layout['runs'][0]['bays'],static fn($bay)=>$bay['shared_track']??false)),2);
    },
    'Budynek na torze bramy przesuwnej blokuje animację' => function () {
        $plan=property([[0,0],[2000,0],[2000,1000],[0,1000]]);
        $plan['edges'][0]['openings']=[aperture('sliding',300,400,'right')];
        $plan['objects']=[['kind'=>'shed','x'=>1020,'y'=>32,'width'=>150,'depth'=>60,'rotation'=>17]];
        $cost=bill($plan);
        $gates=array_filter($cost['layout']['runs'][0]['bays'],static fn($bay)=>$bay['kind']==='sliding');
        eq(current($gates)['blocked'],true);
        eq(str_contains(implode(' ',$cost['layout']['warnings']),'tor bramy przesuwnej może przecinać obiekt'),true);
    },
    'Furtka trafia na budynek tylko w jednym kierunku' => function () {
        $plan=property([[0,0],[1000,0],[1000,1000],[0,1000]]);
        $plan['edges'][0]['openings']=[aperture('wicket',300,100)];
        $plan['objects']=[['kind'=>'garage','x'=>344,'y'=>65,'width'=>48,'depth'=>60,'rotation'=>0]];
        $bay=static fn(array $p)=>current(array_filter(bill($p)['layout']['runs'][0]['bays'],static fn($b)=>$b['kind']==='wicket'));
        eq($bay($plan)['blocked'],true);
        $plan['edges'][0]['openings'][0]['direction']='outside';
        eq($bay($plan)['blocked']??false,false);
    },
    'Redystrybucja docinek poniżej minimum 50 cm' => function () {
        eq(splitFenceSpan(275, 250, 50),[225,50]);
        $cost=bill(property([[0,0],[275,0]],false));
        eq($cost['stats']['cuts'],2);
    },
    'Ujemny wymiar lub niedostępna wysokość' => function () {
        $plan=property([[0,0],[1000,0]],false);
        $plan['edges'][0]['height']=-10;
        rejects(static fn()=>bill($plan),'height');
        rejects(static fn()=>bill(property([[0,0],[31,0]],false)),'0,50 m');
    },
    'Otwór o 1 cm za długi i nakładające się otwory' => function () {
        $plan=property([[0,0],[990,0]],false);
        $plan['edges'][0]['openings']=[aperture('wicket',891,100)];
        rejects(static fn()=>bill($plan),'poza odcinek');
        $plan['edges'][0]['openings']=[aperture('wicket',100,100),aperture('wicket',150,100)];
        rejects(static fn()=>bill($plan),'nachodzą na siebie');
        $plan['edges'][0]['openings']=[aperture('wicket',40,100)];
        rejects(static fn()=>bill($plan),'co najmniej 0,5 m');
    },
    'Przecinające się odcinki i nakładające się sąsiednie boki' => function () {
        rejects(static fn()=>bill(property([[0,0],[900,900],[0,900],[900,0]])),'przecinają się');
        rejects(static fn()=>bill(property([[0,0],[1000,0],[600,0]],false)),'zachodzą');
    },
    'Bok wyłączony zachowuje obwód i nie jest wyceniany' => function () {
        $plan=property([[0,0],[1000,0],[1000,1000],[0,1000]]);
        $plan['edges'][0]['enabled']=false;
        $cost=bill($plan);
        eq($cost['sides'][0]['net'],0);
        eq($cost['perimeter_cm'],4000);
        eq($cost['fence_cm'],3000);
        eq($cost['stats']['corner'],2);
    },
    'Instalacja, utrudnienia terenowe i transport mają oddzielne sumy' => function () {
        $plan=property([[0,0],[1200,0]],false);
        $plan['distance']=1250;
        $plan['edges'][0]['ground']='slope';
        $cost=bill($plan);
        eq($cost['groups']['prep'],20400);
        eq($cost['groups']['transport'],3875);
        eq($cost['groups']['labor'],102000);
    },
    'Zaokrąglenie VAT i grosze sumują się do wartości brutto' => function () {
        $plan=plannerStarter();
        $plan['distance']=123;
        $cost=bill($plan);
        eq($cost['net'],array_sum(array_column($cost['items'],'amount')));
        eq($cost['vat'],(int)round($cost['net']*.23));
        eq($cost['total'],$cost['net']+$cost['vat']);
    },
    'Wersjonowany JSON zachowuje geometrię, wyposażenie i ceny' => function () use ($pricing) {
        $cost=bill(plannerStarter()+['email'=>'private@example.test']);
        $decoded=plannerJSON(json_encode($cost['project'],JSON_THROW_ON_ERROR));
        eq(bill($decoded),$cost);
        eq(array_key_exists('email',$decoded),false);
        $decoded['version']=2;
        rejects(static fn()=>normalizePlanner($decoded,$pricing),'wersja');
    },
    'Same materiały kosztują mniej niż wariant z montażem' => function () use ($pricing) {
        $variants=plannerVariants(bill(plannerStarter())['project'],$pricing);
        eq(count($variants),5);
        eq($variants['premium']['total']>$variants['standard']['total'],true);
        eq($variants['installed']['total']>$variants['materials']['total'],true);
    },
];

$failures=0;
foreach ($tests as $name=>$run) {
    try {
        $run();
        echo 'OK ', $name, PHP_EOL;
    } catch (Throwable $error) {
        $failures++;
        fwrite(STDERR,'BŁĄD '.$name.' — '.$error->getMessage().PHP_EOL);
    }
}
echo count($tests)-$failures, '/', count($tests), " scenariuszy modelu i wyceny\n";
exit($failures?1:0);
