<?php
declare(strict_types=1);

require_once __DIR__.'/sessions.php';

const PROJECT_TYPES = [
    'dom' => 'Dom i posesja prywatna',
    'firma' => 'Firma lub obiekt przemysłowy',
    'deweloper' => 'Inwestycja deweloperska',
    'inna' => 'Inny rodzaj inwestycji',
];

function quoteEnabled(array $config): bool
{
    return $config['database']['dsn'] !== ''
        && strlen($config['quote_rate_key']) >= 32
        && ($config['quote_demo'] || ($config['quote_operator'] !== '' && filter_var($config['quote_contact'], FILTER_VALIDATE_EMAIL)));
}

function quoteSession(array $config, string $endpoint = '/wycena'): void
{
    $secure = $config['secure_cookies'] ?? (parse_url($config['url'], PHP_URL_SCHEME) === 'https');
    startPrivateSession('AFQuote', [
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_secure' => $secure,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_path' => $endpoint,
    ]);
    header('Cache-Control: no-store');
}

function quoteToken(): string
{
    if (!isset($_SESSION['quote_token']) || time() - ($_SESSION['quote_started'] ?? 0) > 7200) {
        $_SESSION['quote_token'] = bin2hex(random_bytes(32));
        $_SESSION['quote_started'] = time();
    }
    return $_SESSION['quote_token'];
}

function validateQuote(array $input, ?array $fence, bool $hasConfiguration, bool $contact = false): array
{
    $fields = [];
    $errors = [];
    foreach (['full_name', 'email', 'phone', 'locality', 'project_type', 'message'] as $name) {
        $fields[$name] = is_string($input[$name] ?? null) ? trim($input[$name]) : '';
    }
    if (!preg_match('/\A[^\p{C}]{2,100}\z/u', $fields['full_name'])) {
        $errors['full_name'] = 'Podaj imię i nazwisko (od 2 do 100 znaków).';
    }
    if (strlen($fields['email']) > 254 || !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Podaj poprawny adres e-mail.';
    }
    $phone = preg_replace('/\D/', '', $fields['phone']);
    if ($fields['phone'] !== '' && (!preg_match('/\A[+()0-9 .-]{7,32}\z/', $fields['phone']) || strlen($phone) < 7 || strlen($phone) > 16)) {
        $errors['phone'] = 'Podaj poprawny numer telefonu lub pozostaw to pole puste.';
    }
    if ((!$contact || $fields['locality'] !== '') && !preg_match('/\A[^\p{C}]{2,100}\z/u', $fields['locality'])) {
        $errors['locality'] = 'Podaj miejscowość lub kod pocztowy.';
    }
    if (!isset(PROJECT_TYPES[$fields['project_type']])) {
        $errors['project_type'] = 'Wybierz rodzaj inwestycji.';
    }
    if (!preg_match('/\A.{0,2000}\z/su', $fields['message']) || str_contains($fields['message'], "\0")) {
        $errors['message'] = 'Opis może zawierać do 2000 znaków.';
    } elseif (!$fence && !preg_match('/\A.{10,}\z/su', $fields['message'])) {
        $errors['message'] = $contact ? 'Wpisz wiadomość w co najmniej 10 znakach.' : 'Opisz projekt w co najmniej 10 znakach lub dołącz konfigurację.';
    }
    if ($hasConfiguration && !$fence) {
        $errors['configuration'] = 'Konfiguracja jest nieprawidłowa. Wróć do konfiguratora lub wyślij zapytanie bez konfiguracji.';
    }
    if (($input['privacy'] ?? '') !== '1') {
        $errors['privacy'] = 'Potwierdź zapoznanie się z informacją o przetwarzaniu danych.';
    }
    return [$fields, $errors];
}

function quoteConnection(array $database): PDO
{
    return new PDO($database['dsn'], $database['user'], $database['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 4,
    ]);
}

