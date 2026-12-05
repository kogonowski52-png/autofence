<?php
declare(strict_types=1);

const ERP_SERVICE_KINDS=['fence'=>'Ogrodzenie','gate'=>'Brama','motor'=>'Napęd','barrier'=>'Szlaban',
    'intercom'=>'Wideodomofon','camera'=>'Monitoring','other'=>'Inne urządzenie'];
const ERP_SERVICE_STATES=['new'=>'Nowe','planned'=>'Umówiona wizyta','working'=>'W naprawie','parts'=>'Oczekiwanie na części','done'=>'Zakończono','closed'=>'Zamknięto'];
const ERP_TENDER_STATES=['review'=>'Analiza','preparing'=>'Przygotowanie','submitted'=>'Złożono ofertę','won'=>'Wygrane','lost'=>'Przegrane','withdrawn'=>'Wycofane'];
const ERP_TENDER_INDUSTRIES=['fences'=>'Ogrodzenia','automation'=>'Automatyka','security'=>'Monitoring','earth'=>'Roboty ziemne',
    'paving'=>'Kostka brukowa','mowing'=>'Koszenie traw','cleaning'=>'Sprzątanie','other'=>'Pozostałe'];

function erpServiceSave(PDO $db,string $action,array $post,array $files,int $actor,?int $ownServiceEmployee=null): int
{
    $id=salesId($post['id']??null);
    $uploads=salesReadUploads($files,true);
    return salesAtomic($db,static function()use($db,$action,$post,$actor,$id,$uploads,$ownServiceEmployee): int {
        $current=$id?salesOne($db,'SELECT * FROM af_erp_service WHERE id=? FOR UPDATE',[$id]):null;
        if ($id&&!$current) throw new DomainException('Nie znaleziono zgłoszenia.');
        if ($ownServiceEmployee!==null && (!$current || (int)$current['owner_id']!==$ownServiceEmployee)) {
            throw new DomainException('Zgłoszenie jest poza zakresem konta.');
        }
        if ($ownServiceEmployee!==null) {
            $post['job_id']=$current['job_id'];
            $post['client_id']=$current['client_id'];
        }
        if ($action==='erp-service-repair') {
            if (!$id) throw new DomainException('Otwórz zgłoszenie.');
            $date=salesDate($post['repaired_on']??null);
            if (!$date||$date>(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d')) throw new DomainException('Wpisz datę wykonanej naprawy.');
            salesQuery($db,'INSERT INTO af_erp_service_repairs(service_id,repaired_on,work_done,materials,cost_cents,actor) VALUES(?,?,?,?,?,?)',
                [$id,$date,salesText($post,'work_done',3500,true),salesText($post,'materials',2500),salesAmount($post['cost']??null,'Koszt naprawy'),$actor]);
            salesEvent($db,'service',$id,'erp_repair_saved',$actor);
        } elseif ($action==='erp-service-save') {
            $jobId=erpOptionalId($post['job_id']??null);
            $job=$jobId?erpJob($db,$jobId):null;
            if ($jobId&&!$job) throw new DomainException('Nie znaleziono realizacji.');
            $clientId=erpOptionalId($post['client_id']??null);
            if ($job&&$clientId&&$job['client_id']&&(int)$job['client_id']!==$clientId) throw new DomainException('Realizacja należy do innego klienta.');
            $client=$clientId??$job['client_id']??null;
            $client=$client?(int)crmCanonicalClient($db,(int)$client,true)['id']:null;
            if ($current&&$current['customer_origin']&&($jobId!==(int)$current['job_id']||$client!==($current['client_id']===null?null:(int)$current['client_id']))) {
                throw new DomainException('Zgłoszenie z portalu pozostaje przy tej inwestycji i kliencie.');
            }
            $owner=$ownServiceEmployee??erpStaff($db,$post['owner_id']??null);
            $state=salesChoice($post,'status',ERP_SERVICE_STATES);
            $visit=erpDateTime($post['next_visit']??null);
            if ($state==='planned'&&!$visit) throw new DomainException('Podaj termin umówionej wizyty.');
            $fields=[$client,$jobId,$owner,salesText($post,'title',180,true),
                salesText($post,'address',300)?:($job['address']??''),salesChoice($post,'kind',ERP_SERVICE_KINDS),
                salesText($post,'maker',120),salesText($post,'model',120),salesText($post,'serial_number',120),
                salesDate($post['installed_on']??null)?:null,erpDateTime($post['inspection_at']??null),$visit,
                salesText($post,'warranty_reference',240),salesText($post,'problem',3500,true),$state];
            if ($id) {
                $saved=salesQuery($db,'UPDATE af_erp_service SET client_id=?,job_id=?,owner_id=?,title=?,address=?,kind=?,maker=?,model=?,serial_number=?,
                    installed_on=?,inspection_at=?,next_visit=?,warranty_reference=?,problem=?,status=?,updated_at=UTC_TIMESTAMP(),version=version+1
                    WHERE id=? AND version=?',[...$fields,$id,salesId($post['version']??null)]);
                if (!$saved->rowCount()) throw new DomainException('Zgłoszenie zostało zmienione w innej sesji.');
            } else {
                salesQuery($db,'INSERT INTO af_erp_service(client_id,job_id,owner_id,title,address,kind,maker,model,serial_number,
                    installed_on,inspection_at,next_visit,warranty_reference,problem,status,created_at,updated_at)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',$fields);
                $id=(int)$db->lastInsertId();
            }
            salesEvent($db,'service',$id,'erp_service_saved',$actor,['status'=>ERP_SERVICE_STATES[$state]]);
        } else throw new DomainException('Wybierz operację serwisu.');
        erpSaveFiles($db,'service',$id,$actor,$uploads);
        return $id;
    });
}

function erpTenderSave(PDO $db,string $action,array $post,array $files,int $actor): int
{
    $id=salesId($post['id']??null);
    if ($action==='erp-tender-job') return erpTenderConvert($db,$id,$actor);
    if ($action!=='erp-tender-save') throw new DomainException('Wybierz operację przetargu.');
    $uploads=salesReadUploads($files,true);
    $rivals=[];
    foreach (preg_split('/\R/u',salesText($post,'rivals',3500)) as $row) {
        if (trim($row)==='') continue;
        [$name,$cost]=array_pad(explode('|',$row,2),2,'');
        $rivals[]=['name'=>salesText(['name'=>$name],'name',150,true),'net'=>salesAmount($cost,'Wartość oferty konkurencyjnej')];
    }
    if (count($rivals)>30) throw new DomainException('Wpisz do 30 ofert konkurencyjnych.');
    $net=salesAmount($post['quote_net']??null,'Oferta netto');
    $gross=salesAmount($post['quote_gross']??null,'Oferta brutto');
    $cost=salesAmount($post['expected_cost']??null,'Planowany koszt');
    if ($gross<$net) throw new DomainException('Kwota brutto nie może być niższa od netto.');
    $url=salesText($post,'external_url',1000);
    if ($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||!in_array(parse_url($url,PHP_URL_SCHEME),['http','https'],true)
        ||parse_url($url,PHP_URL_USER)!==null)) throw new DomainException('Wpisz adres HTTP lub HTTPS ogłoszenia.');
    return salesAtomic($db,static function()use($db,$post,$actor,$id,$uploads,$rivals,$net,$gross,$cost,$url): int {
        $client=erpOptionalId($post['person_id']??null);
        $sheet=erpOptionalId($post['worksheet_id']??null);
        if ($client) $client=(int)crmCanonicalClient($db,$client,true)['id'];
        if ($sheet&&!salesWorksheet($db,$sheet,'rms')) throw new DomainException('Wybierz zapisany kosztorys RMS.');
        $fields=[$client,$sheet,salesText($post,'title',180,true),salesText($post,'buyer',180,true),salesText($post,'contractor',180),
            salesText($post,'locality',180,true),salesText($post,'ref_number',120),$url,salesChoice($post,'industry',ERP_TENDER_INDUSTRIES),
            erpDateTime($post['deadline']??null,true),salesText($post,'scope',6000,true),salesText($post,'bill',3500),
            salesText($post,'requirements',5000),salesAmount($post['deposit_cents']??null,'Wadium'),$net,$gross,$cost,
            salesChoice($post,'status',ERP_TENDER_STATES),salesJson($rivals),salesJson(crmChecklist($post)),salesText($post,'notes',3500)];
        if ($id) {
            $update=salesQuery($db,'UPDATE af_erp_tenders SET person_id=?,worksheet_id=?,title=?,buyer=?,contractor=?,locality=?,ref_number=?,external_url=?,
                industry=?,deadline=?,scope=?,bill=?,requirements=?,deposit_cents=?,quote_net=?,quote_gross=?,expected_cost=?,status=?,rivals=?,checklist=?,notes=?,
                version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=? AND version=?',[...$fields,$id,salesId($post['version']??null)]);
            if (!$update->rowCount()) throw new DomainException('Odśwież zmienioną kartę przetargu.');
        } else {
            salesQuery($db,'INSERT INTO af_erp_tenders(person_id,worksheet_id,title,buyer,contractor,locality,ref_number,external_url,industry,deadline,scope,
                bill,requirements,deposit_cents,quote_net,quote_gross,expected_cost,status,rivals,checklist,notes,updated_at)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())',$fields);
            $id=(int)$db->lastInsertId();
        }
        erpSaveFiles($db,'tender',$id,$actor,$uploads);
        salesEvent($db,'tender',$id,'erp_tender_saved',$actor);
        return $id;
    });
}

function erpTenderConvert(PDO $db,int $id,int $actor): int
{
    return salesAtomic($db,static function()use($db,$id,$actor): int {
        $row=salesOne($db,'SELECT * FROM af_erp_tenders WHERE id=? FOR UPDATE',[$id]);
        if (!$row||$row['status']!=='won'||!(int)$row['quote_net']) throw new DomainException('Potwierdź wygraną i wartość oferty.');
        if ($row['job_id']) return (int)$row['job_id'];
        $job=erpInsertJob($db,['snapshot'=>['tender_id'=>$id,'ref_number'=>$row['ref_number'],'buyer'=>$row['buyer'],
            'contractor'=>$row['contractor'],'worksheet_id'=>$row['worksheet_id']], 'client_id'=>$row['person_id'],'title'=>$row['title'],
            'address'=>$row['locality'],'scope'=>$row['scope'],'project'=>[],'contract_net'=>$row['quote_net'],
            'contract_gross'=>$row['quote_gross'],'planned_cost'=>$row['expected_cost']],$actor);
        salesQuery($db,'UPDATE af_erp_tenders SET job_id=?,updated_at=UTC_TIMESTAMP(),version=version+1 WHERE id=?',[$job,$id]);
        salesEvent($db,'tender',$id,'erp_tender_job',$actor);
        return $job;
    });
}

function erpServicePdf(PDO $db,array $ticket,bool $fault): string
{
    $key=$fault?'usterki':'serwis';
    $template=erpDocTemplate($db,$key);
    $pdf=new SalesPdf($template['title'],'SER/'.$ticket['id'],true);
    erpDocIntro($pdf,$template,ERP_DOCUMENTS[$key][0]);
    $pdf->paragraph(implode("\n",array_filter([$ticket['title'],$ticket['address'],
        ERP_SERVICE_KINDS[$ticket['kind']].' · '.implode(' ',array_filter([$ticket['maker'],$ticket['model'],$ticket['serial_number']])),
        $ticket['installed_on'],$ticket['warranty_reference']])));
    $pdf->heading('Opis usterki',12);
    $pdf->paragraph($ticket['problem']);
    if (!$fault) {
        $repairs=salesQuery($db,'SELECT * FROM af_erp_service_repairs WHERE service_id=? ORDER BY repaired_on,id LIMIT 200',[$ticket['id']])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($repairs as $repair) {
            $pdf->heading($repair['repaired_on'],11);
            $pdf->paragraph(implode("\n",array_filter([$repair['work_done'],$repair['materials']])));
        }
    }
    return erpDocEnd($pdf,$template);
}
