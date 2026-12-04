<?php
declare(strict_types=1);

function salesDefaultMailTemplates(): array
{
    return [
        'offer'=>['subject'=>'AutoFence · oferta {NUMER}','body'=>"Dzień dobry,\n\nprzesyłamy ofertę {NUMER} dotyczącą inwestycji „{TYTUL}”.\n{LINK}\n\nPozdrawiamy,\nAutoFence"],
        'inquiry'=>['subject'=>'AutoFence · nowe zapytanie {NUMER}','body'=>"Zapisano nowe zapytanie {NUMER}. Szczegóły są dostępne po zalogowaniu.\n\n{PANEL}"],
        'reply'=>['subject'=>'AutoFence · odpowiedź na ofertę {NUMER}','body'=>"Klient przesłał odpowiedź dotyczącą oferty {NUMER}.\n\n{PANEL}"],
    ];
}

function salesSmtpConfiguration(array $config): array
{
    $file=$config['sales_smtp_file']??__DIR__.'/../../config/smtp.local.php';
    $stored=is_file($file)?require $file:[];
    return (is_array($stored)?$stored:[])+[
        'host'=>'','port'=>'587','security'=>'tls','username'=>'','password'=>'','from'=>'','from_name'=>'AutoFence',
        'notifications'=>'','notify_inquiry'=>false,'notify_reply'=>false,
    ];
}

function salesSaveSmtp(array $config,array $post): void
{
    $existing=salesSmtpConfiguration($config);
    $host=salesText($post,'host',253);
    $port=salesId($post['port']??null);
    if ($host!==''&&(!preg_match('/\A[a-z0-9][a-z0-9.-]*\z/iD',$host)||$port<1||$port>65535)) throw new DomainException('Wpisz prawidłowy host i port SMTP.');
    $security=salesChoice($post,'security',['tls'=>1,'ssl'=>1,'none'=>1]);
    if ($host!==''&&$config['quote_demo']&&!in_array($host,['127.0.0.1','localhost'],true)) throw new DomainException('Podgląd demonstracyjny obsługuje wyłącznie lokalny serwer SMTP.');
    if ($host!==''&&!$config['quote_demo']&&$security==='none') throw new DomainException('Wybierz szyfrowane połączenie TLS albo SMTPS.');
    $password=setupText($post,'password');
    if (strlen($password)>512||preg_match('/[\x00-\x1f\x7f]/',$password)) throw new DomainException('Sprawdź długość i znaki hasła SMTP.');
    $new=[
        'host'=>$host,'port'=>(string)($port?:587),'security'=>$security,'username'=>salesText($post,'username',254),
        'password'=>($post['clear_password']??'')==='1'?'':($password!==''?$password:$existing['password']),
        'from'=>salesEmail($post,'from',$host!==''),'from_name'=>salesText($post,'from_name',90,true),
        'notifications'=>salesEmail($post,'notifications'),
        'notify_inquiry'=>($post['notify_inquiry']??'')==='1','notify_reply'=>($post['notify_reply']??'')==='1',
    ];
    $file=$config['sales_smtp_file']??__DIR__.'/../../config/smtp.local.php';
    $temp=tempnam(dirname($file),'af-smtp-');
    if ($temp===false||realpath(dirname($temp))!==realpath(dirname($file))) {
        if (is_string($temp)) unlink($temp);
        throw new RuntimeException('Nie można zapisać ustawień SMTP.');
    }
    try {
        chmod($temp,0600);
        if (file_put_contents($temp,"<?php\nreturn ".var_export($new,true).";\n")===false||!rename($temp,$file)) {
            throw new RuntimeException('Nie zapisano ustawień SMTP.');
        }
    } finally { if (is_file($temp)) unlink($temp); }
}

function salesMailer(array $config): \PHPMailer\PHPMailer\PHPMailer
{
    require_once __DIR__.'/../vendor/phpmailer/src/Exception.php';
    require_once __DIR__.'/../vendor/phpmailer/src/SMTP.php';
    require_once __DIR__.'/../vendor/phpmailer/src/PHPMailer.php';
    $options=salesSmtpConfiguration($config);
    if ($options['host']===''||!filter_var($options['from'],FILTER_VALIDATE_EMAIL)) throw new DomainException('Uzupełnij konfigurację SMTP.');
    if ($config['quote_demo']&&!in_array($options['host'],['127.0.0.1','localhost'],true)) throw new DomainException('Podgląd próbny wysyła wiadomości do lokalnego serwera testowego.');
    if (!$config['quote_demo']&&!in_array($options['security'],['tls','ssl'],true)) throw new DomainException('Wymagane szyfrowanie SMTP.');
    $mail=new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();$mail->CharSet='UTF-8';
    $mail->Host=$options['host'];$mail->Port=(int)$options['port'];
    $mail->SMTPAutoTLS=false;$mail->SMTPSecure=$options['security']==='none'?'':$options['security'];
    $mail->SMTPAuth=$options['username']!=='';$mail->Username=$options['username'];$mail->Password=$options['password'];
    $mail->Timeout=5;$mail->getSMTPInstance()->Timelimit=7;
    $mail->setFrom($options['from'],$options['from_name']);
    return $mail;
}

