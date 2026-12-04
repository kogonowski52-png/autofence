<?php
declare(strict_types=1);

require __DIR__.'/../app/estimates.php';
require __DIR__.'/../app/design.php';
require __DIR__.'/../app/fence-geometry.php';
require __DIR__.'/../app/planner.php';
require __DIR__.'/../app/planner-estimate.php';
require __DIR__.'/../app/fence-scene.php';
require __DIR__.'/../app/calculators.php';

$prices=require __DIR__.'/../config/pricing.php';

function equal(mixed $actual,mixed $expected): void
{
    if ($actual!==$expected) throw new RuntimeException('Otrzymano '.var_export($actual,true).', oczekiwano '.var_export($expected,true));
}

function joniecDesign(array $params=[]): array
{
    global $prices;
    $settings=fenceConfiguration($params+['type'=>'joniec','length'=>'16'],$prices);
    if (!$settings) throw new RuntimeException('Poprawny wariant JONIEC został odrzucony.');
    $project=studioProperty($settings,$prices);
    $bill=plannerEstimate($project,$prices);
    equal(estimateFence($settings,$prices)['total'],$bill['total']);
    equal($bill['net'],array_sum(array_column($bill['items'],'amount')));
    equal($bill['total'],$bill['net']+$bill['vat']);
    return [$bill['layout']['runs'][0],$bill,$settings];
}

function lightChecks(array $run): void
{
    $stop=0;
    $centres=[];
    foreach ($run['posts'] as $post) {
        if ($post['x_mm']<$stop) throw new RuntimeException('Słupki zachodzą na siebie.');
        $cap=$post['cap'];
        $centre=$post['x_mm']+$post['w_mm']/2;
        $radius=($cap['envelope']??$post['w_mm'])/2;
        if ($centre-$radius<0 || $centre+$radius>$run['cm']*10) throw new RuntimeException('Słupek lub daszek wystaje poza odcinek.');
        $centres['left'][$post['x_mm']]=$centre;
        $stop=$post['x_mm']+$post['w_mm'];
        $centres['right'][$stop]=$centre;
    }
    foreach ($run['bays'] as $bay) {
        equal($bay['cm']*10.0,(float)($bay['to_mm']-$bay['from_mm']));
        equal((float)$bay['axis_from_mm'],(float)$centres['right'][$bay['from_mm']]);
        equal((float)$bay['axis_to_mm'],(float)$centres['left'][$bay['to_mm']]);
    }
}

