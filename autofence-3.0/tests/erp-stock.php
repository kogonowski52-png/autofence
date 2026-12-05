<?php
declare(strict_types=1);

function testErpStock(PDO $db,array $connection,int $actor,int $job): array
{
    $item=erpStockItem($db,['sku'=>'QA-60','name'=>'Profil stalowy 60 × 40 × 3','category'=>'steel','unit'=>'szt.',
        'minimum_qty'=>'4','unit_cost'=>'95.00','active'=>'1'],$actor);
    $move=static function(string $kind,string $qty,?int $jobId=null,?string $key=null)use($db,$item,$actor): int {
        return erpMoveStock($db,['id'=>$item,'kind'=>$kind,'quantity'=>$qty,'job_id'=>$jobId,
            'request_key'=>$key??bin2hex(random_bytes(16))],$actor);
    };
    $move('receipt','2');
    $move('reserve','2',$job);
    erpReject(static fn()=>$move('issue','1'), 'An unassigned issue consumed reserved material.');
    erpReject(static fn()=>$move('count','1'), 'Stocktake broke an existing reservation.');
    $key=bin2hex(random_bytes(16));
    $issue=$move('issue','1',$job,$key);
    erpAssert($move('issue','1',$job,$key)===$issue, 'Retry created a second issue.');
    erpReject(static fn()=>$move('issue','2',$job,$key), 'Idempotency key was reused for different content.');
    $move('return','1',$job);
    erpReject(static fn()=>$move('return','1',$job), 'Returned more than the issued quantity.');
    erpAssert((int)salesQuery($db,'SELECT reserved FROM af_erp_stock WHERE id=?',[$item])->fetchColumn()===1000,'Reservation balance is wrong.');

    $profile=['name'=>'Rama','section'=>'rhs','a'=>'60','b'=>'40','wall'=>'3','length'=>'1800','stock'=>'6000','kg_rate'=>'5','count'=>'4','material'=>'Stal'];
    $sheet=salesSaveWorksheet($db,'production',['title'=>'Rama testowa','product'=>'custom','profiles'=>[$profile]],$actor);
    $order=erpCreateWorkshop($db,['job_id'=>$job,'worksheet_id'=>$sheet['id'],'fittings'=>'Zawiasy 4 szt.'],$actor);
    erpReject(static fn()=>erpSetWorkshopStage($db,['id'=>$order,'stage'=>'dispatch','status'=>'done','version'=>1],$actor),
        'Workshop shipped without quality control.');
    erpSetWorkshopStage($db,['id'=>$order,'stage'=>'quality','status'=>'done','version'=>1],$actor);
    erpSetWorkshopStage($db,['id'=>$order,'stage'=>'dispatch','status'=>'done','version'=>1],$actor);
    erpAssert(str_starts_with(erpWorkshopPdf(salesOne($db,'SELECT * FROM af_erp_production_orders WHERE id=?',[$order])),'%PDF-'),'Workshop PDF failed.');

    erpSaveRequirement($db,['id'=>$job,'item_id'=>$item,'source'=>'production','source_id'=>$order,'line'=>1,'use_source'=>'1'],$actor);
    erpSaveRequirement($db,['id'=>$job,'item_id'=>$item,'source'=>'manual','quantity'=>'3'],$actor);
    $need=erpJobRequirements($db,$job)[0];
    erpAssert((int)$need['needed']===5000&&erpNeededPurchase($need)===3000,'Workshop material import or deficit is incorrect.');
    $supplier=erpSupplierSave($db,'erp-supplier-save',['name'=>'Hurtownia testowa','email'=>'dostawa@example.test','terms'=>'Dostawa w dwa dni','active'=>'1'],[],$actor);
    erpSupplierSave($db,'erp-supplier-price',['id'=>$supplier,'item_id'=>$item,'unit_price'=>'120','discount'=>'10','lead_days'=>'2'],[],$actor);
    $purchase=erpPurchaseCreate($db,['supplier_id'=>$supplier,'job_id'=>$job,'source'=>'job'],$actor);
    $line=erpPurchaseItems($db,$purchase)[0];
    erpAssert((int)$line['quantity']===3000&&(int)$line['rate_cents']===10800,'Purchase quantity or supplier discount is wrong.');
    erpReject(static fn()=>erpPurchaseCreate($db,['supplier_id'=>$supplier,'job_id'=>$job,'source'=>'job'],$actor),
        'An open order did not satisfy the calculated shortage.');
    foreach (['approved','ordered','received'] as $i=>$phase) erpPurchaseUpdate($db,'erp-purchase-status',['id'=>$purchase,'status'=>$phase,'version'=>$i+1],$actor);
    erpReject(static fn()=>erpPurchaseUpdate($db,'erp-purchase-status',['id'=>$purchase,'status'=>'received','version'=>4],$actor),
        'Received the same purchase order twice.');
    erpAssert((int)salesQuery($db,'SELECT on_hand FROM af_erp_stock WHERE id=?',[$item])->fetchColumn()===5000,'Receipt did not apply exactly once.');
    erpAssert(str_starts_with(erpPurchasePdf($db,salesOne($db,'SELECT * FROM af_erp_purchase_orders WHERE id=?',[$purchase])),'%PDF-'),'Purchase PDF failed.');

    $race=erpStockItem($db,['sku'=>'QA-RACE','name'=>'Ostatnia sztuka','category'=>'other','unit'=>'szt.','active'=>'1'],$actor);
    erpMoveStock($db,['id'=>$race,'kind'=>'receipt','quantity'=>'1','request_key'=>bin2hex(random_bytes(16))],$actor);
    $children=[];
    for ($i=0;$i<2;$i++) {
        $handles=[];
        $child=proc_open([PHP_BINARY,'-c',php_ini_loaded_file(),__DIR__.'/erp.php','--stock-child'],
            [['pipe','r'],['pipe','w'],['pipe','w']],$handles);
        if (!is_resource($child)) throw new RuntimeException('Could not launch stock concurrency check.');
        fwrite($handles[0],salesJson(['config'=>$connection,'actor'=>$actor,'item'=>$race]));
        fclose($handles[0]);
        $children[]=[$child,$handles];
    }
    $statuses=[];
    foreach ($children as [$child,$handles]) {
        $statuses[]=trim(stream_get_contents($handles[1]));
        $error=stream_get_contents($handles[2]);
        fclose($handles[1]); fclose($handles[2]);
        erpAssert(proc_close($child)===0,'Stock worker failed: '.$error);
    }
    sort($statuses);
    erpAssert($statuses===['denied','issued'],'Concurrent requests did not serialize to one successful issue.');
    erpAssert((int)salesQuery($db,'SELECT on_hand FROM af_erp_stock WHERE id=?',[$race])->fetchColumn()===0,'Unexpected final stock level.');
    echo "OK produkcja, rozkrój PDF, rezerwacje, zamówienie i współbieżne wydanie ostatniej sztuki\n";
    return [$purchase,$order,$item];
}
