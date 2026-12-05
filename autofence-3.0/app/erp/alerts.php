<?php
declare(strict_types=1);

function erpRefreshAlerts(PDO $db,int $actor,array $access): int
{
    if ($access['disabled']||$access['role']==='customer') return 0;
    $groups=[
        ['zapytania','new-inquiry','Nowe zapytanie',"SELECT q.id FROM quote_requests q LEFT JOIN af_sales_requests s ON s.quote_id=q.id
            WHERE COALESCE(s.status,'new')='new' AND q.created_at>=UTC_TIMESTAMP()-INTERVAL 30 DAY ORDER BY q.id DESC LIMIT 50",[]],
        ['oferty','accepted','Zaakceptowana oferta',"SELECT id FROM af_sales_offers WHERE status='accepted' AND updated_at>=UTC_TIMESTAMP()-INTERVAL 30 DAY ORDER BY id DESC LIMIT 50",[]],
        ['kalendarz','appointment','Zbliża się pomiar lub montaż',"SELECT id,version AS marker FROM af_erp_calendar
            WHERE kind IN ('measurement','installation') AND cancelled_at IS NULL AND starts_at BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP()+INTERVAL 7 DAY
            ORDER BY starts_at LIMIT 50",[]],
        ['magazyn','shortage','Stan poniżej minimum',"SELECT id FROM af_erp_stock WHERE active=1 AND on_hand-reserved<minimum_qty ORDER BY id LIMIT 50",[]],
        ['warsztat','production-late','Opóźniony etap produkcji',"SELECT production_id AS id,stage AS marker FROM af_erp_production_steps
            WHERE status IN ('pending','active','blocked') AND due_at<UTC_TIMESTAMP() ORDER BY due_at LIMIT 50",[]],
        ['finanse','payment-late','Zaległa płatność',"SELECT e.job_id AS id,e.id AS marker FROM af_erp_finance_entries e WHERE e.kind='due' AND e.voided_at IS NULL
            AND e.entry_date<? AND e.gross_cents>COALESCE((SELECT SUM(r.gross_cents) FROM af_erp_finance_entries r WHERE r.due_id=e.id AND r.voided_at IS NULL),0)
            ORDER BY e.entry_date LIMIT 50",[(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d')]],
        ['oferty','offer-due','Kończy się ważność oferty',"SELECT o.id,o.revision AS marker,JSON_UNQUOTE(JSON_EXTRACT(v.snapshot,'$.schedule.valid_until')) AS deadline
            FROM af_sales_offers o JOIN af_sales_versions v ON v.offer_id=o.id AND v.revision=o.revision WHERE o.status IN ('ready','sent','negotiation','interest')
            HAVING deadline>=? AND deadline<=? ORDER BY deadline LIMIT 50",[(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d'),
                (new DateTimeImmutable('+7 days',erpWarsaw()))->format('Y-m-d')]],
        ['przetargi','tender-due','Zbliża się termin złożenia oferty',"SELECT id,version AS marker FROM af_erp_tenders WHERE status IN ('review','preparing')
            AND deadline BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP()+INTERVAL 7 DAY ORDER BY deadline LIMIT 50",[]],
        ['serwis','new-service','Nowe zgłoszenie serwisowe',"SELECT id FROM af_erp_service WHERE status='new' AND created_at>=UTC_TIMESTAMP()-INTERVAL 30 DAY"
            .($access['role']==='technician'?' AND owner_id=?':'').' ORDER BY id DESC LIMIT 50',$access['role']==='technician'?[$actor]:[]],
        ['serwis','inspection','Zbliża się przegląd okresowy',"SELECT id,version AS marker FROM af_erp_service WHERE inspection_at BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP()+INTERVAL 14 DAY"
            .($access['role']==='technician'?' AND owner_id=?':'').' ORDER BY inspection_at LIMIT 50',$access['role']==='technician'?[$actor]:[]],
        ['zadania','task-reminder','Przypomnienie o zadaniu',"SELECT id,version AS marker FROM af_crm_tasks WHERE owner_id=? AND completed_at IS NULL
            AND (due_at<=UTC_TIMESTAMP() OR reminder_at<=UTC_TIMESTAMP()) ORDER BY due_at LIMIT 50",[$actor]],
    ];
    $count=0;
    foreach ($groups as [$module,$type,$label,$sql,$args]) {
        if (!erpAllowRoute($access,$module)) continue;
        foreach (salesQuery($db,$sql,$args) as $row) {
            $id=(int)$row['id'];
            $key=$type.'-'.$id.'-'.($row['marker']??0);
            salesQuery($db,'INSERT INTO af_erp_alerts(user_id,source_key,module,label,path,last_seen,created_at)
                VALUES(?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE last_seen=VALUES(last_seen)',
                [$actor,$key,$module,$label.' · #'.$id,salesUrl($module,['id'=>$id])]);
            ++$count;
        }
    }
    return $count;
}

function erpAlertList(PDO $db,int $actor,array $access,bool $onlyUnread=false): array
{
    $alerts=salesQuery($db,'SELECT * FROM af_erp_alerts WHERE user_id=? AND last_seen>=UTC_TIMESTAMP()-INTERVAL 30 DAY'
        .($onlyUnread?' AND read_at IS NULL':'').' ORDER BY read_at IS NOT NULL,created_at DESC,id DESC LIMIT 200',[$actor])->fetchAll(PDO::FETCH_ASSOC);
    return array_values(array_filter($alerts,static fn(array $alert): bool => erpAllowRoute($access,$alert['module'])));
}

function erpMailAlerts(PDO $db,array $config,int $actor,array $access): int
{
    $recipient=salesOne($db,'SELECT email FROM af_admins WHERE id=?',[$actor]);
    if (!$recipient||$access['disabled']) return 0;
    $rows=array_values(array_filter(erpAlertList($db,$actor,$access,true),static fn(array $row): bool => !$row['mailed_at']));
    if (!$rows) return 0;
    $mailer=salesMailer($config);
    $mailer->addAddress($recipient['email']);
    $mailer->Subject='AutoFence · powiadomienia z panelu';
    $parameters=array_column($rows,'id');
    $ids=implode(',',array_fill(0,count($parameters),'?'));
    $claimed=salesAtomic($db,static function()use($db,$actor,$parameters,$ids): array {
        $fresh=salesQuery($db,'SELECT id,label FROM af_erp_alerts WHERE user_id=? AND mailed_at IS NULL AND id IN ('.$ids.') ORDER BY id FOR UPDATE',
            [$actor,...$parameters])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($fresh as $row) salesQuery($db,'UPDATE af_erp_alerts SET mailed_at=UTC_TIMESTAMP() WHERE id=?',[$row['id']]);
        return $fresh;
    });
    if (!$claimed) return 0;
    $mailer->Body="Powiadomienia w panelu AutoFence:\n\n".implode("\n",array_column($claimed,'label'))
        ."\n\n".rtrim($config['url'],'/').salesUrl('powiadomienia');
    try { $mailer->send(); }
    catch (Throwable $e) {
        foreach ($claimed as $row) salesQuery($db,'UPDATE af_erp_alerts SET mailed_at=NULL WHERE id=?',[$row['id']]);
        throw new DomainException(salesMailError($e,$config));
    }
    return count($claimed);
}

function erpAlertAction(PDO $db,array $config,string $action,array $post,int $actor,array $access): int
{
    if ($action==='erp-alert-read') {
        salesQuery($db,'UPDATE af_erp_alerts SET read_at=UTC_TIMESTAMP() WHERE id=? AND user_id=? AND read_at IS NULL',
            [salesId($post['alert_id']??null),$actor]);
        return 0;
    }
    if ($action==='erp-alert-all') {
        salesQuery($db,'UPDATE af_erp_alerts SET read_at=UTC_TIMESTAMP() WHERE user_id=? AND read_at IS NULL',[$actor]);
        return 0;
    }
    if ($action==='erp-alert-refresh') return erpRefreshAlerts($db,$actor,$access);
    if ($action==='erp-alert-mail') {
        erpRefreshAlerts($db,$actor,$access);
        return erpMailAlerts($db,$config,$actor,$access);
    }
    throw new DomainException('Wybierz prawidłową operację powiadomień.');
}