$scenarios=[
    'Domyślny front i przedmiar ROMA Horizon' => function (): void {
        [$run,$bill]=joniecDesign();
        equal($run['cm'],1600);
        equal($run['joniec']['clear_mm'],11968);
        equal($run['joniec']['footings'],[[0,16000]]);
        equal($bill['stats']['post_blocks'],80);
        equal($bill['stats']['post_caps'],8);
        equal($bill['stats']['base_blocks'],25);
        equal($bill['stats']['spans'],7);
        equal($bill['stats']['fill_litres'],1297.52);
        lightChecks($run);
    },
    'Oba światła, osobne daszki i ławy, tor przesuwu oraz osprzęt' => function (): void {
        [$run,$bill]=joniecDesign(['sliding'=>'400','wicket'=>'1','slide_direction'=>'left','motor'=>'standard','labor'=>'1','distance'=>'14',
            'j_intercom'=>'1','j_letterbox'=>'1','j_lighting'=>'1']);
        equal($run['cm'],1600);
        $holes=array_column(array_filter($run['bays'],static fn($bay)=>$bay['kind']!=='span'),null,'kind');
        equal($holes['sliding']['to_mm']-$holes['sliding']['from_mm'],4000);
        equal($holes['wicket']['to_mm']-$holes['wicket']['from_mm'],1000);
        equal($holes['sliding']['clearance'],532);
        equal($holes['sliding']['blocked'],false);
        foreach ($holes as $hole) {
            foreach ($run['joniec']['footings'] as [$a,$b]) {
                if ($a<$hole['to_mm'] && $b>$hole['from_mm']) throw new RuntimeException('Ława w świetle otworu.');
            }
        }
        equal($bill['stats']['intercom'],1);
        equal($bill['stats']['letterbox'],1);
        equal($bill['stats']['lighting'],1);
        equal($bill['stats']['motor'],1);
        if (!$bill['groups']['labor']||!$bill['groups']['transport']) throw new RuntimeException('Brakuje robocizny lub transportu.');
        lightChecks($run);
    },
    'Brama dwuskrzydłowa i niezależne podpory przy bloczku poniżej 28 cm' => function (): void {
        [$run,$bill]=joniecDesign(['j_system'=>'lite','swing'=>'350','j_gate_support'=>'masonry','j_orientation'=>'across']);
        equal($bill['stats']['steel_supports'],2);
        $opening=current(array_filter($run['bays'],static fn($bay)=>$bay['kind']==='swing'));
        equal($opening['to_mm']-$opening['from_mm'],3500);
        equal($opening['hinge_mm'],115);
        equal($run['posts'][0]['w_mm'],195);
        equal($run['posts'][0]['d_mm'],756);
        lightChecks($run);
    },
    'Wszystkie katalogowe systemy, w tym GORC oraz archiwalny Classic' => function () use ($prices): void {
        equal(count($prices['joniec']['systems']),9);
        foreach ($prices['joniec']['systems'] as $key=>$system) {
            [$run]=joniecDesign(['j_system'=>$key,'j_base_layers'=>'2']);
            equal($run['joniec']['name'],$system['name']);
            equal($run['posts'][0]['w_mm'],$prices['joniec']['blocks'][$system['posts'][0]][0]);
            equal($run['joniec']['base']['top_mm'],$run['joniec']['base']['h']*2+$run['joniec']['base']['cap']['h']);
            lightChecks($run);
        }
    },
    'Pełny mur i wariant bez podmurówki z indywidualnymi stopami' => function (): void {
        [$wall,$bill]=joniecDesign(['j_infill'=>'wall']);
        equal($bill['stats']['spans'],0);
        equal($bill['stats']['base_blocks'],0);
        equal($bill['stats']['wall_blocks'],250);
        equal($wall['bays'][0]['metal'],false);
        [$bare,$bill]=joniecDesign(['j_base_layers'=>'0','j_footing'=>'pads','j_post_cap'=>'none','j_footing_width'=>'650']);
        equal($bill['stats']['base_blocks'],0);
        equal($bill['stats']['post_caps'],0);
        equal(count($bare['joniec']['footings']),8);
        equal($bare['joniec']['footings'][0],[0,577]);
    },
    'Pojemność katalogowa, brak pojemności i pomiar wpisany przez klienta' => function (): void {
        [, $without]=joniecDesign(['j_system'=>'gorc-deluxe']);
        equal($without['stats']['fill_litres'],0.0);
        equal(count(array_filter($without['items'],static fn($row)=>str_contains($row['label'],'ilość do potwierdzenia') && $row['amount']===0)),2);
        [, $with]=joniecDesign(['j_system'=>'gorc-deluxe','j_post_litres'=>'12.5','j_base_litres'=>'5.25']);
        if ($with['stats']['fill_litres']<=0 || $with['total']<=$without['total']) throw new RuntimeException('Pojemność z dokumentacji nie zmieniła wyceny.');
    },
    'Obrót słupka GORC Peak zachowuje oba katalogowe daszki' => function (): void {
        [$run,$bill]=joniecDesign(['j_system'=>'gorc-peak','j_orientation'=>'across','sliding'=>'400']);
        $post=$run['posts'][0];
        equal($post['w_mm'],280);
        equal($post['d_mm'],756);
        equal($post['cap']['count'],2);
        equal($post['cap']['depth_envelope'],806);
        equal($bill['stats']['post_caps'],count($run['posts'])*2);
        lightChecks($run);
    },
    'Zapis projektu i wcześniejszy format bez danych JONIEC' => function () use ($prices): void {
        $old=plannerStarter();
        $old['edges'][0]['type']='joniec';
        $project=normalizePlanner($old,$prices);
        equal($project['edges'][0]['joniec']['infill'],'wall');
        $project['edges'][0]['joniec']=joniecFrontPreset($prices,'horizon',['infill'=>'wide','intercom'=>1]);
        $data=plannerJSON(json_encode($project,JSON_THROW_ON_ERROR));
        $reopened=normalizePlanner($data,$prices);
        equal($reopened,$project);
        $bill=plannerEstimate($reopened,$prices);
        equal($bill['perimeter_cm'],10000);
        equal($bill['area_m2'],600);
        equal(array_column($reopened['edges'],'type'),['joniec','panelowe-3d','betonowe','panelowe-3d']);
        lightChecks($bill['layout']['runs'][0]);
    },
    'Kalkulator betonu uwzględnia liczbę warstw i przenosi wynik do studia' => function () use ($calculators,$prices): void {
        $slug='ogrodzenia-betonowe';
        foreach (['none'=>0,'prefab'=>1,'stone'=>2] as $choice=>$layers) {
            [,$result,$error]=calculateTool($slug,$calculators[$slug],$prices,['type'=>'joniec','length'=>'16','foundation'=>$choice]);
            equal($error,null);
            [, $bill]=joniecDesign(['j_base_layers'=>$layers]);
            equal($result['value'],money($bill['total']));
            parse_str(parse_url($result['configure'],PHP_URL_QUERY),$fields);
            equal($fields['j_base_layers'],(string)$layers);
        }
    },
    'Dokładna długość wielu odcinków i rozdzielenie podpór narożnych' => function () use ($prices): void {
        $cfg=fenceConfiguration(['type'=>'joniec','path_mode'=>'rectangle','plot_width'=>'20','plot_depth'=>'30'],$prices);
        $bill=plannerEstimate(studioProperty($cfg,$prices),$prices);
        equal(array_column($bill['layout']['runs'],'cm'),[2000,3000,2000,3000]);
        equal($bill['stats']['corner'],8);
        equal($bill['layout']['corners'],4);
        foreach ($bill['layout']['runs'] as $run) lightChecks($run);
    },
    'Krótkie przebiegi nie ściskają słupków, pola i otwory nie zachodzą na siebie' => function () use ($prices): void {
        equal(fenceConfiguration(['type'=>'joniec','length'=>'5.25','sliding'=>'400'],$prices),null);
        for ($cm=120;$cm<=1850;$cm+=17) {
            $cfg=fenceConfiguration(['type'=>'joniec','length'=>number_format($cm/100,2,'.',''),'sliding'=>'400','wicket'=>'1'],$prices);
            if ($cfg) {
                $scene=fenceScene($cfg,$prices);
                equal($scene['runs'][0]['cm'],$cm);
                lightChecks($scene['runs'][0]);
            }
        }
    },
];

foreach ($scenarios as $label=>$test) {
    try { $test(); }
    catch (Throwable $e) { fwrite(STDERR,$label.' — '.$e->getMessage().PHP_EOL); exit(1); }
    echo 'OK ', $label, PHP_EOL;
}
echo count($scenarios), '/', count($scenarios), ' scenariuszy JONIEC', PHP_EOL;
