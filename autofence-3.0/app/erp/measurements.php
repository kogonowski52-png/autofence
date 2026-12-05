<?php
declare(strict_types=1);

const ERP_MEASUREMENT_NOTES = [
    'ground'=>'Rodzaj i stan gruntu','existing'=>'Istniejące ogrodzenie','demolition'=>'Demontaż',
    'obstacles'=>'Przeszkody i kolizje','foundation'=>'Fundamenty','automation'=>'Lokalizacja automatyki',
    'power'=>'Dostęp do zasilania','wiring'=>'Przebieg przewodów','preferences'=>'Preferencje klienta','notes'=>'Uwagi techniczne',
];

function erpInteger(mixed $value, int $min, int $max, string $label): int
{
    if (!is_int($value) && !is_string($value)) throw new DomainException('Uzupełnij pole „'.$label.'”.');
    $number = filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($number===false) throw new DomainException('Sprawdź zakres liczby w polu „'.$label.'”.');
    return $number;
}

function erpRelatedClient(PDO $db, ?int $client, ?int $quote, bool $lock = false): ?int
{
    $inquiry = $quote ? salesInquiry($db,$quote) : null;
    if ($quote && !$inquiry) throw new DomainException('Nie znaleziono zapytania.');
    $linked = (int)($inquiry['client_id']??0);
    $client = $client ?: $linked;
    if (!$client) return null;
    $profile = crmCanonicalClient($db,$client,$lock);
    if ($profile['archived_at']) throw new DomainException('Powiązana karta klienta jest zarchiwizowana.');
    $canonical = (int)$profile['id'];
    if ($linked && $linked!==$canonical) throw new DomainException('Zapytanie jest powiązane z inną kartą klienta.');
    return $canonical;
}

function erpMeasurementPayload(array $post): array
{
    $segments = [];
    foreach (plannerList($post['segments']??[],16,'Dodaj maksymalnie 16 odcinków.') as $segment) {
        if (!is_array($segment)) throw new DomainException('Sprawdź dane odcinka.');
        $segments[] = [
            'label'=>salesText($segment,'label',80,true),
            'length'=>erpInteger($segment['length']??null,100,500000,'Długość odcinka w mm'),
            'height'=>erpInteger($segment['height']??null,100,10000,'Wysokość w mm'),
            'slope'=>erpInteger(($segment['slope']??'')!==''?$segment['slope']:0,-1000,1000,'Spadek w ‰'),
            'level'=>erpInteger(($segment['level']??'')!==''?$segment['level']:0,-25000,25000,'Różnica poziomów w mm'),
            'bearing'=>erpInteger(($segment['bearing']??'')!==''?$segment['bearing']:0,-180,180,'Kierunek w °'),
        ];
    }
    if (!$segments) throw new DomainException('Dodaj przynajmniej jeden odcinek.');
    $holes = [];
    foreach (plannerList($post['holes']??[],16,'Dodaj maksymalnie 16 otworów.') as $hole) {
        if (!is_array($hole)) throw new DomainException('Sprawdź dane bramy lub furtki.');
        $kind = salesChoice($hole,'kind',array_intersect_key(PLANNER_APERTURES,['sliding'=>1,'swing'=>1,'wicket'=>1]));
        $segment = erpInteger($hole['segment']??null,1,count($segments),'Numer odcinka');
        $width = erpInteger($hole['width']??null,500,15000,'Szerokość otworu w mm');
        $offset = erpInteger($hole['offset']??null,0,500000,'Odsunięcie w mm');
        $height = erpInteger($hole['height']??null,500,10000,'Wysokość otworu w mm');
        if ($offset+$width>$segments[$segment-1]['length']) throw new DomainException('Otwór wychodzi poza odcinek '.$segment.'.');
        foreach ($holes as $existing) {
            if ($existing['segment']===$segment && $existing['offset']<$offset+$width && $existing['offset']+$existing['width']>$offset) {
                throw new DomainException('Otwory na odcinku '.$segment.' nakładają się.');
            }
        }
        $holes[] = compact('kind','segment','width','offset','height');
    }
    $notes = [];
    foreach (ERP_MEASUREMENT_NOTES as $field=>$label) $notes[$field] = salesText($post,$field,1200);
    return compact('segments','holes','notes');
}

function erpFiles(PDO $db, string $scope, int $record): array
{
    return salesQuery($db,'SELECT id,mime,label FROM af_erp_files WHERE scope=? AND record_id=? ORDER BY id',[$scope,$record])->fetchAll(PDO::FETCH_ASSOC);
}

