<?php
declare(strict_types=1);

const SEO_LEAD_FORMS = [
    'inwestycja'=>'Wycena inwestycji','contact'=>'Krótki formularz kontaktowy','firma'=>'Zapytanie dla firmy',
    'wykonawca'=>'Zapytanie generalnego wykonawcy','pomiar'=>'Zamówienie pomiaru',
    'product'=>'Zapytanie o produkt','project'=>'Zapytanie o realizację','studio'=>'Konfigurator',
    'planner'=>'Planer działki','basket'=>'Koszyk wyceny',
];

function seoLeadForm(array $input,string $channel): string
{
    if (isset(SEO_LEAD_FORMS[$channel])) return $channel;
    $kind = $input['typ'] ?? $input['lead_kind'] ?? 'inwestycja';
    return is_string($kind) && in_array($kind,['inwestycja','firma','wykonawca','pomiar'],true) ? $kind : 'inwestycja';
}

function seoLeadDetails(array $source,array $config,string $form,?array $basket,string $realization,bool $demo): array
{
    $service = catalogKey($source['usluga'] ?? $source['lead_service'] ?? '');
    if (!isset(seoServices()[$service])) $service = '';
    $town = catalogKey($source['miasto'] ?? $source['lead_town'] ?? '');
    if (isset($source['locality']) && is_string($source['locality'])) {
        $town = '';
        foreach ($config['seo_quote_towns'] ?? [] as $key=>$candidate) {
            if (strcasecmp(trim($source['locality']),$candidate['name']) === 0) {
                $town = $key;
                break;
            }
        }
    }
    if (!isset($config['seo_quote_towns'][$town])) $town = '';
    $product = '';
    if ($form === 'product') $product = catalogKey($basket['snapshot']['items'][0]['sku'] ?? '',65);
    $context = array_filter(compact('service','town','product','realization'));
    $length = $source['lead_length'] ?? '';
    $date = $source['lead_date'] ?? '';
    $context['length'] = is_string($length) && strlen($length) <= 8 ? $length : '';
    $context['date'] = is_string($date) && strlen($date) <= 10 ? $date : '';
    $input = $source['af_attribution'] ?? '';
    $tags = ($_COOKIE['AFMeasure'] ?? '') === '1' && is_string($input) && strlen($input) <= 1300 ? catalogData($input) : [];
    $formPage = seoPath($source['z'] ?? $source['lead_page'] ?? null);
    if ($formPage === null || seoProtected($formPage) || !($config['seo_path_exists'])($formPage)) {
        $formPage = ($config['quote_endpoint'] ?? '') === '/kontakt' ? '/kontakt' : '';
    }
    $entry = seoPath($tags['entry'] ?? null);
    if ($entry === null || seoProtected($entry) || !($config['seo_path_exists'])($entry)) $entry = $formPage;
    if ($formPage !== '') $context['page'] = $formPage;
    $campaign = [];
    foreach (['utm_source','utm_medium','utm_campaign','utm_content','utm_term','utm_id'] as $name) {
        $value = $tags[$name] ?? '';
        if (is_string($value) && preg_match('/\A[a-z0-9][a-z0-9._-]{0,89}\z/iD',$value)) $campaign[$name] = $value;
    }
    return ['form'=>$form,'context'=>$context,'entry'=>$entry,'campaign'=>$campaign,'demo'=>$demo];
}

function seoValidateLeadDetails(array $details): array
{
    $errors = [];
    if ($details['length'] !== '' && decimalCentimeters($details['length'],10,500000) === null) {
        $errors['lead_length'] = 'Podaj długość od 0,10 do 5000 m lub pozostaw pole puste.';
    }
    if ($details['date'] !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d',$details['date'],erpWarsaw());
        if (!$date || $date->format('Y-m-d') !== $details['date']) $errors['lead_date'] = 'Podaj poprawną datę lub pozostaw pole puste.';
    }
    return $errors;
}

function seoRecordLead(PDO $db,int $quote,array $lead): void
{
    salesQuery($db, 'INSERT INTO af_seo_leads (quote_id,form_key,entry_path,campaign_source,campaign_json,context_json,is_demo)
        VALUES (?,?,?,?,?,?,?)',[$quote,$lead['form'],$lead['entry'],$lead['campaign']['utm_source']??'',
        json_encode($lead['campaign'],JSON_THROW_ON_ERROR),json_encode(array_filter($lead['context']),JSON_THROW_ON_ERROR),(int)$lead['demo']]);
}

function seoLeadReport(PDO $db,bool $demo): array
{
    return salesQuery($db,"SELECT COALESCE(NULLIF(l.campaign_source,''),'') AS campaign_source,COUNT(*) AS inquiries,
        SUM(EXISTS(SELECT 1 FROM af_sales_offers o WHERE o.quote_id=q.id AND (o.status='accepted' OR EXISTS(
            SELECT 1 FROM af_sales_events e WHERE e.entity='offer' AND e.entity_id=o.id AND e.event_key='offer_status'
                AND JSON_UNQUOTE(JSON_EXTRACT(e.context_json,'$.status'))='Zaakceptowana')))) AS accepted
        FROM quote_requests q LEFT JOIN af_seo_leads l ON l.quote_id=q.id
        WHERE q.created_at >= UTC_TIMESTAMP() - INTERVAL 90 DAY AND (l.quote_id IS NULL OR l.is_demo=?)
        GROUP BY COALESCE(NULLIF(l.campaign_source,''),'') ORDER BY inquiries DESC LIMIT 100",[(int)$demo])->fetchAll(PDO::FETCH_ASSOC);
}
