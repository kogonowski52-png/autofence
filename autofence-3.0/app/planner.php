<?php
declare(strict_types=1);

const PLANNER_VERSION = 1;
const PLANNER_MAX_JSON = 131072;
const PLANNER_OBJECTS = [
    'house'=>'Dom', 'garage'=>'Garaż', 'driveway'=>'Podjazd', 'walk'=>'Chodnik',
    'terrace'=>'Taras','paving'=>'Kostka brukowa','grass'=>'Trawnik','tree'=>'Drzewo',
    'shrub'=>'Krzew','road'=>'Droga','parking'=>'Miejsce parkingowe','shed'=>'Budynek gospodarczy',
];
const PLANNER_APERTURES = [
    'sliding'=>'Brama przesuwna','swing'=>'Brama dwuskrzydłowa','wicket'=>'Furtka','barrier'=>'Szlaban','gap'=>'Przerwa technologiczna',
];
const PLANNER_EQUIPMENT = [
    'special-post'=>'Słupek specjalny','masonry-post'=>'Słupek murowany','intercom'=>'Wideodomofon','photocells'=>'Fotokomórki','lighting'=>'Oświetlenie','letterbox'=>'Skrzynka na listy',
];

function plannerSideDefaults(): array
{
    return ['enabled'=>true,'type'=>'panelowe-3d','model'=>'standard','height'=>150,'color'=>'7016','module'=>250,
        'post'=>60,'foundation'=>'none','base_height'=>20,'labor'=>true,'ground'=>'level','openings'=>[],'equipment'=>[]];
}

function plannerStarter(): array
{
    $points=[[0,0],[2000,0],[2000,3000],[0,3000]];
    $side=plannerSideDefaults();
    $front=array_replace($side,['type'=>'palisadowe-poziome','model'=>'premium','post'=>80,'foundation'=>'prefab',
        'openings'=>[
            ['kind'=>'sliding','offset'=>550,'width'=>400,'direction'=>'right','motor'=>'standard'],
            ['kind'=>'wicket','offset'=>400,'width'=>100,'direction'=>'inside','motor'=>'none'],
        ]]);
    return ['version'=>PLANNER_VERSION,'name'=>'Działka 20 × 30 m','closed'=>true,'points'=>$points,
        'edges'=>[$front,$side,array_replace($side,['type'=>'betonowe','post'=>80]),$side],
        'objects'=>[
            ['kind'=>'road','x'=>1000,'y'=>-405,'width'=>2320,'depth'=>510,'rotation'=>0],
            ['kind'=>'walk','x'=>1000,'y'=>-86,'width'=>2320,'depth'=>132,'rotation'=>0],
            ['kind'=>'driveway','x'=>750,'y'=>500,'width'=>392,'depth'=>1030,'rotation'=>0],
            ['kind'=>'walk','x'=>450,'y'=>570,'width'=>100,'depth'=>1140,'rotation'=>0],
            ['kind'=>'paving','x'=>913,'y'=>1035,'width'=>1022,'depth'=>191,'rotation'=>0],
            ['kind'=>'house','x'=>1240,'y'=>1500,'width'=>840,'depth'=>690,'rotation'=>0],
            ['kind'=>'garage','x'=>588,'y'=>1440,'width'=>455,'depth'=>590,'rotation'=>0],
            ['kind'=>'terrace','x'=>1230,'y'=>2020,'width'=>620,'depth'=>354,'rotation'=>0],
            ['kind'=>'tree','x'=>415,'y'=>2320,'width'=>340,'depth'=>330,'rotation'=>0],
            ['kind'=>'tree','x'=>1670,'y'=>2510,'width'=>290,'depth'=>280,'rotation'=>0],
            ['kind'=>'tree','x'=>1710,'y'=>540,'width'=>320,'depth'=>295,'rotation'=>0],
            ['kind'=>'shrub','x'=>1130,'y'=>295,'width'=>216,'depth'=>93,'rotation'=>-10],
            ['kind'=>'shrub','x'=>213,'y'=>272,'width'=>238,'depth'=>102,'rotation'=>12],
            ['kind'=>'shrub','x'=>1780,'y'=>2175,'width'=>172,'depth'=>121,'rotation'=>-8],
        ], 'distance'=>0];
}

function plannerInt(mixed $value,int $min,int $max,string $message): int
{
    if (!is_int($value)||$value<$min||$value>$max) throw new DomainException($message);
    return $value;
}

function plannerList(mixed $list,int $limit,string $message): array
{
    if (!is_array($list)||!array_is_list($list)||count($list)>$limit) throw new DomainException($message);
    return $list;
}