function saveQuote(PDO $db, string $key, array $fields, ?array $fence, ?array $estimate, array $sales = [], array $lead = []): ?string
{
    $now = time();
    $windowStart = intdiv($now, 3600) * 3600;
    $reference = strtoupper(bin2hex(random_bytes(8)));
    $db->beginTransaction();
    try {
        $lock = $db->prepare('INSERT INTO quote_rate_limits (client_key, window_started, attempts) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE client_key = client_key');
        $lock->execute([$key, $windowStart]);
        $limit = $db->prepare('SELECT window_started, attempts FROM quote_rate_limits WHERE client_key = ? FOR UPDATE');
        $limit->execute([$key]);
        $window = $limit->fetch(PDO::FETCH_ASSOC);
        $attempts = (int)$window['window_started'] === $windowStart ? (int)$window['attempts'] : 0;
        if ($attempts >= 8) {
            $db->rollBack();
            return null;
        }
        $increment = $db->prepare('UPDATE quote_rate_limits SET window_started = ?, attempts = ? WHERE client_key = ?');
        $increment->execute([$windowStart, $attempts + 1, $key]);
        $insert = $db->prepare('INSERT INTO quote_requests
            (reference, created_at, full_name, email, phone, locality, project_type, message, configuration_json, materials_cents, labor_cents, total_cents)
            VALUES (?, UTC_TIMESTAMP(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($fence !== null && isset($estimate['items'])) $fence['estimate_details']=$estimate;
        $insert->execute([
            $reference, $fields['full_name'], $fields['email'], $fields['phone'], $fields['locality'],
            $fields['project_type'], $fields['message'],
            $fence === null ? null : json_encode($fence, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $estimate['materials'] ?? null, $estimate['labor'] ?? null, $estimate['total'] ?? null,
        ]);
        $quoteId = (int)$db->lastInsertId();
        if ($sales) salesRecordInquiry($db,$quoteId,$sales['source'],$sales['detail'],$sales['files']);
        if ($lead && erpMigrated($db,'1008.5')) seoRecordLead($db,$quoteId,$lead);
        $db->commit();
        return $reference;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function handleQuote(array $config, array $pricing, string $method, string $endpoint = '/wycena'): array
{
    $enabled = quoteEnabled($config);
    if ($enabled) {
        quoteSession($config, $endpoint);
    } else {
        header('Cache-Control: no-store');
    }
    $post = $method === 'POST';
    $source = $post ? $_POST : $_GET;
    if ($endpoint === '/kontakt') {
        $kind = $source['typ'] ?? $source['lead_kind'] ?? '';
        if ($kind === 'pomiar') {
            $source['lead_kind'] = 'pomiar';
            unset($source['quote_source']);
        } else {
            $source['quote_source'] = 'contact';
        }
    }
    $hasConfiguration = ($source['config'] ?? '') === '1';
    $fence = $hasConfiguration ? fenceConfiguration($source, $pricing) : null;
    $estimate = $fence === null ? null : estimateFence($fence, $pricing);
    $planner=null;
    $planError='';
    if ($post&&array_key_exists('planner_project',$source)) {
        try {
            $planner=plannerEstimate(normalizePlanner(plannerJSON($source['planner_project']),$pricing),$pricing);
            if (!$planner['items']) throw new DomainException('Dodaj odcinek z ogrodzeniem przed wysłaniem projektu.');
            $groups=$planner['groups'];
            $estimate=[
                'items'=>$planner['items'],'net'=>$planner['net'],'vat'=>$planner['vat'],'total'=>$planner['total'],'vat_rate'=>$planner['vat_rate'],'pending'=>$planner['pending'],
                'materials'=>$groups['materials']+$groups['foundation']+$groups['access']+$groups['motor']+$groups['equipment'],
                'labor'=>$groups['labor']+$groups['prep']+$groups['transport'],'sides'=>$planner['sides'],
            ];
            $fence=null;
        } catch (DomainException $e) { $planError=$e->getMessage();$planner=null; }
    }
    $basket=null;
    $basketError='';
    if (array_key_exists('basket_json',$source)||(!$post&&array_key_exists('produkt',$source))) {
        try {
            $input=$post?catalogCartInput($source['basket_json']):['items'=>[['kind'=>'product','sku'=>$source['produkt'],'variant'=>$source['wariant']??'','qty'=>'1']]];
            $basket=catalogCartEstimate($input,$pricing);
            if (!$basket['items']) throw new DomainException('Dodaj pozycje do koszyka przed wysłaniem.');
            $estimate=$basket;
            $fence=null;
            $planner=null;
        } catch (DomainException $e) { $basketError=$e->getMessage(); $basket=null; }
    }
    $realization=$config['quote_project_slug']??'';
    $directProduct=$basket&&(!$post&&isset($source['produkt'])||($source['quote_source']??'')==='product')&&
        count($basket['snapshot']['items'])===1&&$basket['snapshot']['items'][0]['kind']==='product';
    $channel=match(true) {
        (bool)$directProduct=>'product',(bool)$basket=>'basket',(bool)$planner=>'planner',(bool)$fence=>'studio',
        $realization!==''=>'project',($source['typ']??$source['quote_source']??'')==='contact'=>'contact',default=>'quote',
    };
    $form = seoLeadForm($source,$channel);
    $lead = seoLeadDetails($source,$config,$form,$basket,$realization,(bool)$pricing['demo']);
    if ($endpoint === '/kontakt' && $lead['entry'] === '') $lead['entry'] = '/kontakt';
    if ($channel === 'quote') $channel = ['firma'=>'business','wykonawca'=>'contractor','pomiar'=>'measurement'][$form] ?? $channel;
    $attachment=$basket?['catalog_cart'=>$basket['snapshot']]:($planner?['planner_project'=>$planner['project']]:$fence);
    // Receiving a technical plan only populates the form. Submission still requires CSRF verification.
    $submit=$post&&($source['planner_transfer']??'')!=='1'&&($source['basket_transfer']??'')!=='1';
    $defaultProject = match($form) { 'firma'=>'firma','wykonawca'=>'deweloper','contact'=>'inna',default=>'dom' };
    $fields = ['project_type' => allowedKey($source['project_type'] ?? '', PROJECT_TYPES) ? $source['project_type'] : $defaultProject];
    if (!$post && isset($config['quote_town_name'])) $fields['locality'] = $config['quote_town_name'];
    if (!$post && isset($config['quote_project_title'])) $fields['message']='Proszę o wycenę ogrodzenia podobnego do realizacji: ' . $config['quote_project_title'] . '.';
    $topics = [
        'wideodomofon' => 'Proszę o wycenę wideodomofonu dla mojego wjazdu.',
        'monitoring' => 'Proszę o wycenę monitoringu dla mojej posesji.',
    ];
    if (!$post && allowedKey($source['temat'] ?? '', $topics)) {
        $fields['message'] = $topics[$source['temat']];
    }
    $errors = $hasConfiguration && !$fence ? ['configuration' => 'Nie udało się odczytać parametrów. Możesz dołączyć nową konfigurację lub uzupełnić sam opis.'] : [];
    $reference = $enabled && !$post && ($_GET['wyslano'] ?? '') === '1' ? ($_SESSION['quote_reference'] ?? '') : '';
    $conversion = $reference ? ($_SESSION['quote_conversion'] ?? '') : '';
    $conversionForm = $reference ? ($_SESSION['quote_conversion_form'] ?? '') : '';
    if ($reference) unset($_SESSION['quote_reference'],$_SESSION['quote_conversion'],$_SESSION['quote_conversion_form']);
    if ($planError!==''||$basketError!=='') $errors['configuration']=$planError?:$basketError;
    $privacy = false;
    $notice = '';
    if ($submit) {
        [$fields, $errors] = validateQuote($source + ['project_type'=>$defaultProject], $attachment, $hasConfiguration, $form==='contact');
        $errors += seoValidateLeadDetails($lead['context']);
        if ($planError!==''||$basketError!=='') $errors['configuration']=$planError?:$basketError;
        $privacy = ($source['privacy'] ?? '') === '1';
        $token = $source['csrf'] ?? '';
        if (!$enabled) {
            http_response_code(503);
            $notice = 'Formularz wymaga konfiguracji przed przyjęciem zapytania.';
        } elseif (!is_string($token) || !hash_equals(quoteToken(), $token)) {
            http_response_code(403);
            $notice = 'Sesja formularza wygasła. Sprawdź dane i wyślij zapytanie ponownie.';
        } elseif (($source['website'] ?? '') !== '') {
            http_response_code(400);
            $notice = 'Formularz został odrzucony. Odśwież stronę przed ponowną próbą.';
        } elseif (time() - $_SESSION['quote_started'] < 2 || time() - ($_SESSION['quote_last_sent'] ?? 0) < 15) {
            http_response_code(429);
            header('Retry-After: 15');
            $notice = 'Odczekaj chwilę przed wysłaniem zapytania.';
        } elseif ($errors) {
            http_response_code(422);
            $notice = 'Sprawdź zaznaczone pola formularza.';
        } else {
            try {
                $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'local';
                $clientKey = hash_hmac('sha256', $ip, $config['quote_rate_key'], true);
                $db=quoteConnection($config['database']);
                $sales=[];
                if (salesAvailable($db)) {
                    $detail=$channel==='project'?$config['quote_project_title']:($channel==='product'?$basket['snapshot']['items'][0]['sku']:'');
                    $sales=['source'=>$channel,'detail'=>$detail,'files'=>salesReadUploads($_FILES['attachments']??[],true)];
                } elseif (($_FILES['attachments']['error'][0]??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                    throw new DomainException('Dołączanie plików będzie dostępne po aktualizacji bazy.');
                }
                if ($estimate!==null) $estimate['sales_demo']=(bool)$pricing['demo'];
                $storedEstimate = $estimate;
                if (!$pricing['demo'] && !empty($estimate['pending'])) {
                    $storedEstimate['total'] = null;
                }
                $reference = saveQuote($db,$clientKey,$fields,$attachment,$storedEstimate,$sales,$lead);
                if ($reference !== null) {
                    if ($sales) {
                        try {
                            salesDeliverAfterResponse($db,$config,salesNotification($db,$config,'inquiry',[
                                '{NUMER}'=>$reference,'{PANEL}'=>rtrim($config['url'],'/').salesUrl('zapytania',['q'=>$reference]),
                            ]));
                        } catch (Throwable $e) { error_log('AutoFence: nie udało się dodać powiadomienia o zapytaniu.'); }
                    }
                    $_SESSION['quote_reference'] = $reference;
                    $_SESSION['quote_conversion_form'] = $form;
                    if (!$pricing['demo']) $_SESSION['quote_conversion'] = bin2hex(random_bytes(16));
                    $_SESSION['quote_last_sent'] = time();
                    unset($_SESSION['quote_token']);
                    session_write_close();
                    header('Location: '.$endpoint.'?wyslano=1', true, 303);
                    exit;
                }
                http_response_code(429);
                header('Retry-After: ' . (3600 - time() % 3600));
                $notice = 'Osiągnięto limit zgłoszeń. Spróbuj ponownie później.';
            } catch (DomainException $exception) {
                http_response_code(422);
                $notice=$exception->getMessage();
            } catch (Throwable $exception) {
                error_log('AutoFence quote storage error (' . get_class($exception) . ')');
                http_response_code(503);
                $notice = 'Nie udało się zapisać zapytania. Dane pozostały w formularzu. Spróbuj ponownie później.';
            }
        }
    }
    $token = $enabled ? quoteToken() : '';
    return compact('enabled', 'fence', 'planner', 'basket', 'estimate', 'fields', 'errors', 'reference', 'privacy', 'notice', 'token', 'channel', 'realization', 'form', 'lead', 'conversion', 'conversionForm');
}
