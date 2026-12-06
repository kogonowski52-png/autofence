<?php
declare(strict_types=1);

require_once __DIR__.'/../company.php';

const SALES_INQUIRY_STATES = [
    'new'=>'Nowe','contact'=>'Do kontaktu','pricing'=>'W trakcie wyceny','measurement'=>'Oczekiwanie na pomiar',
    'prepared'=>'Przygotowana oferta','sent'=>'Wysłana oferta','negotiation'=>'Negocjacje',
    'accepted'=>'Zaakceptowane','rejected'=>'Odrzucone','closed'=>'Zakończone',
];
const SALES_OFFER_STATES = [
    'draft'=>'Robocza','ready'=>'Przygotowana','sent'=>'Wysłana','negotiation'=>'Negocjacje',
    'interest'=>'Akceptacja klienta – do potwierdzenia','accepted'=>'Zaakceptowana','rejected'=>'Odrzucona','closed'=>'Zakończona',
];
const SALES_SOURCES = [
    'quote'=>'Formularz wyceny','contact'=>'Formularz kontaktowy','basket'=>'Koszyk wyceny','studio'=>'Konfigurator',
    'planner'=>'Planer działki','product'=>'Zapytanie o produkt','project'=>'Zapytanie o realizację','manual'=>'Dodane ręcznie',
    'business'=>'Zapytanie dla firmy','contractor'=>'Zapytanie generalnego wykonawcy','measurement'=>'Zamówienie pomiaru',
];
const SALES_REPLIES = ['interest'=>'Akceptuję wariant','change'=>'Proszę o zmianę','reject'=>'Odrzucam ofertę','question'=>'Mam pytanie'];
const SALES_VISUALS = ['photo'=>'Zdjęcie','elevation'=>'Wizualizacja 2D','render'=>'Wizualizacja 3D','plan'=>'Rzut działki'];
const SALES_TIERS = ['retail'=>'Detaliczna','wholesale'=>'Hurtowa','contractor'=>'Wykonawcy','individual'=>'Indywidualna'];
const SALES_RATE_FIELDS = [
    'purchase'=>'Cena zakupu','production'=>'Koszt produkcji','retail'=>'Cena detaliczna','wholesale'=>'Cena hurtowa',
    'contractor'=>'Cena dla wykonawcy','individual'=>'Cena indywidualna','install'=>'Cena montażu','labor'=>'Koszt montażu',
];
const SALES_CLIENT_FIELDS = [
    'name'=>'Imię i nazwisko','company'=>'Firma','nip'=>'NIP','email'=>'E-mail','phone'=>'Telefon','address'=>'Adres',
    'site_address'=>'Adres inwestycji','notes'=>'Notatki wewnętrzne',
];

function salesQuery(PDO $db,string $sql,array $params=[]): PDOStatement
{
    $query=$db->prepare($sql);
    $query->execute($params);
    return $query;
}

function salesOne(PDO $db,string $sql,array $params=[]): ?array
{
    return salesQuery($db,$sql,$params)->fetch(PDO::FETCH_ASSOC)?:null;
}

