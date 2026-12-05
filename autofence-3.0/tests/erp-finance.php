<?php
declare(strict_types=1);

function testErpFinance(PDO $db,int $actor,int $job,int $purchase,int $work,int $item,int $measure): void
{
    $date=(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d');
    $record=erpJob($db,$job);
    $prior=erpFinanceTotals($db,$record);
    $base=['id'=>$job,'entry_date'=>$date,'title'=>'Test 1007.4'];
    $save=static function(array $fields)use($db,$actor,$base): int {
        return erpFinanceSave($db,$fields+$base+['request_key'=>bin2hex(random_bytes(16))],$actor);
    };
    $save(['kind'=>'extra','category'=>'extra','net'=>'25','gross'=>'30']);
    $save(['kind'=>'due','category'=>'advance','net'=>'60','gross'=>'73.80']);
    $due=(int)salesQuery($db,"SELECT id FROM af_erp_finance_entries WHERE kind='due' AND job_id=?",[$job])->fetchColumn();
    $partial=['kind'=>'receipt','category'=>'advance','net'=>'40','gross'=>'49.20','due_id'=>$due,'request_key'=>bin2hex(random_bytes(16))];
    $save($partial);
    $save($partial);
    erpReject(static fn()=>$save(['kind'=>'receipt','category'=>'advance','net'=>'40','gross'=>'49.20','due_id'=>$due]),'Accepted overpayment for a single scheduled item.');
    erpReject(static fn()=>erpFinanceVoid($db,['id'=>$job,'entry_id'=>$due,'confirm'=>'1'],$actor),'Voided a due record with allocated receipts.');
    $save(['kind'=>'cost','category'=>'transport','net'=>'20','gross'=>'24.60']);
    $totals=erpFinanceTotals($db,$record);
    erpAssert($totals['contractNet']===(int)$record['contract_net']+2500,'Approved extras did not change contract value.');
    erpAssert($totals['cash']===4920 && $totals['cash_net']===4000,'Gross payment and net payment were mixed or duplicated.');
    erpAssert($totals['actual']===$prior['actual']+2000 && $totals['result']===4000-$totals['actual'],'Actual result did not use correctly recorded net income and costs.');

    erpDocSave($db,'erp-doc-template',['template'=>'odbior','title'=>'Protokół odbioru robót','heading'=>'Ustalenia stron','intro'=>'Kontrola wykonanych prac.','footer'=>'AutoFence'],$actor);
    erpDocSave($db,'erp-doc-note',['template'=>'odbior','id'=>$job,'notes'=>'Sprawdzono szerokość wjazdu.'],$actor);
    erpAssert(erpDocTemplate($db,'odbior',$job)['notes']==='Sprawdzono szerokość wjazdu.','Document notes were lost.');
    foreach (ERP_DOCUMENTS as $key=>[$label,$scope]) {
        $id=match($scope) {'measurement'=>$measure,'production'=>$work,'purchase'=>$purchase,'stock'=>$item,default=>$job};
        $document=erpDocRecord($db,$key,$id);
        erpAssert($document!==null&&str_starts_with(erpGenerateDocument($db,$key,$document),'%PDF-'),'Failed to generate ‘'.$label.'’.');
    }
    echo "OK ewidencja wpłat i kosztów, przypisanie należności, korekta, 15 szablonów PDF\n";
}
