<?php
declare(strict_types=1);

function erpCustomerLink(PDO $db,int $job,string $expires,int $actor): string
{
    if (!erpJob($db,$job)) throw new DomainException('Nie znaleziono inwestycji.');
    $token=bin2hex(random_bytes(32));
    salesAtomic($db,static function()use($db,$job,$token,$expires,$actor): void {
        salesQuery($db,'INSERT INTO af_erp_customer_links(job_id,token_hash,expires_at,created_at) VALUES(?,?,?,UTC_TIMESTAMP())',
            [$job,hash('sha256',$token,true),$expires]);
        salesEvent($db,'job',$job,'erp_customer_link_created',$actor);
    });
    return '/klient/'.$token;
}

function erpCustomerLinkRow(PDO $db,string $token,bool $lock=false): ?array
{
    return salesOne($db,'SELECT id,job_id,expires_at FROM af_erp_customer_links
        WHERE token_hash=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP()'.($lock?' FOR UPDATE':''),[hash('sha256',$token,true)]);
}

function erpCustomerManage(PDO $db,string $action,array $post,int $actor): int
{
    $job=salesId($post['id']??null);
    if (!erpJob($db,$job)) throw new DomainException('Nie znaleziono inwestycji.');
    return salesAtomic($db,static function()use($db,$action,$post,$actor,$job): int {
        if ($action==='erp-customer-revoke') {
            $result=salesQuery($db,'UPDATE af_erp_customer_links SET revoked_at=UTC_TIMESTAMP() WHERE id=? AND job_id=? AND revoked_at IS NULL',
                [salesId($post['link_id']??null),$job]);
            if (!$result->rowCount()) throw new DomainException('Nie znaleziono aktywnego linku tej inwestycji.');
        } elseif ($action==='erp-customer-share') {
            $file=salesId($post['file_id']??null);
            if (!salesOne($db,"SELECT id FROM af_erp_files WHERE scope='job' AND record_id=? AND id=?",[$job,$file])) {
                throw new DomainException('Udostępnij wyłącznie załącznik tej inwestycji.');
            }
            if (($post['shared']??'')==='1') {
                salesQuery($db,'INSERT INTO af_erp_customer_shares(job_id,file_id) VALUES(?,?) ON DUPLICATE KEY UPDATE file_id=file_id',[$job,$file]);
            } else salesQuery($db,'DELETE FROM af_erp_customer_shares WHERE job_id=? AND file_id=?',[$job,$file]);
        } elseif ($action==='erp-customer-answer') {
            $link=salesOne($db,'SELECT id FROM af_erp_customer_links WHERE job_id=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP()
                ORDER BY id DESC LIMIT 1',[$job]);
            if (!$link) throw new DomainException('Najpierw utwórz aktywny link dla klienta.');
            salesQuery($db,'INSERT INTO af_erp_customer_messages(job_id,link_id,author_id,subject,body,created_at)
                VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$job,$link['id'],$actor,salesText($post,'subject',180,true),salesText($post,'body',3500,true)]);
        } else throw new DomainException('Wybierz operację portalu klienta.');
        salesEvent($db,'job',$job,str_replace('-','_',substr($action,4)),$actor);
        return $job;
    });
}

function erpCustomerFile(PDO $db,int $job,int $file): ?array
{
    return salesOne($db,"SELECT f.label,f.mime,f.content FROM af_erp_customer_shares s JOIN af_erp_files f ON f.id=s.file_id
        WHERE s.job_id=? AND s.file_id=? AND f.scope='job' AND f.record_id=s.job_id",[$job,$file]);
}

function erpCustomerView(PDO $db,int $id): ?array
{
    $job=salesOne($db,'SELECT id,number,title,address,status,progress,snapshot,project_json FROM af_erp_jobs WHERE id=?',[$id]);
    if (!$job) return null;
    $snapshot=salesReadJson($job['snapshot']);
    $publicOffer=null;
    if (isset($snapshot['data']['variants'][$snapshot['variant']??0])) {
        $selection=$snapshot['data']['variants'][$snapshot['variant']??0];
        $publicOffer=['number'=>$snapshot['offer_number'],'revision'=>$snapshot['revision'],
            'variant'=>salesPublicVariant($selection),'scope'=>$snapshot['data']['description']??''];
    }
    $dates=salesQuery($db,"SELECT starts_at,ends_at FROM af_erp_calendar
        WHERE job_id=? AND kind='installation' AND cancelled_at IS NULL AND ends_at>=UTC_TIMESTAMP() ORDER BY starts_at LIMIT 10",[$id])->fetchAll(PDO::FETCH_ASSOC);
    $files=salesQuery($db,"SELECT f.id,f.label,f.mime FROM af_erp_customer_shares s JOIN af_erp_files f ON f.id=s.file_id
        WHERE s.job_id=? AND f.scope='job' AND f.record_id=s.job_id ORDER BY f.id",[$id])->fetchAll(PDO::FETCH_ASSOC);
    $payments=salesQuery($db,"SELECT e.kind,e.category,e.entry_date,e.gross_cents,
        COALESCE((SELECT SUM(r.gross_cents) FROM af_erp_finance_entries r WHERE r.due_id=e.id AND r.voided_at IS NULL),0) AS paid
        FROM af_erp_finance_entries e WHERE e.job_id=? AND e.kind IN ('due','receipt') AND e.voided_at IS NULL ORDER BY e.entry_date,e.id LIMIT 100",[$id])->fetchAll(PDO::FETCH_ASSOC);
    $tickets=salesQuery($db,'SELECT id,title,status,next_visit FROM af_erp_service WHERE job_id=? AND customer_origin=1 ORDER BY id DESC LIMIT 40',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $messages=salesQuery($db,'SELECT author_id IS NOT NULL AS staff,subject,body,created_at FROM af_erp_customer_messages
        WHERE job_id=? ORDER BY id DESC LIMIT 50',[$id])->fetchAll(PDO::FETCH_ASSOC);
    return array_intersect_key($job,array_fill_keys(['id','number','title','address','status','progress'],true))
        +['hasProject'=>(bool)salesReadJson($job['project_json'])]+compact('publicOffer','dates','files','payments','tickets','messages');
}

function erpCustomerSubmit(PDO $db,string $token,array $post): void
{
    $kind=salesChoice($post,'category',['question'=>1,'service'=>1]);
    $title=salesText($post,'subject',180,true);
    $body=salesText($post,'body',3500,true);
    $device=$kind==='service'?salesChoice($post,'device',ERP_SERVICE_KINDS):'';
    salesAtomic($db,static function()use($db,$token,$kind,$title,$body,$device): void {
        $link=erpCustomerLinkRow($db,$token,true);
        $job=$link?salesOne($db,'SELECT id,client_id,address FROM af_erp_jobs WHERE id=?',[$link['job_id']]):null;
        if (!$job) throw new DomainException('Dostęp do inwestycji wygasł.');
        if ($kind==='service') {
            salesQuery($db,"INSERT INTO af_erp_service(client_id,job_id,customer_origin,title,address,kind,problem,status,created_at,updated_at)
                VALUES(?,?,1,?,?,?,?,'new',UTC_TIMESTAMP(),UTC_TIMESTAMP())",[$job['client_id'],$job['id'],$title,$job['address'],$device,$body]);
            salesEvent($db,'service',(int)$db->lastInsertId(),'erp_customer_service',null);
        } else {
            salesQuery($db,'INSERT INTO af_erp_customer_messages(job_id,link_id,subject,body,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',
                [$job['id'],$link['id'],$title,$body]);
            salesEvent($db,'job',(int)$job['id'],'erp_customer_question',null);
        }
    });
}

function erpCustomerController(string $path,string $method,array $config): void
{
    salesPrivacy();
    $portal=null; $message=''; $error=''; $url='';
    if (!in_array($method,['GET','HEAD','POST'],true)) {
        http_response_code(405); header('Allow: GET, HEAD, POST'); return;
    }
    try {
        if (!preg_match('~\A/klient/([0-9a-f]{64})(?:/(projekt|plik/[1-9][0-9]*))?\z~D',$path,$match) || $config['database']['dsn']==='') {
            http_response_code(404);
        } else {
            $db=quoteConnection($config['database']);
            $token=$match[1];
            $resource=$match[2]??'';
            $url='/klient/'.$token;
            $link=erpMigrated($db,'1007.5')?erpCustomerLinkRow($db,$token):null;
            if (!$link) http_response_code(404);
            elseif ($resource!=='') {
                if ($method==='POST') { http_response_code(405); header('Allow: GET, HEAD'); return; }
                $job=(int)$link['job_id'];
                if ($resource==='projekt') {
                    require_once __DIR__.'/../sales/documents.php';
                    $row=salesOne($db,'SELECT project_json FROM af_erp_jobs WHERE id=?',[$job]);
                    if (!$row||!($project=salesReadJson($row['project_json']))) http_response_code(404);
                    else salesJsonDownload('autofence-projekt',$project);
                } else {
                    $file=erpCustomerFile($db,$job,salesId(substr($resource,5)));
                    if (!$file) http_response_code(404);
                    else salesFileResponse($file,$file['mime']==='application/pdf');
                }
                return;
            } else {
                session_name('AFInwestycja');
                if (!session_start(['use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Strict','cookie_path'=>'/klient',
                    'cookie_secure'=>$config['secure_cookies']??parse_url($config['url'],PHP_URL_SCHEME)==='https'])) {
                    throw new RuntimeException('Session unavailable');
                }
                salesPrivacy();
                $_SESSION['portal_csrf']??=bin2hex(random_bytes(32));
                $csrf=hash_hmac('sha256',(string)$link['id'],$_SESSION['portal_csrf']);
                $portal=erpCustomerView($db,(int)$link['job_id']);
                if ($method==='POST') {
                    try {
                        if (!hash_equals($csrf,setupText($_POST,'csrf'))) {
                            http_response_code(403); throw new DomainException('Odśwież formularz i wyślij ponownie.');
                        }
                        if (!salesLimit($db,$config,'portal-visitor',16)||!salesLimit($db,$config,'portal-'.$link['id'],8)) {
                            http_response_code(429); header('Retry-After: 600'); throw new DomainException('Osiągnięto limit zgłoszeń. Spróbuj za kilka minut.');
                        }
                        erpCustomerSubmit($db,$token,$_POST);
                        $_SESSION['portal_saved']=$link['id'];
                        header('Location: '.$url.'#kontakt',true,303);
                        return;
                    } catch (DomainException $e) {
                        if (http_response_code()<400) http_response_code(422);
                        $error=$e->getMessage();
                    }
                }
                if (($_SESSION['portal_saved']??null)===$link['id']) { $message='Wiadomość została przekazana.'; unset($_SESSION['portal_saved']); }
            }
        }
    } catch (Throwable $e) {
        error_log('AutoFence: portal inwestycji niedostępny ('.get_class($e).')');
        http_response_code(503); $portal=null;
    }
    require __DIR__.'/../views/erp/customer.php';
}