function salesMailError(Throwable $error,array $config): string
{
    $text=$error->getMessage();
    $password=salesSmtpConfiguration($config)['password'];
    if ($password!=='') $text=str_replace($password,'[ukryte]',$text);
    $text=preg_replace('/[\r\n\x00-\x1f]+/',' ',$text)??'';
    preg_match('/\A.{0,220}/su',$text,$match);
    return $match[0]??'Błąd połączenia SMTP.';
}

function salesQueueMail(PDO $db,string $event,string $recipient,string $subject,string $body,?array $offer=null,string $document='',?int $link=null): int
{
    salesQuery($db,'INSERT INTO af_sales_outbox(event_key,recipient,subject,body,offer_id,revision,document_type,link_id,created_at,updated_at)
        VALUES(?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',
        [$event,$recipient,$subject,$body,$offer['id']??null,$offer['stored_revision']??null,$document,$link]);
    return (int)$db->lastInsertId();
}

function salesNotification(PDO $db,array $config,string $type,array $values): ?int
{
    $smtp=salesSmtpConfiguration($config);
    if (!$smtp['notify_'.$type]||$smtp['host']===''||$smtp['notifications']==='') return null;
    $template=salesSettings($db)['mail_templates'][$type];
    $subject=str_replace(["\r","\n"],' ',strtr($template['subject'],$values));
    return salesQueueMail($db,$type,$smtp['notifications'],$subject,strtr($template['body'],$values));
}

function salesSendMail(PDO $db,array $config,int $id,string $url=''): ?string
{
    $claim=salesQuery($db,"UPDATE af_sales_outbox SET status='sending',attempts=attempts+1,updated_at=UTC_TIMESTAMP()
        WHERE id=? AND (status IN ('queued','failed') OR (status='sending' AND updated_at < UTC_TIMESTAMP() - INTERVAL 10 MINUTE))",[$id]);
    if ($claim->rowCount()!==1) return 'Wiadomość została już wysłana lub jest w trakcie wysyłania.';
    $row=salesOne($db,'SELECT * FROM af_sales_outbox WHERE id=?',[$id]);
    $deliveryError='';
    try {
        $mailer=salesMailer($config);
        $mailer->addAddress($row['recipient']);
        $mailer->Subject=$row['subject'];
        if ($row['link_id']!==null&&$url==='') throw new DomainException('Ten link wymaga wygenerowania nowego tokenu przed wysyłką.');
        $mailer->Body=str_replace('{LINK}',$url===''?'':'Prywatna oferta: '.$url,$row['body']);
        if ($row['document_type']!=='') {
            require_once __DIR__.'/documents.php';
            $offer=salesVersion($db,(int)$row['offer_id'],(int)$row['revision']);
            if (!$offer||!isset(SALES_CUSTOMER_DOCUMENTS[$row['document_type']])) throw new DomainException('Brak publicznego dokumentu w tej wersji.');
            $pdf=salesGenerateOfferPdf($db,salesPublicOffer($offer),$row['document_type']);
            if (strlen($pdf)>11000000) throw new DomainException('PDF przekracza 11 MB. Zmniejsz zdjęcia lub wyślij prywatny link.');
            $mailer->addStringAttachment($pdf,'AutoFence-oferta.pdf','base64','application/pdf');
        }
        $mailer->send();
    } catch (Throwable $e) { $deliveryError=salesMailError($e,$config); }
    salesQuery($db,'UPDATE af_sales_outbox SET status=?,error_text=?,updated_at=UTC_TIMESTAMP() WHERE id=?',
        [$deliveryError===''?'sent':'failed',$deliveryError,$id]);
    if ($row['offer_id']!==null) {
        $offer=salesVersion($db,(int)$row['offer_id'],(int)$row['revision']);
        if ($offer) {
            salesEvent($db,'offer',(int)$offer['id'],$deliveryError===''?'mail_sent':'mail_failed',null,['revision'=>(int)$offer['stored_revision']]);
            if ($deliveryError===''&&in_array($offer['status'],['draft','ready','sent'],true)) salesOfferStatus($db,$offer,'sent',(int)$offer['snapshot']['primary'],null);
        }
    }
    return $deliveryError?:null;
}

function salesDeliverAfterResponse(PDO $db,array $config,?int $id): void
{
    if (!$id) return;
    register_shutdown_function(static function()use($db,$config,$id): void {
        if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        try { salesSendMail($db,$config,$id); }
        catch (Throwable $e) { error_log('AutoFence: status powiadomienia SMTP jest nieznany.'); }
    });
}
