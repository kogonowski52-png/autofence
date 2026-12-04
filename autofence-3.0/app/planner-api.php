<?php
declare(strict_types=1);

function plannerStorageReady(array $config): bool
{
    return $config['database']['dsn']!==''&&strlen($config['quote_rate_key'])>=32;
}

function sharePlanner(array $project,array $config): string
{
    if (!plannerStorageReady($config)) throw new RuntimeException('MySQL unavailable');
    $db=quoteConnection($config['database']);
    $visitor=hash_hmac('sha256','planner:'.($_SERVER['REMOTE_ADDR']??'local'),$config['quote_rate_key'],true);
    $hour=intdiv(time(),3600)*3600;
    $token=bin2hex(random_bytes(24));
    // Public import contains only normalized technical data. Even the local project name may contain a private address.
    $project['name']='Udostępniony projekt';
    $db->beginTransaction();
    try {
        $lock=$db->prepare('INSERT INTO quote_rate_limits (client_key,window_started,attempts) VALUES (?,?,0) ON DUPLICATE KEY UPDATE client_key=client_key');
        $lock->execute([$visitor,$hour]);
        $query=$db->prepare('SELECT window_started,attempts FROM quote_rate_limits WHERE client_key=? FOR UPDATE');
        $query->execute([$visitor]);
        $bucket=$query->fetch(PDO::FETCH_ASSOC);
        $attempts=(int)$bucket['window_started']===$hour?(int)$bucket['attempts']:0;
        if ($attempts>=12) throw new OverflowException('Limit udostępnień został wykorzystany. Spróbuj ponownie później.');
        $db->prepare('UPDATE quote_rate_limits SET window_started=?,attempts=? WHERE client_key=?')->execute([$hour,$attempts+1,$visitor]);
        $db->prepare('INSERT INTO af_shared_plans(token_hash,project_json,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 DAY))')
            ->execute([hash('sha256',$token,true),json_encode($project,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
        $db->exec('DELETE FROM af_shared_plans WHERE expires_at<=UTC_TIMESTAMP() ORDER BY expires_at LIMIT 30');
        $db->commit();
        return $token;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function readSharedPlanner(string $token,array $config,array $pricing): ?array
{
    if (!plannerStorageReady($config)||!preg_match('/\A[a-f0-9]{48}\z/D',$token)) return null;
    $db=quoteConnection($config['database']);
    $query=$db->prepare('SELECT project_json FROM af_shared_plans WHERE token_hash=? AND expires_at>UTC_TIMESTAMP()');
    $query->execute([hash('sha256',$token,true)]);
    $raw=$query->fetchColumn();
    return is_string($raw)?normalizePlanner(plannerJSON($raw),$pricing):null;
}

function handlePlannerAPI(string $path,string $method,array $config,array $pricing): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    try {
        if ($method!=='POST') {
            header('Allow: POST'); http_response_code(405);
            throw new DomainException('Użyj metody POST.');
        }
        if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json')
            || ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')==='cross-site') {
            http_response_code(415);
            throw new DomainException('Prześlij projekt w formacie JSON.');
        }
        $json=file_get_contents('php://input',false,null,0,PLANNER_MAX_JSON+1);
        $project=normalizePlanner(plannerJSON($json),$pricing);
        if ($path==='/api/planer/warianty') $response=['variants'=>plannerVariants($project,$pricing)];
        else {
            $estimate=plannerEstimate($project,$pricing);
            $response=($path==='/api/planer/udostepnij')
                ? ['url'=>'/planer-ogrodzenia?projekt='.sharePlanner($project,$config),'days'=>30]
                : $estimate;
        }
    } catch (DomainException $e) {
        if (http_response_code()<400) http_response_code(422);
        $response=['error'=>$e->getMessage()];
    } catch (OverflowException $e) {
        http_response_code(429);
        $response=['error'=>$e->getMessage()];
    } catch (Throwable $e) {
        http_response_code(503);
        error_log('AutoFence planner operation failed ('.get_class($e).')');
        $response=['error'=>'Usługa jest chwilowo niedostępna. Zapisz plik projektu i spróbuj ponownie.'];
    }
    echo json_encode($response,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
}