function plannerJSON(mixed $source): array
{
    if (!is_string($source)||strlen($source)>PLANNER_MAX_JSON) throw new DomainException('Plik projektu jest pusty lub zbyt duży.');
    try { $value=json_decode($source,true,24,JSON_THROW_ON_ERROR); }
    catch (JsonException) { throw new DomainException('Nie można odczytać JSON projektu.'); }
    if (!is_array($value)) throw new DomainException('Brak danych projektu.');
    return $value;
}

function plannerOpeningOptions(array $p): array
{
    return [
        'sliding'=>array_keys($p['gates']['sliding'][1]),
        'swing'=>array_keys($p['gates']['swing'][1]),
        'wicket'=>array_keys(designOptions($p)['wicket_width']),
        'barrier'=>array_keys($p['planner']['barrier']),
        'gap'=>[],
    ];
}

function normalizePlannerSide(mixed $raw, array $p, int $length): array
{
    if (!is_array($raw)) throw new DomainException('Nieprawidłowe ustawienia boku.');
    $selection=isset($raw['catalog_ref'])?catalogSelected($p,$raw['catalog_ref']):null;
    if ($selection) $raw=catalogApplyPlannerSide($raw,$selection,$p);
    $side=plannerSideDefaults();
    if ($selection) $side['catalog_ref']=catalogReference($selection);
    if (isset($raw['enabled']) && !is_bool($raw['enabled'])) throw new DomainException('Nieprawidłowy stan odcinka.');
    if (isset($raw['labor']) && !is_bool($raw['labor'])) throw new DomainException('Nieprawidłowe ustawienia montażu.');
    $side['enabled']=$raw['enabled']??true;
    $side['labor']=$raw['labor']??true;
    $side['type']=$raw['type']??$side['type'];
    if (!allowedKey($side['type'],$p['types'])) throw new DomainException('Wybierz prawidłowy rodzaj ogrodzenia.');
    $options=designOptions($p);
    foreach (['model'=>$p['models'][$side['type']],'height'=>$p['heights'],'color'=>$p['colors'],
        'module'=>$options['module'],'post'=>$options['post'],'foundation'=>$p['foundations'],'base_height'=>$options['base_height'],
        'ground'=>$p['ground']] as $key=>$choices) {
        $value=$raw[$key]??$side[$key];
        if (!allowedKey($value,$choices)) throw new DomainException('Nieprawidłowa opcja: '.$key.'.');
        $side[$key]=is_int($side[$key])?(int)$value:(string)$value;
    }
    if ($side['type']==='joniec') {
        $options=$raw['joniec']??['infill'=>'wall','base_layers'=>$side['foundation']==='none'?0:2];
        if (!is_array($options)) throw new DomainException('Nieprawidłowa konfiguracja murków JONIEC.');
        $side['joniec']=normalizeJoniec($options,$p['joniec']);
        foreach (['profile'=>[20,40,80],'spacing'=>[20,40,60]] as $key=>$values) {
            $value=(int)($raw[$key]??40);
            $side[$key]=in_array($value,$values,true)?$value:40;
        }
    }
    if (hasComb($side)) {
        if (!is_array($raw['comb']??[])) throw new DomainException('Nieprawidłowe ustawienia grzebienia.');
        $side['comb']=normalizeComb($raw['comb']??[],$p,$side['model']);
    }
    $widths=plannerOpeningOptions($p);
    $openings=[]; $markers=[]; $equipment=[];
    foreach (plannerList($raw['openings']??[],16,'Zbyt wiele otworów na jednym odcinku.') as $i=>$entry) {
        if (!is_array($entry)||!allowedKey($entry['kind']??null,PLANNER_APERTURES)) throw new DomainException('Nieprawidłowy rodzaj otworu.');
        $kind=$entry['kind'];
        $width=plannerInt($entry['width']??null,50,1500,'Nieprawidłowa szerokość otworu.');
        if ($widths[$kind]&&!in_array($width,$widths[$kind],true)) throw new DomainException('Wybierz szerokość dostępną dla danego typu bramy lub furtki.');
        $offset=plannerInt($entry['offset']??null,0,$length,'Otwór jest poza odcinkiem.');
        if ($offset+$width>$length) throw new DomainException('Otwór wychodzi poza odcinek.');
        $directions=$kind==='sliding' ? ['left','right'] : ['inside','outside'];
        $direction=$entry['direction']??$directions[0];
        $motor=$entry['motor']??'none';
        if (!in_array($direction,$directions,true)||!allowedKey($motor,['none'=>null]+$p['motors'])||($motor!=='none'&&!isset($p['gates'][$kind]))) {
            throw new DomainException('Nieprawidłowy kierunek lub wybór napędu.');
        }
        $hole=['kind'=>$kind,'offset'=>$offset,'width'=>$width,'direction'=>$direction,'motor'=>$motor];
        if (isset($entry['catalog_ref'])) {
            $gate=catalogSelected($p,$entry['catalog_ref']);
            $params=$gate?catalogFenceParameters($gate):[];
            $itemWidth=$kind==='wicket'?($params['wicket_width']??0):($params[$kind]??0);
            if ($gate&&($gate['spec']['kind']??'')===$kind&&(int)$itemWidth===$width) $hole['catalog_ref']=catalogReference($gate);
        }
        $openings[]=$hole;
    }
    foreach (plannerList($raw['equipment']??[],24,'Zbyt dużo urządzeń na jednym odcinku.') as $entry) {
        if (!is_array($entry)||!allowedKey($entry['kind']??null,PLANNER_EQUIPMENT)) throw new DomainException('Nieznane wyposażenie.');
        $offset=plannerInt($entry['offset']??null,0,$length,'Wyposażenie znajduje się poza odcinkiem.');
        if (in_array($entry['kind'],['special-post','masonry-post'],true)) {
            if (isset($markers[$offset])) throw new DomainException('W tym miejscu jest już słupek.');
            $markers[$offset]=true;
        }
        $dedup=$entry['kind'].':'.$offset;
        if (isset($equipment[$dedup])) throw new DomainException('Ten element jest już w tym miejscu.');
        $equipment[$dedup]=['kind'=>$entry['kind'],'offset'=>$offset];
    }
    usort($openings,static fn($a,$b)=>$a['offset']<=>$b['offset']);
    if (!empty($raw['extras'])) {
        $extras=[];
        foreach (plannerList($raw['extras'],24,'Na odcinku zmieści się maksymalnie 24 pozycji katalogowych.') as $extra) {
            $item=catalogSelected($p,$extra);
            if (!$item||($item['spec']['tool']??'')!=='item') throw new DomainException('Pozycja z katalogu jest niedostępna. Usuń ją lub wybierz inny wariant.');
            $qty=plannerInt($extra['qty']??null,1,1000,'Sprawdź ilość dodatkowej pozycji.');
            $extras[]=catalogReference($item)+['qty'=>$qty];
        }
        $side['extras']=$extras;
    }
    $side['openings']=$openings;
    $side['equipment']=array_values($equipment);
    return $side;
}