function erpSaveFiles(PDO $db, string $scope, int $record, int $actor, array $files): void
{
    if (!$files) return;
    $count = (int)salesQuery($db,'SELECT COUNT(*) FROM af_erp_files WHERE scope=? AND record_id=?',[$scope,$record])->fetchColumn();
    if ($count+count($files)>30) throw new DomainException('Do jednego rekordu można dołączyć maksymalnie 30 plików.');
    foreach ($files as $file) {
        salesQuery($db,'INSERT INTO af_erp_files(scope,record_id,uploaded_by,mime,label,content,created_at)
            VALUES(?,?,?,?,?,?,UTC_TIMESTAMP())',[$scope,$record,$actor,$file['mime'],$file['label'],$file['content']]);
    }
}

function erpSaveMeasurement(PDO $db, array $post, array $files, int $actor, array $photos=[]): int
{
    $id = salesId($post['id']??null);
    $payload = erpMeasurementPayload($post);
    $title = salesText($post,'title',180,true);
    $address = salesText($post,'address',300,true);
    $measured = erpDateTime($post['measured_at']??null,true);
    $uploads = [...salesReadUploads($files,true),...salesReadUploads($photos,false)];
    if (count($uploads)>4 || array_sum(array_map('strlen',array_column($uploads,'content')))>7000000) {
        throw new DomainException('Dołącz do czterech plików o łącznej wielkości do 7 MB.');
    }
    return salesAtomic($db,static function () use ($db,$post,$actor,$id,$payload,$title,$address,$measured,$uploads): int {
        $quote = erpOptionalId($post['quote_id']??null);
        $client = erpRelatedClient($db,erpOptionalId($post['client_id']??null),$quote,true);
        $values = [$client,$quote,$title,$address,$measured,salesJson($payload)];
        if ($id) {
            $stmt = salesQuery($db,'UPDATE af_erp_measurements SET client_id=?,quote_id=?,title=?,address=?,measured_at=?,payload=?,
                version=version+1 WHERE id=? AND version=?',[...$values,$id,salesId($post['version']??null)]);
            if (!$stmt->rowCount()) throw new DomainException('Pomiar został zmieniony albo jest niedostępny.');
        } else {
            salesQuery($db,'INSERT INTO af_erp_measurements(client_id,quote_id,title,address,measured_at,payload,actor) VALUES(?,?,?,?,?,?,?)',
                [...$values,$actor]);
            $id=(int)$db->lastInsertId();
        }
        erpSaveFiles($db,'measurement',$id,$actor,$uploads);
        salesEvent($db,'measurement',$id,'erp_measurement_saved',$actor);
        if ($client) salesEvent($db,'client',$client,'erp_measurement_saved',$actor);
        return $id;
    });
}

function erpMeasurementProject(array $measurement, array $pricing): array
{
    $data = salesReadJson($measurement['payload']);
    $points = [[0,0]];
    $edges = [];
    $x = $y = 0.0;
    $heights = array_map('intval',array_keys($pricing['heights']));
    $widths = plannerOpeningOptions($pricing);
    foreach ($data['segments'] as $i=>$segment) {
        $angle = deg2rad($segment['bearing']);
        $x += cos($angle)*$segment['length']/10;
        $y += sin($angle)*$segment['length']/10;
        $points[] = [(int)round($x),(int)round($y)];
        $height = array_reduce($heights,static fn(int $best,int $value): int => abs($value-$segment['height']/10)<abs($best-$segment['height']/10)?$value:$best,150);
        $openings = [];
        foreach ($data['holes'] as $hole) {
            if ($hole['segment']!==$i+1) continue;
            $width = (int)round($hole['width']/10);
            if ($widths[$hole['kind']] && !in_array($width,$widths[$hole['kind']],true)) continue;
            $offset = min((int)round($hole['offset']/10),edgeLength($points[$i],$points[$i+1])-$width);
            $openings[] = ['kind'=>$hole['kind'],'width'=>$width,'offset'=>max(0,$offset)];
        }
        $edges[] = ['height'=>$height,'openings'=>$openings]+plannerSideDefaults();
    }
    return normalizePlanner(['version'=>PLANNER_VERSION,'name'=>'Pomiar #'.$measurement['id'],'closed'=>false,
        'points'=>$points,'edges'=>$edges],$pricing);
}

function erpMeasurementPdf(PDO $db, array $measurement,array $template=[]): string
{
    $pdf = new SalesPdf($template['title']??'Protokół pomiarowy','POM/'.$measurement['id'],true);
    erpDocIntro($pdf,$template,'Protokół pomiarowy');
    $pdf->paragraph($measurement['title']."\n".$measurement['address']."\n".erpLocalDate($measurement['measured_at'],'d.m.Y H:i'));
    $data = salesReadJson($measurement['payload']);
    $pdf->heading('Odcinki i ukształtowanie');
    $pdf->grid([['Odcinek',57],['Dł. [mm]',28],['Wys. [mm]',28],['Spadek [‰]',30],['Różnica [mm]',35]],
        array_map(static fn(array $s): array => [$s['label'],$s['length'],$s['height'],$s['slope'],$s['level']],$data['segments']));
    if ($data['holes']) {
        $pdf->heading('Bramy i furtki');
        $pdf->grid([['Rodzaj',50],['Odcinek',26],['Od początku [mm]',40],['Szer. [mm]',32],['Wys. [mm]',30]],
            array_map(static fn(array $h): array => [PLANNER_APERTURES[$h['kind']],$h['segment'],$h['offset'],$h['width'],$h['height']],$data['holes']));
    }
    foreach ($data['notes'] as $key=>$value) {
        if ($value!=='') { $pdf->heading(ERP_MEASUREMENT_NOTES[$key],12); $pdf->paragraph($value); }
    }
    $files = erpFiles($db,'measurement',(int)$measurement['id']);
    if ($files) {
        $pdf->heading('Załączniki');
        $pdf->paragraph(implode("\n",array_column($files,'label')));
        foreach (array_slice($files,0,4) as $file) {
            if ($file['mime']==='application/pdf') continue;
            $blob = salesOne($db,'SELECT content FROM af_erp_files WHERE id=? AND scope=\'measurement\' AND record_id=?',[$file['id'],$measurement['id']]);
            if ($blob) $pdf->picture($blob+$file+['kind'=>'photo']);
        }
    }
    return erpDocEnd($pdf,$template);
}
