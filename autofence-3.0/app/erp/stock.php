<?php
declare(strict_types=1);

const ERP_STOCK_CATEGORIES = [
    'steel'=>'Profile stalowe','panels'=>'Panele ogrodzeniowe','posts'=>'Słupki','base'=>'Podmurówki','joniec'=>'Bloczki JONIEC',
    'caps'=>'Daszki','concrete'=>'Beton','reinforcement'=>'Zbrojenie','gates'=>'Bramy','wickets'=>'Furtki','motors'=>'Napędy',
    'remotes'=>'Piloty','sensors'=>'Fotokomórki','fittings'=>'Okucia','locks'=>'Zamki','hinges'=>'Zawiasy',
    'intercom'=>'Wideodomofony','cameras'=>'Kamery','other'=>'Pozostałe materiały',
];
const ERP_STOCK_UNITS = ['szt.'=>'szt.','kpl.'=>'kpl.','m'=>'m','m²'=>'m²','m³'=>'m³','kg'=>'kg','l'=>'l'];
const ERP_STOCK_MOVES = [
    'receipt'=>'Przyjęcie','issue'=>'Wydanie','reserve'=>'Rezerwacja','release'=>'Zwolnienie rezerwacji','return'=>'Zwrot',
    'adjust_in'=>'Korekta zwiększająca','adjust_out'=>'Korekta zmniejszająca','count'=>'Inwentaryzacja · stan policzony',
];
const ERP_MATERIAL_SOURCES = ['manual'=>'Przedmiar ręczny','offer'=>'Przyjęta oferta','rms'=>'Kosztorys RMS','production'=>'Rozkrój produkcji'];

function erpWholeUnits(string $unit,int $quantity): void
{
    if (in_array($unit,['szt.','kpl.'],true) && $quantity%1000!==0) throw new DomainException('Dla jednostki '.$unit.' wpisz całkowitą ilość.');
}

function erpStockItem(PDO $db,array $data,int $actor): int
{
    $id=salesId($data['id']??null);
    $sku=strtoupper(salesText($data,'sku',65,true));
    if (!preg_match('/\A[A-Z0-9][A-Z0-9._\/-]*\z/D',$sku)) throw new DomainException('Użyj liter, cyfr i znaków . _ / - w indeksie.');
    $fields=[$sku,salesText($data,'name',180,true),salesChoice($data,'category',ERP_STOCK_CATEGORIES),
        salesChoice($data,'unit',ERP_STOCK_UNITS),salesText($data,'bin_location',120),
        salesDecimal($data['minimum_qty']??null,3,1000000000,'Minimalna ilość'),salesAmount($data['unit_cost']??null,'Cena ewidencyjna'),
        (int)(($data['active']??'')==='1')];
    erpWholeUnits($fields[3],$fields[5]);
    return salesAtomic($db,static function()use($db,$id,$sku,$fields,$actor): int {
        if (salesOne($db,'SELECT id FROM af_erp_stock WHERE sku=? AND id<>?',[$sku,$id])) throw new DomainException('Indeks już istnieje.');
        if ($id) {
            $current=salesOne($db,'SELECT * FROM af_erp_stock WHERE id=? FOR UPDATE',[$id]);
            if (!$current) throw new DomainException('Nie znaleziono materiału.');
            if ($current['unit']!==$fields[3] && salesOne($db,'SELECT id FROM af_erp_stock_moves WHERE item_id=? LIMIT 1',[$id])) {
                throw new DomainException('Jednostka materiału z historią jest stała.');
            }
            if (!$fields[7] && (int)$current['reserved']>0) throw new DomainException('Najpierw zwolnij rezerwacje materiału.');
            salesQuery($db,'UPDATE af_erp_stock SET sku=?,name=?,category=?,unit=?,bin_location=?,minimum_qty=?,unit_cost=?,active=? WHERE id=?',[...$fields,$id]);
        } else {
            salesQuery($db,'INSERT INTO af_erp_stock(sku,name,category,unit,bin_location,minimum_qty,unit_cost,active) VALUES(?,?,?,?,?,?,?,?)',$fields);
            $id=(int)$db->lastInsertId();
        }
        salesEvent($db,'stock',$id,'erp_stock_saved',$actor);
        return $id;
    });
}

function erpMoveStock(PDO $db,array $post,int $actor): int
{
    $item=salesId($post['id']??null);
    $kind=salesChoice($post,'kind',ERP_STOCK_MOVES);
    if (($post['quantity']??'')==='') throw new DomainException('Wpisz ilość ruchu albo stan policzony.');
    $quantity=salesDecimal($post['quantity']??null,3,1000000000,'Ilość',$kind==='count'?0:1);
    $job=erpOptionalId($post['job_id']??null);
    $key=setupText($post,'request_key');
    $notes=salesText($post,'notes',1200);
    $rate=setupText($post,'unit_cost');
    if ($kind!=='receipt'&&$rate!=='') throw new DomainException('Ruch korzysta z ceny ewidencyjnej materiału.');
    $unitCost=$rate===''?null:salesAmount($rate,'Cena netto');
    if (in_array($kind,['return','reserve','release'],true)&&!$job) throw new DomainException('Wskaż numer realizacji.');
    return salesAtomic($db,static fn(): int => erpPostStockMove($db,$item,$job,$kind,$quantity,$unitCost,$key,$notes,$actor));
}

