<?php
declare(strict_types=1);

const SALES_MODULES=[
    'dashboard'=>'Dashboard','zapytania'=>'Zapytania','oferty'=>'Oferty','klienci'=>'Klienci','rms'=>'Kosztorysy RMS',
    'produkcja'=>'Kalkulator produkcji','cenniki'=>'Cenniki','szablony'=>'Szablony dokumentów','sprzedaz-ustawienia'=>'Ustawienia',
];
const SALES_NAV=[
    'dashboard'=>'Dashboard','zapytania'=>'Zapytania','oferty'=>'Oferty','klienci'=>'Klienci','rms'=>'Kosztorysy RMS',
    'produkcja'=>'Kalkulator produkcji','produkty'=>'Produkty','cenniki'=>'Cenniki','szablony'=>'Szablony dokumentów',
    'galerie'=>'Media','sprzedaz-ustawienia'=>'Ustawienia',
];

function salesUrl(string $module,array $query=[]): string
{
    return '/administracja?'.http_build_query(['modul'=>$module]+$query);
}

function salesFlash(string $message,string $url,array $data=[]): void
{
    $_SESSION['sales_flash']=['message'=>$message]+$data;
    header('Location: '.$url,true,303);
}

function salesApi(array $data,int $code=200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo salesJson($data);
}

function salesFilter(string $key='q'): string
{
    $value=$_GET[$key]??'';
    return is_string($value)&&strlen($value)<=180&&preg_match('/\A[^\x00-\x1f]*\z/u',$value)?trim($value):'';
}

