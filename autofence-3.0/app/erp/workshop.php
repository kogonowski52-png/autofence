<?php
declare(strict_types=1);

const ERP_WORKSHOP_STAGES = ['cutting'=>'Cięcie','welding'=>'Spawanie','grinding'=>'Szlifowanie','galvanizing'=>'Cynkowanie',
    'coating'=>'Malowanie proszkowe','quality'=>'Kontrola jakości','assembly'=>'Kompletowanie','dispatch'=>'Gotowość do transportu'];
const ERP_STEP_STATES = ['pending'=>'Oczekuje','active'=>'W toku','done'=>'Wykonano','blocked'=>'Zablokowany','skipped'=>'Nie dotyczy'];

function erpCreateWorkshop(PDO $db,array $post,int $actor): int
{
    $job=salesId($post['job_id']??null);
    $worksheet=salesId($post['worksheet_id']??null);
    $fittings=salesText($post,'fittings',3500);
    $files=salesReadUploads($_FILES['technical']??[],true);
    return salesAtomic($db,static function()use($db,$job,$worksheet,$fittings,$files,$actor): int {
        if (!salesOne($db,"SELECT id FROM af_erp_jobs WHERE id=? AND status NOT IN ('closed','cancelled') FOR UPDATE",[$job])) {
            throw new DomainException('Wybierz aktywną realizację.');
        }
        if ($existing=salesOne($db,'SELECT id FROM af_erp_production_orders WHERE job_id=? AND worksheet_id=?',[$job,$worksheet])) return (int)$existing['id'];
        $sheet=salesWorksheet($db,$worksheet,'production');
        if (!$sheet) throw new DomainException('Najpierw zapisz kalkulację w kalkulatorze produkcji.');
        salesQuery($db,'INSERT INTO af_erp_production_orders(job_id,worksheet_id,title,snapshot,fittings,created_at)
            VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$job,$worksheet,$sheet['title'],salesJson(['inputs'=>$sheet['inputs'],'result'=>$sheet['result']]),$fittings]);
        $id=(int)$db->lastInsertId();
        foreach (array_keys(ERP_WORKSHOP_STAGES) as $stage) {
            salesQuery($db,"INSERT INTO af_erp_production_steps(production_id,stage,notes) VALUES(?,?,'')",[$id,$stage]);
        }
        erpSaveFiles($db,'production',$id,$actor,$files);
        salesEvent($db,'workshop',$id,'erp_workshop_created',$actor);
        return $id;
    });
}

function erpSetWorkshopStage(PDO $db,array $post,int $actor): int
{
    $id=salesId($post['id']??null);
    $stage=salesChoice($post,'stage',ERP_WORKSHOP_STAGES);
    $status=salesChoice($post,'status',ERP_STEP_STATES);
    $version=salesId($post['version']??null);
    $due=erpDateTime($post['due_at']??null);
    $notes=salesText($post,'notes',2400);
    return salesAtomic($db,static function()use($db,$post,$actor,$id,$stage,$status,$version,$due,$notes): int {
        if (!salesOne($db,'SELECT id FROM af_erp_production_orders WHERE id=? FOR UPDATE',[$id])) {
            throw new DomainException('Nie znaleziono zlecenia produkcyjnego.');
        }
        $owner=erpStaff($db,$post['owner_id']??null);
        $quality=salesOne($db,"SELECT status FROM af_erp_production_steps WHERE production_id=? AND stage='quality'",[$id]);
        if ($stage==='dispatch'&&$status==='done'&&$quality['status']!=='done') {
            throw new DomainException('Zakończ kontrolę jakości przed potwierdzeniem transportu.');
        }
        if ($stage==='quality'&&$status!=='done'&&salesOne($db,"SELECT stage FROM af_erp_production_steps WHERE production_id=? AND stage='dispatch' AND status='done'",[$id])) {
            throw new DomainException('Najpierw cofnij potwierdzenie gotowości do transportu.');
        }
        $result=salesQuery($db,'UPDATE af_erp_production_steps SET status=?,due_at=?,owner_id=?,notes=?,version=version+1
            WHERE production_id=? AND stage=? AND version=?',[$status,$due,$owner,$notes,$id,$stage,$version]);
        if (!$result->rowCount()) throw new DomainException('Etap został zmieniony. Odśwież zlecenie.');
        salesEvent($db,'workshop',$id,'erp_workshop_stage',$actor,['status'=>ERP_WORKSHOP_STAGES[$stage].' · '.ERP_STEP_STATES[$status]]);
        return $id;
    });
}

function erpWorkshopPdf(array $order,array $template=[],bool $cutOnly=false): string
{
    $snapshot=salesReadJson($order['snapshot']);
    $result=$snapshot['result'];
    $label=$cutOnly?'Karta rozkroju':'Karta produkcyjna';
    $pdf=new SalesPdf($template['title']??$label,'PROD/'.$order['id'],true);
    erpDocIntro($pdf,$template,$label);
    $pdf->paragraph($order['title']."\n".$result['product'].' · realizacja #'.$order['job_id']);
    $pdf->paragraph('Zapotrzebowanie na stal: '.number_format($result['totals']['stock_weight'],2,',',' ').' kg. Masa detali: '.
        number_format($result['totals']['weight'],2,',',' ').' kg.');
    $pdf->paragraph('Kalkulacja warsztatowa. Wymiary i nośność wymagają potwierdzenia w projekcie konstrukcyjnym.');
    if (!$cutOnly&&$order['fittings']!=='') { $pdf->heading('Okucia'); $pdf->paragraph($order['fittings']); }
    foreach ($result['profiles'] as $profile) {
        $pdf->heading($profile['section'].' · '.$profile['dimensions'],11);
        $pdf->paragraph($profile['material'].' · odcinek handlowy '.($profile['stock']/10).' mm');
        // Reference diagram for the first stock bar of this section. The following table covers all bars.
        $first=$profile['bars'][0]??null;
        if ($first) {
            if ($pdf->GetY()>244) $pdf->AddPage();
            $top=$pdf->GetY()+4;
            $pdf->SetDrawColor(53,70,83);
            $pdf->Rect(16,$top,178,7);
            $left=16.0;
            foreach ($first['cuts'] as $i=>$piece) {
                $span=178*$piece['length']/$profile['stock'];
                $pdf->SetFillColor($i%2===0?222:248,$i%2===0?233:220,$i%2===0?245:196);
                $pdf->Rect($left,$top,$span,7,'DF');
                $left+=$span+178*$result['kerf']/$profile['stock'];
            }
            $pdf->SetY($top+9);
            $pdf->paragraph('Rysunek rozkroju odcinka nr 1 · długości detali poniżej.',8);
        }
        $rows=[];
        foreach ($profile['bars'] as $i=>$bar) {
            $cuts=array_map(static fn(array $cut): string => $cut['name'].': '.($cut['length']/10).' mm',$bar['cuts']);
            foreach (array_chunk($cuts,10) as $j=>$cut) $rows[]=[((string)($i+1)).($j?' cd.':''),implode(' / ',$cut),($bar['remaining']/10).' mm',($bar['kerf']/10).' mm'];
        }
        $pdf->grid([['Odcinek',20],['Elementy i długości',110],['Resztka',25],['Rzaz',23]],$rows);
    }
    return erpDocEnd($pdf,$template);
}