/** Requires a transaction. The material row serializes all movements and job reservations. */
function erpPostStockMove(PDO $db,int $item,?int $job,string $kind,int $quantity,?int $rate,string $key,string $notes,int $actor,?int $purchase=null): int
{
    if (!preg_match('/\A[0-9a-f]{32}\z/D',$key)) throw new DomainException('Odśwież formularz ruchu magazynowego.');
    $stock=salesOne($db,'SELECT * FROM af_erp_stock WHERE id=? FOR UPDATE',[$item]);
    if (!$stock) throw new DomainException('Nie znaleziono materiału.');
    $hash=hash('sha256',salesJson([$item,$job,$kind,$quantity,$rate,$notes,$actor,$purchase]),true);
    $already=salesOne($db,'SELECT id,request_hash FROM af_erp_stock_moves WHERE request_key=?',[$key]);
    if ($already) {
        if (!hash_equals($already['request_hash'],$hash)) throw new DomainException('Formularz został już użyty. Otwórz nowy ruch.');
        return (int)$already['id'];
    }
    if (!$stock['active']) throw new DomainException('Aktywuj materiał przed wykonaniem ruchu.');
    erpWholeUnits($stock['unit'],$quantity);
    if ($job&&!salesOne($db,'SELECT id FROM af_erp_jobs WHERE id=?',[$job])) throw new DomainException('Nie znaleziono realizacji.');
    $onHand=(int)$stock['on_hand'];
    $reserved=(int)$stock['reserved'];
    $allocation=$job?(int)salesQuery($db,'SELECT quantity FROM af_erp_stock_allocations WHERE item_id=? AND job_id=?',[$item,$job])->fetchColumn():0;
    $onDelta=match($kind) {
        'receipt','adjust_in','return'=>$quantity,
        'issue','adjust_out'=>-$quantity,
        'count'=>$quantity-$onHand,
        default=>0,
    };
    $allocationDelta=match($kind) {
        'reserve'=>$quantity,
        'release'=>-$quantity,
        'issue'=>-min($allocation,$quantity),
        default=>0,
    };
    if ($allocation+$allocationDelta<0) throw new DomainException('Rezerwacja tej realizacji jest mniejsza od wskazanej ilości.');
    if ($onHand+$onDelta<$reserved+$allocationDelta) throw new DomainException('Za mało dostępnego materiału po uwzględnieniu rezerwacji.');
    if ($onHand+$onDelta>100000000000) throw new DomainException('Przekroczono dopuszczalny stan magazynowy.');
    $cost=$rate??(int)$stock['unit_cost'];
    if ($kind==='return') {
        $issued=salesOne($db,"SELECT COALESCE(SUM(-delta_on_hand),0) AS quantity,
            COALESCE(SUM(-delta_on_hand*CAST(unit_cost AS SIGNED)),0) AS value FROM af_erp_stock_moves WHERE item_id=? AND job_id=? AND kind IN ('issue','return')",[$item,$job]);
        if ($quantity>(int)$issued['quantity']) throw new DomainException('Nie można zwrócić więcej niż wydano dla realizacji.');
        $cost=intdiv((int)$issued['value']+intdiv((int)$issued['quantity'],2),(int)$issued['quantity']);
    }
    if ($allocationDelta) {
        salesQuery($db,'INSERT INTO af_erp_stock_allocations(item_id,job_id,quantity) VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)',
            [$item,$job,$allocation+$allocationDelta]);
    }
    salesQuery($db,'UPDATE af_erp_stock SET on_hand=?,reserved=? WHERE id=?',[$onHand+$onDelta,$reserved+$allocationDelta,$item]);
    salesQuery($db,'INSERT INTO af_erp_stock_moves(item_id,job_id,purchase_id,kind,quantity,delta_on_hand,delta_reserved,unit_cost,
         request_key,request_hash,notes,actor,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())',
        [$item,$job,$purchase,$kind,$quantity,$onDelta,$allocationDelta,$cost,$key,$hash,$notes,$actor]);
    $move=(int)$db->lastInsertId();
    salesEvent($db,'stock',$item,'erp_stock_move',$actor,['status'=>ERP_STOCK_MOVES[$kind].' · '.salesQuantity($quantity).' '.$stock['unit']]);
    return $move;
}

