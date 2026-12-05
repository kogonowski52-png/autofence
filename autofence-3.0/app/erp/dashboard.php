<?php
declare(strict_types=1);

function erpSalesPeriod(PDO $db, DateTimeImmutable $from, DateTimeImmutable $until): array
{
    return salesOne($db, "SELECT COUNT(*) AS all_offers,
        COALESCE(SUM(CASE WHEN status IN ('ready','sent','negotiation','interest') THEN net_cents END),0) AS waiting_value,
        COALESCE(SUM(CASE WHEN status IN ('accepted','closed') THEN net_cents END),0) AS accepted_value,
        COALESCE(SUM(CASE WHEN status IN ('accepted','closed') THEN CAST(net_cents AS SIGNED)-CAST(cost_cents AS SIGNED) END),0) AS forecast_profit
        FROM af_sales_offers WHERE created_at>=? AND created_at<?", [erpUtc($from),erpUtc($until)]);
}

function erpDashboard(PDO $db, string $period, int $actor): array
{
    [$start,$step,$previous,$buckets] = erpPeriod($period);
    $end = $start->modify($step);
    $metrics = erpSalesPeriod($db, $start, $end);
    $counts = salesOne($db, "SELECT
        COUNT(DISTINCT CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(context_json,'$.status'))=? THEN entity_id END) AS sent,
        COUNT(DISTINCT CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(context_json,'$.status'))=? THEN entity_id END) AS accepted
        FROM af_sales_events WHERE entity='offer' AND event_key='offer_status' AND created_at>=? AND created_at<?",
        [SALES_OFFER_STATES['sent'],SALES_OFFER_STATES['accepted'],erpUtc($start),erpUtc($end)]);
    $metrics += $counts;
    $metrics['new'] = (int)salesQuery($db, "SELECT COUNT(*) FROM quote_requests q LEFT JOIN af_sales_requests s ON s.quote_id=q.id
        WHERE COALESCE(s.status,'new')='new' AND q.created_at>=? AND q.created_at<?", [erpUtc($start),erpUtc($end)])->fetchColumn();
    $metrics['contact'] = (int)$db->query("SELECT COUNT(DISTINCT IF(s.client_id IS NULL,CONCAT('q',q.id),CONCAT('c',s.client_id)))
        FROM quote_requests q JOIN af_sales_requests s ON s.quote_id=q.id WHERE s.status='contact'")->fetchColumn();
    $metrics['measurements'] = (int)salesQuery($db, "SELECT COUNT(*) FROM af_crm_deals d JOIN af_sales_requests s ON s.quote_id=d.quote_id
        WHERE s.status='measurement' AND d.due_at>=? AND d.due_at<?", [erpUtc($start),erpUtc($end)])->fetchColumn();
    $metrics['late'] = (int)$db->query('SELECT COUNT(*) FROM af_crm_tasks WHERE completed_at IS NULL AND due_at<UTC_TIMESTAMP()')->fetchColumn();
    $reminders = salesQuery($db, 'SELECT id,title,due_at FROM af_crm_tasks WHERE completed_at IS NULL AND owner_id=?
        AND (due_at<=UTC_TIMESTAMP() OR reminder_at<=UTC_TIMESTAMP()) ORDER BY due_at,id LIMIT 12', [$actor])->fetchAll(PDO::FETCH_ASSOC);
    $trend = [];
    for ($i=0; $i<$buckets; ++$i) {
        $bucket = $i === 0 ? $start : $bucket->modify($previous);
        $label = match ($period) {
            'kwartal' => 'Q'.(int)ceil((int)$bucket->format('n')/3).' '.$bucket->format('Y'),
            'rok' => $bucket->format('Y'),
            default => $bucket->format('m.Y'),
        };
        $limit=$bucket->modify($step);
        $trend[] = ['label'=>$label,'from'=>$bucket,'until'=>$limit] + erpSalesPeriod($db,$bucket,$limit);
    }
    return ['metrics'=>$metrics,'trend'=>array_reverse($trend),'reminders'=>$reminders,'start'=>$start,'end'=>$end];
}