function salesAtomic(PDO $db,Closure $operation): mixed
{
    $db->beginTransaction();
    try {
        $result=$operation();
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function salesAvailable(PDO $db): bool
{
    try { return (bool)salesQuery($db,"SELECT 1 FROM af_migrations WHERE version='1006'")->fetchColumn(); }
    catch (PDOException $e) { if (in_array($e->getCode(),['42S02','42000'],true)) return false; throw $e; }
}

function salesId(mixed $value): int
{
    if (!is_string($value)&&!is_int($value)) return 0;
    return (int)(filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0);
}

function salesChoice(array $input,string $field,array $choices): string
{
    $value=$input[$field]??'';
    if (!is_string($value)||!array_key_exists($value,$choices)) throw new DomainException('Wybierz prawidłową opcję w polu „'.$field.'”.');
    return $value;
}

function salesEvent(PDO $db,string $entity,int $id,string $event,?int $actor,array $context=[]): void
{
    salesQuery($db,'INSERT INTO af_sales_events(entity,entity_id,actor,event_key,context_json,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',
        [$entity,$id,$actor,$event,salesJson($context)]);
}

function salesEvents(PDO $db,string $entity,int $id): array
{
    $rows=salesQuery($db,'SELECT * FROM af_sales_events WHERE entity=? AND entity_id=? ORDER BY id DESC LIMIT 100',[$entity,$id])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) $row['context']=catalogData($row['context_json']);
    return $rows;
}

function salesSettings(PDO $db): array
{
    $defaults=[
        'numbering'=>['pattern'=>'{prefix}/{year}/{serial}','prefix'=>'AF','digits'=>'4','period'=>'year'],
        'defaults'=>['minimum'=>'0','target'=>'0','material_markup'=>'0','labor_markup'=>'0','overhead'=>'0','discount'=>'0','contractor_discount'=>'0'],
        'company'=>array_fill_keys(array_keys(SALES_COMPANY),''),
        'units'=>[], 'groups'=>['standard'=>'Standard'], 'mail_templates'=>salesDefaultMailTemplates(),
    ];
    foreach ($db->query('SELECT setting_key,value_json FROM af_sales_settings') as $row) {
        if (array_key_exists($row['setting_key'],$defaults)) $defaults[$row['setting_key']]=catalogData($row['value_json'])+$defaults[$row['setting_key']];
    }
    $site = salesOne($db,"SELECT value_json FROM af_catalog_options WHERE option_key='site:settings'");
    $company = companySettings([],catalogData($site['value_json'] ?? ''));
    foreach (['name'=>$company['company_name'],'phone'=>$company['phone'],'email'=>$company['email'],'website'=>'https://autofence.pl/'] as $key=>$value) {
        if ($defaults['company'][$key] === '') $defaults['company'][$key] = $value;
    }
    return $defaults;
}

function salesSet(PDO $db,string $key,array $value): void
{
    salesQuery($db,'INSERT INTO af_sales_settings(setting_key,value_json) VALUES(?,?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)',[$key,salesJson($value)]);
}

function salesNumbering(array $post): array
{
    $prefix=salesText($post,'prefix',16,true);
    $pattern=salesText($post,'pattern',52,true);
    $digits=salesId($post['digits']??null);
    $period=salesChoice($post,'period',['year'=>1,'continuous'=>1]);
    $plain=str_replace(['{prefix}','{year}','{serial}'],'',$pattern);
    if (!preg_match('/\A[A-Z0-9-]+\z/D',$prefix)||!preg_match('~\A[A-Z0-9/._-]*\z~D',$plain)||
        substr_count($pattern,'{serial}')!==1||($period==='year'&&!str_contains($pattern,'{year}'))||$digits<2||$digits>8) {
        throw new DomainException('Użyj wielkich liter ASCII i cyfr. Format musi zawierać {serial}, a numeracja roczna także {year}.');
    }
    if (strlen(strtr($pattern,['{prefix}'=>$prefix,'{year}'=>'2026','{serial}'=>str_repeat('0',20)]))>80) {
        throw new DomainException('Skróć format numeru oferty.');
    }
    return ['pattern'=>$pattern,'prefix'=>$prefix,'digits'=>(string)$digits,'period'=>$period];
}

/** Called inside the same transaction as the unique insert, with a row lock per numbering period. */
function salesNextNumber(PDO $db,array $pattern): string
{
    $year=(new DateTimeImmutable('now',new DateTimeZone('Europe/Warsaw')))->format('Y');
    $key=$pattern['period']==='year'?$year:'all';
    salesQuery($db,"INSERT INTO af_sales_sequences(sequence_key,last_number) VALUES('lock',0) ON DUPLICATE KEY UPDATE last_number=last_number");
    salesQuery($db,'INSERT INTO af_sales_sequences(sequence_key,last_number) VALUES(?,1) ON DUPLICATE KEY UPDATE last_number=last_number+1',[$key]);
    $number=(int)salesQuery($db,'SELECT last_number FROM af_sales_sequences WHERE sequence_key=?',[$key])->fetchColumn();
    $format=static fn(int $serial)=>strtr($pattern['pattern'],[
        '{prefix}'=>$pattern['prefix'],'{year}'=>$year,'{serial}'=>str_pad((string)$serial,(int)$pattern['digits'],'0',STR_PAD_LEFT),
    ]);
    // Period changes can revisit a number already issued under an earlier format.
    while (salesOne($db,'SELECT id FROM af_sales_offers WHERE number=?',[$format($number)])) ++$number;
    salesQuery($db,'UPDATE af_sales_sequences SET last_number=? WHERE sequence_key=?',[$number,$key]);
    return $format($number);
}

function salesClientInput(array $post): array
{
    $customer=[];
    foreach (['name'=>150,'company'=>180,'phone'=>32,'address'=>300,'site_address'=>300,'notes'=>3500] as $key=>$max) $customer[$key]=salesText($post,$key,$max);
    $customer['kind']=salesChoice($post,'kind',['person'=>1,'company'=>1]);
    $customer['email']=salesEmail($post,'email');
    $customer['nip']=preg_replace('/[ -]/','',strtoupper(salesText($post,'nip',24)));
    $customer['phone_key']=preg_replace('/\D/','',$customer['phone']);
    if (str_starts_with($customer['phone_key'],'0048')&&strlen($customer['phone_key'])===13) $customer['phone_key']=substr($customer['phone_key'],4);
    if (str_starts_with($customer['phone_key'],'48')&&strlen($customer['phone_key'])===11) $customer['phone_key']=substr($customer['phone_key'],2);
    if ($customer['name']===''&&$customer['company']==='') throw new DomainException('Wpisz nazwę firmy lub imię i nazwisko klienta.');
    if ($customer['kind']==='company'&&$customer['company']==='') throw new DomainException('Wpisz nazwę firmy.');
    if ($customer['nip']!==''&&!preg_match('/\A[A-Z0-9]{6,24}\z/D',$customer['nip'])) throw new DomainException('Sprawdź NIP.');
    if ($customer['phone']!==''&&(!preg_match('/\A[+()0-9 .-]{7,32}\z/D',$customer['phone'])||!preg_match('/\A\d{7,16}\z/D',$customer['phone_key']))) {
        throw new DomainException('Sprawdź numer telefonu.');
    }
    return $customer;
}

function salesFindDuplicates(PDO $db,array $client,int $except=0): array
{
    $conditions=[];
    $params=[$except];
    foreach (['email','nip','phone_key'] as $name) {
        if (($client[$name]??'')==='') continue;
        $conditions[]=$name.'=?';
        $params[]=$client[$name];
    }
    if (!$conditions) return [];
    $active=erpMigrated($db)?' AND NOT EXISTS (SELECT 1 FROM af_crm_client_profiles p WHERE p.client_id=af_sales_clients.id AND p.archived_at IS NOT NULL)':'';
    return salesQuery($db,'SELECT id,name,company,email,phone,nip FROM af_sales_clients WHERE id<>? AND ('.implode(' OR ',$conditions).')'.$active.' ORDER BY id LIMIT 20',$params)->fetchAll(PDO::FETCH_ASSOC);
}

function salesSaveClient(PDO $db,array $post,int $actor): int
{
    $id=salesId($post['id']??null);
    $client=salesClientInput($post);
    return salesAtomic($db,static function()use($db,$actor,$id,$client,$post): int {
        if ($id&&!salesOne($db,'SELECT id FROM af_sales_clients WHERE id=? FOR UPDATE',[$id])) throw new DomainException('Nie znaleziono klienta.');
        if ($id&&erpMigrated($db)&&salesOne($db,'SELECT client_id FROM af_crm_client_profiles WHERE client_id=? AND archived_at IS NOT NULL',[$id])) {
            throw new DomainException('Zarchiwizowana karta klienta jest dostępna do odczytu.');
        }
        if (!$id&&($post['duplicate_confirm']??'')!=='1'&&salesFindDuplicates($db,$client)) {
            throw new DomainException('Podobny klient już istnieje. Otwórz listę klientów i wyszukaj po e-mailu, telefonie lub NIP albo potwierdź utworzenie osobnej karty.');
        }
        if ($id) {
            $fields=implode('=?,',array_keys($client)).'=?';
            salesQuery($db,"UPDATE af_sales_clients SET $fields WHERE id=?",[...array_values($client),$id]);
        } else {
            $fields=implode(',',array_keys($client));
            salesQuery($db,"INSERT INTO af_sales_clients($fields) VALUES(".implode(',',array_fill(0,count($client),'?')).')',array_values($client));
            $id=(int)$db->lastInsertId();
        }
        salesEvent($db,'client',$id,'client_saved',$actor);
        return $id;
    });
}

function salesInquiry(PDO $db,int $id): ?array
{
    $row=salesOne($db,"SELECT q.*,s.client_id,s.source,s.source_detail,s.notes,COALESCE(s.status,'new') AS status
        FROM quote_requests q LEFT JOIN af_sales_requests s ON s.quote_id=q.id WHERE q.id=?",[$id]);
    if (!$row) return null;
    $row['configuration']=catalogData($row['configuration_json']);
    $row['source']??=salesLegacySource($row['configuration'],$row['message']);
    return $row;
}

function salesLegacySource(array $attachment,string $message): string
{
    if (isset($attachment['catalog_cart'])) return 'basket';
    if (isset($attachment['planner_project'])) return 'planner';
    if (isset($attachment['length_cm'])) return 'studio';
    if (str_starts_with($message,'Proszę o wycenę ogrodzenia podobnego do realizacji:')) return 'project';
    return 'quote';
}

function salesSetInquiry(PDO $db,int $id,string $status,?int $client,string $notes,int $actor): void
{
    salesAtomic($db,static function()use($db,$id,$status,$client,$notes,$actor): void {
        if (!salesOne($db,'SELECT id FROM quote_requests WHERE id=? FOR UPDATE',[$id])) throw new DomainException('Nie znaleziono zapytania.');
        $row=salesInquiry($db,$id);
        if ($client) {
            if (erpMigrated($db)) {
                $active=crmCanonicalClient($db,$client,true);
                $client=(int)$active['id'];
                if ($active['archived_at'] && $client!==(int)$row['client_id']) throw new DomainException('Wybierz aktywną kartę klienta.');
            } elseif (!salesOne($db,'SELECT id FROM af_sales_clients WHERE id=?',[$client])) {
                throw new DomainException('Sprawdź numer karty klienta.');
            }
        }
        salesQuery($db,'INSERT INTO af_sales_requests(quote_id,client_id,source,status,notes) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE client_id=VALUES(client_id),status=VALUES(status),notes=VALUES(notes)',
            [$id,$client,$row['source'],$status,$notes]);
        salesEvent($db,'inquiry',$id,'inquiry_updated',$actor,['status'=>SALES_INQUIRY_STATES[$status]]);
    });
}

function salesInquiryStatus(PDO $db,int $id,string $status,?int $actor): void
{
    if (!$id||!($row=salesInquiry($db,$id))) return;
    if ($row['status']==='closed'||$row['status']===$status) return;
    salesQuery($db,"INSERT INTO af_sales_requests(quote_id,source,status,notes) VALUES(?,?,?,'') ON DUPLICATE KEY UPDATE status=VALUES(status)",
        [$id,$row['source'],$status]);
    salesEvent($db,'inquiry',$id,'inquiry_status',$actor,['status'=>SALES_INQUIRY_STATES[$status]]);
}

function salesManualInquiry(PDO $db,array $post,array $files,int $actor): int
{
    [$fields,$errors]=validateQuote(['privacy'=>'1']+$post,null,false);
    if ($errors) throw new DomainException(implode(' ',$errors));
    $amount=($post['amount']??'')!==''?salesAmount($post['amount'],'Wstępna wartość'):null;
    $files=salesReadUploads($files,true);
    return salesAtomic($db,static function()use($db,$fields,$amount,$files,$actor): int {
        salesQuery($db,'INSERT INTO quote_requests(reference,created_at,full_name,email,phone,locality,project_type,message,total_cents) VALUES(?,UTC_TIMESTAMP(),?,?,?,?,?,?,?)',
            [strtoupper(bin2hex(random_bytes(8))),$fields['full_name'],$fields['email'],$fields['phone'],$fields['locality'],$fields['project_type'],$fields['message'],$amount]);
        $id=(int)$db->lastInsertId();
        salesRecordInquiry($db,$id,'manual','',$files,$actor);
        return $id;
    });
}

function salesRecordInquiry(PDO $db,int $id,string $source,string $detail,array $files,?int $actor=null): void
{
    salesQuery($db,"INSERT INTO af_sales_requests(quote_id,source,source_detail,notes) VALUES(?,?,?,'')",[$id,$source,$detail]);
    foreach ($files as $file) salesStoreFile($db,$file,$id,$actor,'attachment');
    salesEvent($db,'inquiry',$id,'inquiry_created',$actor,['source'=>SALES_SOURCES[$source]]);
}

function salesReadUploads(array $files,bool $allowPdf): array
{
    $count=is_array($files['error']??null)?count($files['error']):(isset($files['error'])?1:0);
    if ($count>4) throw new DomainException('Dołącz do czterech plików jednocześnie.');
    $result=[];
    $size=0;
    for ($i=0;$i<$count;++$i) {
        $file=$count===1&&!is_array($files['error'])?$files:array_map(static fn($field)=>is_array($field)?($field[$i]??null):null,$files);
        if ($file['error']===UPLOAD_ERR_NO_FILE) continue;
        $path=$file['tmp_name']??'';
        if ($file['error']!==UPLOAD_ERR_OK||$file['size']>2000000||!is_uploaded_file($path)) {
            throw new DomainException('Sprawdź rozmiar i format pliku. Limit jednego pliku to 2 MB.');
        }
        $size+=(int)$file['size'];
        if ($size>7000000) throw new DomainException('W jednej wysyłce pliki mogą mieć łącznie do 7 MB.');
        $contents=file_get_contents($path);
        if ($contents===false) throw new DomainException('Nie można odczytać załącznika.');
        $image=@getimagesizefromstring($contents);
        $mime=$image['mime']??'';
        if (in_array($mime,['image/png','image/jpeg','image/webp'],true)) {
            if ($image[0]*$image[1]>8000000) throw new DomainException('Zmniejsz obraz do maksymalnie 8 megapikseli.');
        } elseif ($allowPdf&&str_starts_with($contents,'%PDF-')) {
            $mime='application/pdf';
        } else throw new DomainException($allowPdf?'Dołącz JPEG, PNG, WebP lub PDF.':'Wybierz obraz JPEG, PNG lub WebP.');
        $name=salesText(['name'=>basename(str_replace('\\','/',$file['name']??''))],'name',130,true);
        $result[]=['label'=>$name,'mime'=>$mime,'content'=>$contents];
    }
    return $result;
}

function salesStoreFile(PDO $db,array $file,?int $quote,?int $owner,string $kind,?int $offer=null): int
{
    salesQuery($db,'INSERT INTO af_sales_files(quote_id,owner_id,offer_id,kind,label,mime,content,created_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP())',
        [$quote,$owner,$offer,$kind,$file['label'],$file['mime'],$file['content']]);
    return (int)$db->lastInsertId();
}

function salesVisualMetadata(PDO $db,array $ids): array
{
    if (!$ids) return [];
    $params=implode(',',array_fill(0,count($ids),'?'));
    $rows=salesQuery($db,"SELECT id,kind,label,mime FROM af_sales_files WHERE id IN ($params)",$ids)->fetchAll(PDO::FETCH_ASSOC);
    $rows=array_column($rows,null,'id');
    return array_values(array_filter(array_map(static fn(int $id)=>$rows[$id]??null,$ids)));
}

function salesFileResponse(array $record,bool $download=false): void
{
    header('Content-Type: '.$record['mime']);
    header('Content-Length: '.strlen($record['content']));
    header('Content-Disposition: '.($download?'attachment':'inline')."; filename*=UTF-8''".rawurlencode($record['label']));
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
    if (($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD') echo $record['content'];
}

function salesDate(mixed $raw): string
{
    if ($raw===null||$raw==='') return '';
    if (!is_string($raw)||!preg_match('/\A(20\d\d)-(\d\d)-(\d\d)\z/D',$raw,$parts)||!checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1])) {
        throw new DomainException('Wpisz poprawną datę.');
    }
    return $raw;
}

function salesOfferInput(PDO $db,array $input,array $settings,int $actor): array
{
    $calculated=salesCalculate($input);
    $client=salesId($input['client_id']??null);
    $inquiry=salesId($input['quote_id']??null);
    $clientRow=$client?salesOne($db,'SELECT * FROM af_sales_clients WHERE id=?',[$client]):null;
    $inquiryRow=$inquiry?salesInquiry($db,$inquiry):null;
    if (($client&&!$clientRow)||($inquiry&&!$inquiryRow)) throw new DomainException('Sprawdź kartę klienta i powiązane zapytanie.');
    $customer=[];
    $inputCustomer=is_array($input['customer']??null)?$input['customer']:[];
    foreach (['name'=>150,'company'=>180,'nip'=>24,'phone'=>32,'address'=>300,'site_address'=>300] as $key=>$max) {
        $customer[$key]=salesText($inputCustomer,$key,$max);
    }
    $customer['email']=salesEmail($inputCustomer,'email');
    $payment=[];
    foreach (SALES_TERMS as $key=>$label) {
        $term=is_array($input['payments'][$key]??null)?$input['payments'][$key]:[];
        $mode=$term['mode']??'';
        if ($mode==='') continue;
        if ($mode!=='amount'&&$mode!=='percent') throw new DomainException('Wybierz procent lub kwotę płatności.');
        $payment[$key]=['mode'=>$mode,'value'=>salesDecimal($term['value']??null,2,$mode==='amount'?1000000000:10000,$label)];
    }
    $schedule=[];
    $rawSchedule=is_array($input['schedule']??null)?$input['schedule']:[];
    foreach (array_keys(SALES_SCHEDULE) as $key) $schedule[$key]=$key==='valid_until'?salesDate($rawSchedule[$key]??''):salesText($rawSchedule,$key,150);
    $files=$input['files']??[];
    if (!is_array($files)||!array_is_list($files)||count($files)>10) throw new DomainException('Do oferty można dołączyć maksymalnie dziesięć wizualizacji.');
    $files=array_values(array_unique(array_filter(array_map('salesId',$files))));
    $offerId=salesId($input['id']??null);
    $copyId=salesId($input['copy_id']??null);
    if ($files) {
        $params=implode(',',array_fill(0,count($files),'?'));
        $count=salesQuery($db,"SELECT COUNT(*) FROM af_sales_files WHERE id IN ($params) AND quote_id IS NULL
            AND ((offer_id IS NULL AND owner_id=?) OR offer_id IN (?,?))", [...$files,$actor,$offerId?:null,$copyId?:null])->fetchColumn();
        if ((int)$count!==count($files)) throw new DomainException('Jednego z plików nie można powiązać z ofertą.');
    }
    $primary=filter_var($input['primary']??0,FILTER_VALIDATE_INT);
    if ($primary===false||!isset($calculated['variants'][$primary])) throw new DomainException('Wybierz główny wariant.');
    $data=[
        'title'=>salesText($input,'title',180,true),'description'=>salesText($input,'description',2500),'notes'=>salesText($input,'notes',2200),
        'warranty'=>($input['warranty_approved']??false)===true?salesText($input,'warranty',1500):'',
        'customer'=>$customer,'company'=>$settings['company'],'payments'=>$payment,'schedule'=>$schedule,
        'quote_id'=>$inquiry?:null,'client_id'=>$client?:null,'files'=>$files,'primary'=>$primary,
        'internal_notes'=>salesText($input,'internal_notes',2200),
    ];
    return $data+$calculated;
}

function salesSaveOffer(PDO $db,array $input,array $settings,int $actor): array
{
    $snapshot=salesOfferInput($db,$input,$settings,$actor);
    $id=salesId($input['id']??null);
    $action=($input['publish']??false)===true?'ready':'draft';
    if ($action==='ready') foreach ($snapshot['variants'] as $variant) {
        if (!$variant['lines']) throw new DomainException('Dodaj pozycje w każdym wariancie, aby zapisać gotową wersję.');
    }
    return salesAtomic($db,static function()use($db,$id,$snapshot,$input,$settings,$actor,$action): array {
        if ($snapshot['client_id']&&erpMigrated($db)) {
            $client=crmCanonicalClient($db,(int)$snapshot['client_id'],true);
            if ($client['archived_at']&&(!$id||!salesOne($db,'SELECT id FROM af_sales_offers WHERE id=? AND client_id=?',[$id,$client['id']]))) {
                throw new DomainException('Wybierz aktywną kartę klienta.');
            }
            $snapshot['client_id']=(int)$client['id'];
        }
        if ($id) {
            $offer=salesOne($db,'SELECT * FROM af_sales_offers WHERE id=? FOR UPDATE',[$id]);
            if (!$offer||(int)$offer['revision']!==(int)($input['base']??0)) {
                throw new DomainException('Oferta została zmieniona w innej sesji. Otwórz najnowszą wersję i ponów zmiany.');
            }
            $number=$offer['number'];
            $revision=(int)$offer['revision']+1;
        } else {
            $number=salesNextNumber($db,$settings['numbering']);
            salesQuery($db,'INSERT INTO af_sales_offers(number,quote_id,client_id,title,created_at,updated_at) VALUES(?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',
                [$number,$snapshot['quote_id'],$snapshot['client_id'],$snapshot['title']]);
            $id=(int)$db->lastInsertId();
            $revision=1;
        }
        $files=[];
        foreach ($snapshot['files'] as $fileId) {
            $file=salesOne($db,'SELECT * FROM af_sales_files WHERE id=? FOR UPDATE',[$fileId]);
            if ((int)$file['offer_id']===$id) {
                $files[]=$fileId;
            } elseif ($file['offer_id']===null&&(int)$file['owner_id']===$actor) {
                salesQuery($db,'UPDATE af_sales_files SET offer_id=? WHERE id=?',[$id,$fileId]);
                $files[]=$fileId;
            } elseif ((int)$file['offer_id']===salesId($input['copy_id']??null)) {
                $files[]=salesStoreFile($db,$file,null,$actor,$file['kind'],$id);
            } else throw new DomainException('Plik został przypisany w innej sesji. Wybierz go ponownie.');
        }
        $snapshot['files']=$files;
        $snapshot['date']=(new DateTimeImmutable('now',new DateTimeZone('Europe/Warsaw')))->format('Y-m-d');
        $snapshot['editor']=array_intersect_key($input,array_flip([
            'title','description','notes','internal_notes','customer','payments','schedule','warranty','warranty_approved','policy','primary','variants','files',
        ]));
        $snapshot['editor']['files']=$files;
        $default=$snapshot['variants'][$snapshot['primary']];
        salesQuery($db,'INSERT INTO af_sales_versions(offer_id,revision,snapshot,actor,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',[$id,$revision,salesJson($snapshot),$actor]);
        salesQuery($db,'UPDATE af_sales_offers SET quote_id=?,client_id=?,title=?,status=?,revision=?,selected_variant=?,net_cents=?,cost_cents=?,updated_at=UTC_TIMESTAMP() WHERE id=?',
            [$snapshot['quote_id'],$snapshot['client_id'],$snapshot['title'],$action,$revision,$snapshot['primary'],$default['net'],$default['cost'],$id]);
        salesEvent($db,'offer',$id,$revision===1?'offer_created':'offer_revision',$actor,['revision'=>$revision,'status'=>SALES_OFFER_STATES[$action]]);
        if ($snapshot['quote_id']&&$action==='ready') salesInquiryStatus($db,$snapshot['quote_id'],'prepared',$actor);
        return ['id'=>$id,'number'=>$number,'revision'=>$revision];
    });
}

function salesVersion(PDO $db,int $id,int $revision=0): ?array
{
    $row=salesOne($db,'SELECT o.*,v.revision AS stored_revision,v.snapshot FROM af_sales_offers o JOIN af_sales_versions v ON v.offer_id=o.id
        AND v.revision=IF(?=0,o.revision,?) WHERE o.id=?',[$revision,$revision,$id]);
    if ($row) $row['snapshot']=salesReadJson($row['snapshot']);
    return $row;
}

function salesPublicOffer(array $row): array
{
    $snapshot=$row['snapshot'];
    $public=array_intersect_key($snapshot,array_flip(['title','description','notes','warranty','customer','company','payments','schedule','files','primary','date']));
    $public['variants']=array_map('salesPublicVariant',$snapshot['variants']);
    return $public+['number'=>$row['number'],'revision'=>(int)$row['stored_revision']];
}

function salesOfferStatus(PDO $db,array $row,string $status,int $variant,?int $actor): void
{
    $facts=$row['snapshot']['variants'][$variant]??null;
    if (!$facts) throw new DomainException('Wybierz wariant dostępny w tej wersji.');
    $updated=salesQuery($db,'UPDATE af_sales_offers SET status=?,selected_variant=?,net_cents=?,cost_cents=?,updated_at=UTC_TIMESTAMP() WHERE id=? AND revision=?',
        [$status,$variant,$facts['net'],$facts['cost'],$row['id'],$row['stored_revision']]);
    if ($updated->rowCount()>0) {
        salesEvent($db,'offer',(int)$row['id'],'offer_status',$actor,['status'=>SALES_OFFER_STATES[$status],'revision'=>(int)$row['stored_revision'],'variant'=>$facts['name']]);
        $state=['ready'=>'prepared','sent'=>'sent','negotiation'=>'negotiation','accepted'=>'accepted','rejected'=>'rejected','closed'=>'closed'][$status]??null;
        if ($row['quote_id']&&$state) salesInquiryStatus($db,(int)$row['quote_id'],$state,$actor);
    }
}
