<?php
declare(strict_types=1);

function testErpOperations(PDO $db,int $actor,int $client,int $quote,int $offerId): array
{
    global $pricing;
    $crewA=erpSaveRoster($db,'erp-crew-save',['name'=>'Ekipa A','active'=>'1'],$actor);
    $crewB=erpSaveRoster($db,'erp-crew-save',['name'=>'Ekipa B','active'=>'1'],$actor);
    $employee=erpSaveRoster($db,'erp-employee-save',['name'=>'Monter testowy','email'=>'montaz@example.test','kind'=>'employee','rate'=>'89.00','active'=>'1'],$actor);
    foreach ([$crewA=>'Ekipa A',$crewB=>'Ekipa B'] as $crew=>$name) {
        erpSaveRoster($db,'erp-crew-save',['id'=>$crew,'name'=>$name,'active'=>'1','members'=>[$employee]],$actor);
    }
    erpInstallerAccount($db,['id'=>$employee,'password'=>'fixture-test-montera-1007'],$actor);
    $installer=(int)salesQuery($db,'SELECT account_id FROM af_erp_employees WHERE id=?',[$employee])->fetchColumn();
    erpAssert((int)erpInstallerEmployee($db,$installer)['id']===$employee, 'Installer identity is unavailable.');

    $measurement=erpSaveMeasurement($db,['quote_id'=>$quote,'client_id'=>$client,'title'=>'Pomiar testowy','address'=>'Testowa 2',
        'measured_at'=>'2027-01-21T11:30','ground'=>'Glina','power'=>'Przy bramie','segments'=>[
            ['label'=>'Front','length'=>20000,'height'=>1500,'slope'=>15,'level'=>80,'bearing'=>0],
            ['label'=>'Bok','length'=>15000,'height'=>1600,'slope'=>-10,'level'=>-50,'bearing'=>90],
        ],'holes'=>[['segment'=>1,'kind'=>'sliding','width'=>4000,'offset'=>8000,'height'=>1600]]],[],$actor);
    $measure=salesOne($db,'SELECT * FROM af_erp_measurements WHERE id=?',[$measurement]);
    $project=erpMeasurementProject($measure,$pricing);
    erpAssert($project['points']===[[0,0],[2000,0],[2000,1500]],'Planner imported the wrong dimensions.');
    erpAssert($project['edges'][0]['openings'][0]['width']===400,'Planner import lost the gate.');
    erpAssert(str_starts_with(erpMeasurementPdf($db,$measure),'%PDF-'),'Measurement PDF is missing.');

    erpReject(static fn()=>erpCreateJob($db,['offer_id'=>$offerId,'revision'=>1,'address'=>'Testowa 2'],$actor), 'A draft offer created a job.');
    $offer=salesVersion($db,$offerId);
    salesAtomic($db,static fn()=>salesOfferStatus($db,$offer,'accepted',0,$actor));
    $job=erpCreateJob($db,['offer_id'=>$offerId,'revision'=>1,'address'=>'Testowa 2'],$actor);
    erpAssert($job===erpCreateJob($db,['offer_id'=>$offerId,'revision'=>1,'address'=>'Testowa 2'],$actor),'Duplicated conversion created a second job.');
    $jobRow=erpJob($db,$job);
    erpAssert((int)$jobRow['contract_net']===10000 && $jobRow['number']!=='','The job does not preserve the agreed variants and number.');
    erpAssert(erpInstallerJob($db,$employee,$job)===null,'Worker can see an unassigned order.');
    $jobFields=['id'=>$job,'version'=>1,'title'=>'Testowa realizacja','address'=>'Testowa 2','scope'=>'Wymiana odcinka',
        'status'=>'installation','progress'=>40,'checklist'=>"Sprawdzenie\nOdbiór",'crew_id'=>$crewA,'measurement_id'=>$measurement];
    erpUpdateJob($db,$jobFields,$actor);
    erpAssert((bool)erpInstallerJob($db,$employee,$job),'Worker cannot see own job.');
    erpAssert(salesOne($db,crmDealSelect().' WHERE q.id=?',[$quote])['stage']==='installation','Job stage and CRM are inconsistent.');
    erpReject(static fn()=>erpUpdateJob($db,array_replace($jobFields,['version'=>2,'status'=>'closed','progress'=>100]),$actor),'Unconfirmed handover was closed.');
    erpJobLog($db,['id'=>$job,'kind'=>'work','employee_id'=>$employee,'entry_date'=>(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d'),'minutes'=>90,'body'=>'Montaż słupków'],[],$installer,$employee);
    erpAssert((int)salesQuery($db,'SELECT cost_cents FROM af_erp_job_logs WHERE job_id=?',[$job])->fetchColumn()===13350,'Labor cost did not preserve the recorded rate.');

    $entry=['title'=>'Montaż przy Testowej','kind'=>'installation','starts_at'=>'2027-01-21T10:00','ends_at'=>'2027-01-21T13:00','job_id'=>$job];
    $event=erpSaveCalendar($db,$entry+['crew_id'=>$crewA],$actor);
    erpReject(static fn()=>erpSaveCalendar($db,$entry+['crew_id'=>$crewA],$actor),'Same-crew overlap allowed.');
    erpReject(static fn()=>erpSaveCalendar($db,$entry+['crew_id'=>$crewB],$actor),'Shared-worker overlap allowed.');
    $nextEvent=erpSaveCalendar($db,array_replace($entry,['crew_id'=>$crewB,'starts_at'=>'2027-01-21T13:00','ends_at'=>'2027-01-21T14:00']),$actor);
    erpSaveCalendar($db,['id'=>$nextEvent,'version'=>1],$actor,true);
    [,$from,$until]=erpSchedulePeriod(['dzien'=>'2027-01-21','widok'=>'dzien']);
    $calendar=erpCalendarEntries($db,$from,$until,$crewA);
    erpAssert(array_column($calendar,'id')===[$event], 'Calendar crew filter is incorrect.');
    erpAssert(str_contains(erpCalendarIcs($calendar),'DTSTART:20270121T090000Z'), 'ICS did not use UTC.');

    $task=crmSaveTask($db,['job_id'=>$job,'title'=>'Przygotować protokół','kind'=>'installation','priority'=>'normal',
        'due_at'=>'2027-01-21T14:00','frequency'=>'','checklist'=>''],$actor);
    erpAssert((int)salesQuery($db,'SELECT job_id FROM af_erp_job_tasks WHERE task_id=?',[$task])->fetchColumn()===$job,'Task was not linked to the job.');

    salesSaveOffer($db,['id'=>$offerId,'base'=>1,'client_id'=>$client,'quote_id'=>$quote,'title'=>'Kolejna wersja','variants'=>[
        ['name'=>'Standard','lines'=>[array_replace(salesBlankLine('Ogrodzenie'),['sale'=>'120','material'=>'55'])]],
    ]],salesSettings($db),$actor);
    erpAssert(erpJob($db,$job)['snapshot']===$jobRow['snapshot'], 'A revised offer modified the accepted snapshot in the job.');
    echo "OK ekipy, pomiar i PDF, konwersja oferty, migawka, kalendarz i zakres montera\n";
    return [$job,$measurement];
}
