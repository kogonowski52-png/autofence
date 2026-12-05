<?php
declare(strict_types=1);

/** CRM stages and their nearest legacy inquiry states. */
const CRM_STAGES = [
    'new'=>'Nowe zapytanie', 'contact'=>'Do kontaktu', 'measurement'=>'Umówiony pomiar',
    'design'=>'Przygotowanie projektu', 'pricing'=>'Przygotowanie oferty', 'sent'=>'Oferta wysłana',
    'negotiation'=>'Negocjacje', 'accepted'=>'Oferta zaakceptowana', 'materials'=>'Zamówienie materiałów',
    'production'=>'Produkcja', 'install_queue'=>'Oczekiwanie na montaż', 'installation'=>'Montaż',
    'handover'=>'Odbiór', 'settlement'=>'Rozliczenie', 'closed'=>'Zakończone', 'lost'=>'Utracone',
];
const CRM_LEGACY_STAGE = [
    'new'=>'new', 'contact'=>'contact', 'measurement'=>'measurement', 'design'=>'pricing', 'pricing'=>'pricing',
    'sent'=>'sent', 'negotiation'=>'negotiation', 'accepted'=>'accepted', 'materials'=>'accepted', 'production'=>'accepted',
    'install_queue'=>'accepted', 'installation'=>'accepted', 'handover'=>'accepted', 'settlement'=>'accepted',
    'closed'=>'closed', 'lost'=>'rejected',
];
const CRM_INTERACTIONS = ['call'=>'Rozmowa', 'email'=>'Wiadomość', 'note'=>'Notatka wewnętrzna'];
const CRM_TASK_KINDS = [
    'call'=>'Telefon do klienta', 'offer'=>'Wysłanie oferty', 'measurement'=>'Pomiar', 'design'=>'Przygotowanie projektu',
    'materials'=>'Zamówienie materiałów', 'production'=>'Produkcja', 'installation'=>'Montaż',
    'service'=>'Serwis', 'settlement'=>'Rozliczenie', 'other'=>'Własne zadanie',
];
const CRM_FREQUENCY = [''=>'Jednorazowe', 'daily'=>'Codziennie', 'weekly'=>'Co tydzień', 'monthly'=>'Co miesiąc'];

function crmStageExpression(): string
{
    // Keep fine-grained stages while the inquiry stays in the corresponding legacy status.
    $status = "COALESCE(s.status,'new')";
    $clauses = [];
    foreach (CRM_LEGACY_STAGE as $stage => $legacy) $clauses[] = "WHEN d.stage='$stage' AND $status='$legacy' THEN '$stage'";
    return 'CASE '.implode(' ', $clauses)." WHEN $status='prepared' THEN 'pricing' WHEN $status='rejected' THEN 'lost' ELSE $status END";
}

