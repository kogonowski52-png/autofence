<?php
declare(strict_types=1);

const ERP_EVENT_TYPES = [
    'meeting'=>'Spotkanie','measurement'=>'Pomiar','delivery'=>'Dostawa materiałów','production'=>'Produkcja',
    'installation'=>'Montaż','service'=>'Serwis','payment'=>'Termin płatności','offer'=>'Ważność oferty','tender'=>'Termin przetargu',
    'task'=>'Zadanie',
];
const ERP_EMPLOYEE_TYPES = ['employee'=>'Pracownik','subcontractor'=>'Podwykonawca'];

function erpScheduleLock(PDO $db): void
{
    // One lock for calendar writes and roster changes keeps overlapping reservations atomic.
    salesQuery($db, 'INSERT INTO af_erp_schedule_lock(id) VALUES(1) ON DUPLICATE KEY UPDATE id=id');
}

function erpCrewOptions(PDO $db): array
{
    return [''=>'Bez ekipy'] + $db->query('SELECT id,name FROM af_erp_crews WHERE active=1 ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function erpCrewId(PDO $db, mixed $raw): ?int
{
    $id = erpOptionalId($raw);
    if ($id && !salesOne($db,'SELECT id FROM af_erp_crews WHERE id=? AND active=1',[$id])) {
        throw new DomainException('Wybierz aktywną ekipę.');
    }
    return $id;
}

function erpSchedulePeriod(array $query): array
{
    try { $date = salesDate($query['dzien']??null); }
    catch (DomainException) { $date = ''; }
    $focus = new DateTimeImmutable($date ?: 'today', erpWarsaw());
    $mode = $query['widok']??'tydzien';
    return match ($mode) {
        'dzien'=>['dzien',$focus,$focus->modify('+1 day'),$focus,$focus->modify('+1 day'),'-1 day','+1 day'],
        'miesiac'=>['miesiac',$focus->modify('first day of this month'),$focus->modify('first day of next month'),
            $focus->modify('first day of this month')->modify('monday this week'),
            $focus->modify('last day of this month')->modify('sunday this week')->modify('+1 day'),'-1 month','+1 month'],
        default=>['tydzien',$focus->modify('monday this week'),$focus->modify('monday next week'),
            $focus->modify('monday this week'),$focus->modify('monday next week'),'-1 week','+1 week'],
    };
}

function erpSaveCalendar(PDO $db, array $post, int $actor, bool $cancel = false): int
{
    $id = salesId($post['id']??null);
    if ($cancel) {
        return salesAtomic($db, static function () use ($db,$id,$actor,$post): int {
            erpScheduleLock($db);
            $result = salesQuery($db, 'UPDATE af_erp_calendar SET cancelled_at=UTC_TIMESTAMP(),version=version+1
                WHERE id=? AND version=? AND cancelled_at IS NULL', [$id,salesId($post['version']??null)]);
            if (!$result->rowCount()) throw new DomainException('Termin został już zmieniony albo odwołany.');
            salesEvent($db, 'calendar', $id, 'erp_calendar_cancelled', $actor);
            return $id;
        });
    }
    $kind = salesChoice($post, 'kind', array_diff_key(ERP_EVENT_TYPES,['task'=>1]));
    $title = salesText($post, 'title', 180, true);
    $notes = salesText($post, 'notes', 2400);
    $start = erpDateTime($post['starts_at']??null,true);
    $end = erpDateTime($post['ends_at']??null,true);
    if ($end <= $start || strtotime($end.' UTC')-strtotime($start.' UTC') > 31*86400) {
        throw new DomainException('Termin musi kończyć się po rozpoczęciu i może trwać do 31 dni.');
    }
    return salesAtomic($db, static function () use ($db,$post,$actor,$id,$kind,$title,$notes,$start,$end): int {
        erpScheduleLock($db);
        $crew = erpCrewId($db, $post['crew_id']??null);
        $job = erpOptionalId($post['job_id']??null);
        $measurement = erpOptionalId($post['measurement_id']??null);
        if ($job && !salesOne($db,'SELECT id FROM af_erp_jobs WHERE id=?',[$job])) throw new DomainException('Nie znaleziono realizacji.');
        if ($measurement && !salesOne($db,'SELECT id FROM af_erp_measurements WHERE id=?',[$measurement])) throw new DomainException('Nie znaleziono pomiaru.');
        if ($crew && ($overlap=salesOne($db, 'SELECT c.id,c.title FROM af_erp_calendar c WHERE c.id<>? AND c.cancelled_at IS NULL
            AND c.starts_at<? AND c.ends_at>? AND (c.crew_id=? OR EXISTS (SELECT 1 FROM af_erp_crew_members m
                JOIN af_erp_crew_members x ON x.employee_id=m.employee_id JOIN af_erp_employees e ON e.id=m.employee_id AND e.active=1
                WHERE m.crew_id=? AND x.crew_id=c.crew_id)) LIMIT 1', [$id,$end,$start,$crew,$crew]))) {
            throw new DomainException('Kolizja harmonogramu z terminem „'.$overlap['title'].'”. Wybierz inny czas lub ekipę.');
        }
        $parameters = [$crew,$job,$measurement,$title,$kind,$start,$end,$notes];
        if ($id) {
            $stmt = salesQuery($db, 'UPDATE af_erp_calendar SET crew_id=?,job_id=?,measurement_id=?,title=?,kind=?,
                starts_at=?,ends_at=?,notes=?,version=version+1 WHERE id=? AND version=? AND cancelled_at IS NULL',
                [...$parameters,$id,salesId($post['version']??null)]);
            if (!$stmt->rowCount()) throw new DomainException('Termin został zmieniony albo odwołany.');
        } else {
            salesQuery($db, 'INSERT INTO af_erp_calendar(crew_id,job_id,measurement_id,title,kind,starts_at,ends_at,notes) VALUES(?,?,?,?,?,?,?,?)', $parameters);
            $id = (int)$db->lastInsertId();
        }
        salesEvent($db, 'calendar', $id, 'erp_calendar_saved', $actor, ['status'=>ERP_EVENT_TYPES[$kind]]);
        return $id;
    });
}

function erpCalendarEntries(PDO $db, DateTimeImmutable $begin, DateTimeImmutable $end, ?int $crew = null, array $access=[]): array
{
    $range = [erpUtc($begin),erpUtc($end)];
    $entries = salesQuery($db, 'SELECT c.*,t.name AS crew,
        CONCAT(\'calendar-\',c.id) AS uid FROM af_erp_calendar c LEFT JOIN af_erp_crews t ON t.id=c.crew_id
        WHERE c.cancelled_at IS NULL AND c.ends_at>? AND c.starts_at<?'.($crew?' AND c.crew_id=?':'').' ORDER BY c.starts_at,c.id LIMIT 401',
        $crew?[...$range,$crew]:$range)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($entries as &$entry) $entry['url'] = salesUrl('kalendarz',['id'=>$entry['id']]);
    unset($entry);
    if (!$crew) {
        $tasks = salesQuery($db, 'SELECT id,title,due_at AS starts_at,DATE_ADD(due_at,INTERVAL 30 MINUTE) AS ends_at
            FROM af_crm_tasks WHERE completed_at IS NULL AND due_at>=? AND due_at<? ORDER BY due_at,id LIMIT 401', $range)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tasks as $task) $entries[] = $task+['kind'=>'task','uid'=>'task-'.$task['id'],'url'=>salesUrl('zadania',['id'=>$task['id']])];
        $offers = salesQuery($db, "SELECT o.id,o.title,JSON_UNQUOTE(JSON_EXTRACT(v.snapshot,'$.schedule.valid_until')) AS deadline
            FROM af_sales_offers o JOIN af_sales_versions v ON v.offer_id=o.id AND v.revision=o.revision
            WHERE o.status IN ('ready','sent','negotiation','interest')
            HAVING deadline>=? AND deadline<? ORDER BY deadline,o.id LIMIT 401", [$begin->format('Y-m-d'),$end->format('Y-m-d')])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($offers as $offer) {
            $due = new DateTimeImmutable($offer['deadline'],erpWarsaw());
            $entries[] = $offer+['kind'=>'offer','uid'=>'offer-'.$offer['id'],'url'=>salesUrl('oferty',['id'=>$offer['id']]),
                'starts_at'=>erpUtc($due),'ends_at'=>erpUtc($due->modify('+1 day')),'all_day'=>true];
        }
        if (erpMigrated($db,'1007.5')) {
            $tenders=salesQuery($db,"SELECT id,title,deadline FROM af_erp_tenders
                WHERE status IN ('review','preparing') AND deadline>=? AND deadline<? ORDER BY deadline,id LIMIT 401",$range)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($tenders as $tender) $entries[]=$tender+['kind'=>'tender','uid'=>'tender-'.$tender['id'],'url'=>salesUrl('przetargi',['id'=>$tender['id']]),
                'starts_at'=>$tender['deadline'],'ends_at'=>gmdate('Y-m-d H:i:s',strtotime($tender['deadline'].' UTC')+1800)];
            foreach (['inspection_at'=>'Przegląd','next_visit'=>'Wizyta'] as $field=>$label) {
                $states=$field==='next_visit'?" AND status NOT IN ('done','closed')":'';
                $tickets=salesQuery($db,'SELECT id,title,'.$field.' AS scheduled FROM af_erp_service WHERE '.$field.'>=? AND '.$field.'<?'
                    .$states.' ORDER BY '.$field.',id LIMIT 401',$range)->fetchAll(PDO::FETCH_ASSOC);
                foreach ($tickets as $ticket) $entries[]=['id'=>$ticket['id'],'kind'=>'service','uid'=>$field.'-'.$ticket['id'],'title'=>$label.' · '.$ticket['title'],
                    'url'=>salesUrl('serwis',['id'=>$ticket['id']]),'starts_at'=>$ticket['scheduled'],
                    'ends_at'=>gmdate('Y-m-d H:i:s',strtotime($ticket['scheduled'].' UTC')+1800)];
            }
        }
        if (erpMigrated($db,'1007.4')) {
            $dues=salesQuery($db,"SELECT e.id,e.title,e.job_id,e.entry_date FROM af_erp_finance_entries e WHERE e.kind='due' AND e.voided_at IS NULL
                AND e.entry_date>=? AND e.entry_date<? AND e.gross_cents>COALESCE((SELECT SUM(r.gross_cents)
                    FROM af_erp_finance_entries r WHERE r.due_id=e.id AND r.voided_at IS NULL),0)
                ORDER BY e.entry_date,e.id LIMIT 401",[$begin->format('Y-m-d'),$end->format('Y-m-d')])->fetchAll(PDO::FETCH_ASSOC);
            foreach ($dues as $due) {
                $day=new DateTimeImmutable($due['entry_date'],erpWarsaw());
                $entries[]=$due+['kind'=>'payment','uid'=>'due-'.$due['id'],'url'=>salesUrl('finanse',['id'=>$due['job_id']]),
                    'starts_at'=>erpUtc($day),'ends_at'=>erpUtc($day->modify('+1 day')),'all_day'=>true];
            }
        }
        if (erpMigrated($db,'1007.3')) {
            $deliveries=salesQuery($db,"SELECT id,number,delivery_due FROM af_erp_purchase_orders
                WHERE status IN ('approved','ordered') AND delivery_due>=? AND delivery_due<? ORDER BY delivery_due,id LIMIT 401",
                [$begin->format('Y-m-d'),$end->format('Y-m-d')])->fetchAll(PDO::FETCH_ASSOC);
            foreach ($deliveries as $delivery) {
                $due=new DateTimeImmutable($delivery['delivery_due'],erpWarsaw());
                $entries[]=['id'=>$delivery['id'],'kind'=>'delivery','uid'=>'purchase-'.$delivery['id'],'title'=>$delivery['number'],
                    'url'=>salesUrl('zamowienia',['id'=>$delivery['id']]),'starts_at'=>erpUtc($due),
                    'ends_at'=>erpUtc($due->modify('+1 day')),'all_day'=>true];
            }
        }
    }
    if ($access&&$access['enforced']) {
        $modules=['task'=>'zadania','offer'=>'oferty','service'=>'serwis','payment'=>'finanse','tender'=>'przetargi','delivery'=>'zamowienia'];
        $entries=array_values(array_filter($entries,static fn(array $entry): bool => str_starts_with($entry['uid'],'calendar-')
            || !isset($modules[$entry['kind']]) || erpAllowRoute($access,$modules[$entry['kind']])));
    }
    usort($entries, static fn(array $a,array $b): int => [$a['starts_at'],$a['uid']]<=>[$b['starts_at'],$b['uid']]);
    return $entries;
}

function erpIcsText(string $value): string
{
    if (!preg_match('//u',$value)) throw new DomainException('Nieprawidłowe kodowanie wpisu kalendarza.');
    return str_replace(["\\","\r\n","\r","\n",",",";"],["\\\\","\\n","\\n","\\n","\\,","\\;"],$value);
}

function erpCalendarIcs(array $entries): string
{
    $lines = ['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//AutoFence//Harmonogram//PL','CALSCALE:GREGORIAN'];
    foreach ($entries as $entry) {
        $allDay = !empty($entry['all_day']);
        $start = $allDay ? erpLocalDate($entry['starts_at'],'Ymd') : gmdate('Ymd\THis\Z', strtotime($entry['starts_at'].' UTC'));
        $end = $allDay ? erpLocalDate($entry['ends_at'],'Ymd') : gmdate('Ymd\THis\Z', strtotime($entry['ends_at'].' UTC'));
        $param = $allDay ? ';VALUE=DATE' : '';
        array_push($lines,'BEGIN:VEVENT','UID:'.$entry['uid'].'@autofence',
            'DTSTAMP:'.gmdate('Ymd\THis\Z'),'DTSTART'.$param.':'.$start,'DTEND'.$param.':'.$end,
            'SUMMARY:'.erpIcsText(ERP_EVENT_TYPES[$entry['kind']].' · '.$entry['title']),'END:VEVENT');
    }
    $lines[] = 'END:VCALENDAR';
    $folded = [];
    foreach ($lines as $line) {
        while (strlen($line)>75) {
            $head=substr($line,0,75);
            while (!preg_match('//u',$head)) $head=substr($head,0,-1);
            $folded[] = $head;
            $line = ' '.substr($line,strlen($head));
        }
        $folded[] = $line;
    }
    return implode("\r\n",$folded)."\r\n";
}

function erpSaveRoster(PDO $db, string $action, array $post, int $actor): int
{
    $id = salesId($post['id']??null);
    return salesAtomic($db, static function () use ($db,$action,$post,$actor,$id): int {
        erpScheduleLock($db);
        $active = ($post['active']??'')==='1';
        if ($action === 'erp-employee-save') {
            $values = [salesText($post,'name',150,true),salesEmail($post,'email'),salesText($post,'phone',32),
                salesChoice($post,'kind',ERP_EMPLOYEE_TYPES),salesAmount($post['rate']??'','Koszt godziny'),(int)$active];
            if ($id) {
                if (!salesOne($db,'SELECT id FROM af_erp_employees WHERE id=?',[$id])) throw new DomainException('Nie znaleziono pracownika.');
                if ($active) erpValidateEmployeeSchedule($db,$id);
                salesQuery($db,'UPDATE af_erp_employees SET name=?,email=?,phone=?,kind=?,rate_cents=?,active=? WHERE id=?',[...$values,$id]);
            } else {
                salesQuery($db,'INSERT INTO af_erp_employees(name,email,phone,kind,rate_cents,active) VALUES(?,?,?,?,?,?)',$values);
                $id=(int)$db->lastInsertId();
            }
            salesEvent($db,'employee',$id,'erp_employee_saved',$actor);
            return $id;
        }
        if ($action !== 'erp-crew-save') throw new DomainException('Wybierz operację zespołu.');
        $name = salesText($post,'name',100,true);
        $notes = salesText($post,'notes',2400);
        if (salesOne($db,'SELECT id FROM af_erp_crews WHERE name=? AND id<>?',[$name,$id])) throw new DomainException('Nazwa ekipy jest już zajęta.');
        if ($id) {
            if (!salesOne($db,'SELECT id FROM af_erp_crews WHERE id=?',[$id])) throw new DomainException('Nie znaleziono ekipy.');
            salesQuery($db,'UPDATE af_erp_crews SET name=?,notes=?,active=? WHERE id=?',[$name,$notes,(int)$active,$id]);
        } else {
            salesQuery($db,'INSERT INTO af_erp_crews(name,notes,active) VALUES(?,?,?)',[$name,$notes,(int)$active]);
            $id=(int)$db->lastInsertId();
        }
        $members = $post['members']??[];
        if (!is_array($members) || count($members)>100) throw new DomainException('Wybierz do 100 pracowników.');
        salesQuery($db,'DELETE FROM af_erp_crew_members WHERE crew_id=?',[$id]);
        foreach (array_unique(array_map('salesId',$members)) as $employee) {
            if (!$employee || !salesOne($db,'SELECT id FROM af_erp_employees WHERE id=?',[$employee])) {
                throw new DomainException('Nie znaleziono wybranej osoby.');
            }
            salesQuery($db,'INSERT INTO af_erp_crew_members(crew_id,employee_id) VALUES(?,?)',[$id,$employee]);
            erpValidateEmployeeSchedule($db,$employee);
        }
        salesEvent($db,'crew',$id,'erp_crew_saved',$actor);
        return $id;
    });
}

function erpValidateEmployeeSchedule(PDO $db,int $employee): void
{
    if (salesOne($db, 'SELECT a.id FROM af_erp_crew_members m JOIN af_erp_crew_members x
        ON x.employee_id=m.employee_id AND x.crew_id>m.crew_id JOIN af_erp_calendar a ON a.crew_id=m.crew_id
        JOIN af_erp_calendar b ON b.crew_id=x.crew_id AND b.starts_at<a.ends_at AND b.ends_at>a.starts_at
        WHERE m.employee_id=? AND a.cancelled_at IS NULL AND b.cancelled_at IS NULL
          AND a.ends_at>UTC_TIMESTAMP() AND b.ends_at>UTC_TIMESTAMP() LIMIT 1', [$employee])) {
        throw new DomainException('Pracownik ma nakładające się terminy w dwóch ekipach.');
    }
}
