<?php
declare(strict_types=1);

function salesPrivacy(): void
{
    header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
    header('Cache-Control: private, no-store, max-age=0');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

function salesExpiry(mixed $value): string
{
    if (!is_string($value)||!preg_match('/\A20\d\d-\d\d-\d\dT\d\d:\d\d\z/D',$value)) throw new DomainException('Ustaw termin wygaśnięcia linku.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('Europe/Warsaw'));
    if (!$date||$date->format('Y-m-d\TH:i')!==$value||$date->getTimestamp()<=time()||$date->getTimestamp()>time()+366*86400) {
        throw new DomainException('Termin linku musi wypadać w ciągu najbliższych 366 dni.');
    }
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function salesLink(PDO $db,array $offer,string $expiry,int $actor): array
{
    foreach ($offer['snapshot']['variants'] as $variant) {
        if (!$variant['lines']) throw new DomainException('Uzupełnij pozycje w każdym wariancie przed udostępnieniem.');
    }
    $token=bin2hex(random_bytes(32));
    salesQuery($db,'INSERT INTO af_sales_links(token_hash,offer_id,revision,expires_at,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',
        [hash('sha256',$token,true),$offer['id'],$offer['stored_revision'],$expiry]);
    $id=(int)$db->lastInsertId();
    salesEvent($db,'offer',(int)$offer['id'],'link_created',$actor,['revision'=>(int)$offer['stored_revision'],'link_id'=>$id]);
    return ['id'=>$id,'path'=>'/oferta/'.$token];
}

function salesLinkByToken(PDO $db,string $token,bool $lock=false): ?array
{
    return salesOne($db,'SELECT * FROM af_sales_links WHERE token_hash=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP()'.($lock?' FOR UPDATE':''),
        [hash('sha256',$token,true)]);
}

function salesLimit(PDO $db,array $config,string $key,int $max): bool
{
    $visitor=hash_hmac('sha256',$key.'|'.($_SERVER['REMOTE_ADDR']??'local'),$config['quote_rate_key'],true);
    $bucket=intdiv(time(),600);
    salesQuery($db,'INSERT INTO af_sales_limits(visitor,bucket,hits) VALUES(?,?,1)
        ON DUPLICATE KEY UPDATE hits=IF(bucket=VALUES(bucket),LEAST(hits+1,65535),1),bucket=VALUES(bucket)',[$visitor,$bucket]);
    if (random_int(1,100)===1) salesQuery($db,'DELETE FROM af_sales_limits WHERE bucket < ? LIMIT 400',[$bucket-144]);
    return (int)salesQuery($db,'SELECT hits FROM af_sales_limits WHERE visitor=?',[$visitor])->fetchColumn()<=$max;
}

function salesPublicSession(array $config): void
{
    session_name('AFPrivateOffer');
    $secure=$config['secure_cookies']??parse_url($config['url'],PHP_URL_SCHEME)==='https';
    if (!session_start([
        'use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_secure'=>$secure,
        'cookie_httponly'=>1,'cookie_samesite'=>'Lax','cookie_path'=>'/oferta',
    ])) throw new RuntimeException('Sesja oferty jest niedostępna.');
    $_SESSION['csrf']??=bin2hex(random_bytes(32));
    salesPrivacy();
}

function salesPublicReply(PDO $db,array $config,string $token,array $post): void
{
    if (!hash_equals($_SESSION['csrf'],setupText($post,'csrf'))) {
        http_response_code(403);
        throw new DomainException('Sesja odpowiedzi wygasła. Otwórz ofertę ponownie.');
    }
    if (!salesLimit($db,$config,'reply-visitor',12)||!salesLimit($db,$config,'reply-'.$token,6)) {
        http_response_code(429);header('Retry-After: 600');
        throw new DomainException('Osiągnięto limit odpowiedzi. Spróbuj za kilka minut.');
    }
    $reply=salesChoice($post,'reply',SALES_REPLIES);
    $text=salesText($post,'message',2000,$reply==='question'||$reply==='change');
    $chosen=filter_var($post['variant']??null,FILTER_VALIDATE_INT);
    $result=salesAtomic($db,static function()use($db,$token,$reply,$text,$chosen): array {
        $link=salesLinkByToken($db,$token,true);
        $offer=$link?salesVersion($db,(int)$link['offer_id'],(int)$link['revision']):null;
        $variant=$offer&&$chosen!==false?$offer['snapshot']['variants'][$chosen]??null:null;
        if (!$link||!$offer) throw new DomainException('Link wygasł lub został unieważniony.');
        if (!$variant) throw new DomainException('Wybierz jeden z wariantów.');
        $id=(int)$offer['id'];
        salesEvent($db,'offer',$id,'client_reply',null,[
            'reply'=>SALES_REPLIES[$reply],'message'=>$text,'variant'=>$variant['name'],'revision'=>(int)$offer['stored_revision'],'link_id'=>(int)$link['id'],
        ]);
        if ($reply!=='question') {
            $current=salesOne($db,'SELECT status,revision FROM af_sales_offers WHERE id=? FOR UPDATE',[$id]);
            if (!in_array($current['status'],['accepted','closed'],true)&&(int)$current['revision']===(int)$offer['stored_revision']) {
                salesOfferStatus($db,$offer,match($reply) {'interest'=>'interest','change'=>'negotiation',default=>'rejected'},$chosen,null);
            }
        }
        return $offer;
    });
    try {
        salesDeliverAfterResponse($db,$config,salesNotification($db,$config,'reply',[
            '{NUMER}'=>$result['number'],'{PANEL}'=>rtrim($config['url'],'/').salesUrl('oferty',['id'=>$result['id']]),
        ]));
    } catch (Throwable $e) { error_log('AutoFence: nie udało się dodać powiadomienia o odpowiedzi.'); }
    $_SESSION['reply_saved']=hash('sha256',$token);
    $_SESSION['csrf']=bin2hex(random_bytes(32));
}

function salesPublicController(string $path,string $method,array $config): void
{
    salesPrivacy();
    $csrf=$error='';$confirmation=false;$offer=null;$files=[];$url='';
    if (preg_match('~\A/oferta/([a-f0-9]{64})(?:/(pdf|plik/([1-9][0-9]*)))?\z~D',$path,$matches)&&$config['database']['dsn']!=='') {
        require_once __DIR__.'/documents.php';
        $token=$matches[1];
        $url='/oferta/'.$token;
        try {
            $db=quoteConnection($config['database']);
            if (salesAvailable($db)) {
                if (!salesLimit($db,$config,'private-view',240)) {
                    http_response_code(429);header('Retry-After: 600');
                } else {
                    $link=salesLinkByToken($db,$token);
                    $row=$link?salesVersion($db,(int)$link['offer_id'],(int)$link['revision']):null;
                    if ($row) {
                        $offer=salesPublicOffer($row);
                        $resource=$matches[2]??'';
                        if ($method==='POST'&&$resource!=='') { http_response_code(405);return; }
                        if (!in_array($method,['GET','HEAD','POST'],true)) { http_response_code(405);return; }
                        if ($resource==='pdf') {
                            $type=is_string($_GET['szablon']??null)?$_GET['szablon']:'premium';
                            if (!isset(SALES_CUSTOMER_DOCUMENTS[$type])) { http_response_code(404);return; }
                            salesPdfDownload(salesGenerateOfferPdf($db,$offer,$type),$offer['number'].'-v'.$offer['revision']);
                            return;
                        }
                        if ($resource!=='') {
                            $file=salesId($matches[3]??null);
                            if (in_array($file,$offer['files'],true)&&($record=salesOne($db,'SELECT * FROM af_sales_files WHERE id=?',[$file]))) salesFileResponse($record);
                            else http_response_code(404);
                            return;
                        }
                        salesPublicSession($config);
                        if ($method==='POST') {
                            try {
                                salesPublicReply($db,$config,$token,$_POST);
                                header('Location: '.$url,true,303);
                                return;
                            } catch (DomainException $e) {
                                if (http_response_code()<400) http_response_code(422);
                                $error=$e->getMessage();
                            }
                        }
                        $csrf=$_SESSION['csrf'];
                        $confirmation=($_SESSION['reply_saved']??'')===hash('sha256',$token);
                        if ($confirmation) unset($_SESSION['reply_saved']);
                        session_write_close();
                        $files=salesVisualMetadata($db,$offer['files']);
                        $offer['expires']=(new DateTimeImmutable($link['expires_at'],new DateTimeZone('UTC')))
                            ->setTimezone(new DateTimeZone('Europe/Warsaw'))->format('d.m.Y H:i');
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('AutoFence: błąd obsługi prywatnej oferty ('.get_class($e).').');
            $offer=null;http_response_code(503);
        }
    }
    if (!$offer&&http_response_code()<400) http_response_code(404);
    require __DIR__.'/../views/sales/online.php';
}