function crmDealSelect(): string
{
    return 'SELECT q.id,q.reference,q.locality,q.created_at,q.full_name,s.client_id,d.owner_id,d.due_at,a.email AS owner,
        COALESCE(NULLIF(c.company,\'\'),NULLIF(c.name,\'\'),q.full_name) AS customer,
        COALESCE(d.priority,\'normal\') AS priority,
        COALESCE(d.version,0) AS card_version,
        GREATEST(COALESCE(d.updated_at,q.created_at),COALESCE((SELECT MAX(e.created_at) FROM af_sales_events e
            WHERE e.entity=\'inquiry\' AND e.entity_id=q.id),q.created_at)) AS activity_at,
        (SELECT o.net_cents FROM af_sales_offers o WHERE o.quote_id=q.id AND o.status<>\'rejected\'
            ORDER BY (o.status IN (\'accepted\',\'closed\')) DESC,o.id DESC LIMIT 1) AS offer_value,
        q.total_cents,'.crmStageExpression().' AS stage
        FROM quote_requests q LEFT JOIN af_sales_requests s ON s.quote_id=q.id
        LEFT JOIN af_crm_deals d ON d.quote_id=q.id LEFT JOIN af_sales_clients c ON c.id=s.client_id
        LEFT JOIN af_admins a ON a.id=d.owner_id';
}

function crmSaveDeal(PDO $db, array $post, int $actor, string $action): int
{
    if (!in_array($action, ['erp-deal-move','erp-deal-save'], true)) throw new DomainException('Wybierz prawidłową operację lejka.');
    $id = salesId($post['id'] ?? null);
    return salesAtomic($db, static function () use ($db, $post, $actor, $action, $id): int {
        if (!salesOne($db, 'SELECT id FROM quote_requests WHERE id=? FOR UPDATE', [$id])) {
            throw new DomainException('Nie znaleziono zapytania.');
        }
        // Acquire the same row lock an offer update uses when changing an inquiry state.
        salesOne($db, 'SELECT quote_id FROM af_sales_requests WHERE quote_id=? FOR UPDATE', [$id]);
        $deal = salesOne($db, crmDealSelect().' WHERE q.id=?', [$id]);
        if ($deal['stage'] !== ($post['from'] ?? null)
            || ($action === 'erp-deal-save' && (string)$deal['card_version'] !== ($post['card_version'] ?? null))) {
            throw new DomainException('Karta zmieniła się w innej sesji. Odśwież lejek.');
        }
        $stage = $action === 'erp-deal-move' ? salesChoice($post, 'stage', CRM_STAGES) : $deal['stage'];
        $owner = $action === 'erp-deal-save' ? erpStaff($db, $post['owner_id'] ?? null) : $deal['owner_id'];
        $due = $action === 'erp-deal-save' ? erpDateTime($post['due_at'] ?? null) : $deal['due_at'];
        $priority = $action === 'erp-deal-save' ? salesChoice($post, 'priority', ERP_PRIORITIES) : $deal['priority'];
        if ($action === 'erp-deal-move' && $stage === $deal['stage']) return $id;
        salesQuery($db, 'INSERT INTO af_crm_deals(quote_id,stage,owner_id,due_at,priority,updated_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE stage=VALUES(stage),owner_id=VALUES(owner_id),due_at=VALUES(due_at),priority=VALUES(priority),version=version+1,updated_at=VALUES(updated_at)',
            [$id,$stage,$owner,$due,$priority]);
        if ($stage !== $deal['stage']) {
            $inquiry = salesInquiry($db, $id);
            salesQuery($db, "INSERT INTO af_sales_requests(quote_id,source,status,notes) VALUES(?,?,?,'') ON DUPLICATE KEY UPDATE status=VALUES(status)",
                [$id,$inquiry['source'],CRM_LEGACY_STAGE[$stage]]);
            salesEvent($db, 'inquiry', $id, 'crm_stage', $actor, ['status'=>CRM_STAGES[$deal['stage']].' → '.CRM_STAGES[$stage]]);
        } else {
            salesEvent($db, 'inquiry', $id, 'crm_deal_saved', $actor, ['status'=>CRM_STAGES[$stage]]);
        }
        return $id;
    });
}

function crmCanonicalClient(PDO $db, int $id, bool $lock = false): array
{
    // Keep archived and merged records for audit. Follow the surviving client for future writes.
    $seen = [];
    while ($id && !isset($seen[$id])) {
        $seen[$id] = true;
        if ($lock) salesOne($db, 'SELECT id FROM af_sales_clients WHERE id=? FOR UPDATE', [$id]);
        $row = salesOne($db, 'SELECT c.*,p.archived_at,p.merged_into FROM af_sales_clients c
            LEFT JOIN af_crm_client_profiles p ON p.client_id=c.id WHERE c.id=?', [$id]);
        if (!$row) break;
        if (!$row['merged_into']) return $row;
        $id = (int)$row['merged_into'];
    }
    throw new DomainException('Nie znaleziono aktywnej karty klienta.');
}

function crmClientAction(PDO $db, string $action, array $input, int $actor): int
{
    $id = salesId($input['id'] ?? null);
    if ($action === 'erp-client-merge') {
        return crmMergeClients($db, $id, salesId($input['target_id'] ?? null), ($input['confirm'] ?? '') === '1', $actor);
    }
    return salesAtomic($db, static function () use ($db,$action,$input,$actor,$id): int {
        $client = crmCanonicalClient($db, $id, true);
        if ((int)$client['id'] !== $id) throw new DomainException('Otwórz połączoną kartę klienta.');
        if ($action === 'erp-client-archive' || $action === 'erp-client-restore') {
            $archived = $action === 'erp-client-archive' ? gmdate('Y-m-d H:i:s') : null;
            salesQuery($db, 'INSERT INTO af_crm_client_profiles(client_id,archived_at) VALUES(?,?) ON DUPLICATE KEY UPDATE archived_at=VALUES(archived_at)', [$id,$archived]);
            salesEvent($db, 'client', $id, $archived ? 'crm_client_archived' : 'crm_client_restored', $actor);
            return $id;
        }
        if ($client['archived_at']) throw new DomainException('Przywróć kartę z archiwum, aby ją uzupełnić.');
        match ($action) {
            'erp-client-contact' => salesQuery($db, 'INSERT INTO af_crm_contacts(client_id,kind,body,occurred_at,actor) VALUES(?,?,?,?,?)', [
                $id,salesChoice($input,'kind',CRM_INTERACTIONS),salesText($input,'body',3500,true),erpDateTime($input['occurred_at']??null,true),$actor,
            ]),
            'erp-client-site' => salesQuery($db, 'INSERT INTO af_crm_client_sites(client_id,label,address) VALUES(?,?,?)', [
                $id,salesText($input,'label',100,true),salesText($input,'address',300,true),
            ]),
            'erp-client-site-delete' => crmDeleteSite($db, $id, salesId($input['site_id']??null)),
            'erp-client-tags' => crmSaveTags($db, $id, salesText($input,'tags',650)),
            default => throw new DomainException('Wybierz prawidłową operację klienta.'),
        };
        salesEvent($db, 'client', $id, str_replace('-', '_', substr($action, 4)), $actor);
        return $id;
    });
}

function crmDeleteSite(PDO $db, int $client, int $site): void
{
    if (!salesQuery($db, 'DELETE FROM af_crm_client_sites WHERE id=? AND client_id=?', [$site,$client])->rowCount()) {
        throw new DomainException('Nie znaleziono adresu inwestycji dla tego klienta.');
    }
}

function crmSaveTags(PDO $db, int $client, string $value): void
{
    $tags = array_values(array_filter(array_map('trim', explode(',', $value)), static fn(string $tag): bool => $tag !== ''));
    if (count($tags) > 15) throw new DomainException('Wpisz maksymalnie 15 tagów.');
    foreach ($tags as $tag) {
        if (!preg_match('/\A[\p{L}\p{N}][\p{L}\p{N} _.-]{0,47}\z/uD', $tag)) {
            throw new DomainException('Tag może zawierać do 48 liter, cyfr, spacji i znaków . _ -.');
        }
    }
    salesQuery($db, 'DELETE FROM af_crm_client_tags WHERE client_id=?', [$client]);
    foreach ($tags as $tag) {
        salesQuery($db, 'INSERT INTO af_crm_client_tags(client_id,tag) VALUES(?,?) ON DUPLICATE KEY UPDATE tag=tag', [$client,$tag]);
    }
}

function crmMergeClients(PDO $db, int $source, int $target, bool $confirmed, int $actor): int
{
    if (!$source || !$target || $source === $target || !$confirmed) {
        throw new DomainException('Wskaż inną kartę docelową i potwierdź scalenie.');
    }
    return salesAtomic($db, static function () use ($db,$source,$target,$actor): int {
        $rows = salesQuery($db, 'SELECT c.*,p.archived_at,p.merged_into FROM af_sales_clients c LEFT JOIN af_crm_client_profiles p
            ON p.client_id=c.id WHERE c.id IN (?,?) ORDER BY c.id FOR UPDATE', [min($source,$target),max($source,$target)])->fetchAll(PDO::FETCH_ASSOC);
        $clients = array_column($rows, null, 'id');
        if (count($clients) !== 2 || $clients[$source]['merged_into'] || $clients[$target]['archived_at'] || $clients[$target]['merged_into']) {
            throw new DomainException('Użyj aktywnej karty docelowej i źródłowej, która nie została jeszcze scalona.');
        }
        $sourceClient = $clients[$source];
        $similar = salesOne($db, "SELECT id FROM af_sales_clients WHERE id=? AND
            ((email<>'' AND email=?) OR (nip<>'' AND nip=?) OR (phone_key<>'' AND phone_key=?))",
            [$target,$sourceClient['email'],$sourceClient['nip'],$sourceClient['phone_key']]);
        if (!$similar) {
            throw new DomainException('Scalanie wymaga zgodnego e-maila, numeru telefonu lub NIP.');
        }
        $values = $clients[$target];
        foreach (array_keys(SALES_CLIENT_FIELDS + ['phone_key'=>'']) as $field) {
            if ($values[$field] === '' && $clients[$source][$field] !== '') {
                salesQuery($db, 'UPDATE af_sales_clients SET '.$field.'=? WHERE id=?', [$clients[$source][$field],$target]);
            }
        }
        $references = ['af_sales_requests','af_sales_offers','af_crm_client_sites','af_crm_contacts','af_crm_tasks'];
        if (erpMigrated($db,'1007.2')) array_push($references,'af_erp_measurements','af_erp_jobs');
        if (erpMigrated($db,'1007.5')) {
            $references[]='af_erp_service';
            salesQuery($db,'UPDATE af_erp_tenders SET person_id=? WHERE person_id=?',[$target,$source]);
        }
        foreach ($references as $table) {
            salesQuery($db, 'UPDATE '.$table.' SET client_id=? WHERE client_id=?', [$target,$source]);
        }
        salesQuery($db, 'INSERT INTO af_crm_client_tags(client_id,tag) SELECT ?,tag FROM af_crm_client_tags WHERE client_id=?
            ON DUPLICATE KEY UPDATE tag=VALUES(tag)', [$target,$source]);
        $site = $clients[$source]['site_address'];
        if ($site !== '' && $values['site_address'] !== '' && $site !== $values['site_address']) {
            salesQuery($db, 'INSERT INTO af_crm_client_sites(client_id,label,address) VALUES(?,?,?)', [$target,'Adres ze scalonej karty #'.$source,$site]);
        }
        salesQuery($db, 'INSERT INTO af_crm_client_profiles(client_id,archived_at,merged_into) VALUES(?,UTC_TIMESTAMP(),?)
            ON DUPLICATE KEY UPDATE archived_at=VALUES(archived_at),merged_into=VALUES(merged_into)', [$source,$target]);
        salesEvent($db, 'client', $target, 'crm_client_merged', $actor, ['status'=>'Zachowano kartę #'.$target.', źródło #'.$source]);
        salesEvent($db, 'client', $source, 'crm_client_merged', $actor, ['status'=>'Przeniesiono powiązania do karty #'.$target]);
        return $target;
    });
}
