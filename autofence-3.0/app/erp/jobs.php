<?php
declare(strict_types=1);

const ERP_JOB_STAGES = ['planning'=>'Przygotowanie','materials'=>'Zamówienie materiałów','production'=>'Produkcja',
    'install_queue'=>'Oczekiwanie na montaż','installation'=>'Montaż','handover'=>'Odbiór','settlement'=>'Rozliczenie',
    'closed'=>'Zakończono','cancelled'=>'Anulowano'];
const ERP_JOB_LOG_TYPES = ['work'=>'Roboczogodziny','subcontract'=>'Rozliczenie podwykonawcy','stage'=>'Wykonany etap',
    'issue'=>'Problem','extra'=>'Praca dodatkowa','note'=>'Notatka'];
const ERP_HANDOVER_CHECKLIST = ['Sprawdzono wymiary, położenie i kompletność ogrodzenia','Sprawdzono pracę bram i furtek',
    'Uprzątnięto teren i przekazano dokumentację'];

function erpJob(PDO $db, int $id): ?array
{
    return salesOne($db,'SELECT j.*,c.name AS crew,COALESCE(NULLIF(s.company,\'\'),s.name) AS customer
        FROM af_erp_jobs j LEFT JOIN af_erp_crews c ON c.id=j.crew_id LEFT JOIN af_sales_clients s ON s.id=j.client_id WHERE j.id=?',[$id]);
}

function erpCreateJob(PDO $db, array $post, int $actor): int
{
    $id = salesId($post['offer_id']??null);
    $initial = salesOne($db,'SELECT client_id FROM af_sales_offers WHERE id=?',[$id]);
    if (!$initial) throw new DomainException('Nie znaleziono oferty do przekształcenia.');
    return salesAtomic($db,static function () use ($db,$post,$actor,$id,$initial): int {
        if ($initial['client_id']) salesOne($db,'SELECT id FROM af_sales_clients WHERE id=? FOR UPDATE',[$initial['client_id']]);
        $locked = salesOne($db,'SELECT * FROM af_sales_offers WHERE id=? FOR UPDATE',[$id]);
        if ($existing=salesOne($db,'SELECT id FROM af_erp_jobs WHERE offer_id=?',[$id])) return (int)$existing['id'];
        if (!$locked || $locked['status']!=='accepted' || (int)$locked['revision']!==salesId($post['revision']??null)
            || $locked['client_id']!==$initial['client_id']) {
            throw new DomainException('Otwórz aktualną zaakceptowaną wersję oferty.');
        }
        $offer = salesVersion($db,$id);
        $snapshot = $offer['snapshot'];
        $index = (int)$offer['selected_variant'];
        $variant = $snapshot['variants'][$index];
        $address = salesText($post,'address',300) ?: ($snapshot['customer']['site_address']??'');
        if ($address==='') throw new DomainException('Wpisz adres realizacji.');
        $inquiry = $offer['quote_id'] ? salesInquiry($db,(int)$offer['quote_id']) : null;
        $technical = array_intersect_key($inquiry['configuration']??[],['planner_project'=>1,'catalog_cart'=>1,'length_cm'=>1]);
        if (isset($technical['length_cm'])) $technical = ['configurator'=>fenceFields($inquiry['configuration'])];
        $customer = $offer['client_id']??$inquiry['client_id']??null;
        $frozen = ['offer_number'=>$offer['number'],'revision'=>(int)$offer['revision'],'variant'=>$index,'data'=>$snapshot];
        $scope = implode("\n",array_filter([$snapshot['description']??'',$variant['scope']??'']));
        return erpInsertJob($db,[
            'offer_id'=>$id,'offer_revision'=>(int)$offer['revision'],'snapshot'=>$frozen,'client_id'=>$customer,
            'quote_id'=>$offer['quote_id'],'title'=>$snapshot['title'],'address'=>$address,'scope'=>$scope,'project'=>$technical,
            'contract_net'=>$variant['net'],'contract_gross'=>$variant['gross'],'planned_cost'=>$variant['cost'],
        ],$actor);
    });
}

/** Called within the business transaction that creates the order. */
function erpInsertJob(PDO $db,array $data,int $actor): int
{
    $checks = array_map(static fn(string $label): array => ['label'=>$label,'done'=>false], ERP_HANDOVER_CHECKLIST);
    salesQuery($db,'INSERT INTO af_erp_jobs(offer_id,offer_revision,snapshot,client_id,quote_id,title,address,work_scope,project_json,
        contract_net,contract_gross,planned_cost,checklist,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',
        [$data['offer_id']??null,$data['offer_revision']??null,salesJson($data['snapshot']),$data['client_id']??null,$data['quote_id']??null,
            $data['title'],$data['address'],$data['scope'],salesJson($data['project']),$data['contract_net'],$data['contract_gross'],$data['planned_cost'],salesJson($checks)]);
    $job = (int)$db->lastInsertId();
    $number = 'R/'.(new DateTimeImmutable('now',erpWarsaw()))->format('Y').'/'.str_pad((string)$job,5,'0',STR_PAD_LEFT);
    salesQuery($db,'UPDATE af_erp_jobs SET number=? WHERE id=?',[$number,$job]);
    salesEvent($db,'job',$job,'erp_job_created',$actor,['status'=>$number]);
    if ($data['client_id']??null) salesEvent($db,'client',(int)$data['client_id'],'erp_job_created',$actor,['status'=>$number]);
    return $job;
}

function erpUpdateJob(PDO $db, array $post, int $actor): int
{
    $id = salesId($post['id']??null);
    $title = salesText($post,'title',180,true);
    $address = salesText($post,'address',300,true);
    $scope = salesText($post,'scope',8000);
    $status = salesChoice($post,'status',ERP_JOB_STAGES);
    $progress = erpInteger($post['progress']??null,0,100,'Procent realizacji');
    $checklist = crmChecklist($post);
    if ($status==='closed' && ($progress!==100 || !$checklist || count(array_filter($checklist,static fn(array $item): bool => !$item['done'])))) {
        throw new DomainException('Zakończenie wymaga 100% realizacji i zatwierdzonej listy odbiorowej.');
    }
    return salesAtomic($db,static function () use ($db,$post,$actor,$id,$title,$address,$scope,$status,$progress,$checklist): int {
        $job = salesOne($db,'SELECT * FROM af_erp_jobs WHERE id=? FOR UPDATE',[$id]);
        if (!$job || (int)$job['version']!==salesId($post['version']??null)) throw new DomainException('Odśwież zmienioną kartę realizacji.');
        $crew = erpCrewId($db,$post['crew_id']??null);
        $measure = erpOptionalId($post['measurement_id']??null);
        if ($measure && !salesOne($db,'SELECT id FROM af_erp_measurements WHERE id=? AND
            ((client_id IS NOT NULL AND client_id=?) OR (quote_id IS NOT NULL AND quote_id=?))',[$measure,$job['client_id'],$job['quote_id']])) {
            throw new DomainException('Wybierz pomiar z tego zapytania lub klienta.');
        }
        salesQuery($db,'UPDATE af_erp_jobs SET title=?,address=?,work_scope=?,status=?,progress=?,checklist=?,crew_id=?,measurement_id=?,
            version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$title,$address,$scope,$status,$progress,salesJson($checklist),$crew,$measure,$id]);
        salesEvent($db,'job',$id,'erp_job_saved',$actor,['status'=>ERP_JOB_STAGES[$status].' · '.$progress.'%']);
        if ($status!==$job['status'] && $job['quote_id']) erpSyncJobStage($db,(int)$job['quote_id'],$status,$actor);
        return $id;
    });
}

function erpSyncJobStage(PDO $db,int $quote,string $status,int $actor): void
{
    $stage = match ($status) { 'planning'=>'accepted','cancelled'=>'lost',default=>$status };
    salesOne($db,'SELECT id FROM quote_requests WHERE id=? FOR UPDATE',[$quote]);
    $inquiry = salesInquiry($db,$quote);
    if (!$inquiry) return;
    salesQuery($db,"INSERT INTO af_sales_requests(quote_id,source,status,notes) VALUES(?,?,?,'') ON DUPLICATE KEY UPDATE status=VALUES(status)",
        [$quote,$inquiry['source'],CRM_LEGACY_STAGE[$stage]]);
    salesQuery($db,'INSERT INTO af_crm_deals(quote_id,stage,updated_at) VALUES(?,?,UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE stage=VALUES(stage),version=version+1,updated_at=VALUES(updated_at)',[$quote,$stage]);
    salesEvent($db,'inquiry',$quote,'crm_stage',$actor,['status'=>CRM_STAGES[$stage]]);
}

function erpJobLog(PDO $db,array $post,array $files,int $actor,?int $ownEmployee=null): int
{
    $job = salesId($post['id']??null);
    $kind = salesChoice($post,'kind',$ownEmployee?array_intersect_key(ERP_JOB_LOG_TYPES,['work'=>1,'stage'=>1,'issue'=>1,'note'=>1]):ERP_JOB_LOG_TYPES);
    $date = salesDate($post['entry_date']??null);
    if (!$date||$date>(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d')) {
        throw new DomainException('Wpis wykonawczy wymaga daty dzisiejszej lub wcześniejszej.');
    }
    $body = salesText($post,'body',3500,true);
    $uploads = salesReadUploads($files,$ownEmployee===null);
    return salesAtomic($db,static function () use ($db,$post,$actor,$ownEmployee,$job,$kind,$date,$body,$uploads): int {
        $record = salesOne($db,'SELECT id,crew_id,status FROM af_erp_jobs WHERE id=? FOR UPDATE',[$job]);
        if (!$record || ($ownEmployee && (in_array($record['status'],['closed','cancelled'],true)
            || !erpInstallerJob($db,$ownEmployee,$job)))) throw new DomainException('Nie znaleziono aktywnej realizacji.');
        $employee = $ownEmployee??erpOptionalId($post['employee_id']??null);
        $staff = $employee ? salesOne($db,'SELECT e.* FROM af_erp_employees e JOIN af_erp_crew_members m ON m.employee_id=e.id
            WHERE e.id=? AND e.active=1 AND m.crew_id=?',[$employee,$record['crew_id']]) : null;
        if ($employee && !$staff) throw new DomainException('Pracownik musi należeć do przydzielonej ekipy.');
        $minutes = $cost = null;
        if ($kind==='work') {
            if (!$staff) throw new DomainException('Wybierz pracownika przy ewidencji czasu.');
            $minutes = erpInteger($post['minutes']??null,1,1440,'Czas pracy w minutach');
            $cost = intdiv($minutes*(int)$staff['rate_cents']+30,60);
        }
        if ($kind==='subcontract') {
            if (!$staff || $staff['kind']!=='subcontractor') throw new DomainException('Wybierz podwykonawcę z przydzielonej ekipy.');
            $cost = salesAmount($post['cost']??'','Koszt rozliczenia');
            if (!$cost) throw new DomainException('Wpisz koszt rozliczenia podwykonawcy.');
        }
        salesQuery($db,'INSERT INTO af_erp_job_logs(job_id,employee_id,kind,entry_date,minutes,cost_cents,body,actor,created_at)
            VALUES(?,?,?,?,?,?,?,?,UTC_TIMESTAMP())',[$job,$employee,$kind,$date,$minutes,$cost,$body,$actor]);
        erpSaveFiles($db,'job',$job,$actor,$uploads);
        salesEvent($db,'job',$job,'erp_job_log',$actor,['status'=>ERP_JOB_LOG_TYPES[$kind]]);
        return $job;
    });
}
