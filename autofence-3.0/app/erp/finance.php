<?php
declare(strict_types=1);

const ERP_MONEY_KINDS=['due'=>'Należność','receipt'=>'Wpłata','cost'=>'Koszt rzeczywisty','extra'=>'Zatwierdzona praca dodatkowa'];
const ERP_MONEY_CATEGORIES=[
    'advance'=>'Zaliczka','deposit'=>'Zadatek','partial'=>'Płatność częściowa','final'=>'Płatność końcowa',
    'material'=>'Materiały','production'=>'Produkcja','labor'=>'Pracownicy','equipment'=>'Sprzęt',
    'subcontract'=>'Podwykonawcy','transport'=>'Transport','extra'=>'Prace dodatkowe','other'=>'Pozostałe',
];

function erpFinanceRows(PDO $db,int $job,int $limit=150): array
{
    return salesQuery($db,"SELECT e.*,
        COALESCE((SELECT SUM(gross_cents) FROM af_erp_finance_entries r WHERE r.due_id=e.id AND r.kind='receipt' AND r.voided_at IS NULL),0) AS paid
        FROM af_erp_finance_entries e WHERE e.job_id=? ORDER BY e.entry_date DESC,e.id DESC LIMIT ".max(1,min(500,$limit)),[$job])->fetchAll(PDO::FETCH_ASSOC);
}

function erpFinanceTotals(PDO $db,array $job): array
{
    $id=(int)$job['id'];
    $totals=salesOne($db,"SELECT
        COALESCE(SUM(CASE WHEN kind='extra' THEN net_cents END),0) AS extra_net,
        COALESCE(SUM(CASE WHEN kind='extra' THEN gross_cents END),0) AS extra_gross,
        COALESCE(SUM(CASE WHEN kind='receipt' THEN net_cents END),0) AS cash_net,
        COALESCE(SUM(CASE WHEN kind='receipt' THEN gross_cents END),0) AS cash,
        COALESCE(SUM(CASE WHEN kind='due' THEN net_cents END),0) AS scheduled_net,
        COALESCE(SUM(CASE WHEN kind='due' THEN gross_cents END),0) AS scheduled,
        COALESCE(SUM(CASE WHEN kind='cost' THEN net_cents END),0) AS direct
        FROM af_erp_finance_entries WHERE job_id=? AND voided_at IS NULL",[$id]);
    $totals=array_map('intval',$totals);
    $materials=(int)salesQuery($db,"SELECT COALESCE(SUM(SIGN(-delta_on_hand)*ROUND(ABS(delta_on_hand)*CAST(unit_cost AS DECIMAL(30,0))/1000)),0)
        FROM af_erp_stock_moves WHERE job_id=? AND kind IN ('issue','return')",[$id])->fetchColumn();
    $labor=(int)salesQuery($db,'SELECT COALESCE(SUM(cost_cents),0) FROM af_erp_job_logs WHERE job_id=?',[$id])->fetchColumn();
    $contractNet=(int)$job['contract_net']+$totals['extra_net'];
    $contractGross=(int)$job['contract_gross']+$totals['extra_gross'];
    $service=erpMigrated($db,'1007.5')?(int)salesQuery($db,'SELECT COALESCE(SUM(r.cost_cents),0) FROM af_erp_service_repairs r
        JOIN af_erp_service s ON s.id=r.service_id WHERE s.job_id=?',[$id])->fetchColumn():0;
    $actual=$totals['direct']+$materials+$labor+$service;
    $forecast=$contractNet-(int)$job['planned_cost'];
    $result=$totals['cash_net']-$actual;
    return $totals+compact('materials','labor','contractNet','contractGross','actual','forecast','result')+[
        'balance'=>max(0,$contractGross-$totals['cash']),
        'margin'=>$totals['cash_net']>0?100*$result/$totals['cash_net']:null,
        'markup'=>$actual>0?100*$result/$actual:null,
    ];
}

function erpFinanceSave(PDO $db,array $post,int $actor): int
{
    $job=salesId($post['id']??null);
    $kind=salesChoice($post,'kind',ERP_MONEY_KINDS);
    $category=salesChoice($post,'category',ERP_MONEY_CATEGORIES);
    $terms=['advance','deposit','partial','final'];
    if (($kind==='due'||$kind==='receipt')!==in_array($category,$terms,true)||($kind==='extra'&&$category!=='extra')) {
        throw new DomainException('Dobierz kategorię do rodzaju wpisu.');
    }
    $net=salesAmount($post['net']??null,'Kwota netto');
    $gross=salesAmount($post['gross']??null,'Kwota brutto');
    $date=salesDate($post['entry_date']??null);
    $title=salesText($post,'title',180,true);
    $notes=salesText($post,'notes',2400);
    $due=erpOptionalId($post['due_id']??null);
    $key=setupText($post,'request_key');
    if (!$date||!$net||$gross<$net||($kind!=='receipt'&&$due)||!preg_match('/\A[0-9a-f]{32}\z/D',$key)) {
        throw new DomainException('Sprawdź datę, kwoty netto i brutto oraz powiązanie płatności.');
    }
    if ($kind==='receipt'&&$date>(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d')) {
        throw new DomainException('Faktyczna wpłata wymaga daty dzisiejszej lub wcześniejszej.');
    }
    return salesAtomic($db,static function()use($db,$job,$kind,$category,$net,$gross,$date,$title,$notes,$due,$key,$actor): int {
        $record=salesOne($db,'SELECT * FROM af_erp_jobs WHERE id=? FOR UPDATE',[$job]);
        if (!$record) throw new DomainException('Nie znaleziono realizacji.');
        $hash=hash('sha256',salesJson([$job,$due,$kind,$category,$net,$gross,$date,$title,$notes,$actor]),true);
        $existing=salesOne($db,'SELECT id,request_hash FROM af_erp_finance_entries WHERE request_key=?',[$key]);
        if ($existing) {
            if (!hash_equals($existing['request_hash'],$hash)) throw new DomainException('Otwórz nowy formularz wpisu.');
            return $job;
        }
        $summary=erpFinanceTotals($db,$record);
        if ($kind==='due'&&($gross+$summary['scheduled']>$summary['contractGross']||$net+$summary['scheduled_net']>$summary['contractNet'])) {
            throw new DomainException('Harmonogram przekracza wartość umowy i zatwierdzonych prac dodatkowych.');
        }
        if ($due) {
            $payment=salesOne($db,"SELECT e.*,COALESCE((SELECT SUM(r.gross_cents) FROM af_erp_finance_entries r WHERE r.due_id=e.id AND r.voided_at IS NULL),0) AS paid
                FROM af_erp_finance_entries e WHERE e.id=? AND e.job_id=? AND e.kind='due' AND e.voided_at IS NULL",[$due,$job]);
            if (!$payment||$gross+(int)$payment['paid']>(int)$payment['gross_cents']||$category!==$payment['category']) {
                throw new DomainException('Sprawdź numer, kategorię i pozostałą kwotę należności.');
            }
        }
        salesQuery($db,'INSERT INTO af_erp_finance_entries(job_id,due_id,kind,category,entry_date,title,notes,net_cents,gross_cents,
            request_key,request_hash,actor,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())',
            [$job,$due,$kind,$category,$date,$title,$notes,$net,$gross,$key,$hash,$actor]);
        salesEvent($db,'job',$job,'erp_finance_saved',$actor,['status'=>ERP_MONEY_KINDS[$kind]]);
        return $job;
    });
}

function erpFinanceVoid(PDO $db,array $post,int $actor): int
{
    $job=salesId($post['id']??null);
    $entry=salesId($post['entry_id']??null);
    return salesAtomic($db,static function()use($db,$post,$job,$entry,$actor): int {
        $record=salesOne($db,'SELECT * FROM af_erp_jobs WHERE id=? FOR UPDATE',[$job]);
        $row=salesOne($db,'SELECT * FROM af_erp_finance_entries WHERE id=? AND job_id=? AND voided_at IS NULL',[$entry,$job]);
        if (!$record||!$row||($post['confirm']??'')!=='1') throw new DomainException('Wskaż aktywny wpis i potwierdź wycofanie.');
        if (salesOne($db,'SELECT id FROM af_erp_finance_entries WHERE due_id=? AND voided_at IS NULL',[$entry])) {
            throw new DomainException('Najpierw wycofaj powiązane wpłaty.');
        }
        if ($row['kind']==='extra') {
            $summary=erpFinanceTotals($db,$record);
            if ($summary['scheduled']>$summary['contractGross']-(int)$row['gross_cents']
                || $summary['scheduled_net']>$summary['contractNet']-(int)$row['net_cents']) {
                throw new DomainException('Wycofaj związane należności przed wycofaniem pracy dodatkowej.');
            }
        }
        salesQuery($db,'UPDATE af_erp_finance_entries SET voided_at=UTC_TIMESTAMP() WHERE id=?',[$entry]);
        salesEvent($db,'job',$job,'erp_finance_void',$actor,['status'=>'Wycofano wpis #'.$entry]);
        return $job;
    });
}

function erpFinancePeriod(PDO $db,DateTimeImmutable $from,DateTimeImmutable $until): array
{
    $dates=[$from->format('Y-m-d'),$until->format('Y-m-d')];
    $utc=[erpUtc($from),erpUtc($until)];
    $entries=salesOne($db,"SELECT COALESCE(SUM(CASE WHEN kind='receipt' THEN gross_cents END),0) AS cash,
        COALESCE(SUM(CASE WHEN kind='receipt' THEN net_cents END),0) AS cash_net,
        COALESCE(SUM(CASE WHEN kind='cost' THEN net_cents END),0) AS manual,
        COALESCE(SUM(CASE WHEN kind='due' THEN GREATEST(CAST(gross_cents AS SIGNED)-COALESCE(
            (SELECT SUM(CAST(r.gross_cents AS SIGNED)) FROM af_erp_finance_entries r WHERE r.due_id=e.id AND r.voided_at IS NULL),0),0) END),0) AS expected
        FROM af_erp_finance_entries e WHERE e.entry_date>=? AND e.entry_date<? AND e.voided_at IS NULL",$dates);
    $materials=(int)salesQuery($db,"SELECT COALESCE(SUM(SIGN(-delta_on_hand)*ROUND(ABS(delta_on_hand)*CAST(unit_cost AS DECIMAL(30,0))/1000)),0)
        FROM af_erp_stock_moves WHERE job_id IS NOT NULL AND kind IN ('issue','return') AND created_at>=? AND created_at<?",$utc)->fetchColumn();
    $labor=(int)salesQuery($db,'SELECT COALESCE(SUM(cost_cents),0) FROM af_erp_job_logs WHERE entry_date>=? AND entry_date<?',$dates)->fetchColumn();
    $service=erpMigrated($db,'1007.5')?(int)salesQuery($db,'SELECT COALESCE(SUM(r.cost_cents),0) FROM af_erp_service_repairs r
        JOIN af_erp_service s ON s.id=r.service_id WHERE s.job_id IS NOT NULL AND r.repaired_on>=? AND r.repaired_on<?',$dates)->fetchColumn():0;
    $cost=(int)$entries['manual']+$materials+$labor+$service;
    return array_map('intval',$entries)+['cost'=>$cost,'result'=>(int)$entries['cash_net']-$cost];
}