function erpJobRequirements(PDO $db,int $job): array
{
    return salesQuery($db,"SELECT s.id,s.sku,s.name,s.unit,s.on_hand,s.reserved,COALESCE(a.quantity,0) AS own_reserved,
         SUM(m.quantity) AS needed,
         COALESCE((SELECT SUM(-mv.delta_on_hand) FROM af_erp_stock_moves mv WHERE mv.job_id=m.job_id AND mv.item_id=m.item_id
            AND mv.kind IN ('issue','return')),0) AS issued,
         COALESCE((SELECT SUM(l.quantity) FROM af_erp_purchase_lines l JOIN af_erp_purchase_orders o ON o.id=l.purchase_id
            WHERE l.item_id=m.item_id AND o.job_id=m.job_id AND o.status IN ('draft','approved','ordered')),0) AS ordered
         FROM af_erp_job_materials m JOIN af_erp_stock s ON s.id=m.item_id
         LEFT JOIN af_erp_stock_allocations a ON a.job_id=m.job_id AND a.item_id=m.item_id
         WHERE m.job_id=? GROUP BY m.job_id,m.item_id,s.id,s.sku,s.name,s.unit,s.on_hand,s.reserved,a.quantity ORDER BY s.name",[$job])->fetchAll(PDO::FETCH_ASSOC);
}

function erpNeededPurchase(array $row): int
{
    return max(0,(int)$row['needed']-(int)$row['issued']-(int)$row['ordered']-((int)$row['on_hand']-(int)$row['reserved']+(int)$row['own_reserved']));
}

function erpMaterialSources(PDO $db,array $job,string $source,int $sourceId): array
{
    if ($source==='offer') {
        $snapshot=salesReadJson($job['snapshot']);
        $variant=$snapshot['data']['variants'][$snapshot['variant']??0]??[];
        $result=[];
        foreach (($variant['lines']??[]) as $i=>$line) {
            if ($line['quantity']&&(($line['resource']??'')==='material'||!empty($line['direct_costs']['material']))) {
                $result[$i]=[$line['name'],$line['unit'],(int)$line['quantity']];
            }
        }
        return $result;
    }
    if ($source==='rms') {
        $rms=salesWorksheet($db,$sourceId,'rms');
        if (!$rms) throw new DomainException('Nie znaleziono zapisanego kosztorysu RMS.');
        return array_map(static fn(array $line): array => [$line['name'],$line['unit'],(int)$line['quantity']],$rms['result']['rms']['M']??[]);
    }
    $prod=salesOne($db,'SELECT snapshot FROM af_erp_production_orders WHERE id=? AND job_id=?',[$sourceId,$job['id']]);
    if (!$prod) throw new DomainException('Nie znaleziono zlecenia produkcyjnego dla tej realizacji.');
    $snapshot=salesReadJson($prod['snapshot']);
    return array_map(static fn(array $profile): array => [
        $profile['section'].' '.$profile['dimensions'].' · '.($profile['stock']/10).' mm','szt.',count($profile['bars'])*1000,
    ],$snapshot['result']['profiles']);
}

function erpSaveRequirement(PDO $db,array $post,int $actor): int
{
    $jobId=salesId($post['id']??null);
    $item=salesId($post['item_id']??null);
    $source=salesChoice($post,'source',ERP_MATERIAL_SOURCES);
    $origin=in_array($source,['production','rms'],true)?salesId($post['source_id']??null):0;
    $quantity=salesDecimal($post['quantity']??null,3,1000000000,'Ilość zapotrzebowania');
    return salesAtomic($db,static function()use($db,$post,$jobId,$item,$source,$origin,$quantity,$actor): int {
        $job=salesOne($db,'SELECT * FROM af_erp_jobs WHERE id=? FOR UPDATE',[$jobId]);
        $stock=salesOne($db,'SELECT id,unit FROM af_erp_stock WHERE id=? AND active=1',[$item]);
        if (!$job||!$stock) throw new DomainException('Wybierz realizację i aktywny materiał.');
        $selected=$quantity;
        if ($source!=='manual'&&($post['use_source']??'')==='1') {
            $line=erpInteger($post['line']??null,1,1000,'Numer pozycji źródłowej');
            $entries=array_values(erpMaterialSources($db,$job,$source,$origin));
            $selectedLine=$entries[$line-1]??null;
            if (!$selectedLine||($selectedLine[1]==='mb.'?'m':$selectedLine[1])!==$stock['unit']) throw new DomainException('Sprawdź pozycję źródłową i zgodność jednostki.');
            $selected=$selectedLine[2];
        } elseif ($source==='production'||$source==='rms') {
            erpMaterialSources($db,$job,$source,$origin);
        }
        erpWholeUnits($stock['unit'],$selected);
        $params=[$jobId,$item,$source,$origin];
        if ($selected===0) salesQuery($db,'DELETE FROM af_erp_job_materials WHERE job_id=? AND item_id=? AND source=? AND source_id=?',$params);
        else salesQuery($db,'INSERT INTO af_erp_job_materials(job_id,item_id,source,source_id,quantity) VALUES(?,?,?,?,?)
            ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)',[...$params,$selected]);
        salesEvent($db,'job',$jobId,'erp_requirement_saved',$actor,['status'=>ERP_MATERIAL_SOURCES[$source]]);
        return $jobId;
    });
}