function salesSearch(string $needle): string
{
    return '%'.strtr($needle,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
}

function salesTablePage(string $base): array
{
    $page=min(10000,salesId($_GET['strona']??null)?:1);
    return [$base.' LIMIT 41 OFFSET '.(($page-1)*40),$page];
}

function salesWizardCustomer(?array $inquiry,?array $client): array
{
    if ($client) return array_intersect_key($client,array_diff_key(SALES_CLIENT_FIELDS,['notes'=>true]));
    if (!$inquiry) return [];
    return ['name'=>$inquiry['full_name'],'email'=>$inquiry['email'],'phone'=>$inquiry['phone'],'site_address'=>$inquiry['locality']];
}

function salesDashboard(PDO $db): array
{
    $new=(int)$db->query("SELECT COUNT(*) FROM quote_requests q LEFT JOIN af_sales_requests s ON s.quote_id=q.id WHERE COALESCE(s.status,'new')='new'")->fetchColumn();
    $states=[];
    foreach ($db->query('SELECT status,COUNT(*) n,COALESCE(SUM(net_cents),0) net,COALESCE(SUM(cost_cents),0) cost FROM af_sales_offers GROUP BY status') as $row) {
        $states[$row['status']]=array_map('intval',array_intersect_key($row,['n'=>1,'net'=>1,'cost'=>1]));
    }
    $open=$accepted=$profit=$revenue=$offers=0;
    foreach ($states as $state=>$facts) {
        $offers+=$facts['n'];
        if (in_array($state,['ready','sent','negotiation','interest'],true)) $open+=$facts['net'];
        if (in_array($state,['accepted','closed'],true)) $accepted+=$facts['net'];
        if (!in_array($state,['draft','rejected'],true)) {
            $profit+=$facts['net']-$facts['cost'];
            $revenue+=$facts['net'];
        }
    }
    $events=$db->query("SELECT e.*,o.number, q.reference FROM af_sales_events e
        LEFT JOIN af_sales_offers o ON e.entity='offer' AND o.id=e.entity_id
        LEFT JOIN quote_requests q ON e.entity='inquiry' AND q.id=e.entity_id ORDER BY e.id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    return compact('new','open','accepted','profit','revenue','offers','states','events');
}

function salesEventName(string $key): string
{
    return [
        'offer_created'=>'Utworzono ofertę','offer_revision'=>'Zapisano nową wersję','offer_status'=>'Zmieniono status oferty',
        'link_created'=>'Utworzono prywatny link','link_revoked'=>'Unieważniono prywatny link','client_reply'=>'Odpowiedź klienta',
        'inquiry_created'=>'Nowe zapytanie','inquiry_updated'=>'Zapisano zapytanie','inquiry_status'=>'Zmieniono status zapytania',
        'crm_stage'=>'Zmieniono etap lejka','crm_deal_saved'=>'Zaktualizowano kartę lejka',
        'client_contact'=>'Zapisano kontakt','client_site'=>'Dodano adres inwestycji','client_site_delete'=>'Usunięto adres inwestycji',
        'client_tags'=>'Zaktualizowano tagi','crm_client_archived'=>'Zarchiwizowano kartę','crm_client_restored'=>'Przywrócono kartę',
        'crm_client_merged'=>'Scalono karty','crm_task_saved'=>'Zapisano zadanie','crm_task_completed'=>'Zakończono zadanie',
        'crm_task_repeated'=>'Utworzono następną instancję zadania',
        'erp_calendar_saved'=>'Zapisano termin','erp_calendar_cancelled'=>'Odwołano termin',
        'erp_employee_saved'=>'Zapisano pracownika','erp_crew_saved'=>'Zapisano ekipę','erp_measurement_saved'=>'Zapisano pomiar',
        'erp_job_created'=>'Utworzono realizację','erp_job_saved'=>'Zaktualizowano realizację','erp_job_log'=>'Dodano wpis wykonawczy',
        'erp_stock_saved'=>'Zapisano materiał','erp_stock_move'=>'Zapisano ruch magazynowy','erp_requirement_saved'=>'Zapisano zapotrzebowanie',
        'erp_workshop_created'=>'Utworzono zlecenie produkcyjne','erp_workshop_stage'=>'Zmieniono etap produkcji',
        'erp_supplier_saved'=>'Zapisano dostawcę','erp_supplier_price'=>'Zapisano cenę dostawcy',
        'erp_purchase_created'=>'Utworzono zamówienie','erp_purchase_updated'=>'Zaktualizowano zamówienie',
        'erp_finance_saved'=>'Zapisano wpis rozliczeniowy','erp_finance_void'=>'Wycofano wpis rozliczeniowy',
        'erp_doc_saved'=>'Zapisano ustawienia dokumentu',
        'erp_customer_link_created'=>'Utworzono prywatny dostęp do realizacji','customer_revoke'=>'Unieważniono dostęp',
        'customer_share'=>'Zmieniono udostępnienie pliku','erp_customer_question'=>'Pytanie ze strefy klienta',
        'customer_answer'=>'Przekazano odpowiedź klientowi','erp_customer_service'=>'Zgłoszenie ze strefy klienta',
        'erp_service_saved'=>'Zapisano zgłoszenie serwisowe','erp_repair_saved'=>'Zapisano naprawę',
        'erp_access_saved'=>'Zmieniono uprawnienia','erp_reset_issued'=>'Utworzono link resetowania',
        'erp_password_reset'=>'Zmieniono hasło przez link','erp_account_security'=>'Zmieniono zabezpieczenia konta',
        'erp_tender_saved'=>'Zapisano postępowanie','erp_tender_job'=>'Utworzono realizację przetargu','client_saved'=>'Zapisano kartę klienta','mail_sent'=>'Wysłano wiadomość','mail_failed'=>'Błąd wysyłki',
        'worksheet_saved'=>'Zapisano kosztorys','rate_saved'=>'Zapisano cenę','template_saved'=>'Zapisano szablon',
        'settings_saved'=>'Zapisano ustawienia','smtp_saved'=>'Zapisano konfigurację SMTP','smtp_test'=>'Test SMTP','report_export'=>'Wyeksportowano dane',
    ][$key]??$key;
}

function salesListRows(PDOStatement $stmt,?Closure $decorate=null): iterable
{
    while ($row=$stmt->fetch(PDO::FETCH_ASSOC)) yield $decorate?$decorate($row):$row;
}

function salesDataset(PDO $db,string $dataset): array
{
    return match ($dataset) {
        'zapytania'=>[
            salesListRows($db->query("SELECT q.reference,q.created_at,q.full_name,q.email,q.phone,q.locality,q.project_type,q.message,q.total_cents,
                COALESCE(s.status,'new') AS status,s.source,s.source_detail,s.notes,q.configuration_json
                FROM quote_requests q LEFT JOIN af_sales_requests s ON s.quote_id=q.id ORDER BY q.id DESC"),static function(array $row): array {
                $row['source']??=salesLegacySource(catalogData($row['configuration_json']),$row['message']);
                unset($row['configuration_json']);
                return $row;
            }),
            ['Numer','Data UTC','Klient','E-mail','Telefon','Miejscowość','Rodzaj','Zakres','Brutto [gr]','Status','Źródło','Szczegóły','Notatki'],
        ],
        'klienci'=>[salesListRows($db->query('SELECT id,kind,name,company,nip,email,phone,address,site_address,notes FROM af_sales_clients ORDER BY id DESC')),
            ['ID','Typ','Osoba','Firma','NIP','E-mail','Telefon','Adres','Inwestycja','Notatki']],
        'oferty'=>[salesListRows($db->query('SELECT number,revision,title,status,net_cents,cost_cents,CAST(net_cents AS SIGNED)-CAST(cost_cents AS SIGNED) AS profit,created_at FROM af_sales_offers ORDER BY id DESC')),
            ['Numer','Wersja','Nazwa','Status','Netto [gr]','Koszt [gr]','Zysk [gr]','Data UTC']],
        default=>throw new DomainException('Wybierz zakres eksportu.'),
    };
}

function salesExportDataset(PDO $db,string $dataset,string $format,int $actor): void
{
    salesEvent($db,'settings',0,'report_export',$actor,['scope'=>$dataset,'format'=>$format]);
    [$rows,$columns]=salesDataset($db,$dataset);
    if ($format==='csv') { salesCsv('autofence-'.$dataset,$columns,$rows);return; }
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="autofence-'.$dataset.'.json"');
    echo '[';$separator='';
    foreach ($rows as $row) { echo $separator,salesJson($row);$separator=','; }
    echo ']';
}

function salesAdminDocument(PDO $db,string $module,int $id,string $format,array $query,int $actor): void
{
    $revision=salesId($query['rewizja']??null);
    $mode=is_string($query['tryb']??null)?$query['tryb']:'detail';
    $type=is_string($query['szablon']??null)?$query['szablon']:'standard';
    if ($module==='oferty') {
        $offer=salesVersion($db,$id,$revision);
        if (!$offer) throw new DomainException('Nie znaleziono wersji oferty.');
        $title=$offer['title'];$result=$offer['snapshot'];$name='autofence-'.$offer['number'].'-v'.$offer['stored_revision'];
        if ($format==='pdf'&&isset(SALES_CUSTOMER_DOCUMENTS[$type])) {
            salesPdfDownload(salesGenerateOfferPdf($db,salesPublicOffer($offer),$type),$name.'-'.$type);
            return;
        }
    } else {
        $row=salesWorksheet($db,$id,$module==='rms'?'rms':'production');
        if (!$row) throw new DomainException('Nie znaleziono zapisanego kosztorysu.');
        $title=$row['title'];$result=$row['result'];$name='autofence-'.$module.'-'.$id;
    }
    salesEvent($db,$module==='oferty'?'offer':$module,$id,'report_export',$actor,['format'=>$format,'type'=>$type]);
    if ($format==='json') {salesJsonDownload(str_replace('/','-',$name),$result);return;}
    $allowedInternal=$module==='produkcja'?['production']:['detailed','rms','materials'];
    if ($format==='pdf'&&in_array($type,$allowedInternal,true)) {
        salesPdfDownload(salesInternalPdf($title,$result,$type,$mode),$name.'-'.$type);
        return;
    }
    if ($format!=='csv') throw new DomainException('Wybierz dostępny rodzaj dokumentu.');
    $rows=[];
    if ($module==='produkcja') {
        foreach ($result['profiles'] as $profile) foreach ($profile['bars'] as $i=>$bar) foreach ($bar['cuts'] as $cut) {
            $rows[]=[$profile['dimensions'],$i+1,$cut['name'],$cut['length']/10,$bar['remaining']/10,$profile['stock']/10];
        }
        salesCsv('autofence-plan-ciecia',['Przekrój','Odcinek','Detal','Długość mm','Resztka mm','Odcinek handlowy mm'],$rows);
        return;
    }
    if ($module==='oferty') $variants=$result['variants'];else $variants=[$result];
    $resource=['material'=>'M','labor'=>'R','equipment'=>'S'][$type]??null;
    foreach ($variants as $variant) {
        if ($resource) {
            foreach (salesRmsRows($variant['rms']??salesRmsTotals($variant['lines']),$resource) as $row) $rows[]=[$variant['name'],...$row];
            // Direct costs and standard imports are recorded separately from RMS norms.
            foreach ($variant['lines'] as $row) {
                $direct=$row['direct_costs'][$type]??0;
                if ($direct>0||($row['resource']??'')===$type) {
                    $rows[]=[$variant['name'],$resource,$row['name'],salesQuantity($row['quantity']).' '.$row['unit'],'',$direct?money($direct):''];
                }
            }
            continue;
        }
        foreach ($variant['lines'] as $line) $rows[]=[$variant['name'],$line['sku'],$line['name'],salesQuantity($line['quantity']),$line['unit'],
            ...array_map('salesPrice',$line['costs']),salesPrice($line['net']),salesPrice($line['vat']),salesPrice($line['gross']),salesPrice($line['profit'])];
    }
    $columns=$resource?['Wariant','RMS','Zasób','Ilość','Stawka','Wartość']:
        ['Wariant','SKU','Pozycja','Ilość','Jednostka',...array_values(SALES_COSTS),'Pośrednie','Netto','VAT','Brutto','Zysk'];
    salesCsv('autofence-zestawienie',$columns,$rows);
}

function salesUploadVisual(PDO $db,array $post,array $files,int $actor): array
{
    $kind=salesChoice($post,'kind',SALES_VISUALS);
    $uploaded=salesReadUploads($files['visual']??[],false);
    if (!$uploaded) throw new DomainException('Wybierz plik graficzny.');
    foreach ($uploaded as &$image) {
        if (!function_exists('imagecreatefromstring')) break;
        $resource=@imagecreatefromstring($image['content']);
        if (!$resource) throw new DomainException('Jeden z obrazów jest uszkodzony.');
        $size=max(imagesx($resource),imagesy($resource));
        if ($size>2000) {
            $ratio=2000/$size;
            $resource=imagescale($resource,max(1,(int)round(imagesx($resource)*$ratio)),max(1,(int)round(imagesy($resource)*$ratio)));
        }
        if (!$resource) throw new RuntimeException('Nie można zmniejszyć rozmiaru obrazu.');
        $canvas=imagecreatetruecolor(imagesx($resource),imagesy($resource));
        if (!$canvas) throw new RuntimeException('Nie można przygotować obrazu.');
        imagefill($canvas,0,0,imagecolorallocate($canvas,255,255,255));
        imagecopy($canvas,$resource,0,0,0,0,imagesx($resource),imagesy($resource));
        ob_start();imagejpeg($canvas,null,89);$contents=ob_get_clean();
        if (!is_string($contents)||$contents==='') throw new RuntimeException('Nie można zapisać obrazu.');
        $image['content']=$contents;
        $image['mime']='image/jpeg';
        $image['label']=preg_replace('/\.(?:jpeg|jpg|webp|png)\z/i','.jpg',$image['label'])??$image['label'];
    }
    unset($image);
    if ($kind==='render'&&($post['label']??'')!=='') $uploaded[0]['label']=salesText($post,'label',130,true);
    $ids=salesAtomic($db,static function()use($db,$uploaded,$kind,$actor): array {
        return array_map(static fn(array $file)=>salesStoreFile($db,$file,null,$actor,$kind),$uploaded);
    });
    return ['visuals'=>salesVisualMetadata($db,$ids)];
}

function salesRasterVisual(PDO $db,array $post,array $files,int $actor): array
{
    $id=salesId($post['id']??null);
    $images=salesReadUploads($files['visual']??[],false);
    if (!$id||count($images)!==1||$images[0]['mime']!=='image/jpeg') throw new DomainException('Brak podglądu JPEG.');
    $image=$images[0];
    $updated=salesQuery($db,"UPDATE af_sales_files SET content=?,mime='image/jpeg',label=REPLACE(label,'.svg','.jpg') WHERE id=? AND owner_id=? AND offer_id IS NULL AND mime='image/svg+xml'",
        [$image['content'],$id,$actor]);
    if (!$updated->rowCount()) throw new DomainException('Rysunek został już zapisany.');
    return ['visuals'=>salesVisualMetadata($db,[$id])];
}

function salesAdminJson(PDO $db,array $config,array $pricing,int $actor,string $action): array
{
    $input=salesReadJson($_POST['data']??'{}',1300000);
    $settings=salesSettings($db);
    return match($action) {
        'calculate'=>salesCalculate($input),
        'offer-save'=>salesSaveOffer($db,$input,$settings,$actor),
        'worksheet-calculate'=>salesWorksheetCalculate(salesChoice($_POST,'kind',['rms'=>1,'production'=>1]),$input),
        'worksheet-save'=>salesSaveWorksheet($db,salesChoice($_POST,'kind',['rms'=>1,'production'=>1]),$input,$actor),
        'profiles'=>['profiles'=>salesProductionProfiles($input)],
        'import-catalog'=>salesCatalogImport($db,$pricing,$input),
        'import-project'=>salesImportProject($db,$pricing,array_diff_key($input,['estimate_details'=>true]),$actor),
        'import-inquiry'=>salesImportProject($db,$pricing,salesInquiry($db,salesId($input['id']??null))['configuration']??[],$actor),
        'import-worksheet'=>salesImportWorksheet($db,$input),
        'import-template'=>salesTemplate($db,catalogKey($input['key']??'')),
        'import-customer'=>['customer'=>salesWizardCustomer(null,salesOne($db,'SELECT * FROM af_sales_clients WHERE id=?',[salesId($input['id']??null)])
            ??throw new DomainException('Nie znaleziono klienta.'))],
        'visual-upload'=>salesUploadVisual($db,$_POST,$_FILES,$actor),
        'visual-raster'=>salesRasterVisual($db,$_POST,$_FILES,$actor),
        default=>throw new DomainException('Wybierz obsługiwaną czynność.'),
    };
}

function salesAdminAction(PDO $db,array $config,int $actor,string $module,string $action): void
{
    $id=salesId($_POST['id']??null);
    $version=salesId($_POST['version']??null);
    $view=salesUrl($module,$id?['id'=>$id]:[]);
    if (in_array($action,['offer-state','link-create','link-revoke','offer-send'],true)) {
        $offer=salesVersion($db,$id,$version);
        if (!$offer) throw new DomainException('Nie znaleziono oferty.');
        $view=salesUrl('oferty',['id'=>$id,'rewizja'=>$offer['stored_revision']]);
    }
    switch ($action) {
        case 'inquiry-save':
            salesSetInquiry($db,$id,salesChoice($_POST,'status',SALES_INQUIRY_STATES),salesId($_POST['client_id']??null)?:null,salesText($_POST,'notes',3500),$actor);
            salesFlash('Zapisano zapytanie.',$view);
            break;
        case 'inquiry-create':
            $id=salesManualInquiry($db,$_POST,$_FILES['attachments']??[],$actor);
            salesFlash('Dodano zapytanie.',salesUrl('zapytania',['id'=>$id]));
            break;
        case 'client-save':
            $id=salesSaveClient($db,$_POST,$actor);
            $inquiry=salesId($_POST['quote_id']??null);
            if ($inquiry&&($row=salesInquiry($db,$inquiry))) salesSetInquiry($db,$inquiry,$row['status'],$id,$row['notes']??'',$actor);
            salesFlash('Zapisano kartę klienta.',salesUrl('klienci',['id'=>$id]));
            break;
        case 'offer-state':
            $state=salesChoice($_POST,'status',SALES_OFFER_STATES);
            $variant=filter_var($_POST['variant']??null,FILTER_VALIDATE_INT);
            if ($variant===false||(int)$offer['stored_revision']!==(int)$offer['revision']) throw new DomainException('Wybierz wariant z najnowszej wersji.');
            salesAtomic($db,static fn()=>salesOfferStatus($db,$offer,$state,$variant,$actor));
            salesFlash('Zapisano status oferty.',$view);
            break;
        case 'link-create':
            $expires=salesExpiry($_POST['expires']??null);
            $link=salesAtomic($db,static fn()=>salesLink($db,$offer,$expires,$actor));
            salesFlash('Utworzono prywatny link. Skopiuj go teraz.',$view,['link'=>$link['path']]);
            break;
        case 'link-revoke':
            $link=salesId($_POST['link_id']??null);
            salesAtomic($db,static function()use($db,$link,$id,$actor): void {
                $result=salesQuery($db,'UPDATE af_sales_links SET revoked_at=UTC_TIMESTAMP() WHERE id=? AND offer_id=? AND revoked_at IS NULL',[$link,$id]);
                if ($result->rowCount()) salesEvent($db,'offer',$id,'link_revoked',$actor,['link_id'=>$link]);
            });
            salesFlash('Unieważniono link.',$view);
            break;
        case 'offer-send':
            $type=salesChoice($_POST,'document',[''=>1]+SALES_CUSTOMER_DOCUMENTS);
            $withLink=($_POST['with_link']??'')==='1';
            if ($type===''&&!$withLink) throw new DomainException('Wybierz PDF lub prywatny link.');
            foreach ($offer['snapshot']['variants'] as $variant) if (!$variant['lines']) throw new DomainException('Uzupełnij wszystkie warianty przed wysyłką.');
            $recipient=salesEmail($offer['snapshot']['customer'],'email',true);
            salesMailer($config);
            $template=salesSettings($db)['mail_templates']['offer'];
            $vars=['{NUMER}'=>$offer['number'],'{TYTUL}'=>$offer['title']];
            $subject=str_replace(["\r","\n"],' ',strtr($template['subject'],$vars));
            $body=strtr($template['body'],$vars);
            if ($withLink&&!str_contains($body,'{LINK}')) $body.="\n\n{LINK}";
            $expiry=$withLink?salesExpiry($_POST['expires']??null):'';
            [$mail,$url]=salesAtomic($db,static function()use($db,$offer,$actor,$recipient,$subject,$body,$type,$withLink,$expiry,$config): array {
                $link=$withLink?salesLink($db,$offer,$expiry,$actor):null;
                $mail=salesQueueMail($db,'offer',$recipient,$subject,$body,$offer,$type,$link['id']??null);
                return [$mail,$link?rtrim($config['url'],'/').$link['path']:''];
            });
            $error=salesSendMail($db,$config,$mail,$url);
            salesFlash($error?'Błąd wysyłki: '.$error:'Wiadomość została wysłana.',$view,['error'=>(bool)$error]);
            break;
        case 'rate-save-sales':
            salesSaveRates($db,$_POST,$actor);
            salesFlash('Zapisano stawki grupy.',salesUrl('cenniki',['grupa'=>$_POST['group'],'sku'=>$_POST['sku'],'wariant'=>$_POST['variant']??'']).'#stawka');
            break;
        case 'template-save':
            $key=catalogKey($_POST['key']??'',65);
            $label=salesText($_POST,'label',155,true);
            $scope=salesText($_POST,'scope',1500);
            if (!$key) throw new DomainException('Wpisz identyfikator szablonu.');
            $lines=salesReadJson($_POST['lines']??'',200000);
            salesCalculate(['variants'=>[['name'=>$label,'scope'=>$scope,'lines'=>$lines]]]);
            foreach ($lines as &$line) $line['demo']=($_POST['approved']??'')!=='1';
            unset($line);
            salesQuery($db,'INSERT INTO af_sales_templates(template_key,label,contents) VALUES(?,?,?) ON DUPLICATE KEY UPDATE label=VALUES(label),contents=VALUES(contents)',
                [$key,$label,salesJson(['scope'=>$scope,'lines'=>$lines])]);
            salesEvent($db,'settings',0,'template_saved',$actor,['key'=>$key]);
            salesFlash('Zapisano szablon.',salesUrl('szablony',['szablon'=>$key]));
            break;
        case 'sales-settings':
            salesSaveGeneralSettings($db,$_POST,$actor);
            salesFlash('Zapisano ustawienia sprzedaży.',$view);
            break;
        case 'smtp-save':
            salesSaveSmtp($config,$_POST);
            salesEvent($db,'settings',0,'smtp_saved',$actor);
            salesFlash('Zapisano ustawienia SMTP.',$view.'#smtp');
            break;
        case 'smtp-test':
            $mail=salesMailer($config);
            try {
                if (!$mail->smtpConnect()) throw new DomainException('Serwer nie przyjął połączenia SMTP.');
                $mail->smtpClose();
                salesEvent($db,'settings',0,'smtp_test',$actor,['result'=>'Połączenie działa']);
                salesFlash('Połączenie SMTP działa.',$view.'#smtp');
            } catch (Throwable $e) { throw new DomainException(salesMailError($e,$config)); }
            break;
        case 'smtp-send-test':
            $mail=salesQueueMail($db,'test',salesEmail($_POST,'recipient',true),'AutoFence · test SMTP','To wiadomość testowa z panelu AutoFence.');
            $error=salesSendMail($db,$config,$mail);
            salesFlash($error?'Błąd wysyłki: '.$error:'Wysłano wiadomość testową.',$view.'#smtp',['error'=>(bool)$error]);
            break;
        case 'smtp-retry':
            $mail=salesId($_POST['mail_id']??null);
            $record=salesOne($db,'SELECT link_id FROM af_sales_outbox WHERE id=?',[$mail]);
            if (!$record) throw new DomainException('Nie znaleziono wiadomości.');
            if ($record['link_id']) throw new DomainException('Utwórz nową wiadomość z prywatnym linkiem na karcie oferty.');
            $error=salesSendMail($db,$config,$mail);
            salesFlash($error?:'Wysłano wiadomość.',$view.'#smtp',['error'=>(bool)$error]);
            break;
        case 'mail-templates':
            $templates=[];
            foreach (array_keys(salesDefaultMailTemplates()) as $key) {
                $template=is_array($_POST[$key]??null)?$_POST[$key]:[];
                $templates[$key]=['subject'=>salesText($template,'subject',145,true),'body'=>salesText($template,'body',3000,true)];
            }
            salesSet($db,'mail_templates',$templates);
            salesEvent($db,'settings',0,'settings_saved',$actor,['scope'=>'SMTP']);
            salesFlash('Zapisano szablony wiadomości.',$view.'#smtp');
            break;
        default: throw new DomainException('Wybierz obsługiwaną czynność.');
    }
}

function salesSaveGeneralSettings(PDO $db,array $post,int $actor): void
{
    $company=[];
    foreach (SALES_COMPANY as $key=>$label) $company[$key]=$key==='email'?salesEmail($post,'company_email'):salesText($post,'company_'.$key,240);
    $defaults=[];
    foreach (SALES_POLICIES as $key=>$label) $defaults[$key]=salesText($post,'policy_'.$key,10);
    salesPolicy($defaults);
    $units=array_values(array_unique(array_filter(array_map('trim',explode("\n",salesText($post,'units',900))))));
    if (count($units)>30) throw new DomainException('Dodaj maksymalnie 30 własnych jednostek.');
    foreach ($units as $unit) if (!preg_match('/\A[^\p{C}]{1,32}\z/u',$unit)) throw new DomainException('Jednostka może zawierać do 32 znaków.');
    $groups=[];
    foreach (explode("\n",salesText($post,'groups',1800)) as $row) {
        if (trim($row)==='') continue;
        $pair=explode('|',$row,2);
        $key=catalogKey(trim($pair[0]),60);
        if (!$key||empty(trim($pair[1]??''))||strlen($pair[1])>120) throw new DomainException('Wpisz grupy w formacie identyfikator | Nazwa.');
        $groups[$key]=trim($pair[1]);
    }
    salesAtomic($db,static function()use($db,$post,$company,$units,$groups,$defaults,$actor): void {
        salesSet($db,'numbering',salesNumbering($post));
        salesSet($db,'company',$company);salesSet($db,'units',$units);
        salesSet($db,'groups',$groups+['standard'=>'Standard']);salesSet($db,'defaults',$defaults);
        salesEvent($db,'settings',0,'settings_saved',$actor);
    });
}

function salesAdmin(PDO $db,array $config,array $pricing,string $module,string $method,array $versions=[],array $access=[]): array
{
    require_once __DIR__.'/documents.php';
    salesPrivacy();
    $actor=(int)$_SESSION['af_admin'];
    $access=$access?:erpAccount($db,$actor);
    $flash=$_SESSION['sales_flash']??[];unset($_SESSION['sales_flash']);
    if (($flash['link']??null)&&!$config['quote_demo']) $flash['link']=rtrim($config['url'],'/').$flash['link'];
    $error='';
    $json=$method==='POST'&&($_GET['api']??'')==='1';
    $requestedFormat=$_GET['format']??'';
    try {
        if ($method==='POST') {
            $action=setupText($_POST,'action');
            if (!in_array($action,['login','logout','migrate'],true)) {
                setupProtection();
                if (!erpActionRight($access,$module,$action)
                    || ($module==='dokumenty'&&isset($_POST['template'])&&!erpDocumentAllowed($access,setupText($_POST,'template')))) {
                    http_response_code(403);
                    throw new DomainException('Brak uprawnienia do wykonania tej operacji.');
                }
                if (str_starts_with($action,'erp-')) {
                    if ($json || !(erpModuleReady($module,$versions) || ($module==='klienci'&&in_array('1007',$versions,true)))) {
                        throw new DomainException('Ta operacja jest niedostępna w tym module.');
                    }
                    erpDispatch($db,$config,$module,$action,$actor,$access);
                }
                elseif ($json) salesApi(salesAdminJson($db,$config,$pricing,$actor,$action));
                else salesAdminAction($db,$config,$actor,$module,$action);
                return ['responded'=>true];
            }
        }
        if ($module==='serwis'&&$access['role']==='technician'&&($ticketId=salesId($_GET['id']??null))
            && !salesOne($db,'SELECT id FROM af_erp_service WHERE id=? AND owner_id=?',[$ticketId,$actor])) {
            http_response_code(404); return ['responded'=>true];
        }
        if ($module==='dokumenty'&&$requestedFormat==='pdf'&&!erpDocumentAllowed($access,salesFilter('typ'))) {
            http_response_code(403); return ['responded'=>true];
        }
        if ($method!=='POST'&&erpModuleReady($module,$versions)&&erpAdminRead($db,$module,$_GET,$access)) return ['responded'=>true];
        if ($method!=='POST'&&isset($_GET['plik'])) {
            $file=salesOne($db,'SELECT * FROM af_sales_files WHERE id=?',[salesId($_GET['plik'])]);
            $permitted=$file&&(($file['quote_id']&&erpRight($access,'leads'))||($file['offer_id']&&erpRight($access,'offers'))
                ||(!$file['quote_id']&&!$file['offer_id']&&erpRight($access,'offers')&&(int)$file['owner_id']===$actor));
            if (!$permitted) http_response_code(404);
            else salesFileResponse($file,(bool)$file['quote_id']);
            return ['responded'=>true];
        }
        if ($method!=='POST'&&in_array($requestedFormat,['csv','json','pdf'],true)) {
            $id=salesId($_GET['id']??null);
            if ($id&&in_array($module,['oferty','rms','produkcja'],true)) salesAdminDocument($db,$module,$id,$requestedFormat,$_GET,$actor);
            elseif ($id&&$module==='zapytania'&&$requestedFormat==='json') {
                $inquiry=salesInquiry($db,$id);
                if (!$inquiry||!$inquiry['configuration']) throw new DomainException('Brak zapisanego projektu.');
                salesEvent($db,'inquiry',$id,'report_export',$actor,['format'=>'json']);
                $data=array_diff_key($inquiry['configuration'],['estimate_details'=>true]);
                salesJsonDownload('autofence-projekt-'.$inquiry['reference'],$data['planner_project']??$data['catalog_cart']??['fields'=>fenceFields($data)]);
            }
            elseif (!$id&&in_array($requestedFormat,['csv','json'],true)) salesExportDataset($db,$module,$requestedFormat,$actor);
            else throw new DomainException('Wybierz dostępny zakres eksportu.');
            return ['responded'=>true];
        }
    } catch (DomainException $e) {
        if (http_response_code()<400) http_response_code(422);
        $error=$e->getMessage();
    } catch (Throwable $e) {
        if (http_response_code()<400) http_response_code(503);
        error_log('AutoFence sales admin: '.get_class($e).' '.$e->getCode().' '.$e->getFile().':'.$e->getLine());
        $error=http_response_code()===403?'Sesja formularza wygasła. Odśwież panel.':'Operacja się nie powiodła. Sprawdź dostęp do bazy i konfigurację hostingu.';
    }
    if ($json) { salesApi(['error'=>$error?:'Nieznana czynność.'],http_response_code()>=400?http_response_code():400);return ['responded'=>true]; }
    return ['responded'=>false,'db'=>$db,'module'=>$module,'flash'=>$flash,'error'=>$error,'id'=>salesId($_GET['id']??null),'settings'=>salesSettings($db),'versions'=>$versions,'actor'=>$actor,'access'=>$access];
}