function normalizePlanner(array $raw,array $p): array
{
    if (($raw['version']??null)!==PLANNER_VERSION) throw new DomainException('Nieobsługiwana wersja formatu projektu.');
    $name=$raw['name']??'Projekt ogrodzenia';
    if (!is_string($name)||strlen($name)>120||!preg_match('/\A[^\r\n\x00-\x1f]*\z/u',$name)) throw new DomainException('Skróć nazwę projektu.');
    $closed=$raw['closed']??null;
    if (!is_bool($closed)) throw new DomainException('Wskaż układ otwarty albo zamknięty.');
    $points=[];
    foreach (plannerList($raw['points']??null,40,'Projekt może zawierać do 40 punktów.') as $point) {
        if (!is_array($point)||!array_is_list($point)||count($point)!==2) throw new DomainException('Nieprawidłowe współrzędne punktu.');
        $points[]=array_map(static fn($v)=>plannerInt($v,-500000,500000,'Współrzędne są poza obszarem planera.'),$point);
    }
    checkFencePath($points,$closed);
    $edges=plannerList($raw['edges']??null,40,'Nieprawidłowa liczba ustawień boków.');
    $count=$closed?count($points):count($points)-1;
    if (count($edges)!==$count) throw new DomainException('Projekt nie ma kompletu ustawień odcinków.');
    $distance=plannerInt($raw['distance']??0,0,100000,'Nieprawidłowa długość transportu.');
    $objects=[];
    foreach (plannerList($raw['objects']??[],45,'Projekt może zawierać do 45 obiektów otoczenia.') as $object) {
        if (!is_array($object)||!allowedKey($object['kind']??null,PLANNER_OBJECTS)) throw new DomainException('Nieznany obiekt otoczenia.');
        $clean=['kind'=>$object['kind']];
        foreach (['x'=>[-500000,500000],'y'=>[-500000,500000],'width'=>[25,40000],'depth'=>[25,40000],'rotation'=>[-360,360]] as $key=>[$min,$max]) {
            $clean[$key]=plannerInt($object[$key]??null,$min,$max,'Nieprawidłowe wymiary lub położenie obiektu.');
        }
        $objects[]=$clean;
    }
    $total=0;
    foreach ($edges as $i=>&$edge) {
        $length=edgeLength($points[$i],$points[($i+1)%count($points)]);
        $total+=$length;
        $edge=normalizePlannerSide($edge,$p,$length);
    }
    unset($edge);
    if ($total>500000) throw new DomainException('Obwód projektowanego przebiegu nie może przekraczać 5 000 m.');
    return ['version'=>PLANNER_VERSION,'name'=>trim($name)?:'Projekt ogrodzenia','closed'=>$closed,'points'=>$points,
        'edges'=>$edges,'objects'=>$objects,'distance'=>$distance];
}
