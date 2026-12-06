<?php
declare(strict_types=1);

require_once __DIR__.'/sessions.php';

function migrationFiles(): array
{
    return ['1002'=>__DIR__.'/../database/schema.sql','1003'=>__DIR__.'/../database/migrations/1003.sql','1004'=>__DIR__.'/../database/migrations/1004.sql','1005'=>__DIR__.'/../database/migrations/1005.sql','1006'=>__DIR__.'/../database/migrations/1006.sql',
        '1007'=>__DIR__.'/../database/migrations/1007.sql',
        '1007.2'=>__DIR__.'/../database/migrations/1007.2.sql',
        '1007.3'=>__DIR__.'/../database/migrations/1007.3.sql',
        '1007.4'=>__DIR__.'/../database/migrations/1007.4.sql',
        '1007.5'=>__DIR__.'/../database/migrations/1007.5.sql',
        '1007.6'=>__DIR__.'/../database/migrations/1007.6.sql',
        '1007.7'=>__DIR__.'/../database/migrations/1007.7.sql',
        '1008'=>__DIR__.'/../database/migrations/1008.sql',
        '1008.2'=>__DIR__.'/../database/migrations/1008.2.sql',
        '1008.3'=>__DIR__.'/../database/migrations/1008.3.sql',
        '1008.4'=>__DIR__.'/../database/migrations/1008.4.sql',
        '1008.5'=>__DIR__.'/../database/migrations/1008.5.sql',
        '1008.6'=>__DIR__.'/../database/migrations/1008.6.sql',
        '1010.5'=>__DIR__.'/../database/migrations/1010.5.sql'];
}

function migrateDatabase(PDO $db, ?array $files=null): array
{
    $lockName='af_schema_'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,28);
    $lock=$db->prepare('SELECT GET_LOCK(?, 3)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn()!==1) throw new RuntimeException('Migration lock unavailable');
    try {
        $db->exec('CREATE TABLE IF NOT EXISTS af_migrations (version VARCHAR(24) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
        $done=array_fill_keys($db->query('SELECT version FROM af_migrations')->fetchAll(PDO::FETCH_COLUMN),true);
        $record=$db->prepare('INSERT INTO af_migrations (version) VALUES (?)');
        $applied=[];
        foreach (($files??migrationFiles()) as $version=>$file) {
            if (isset($done[$version])) continue;
            $sql=file_get_contents($file);
            if ($sql===false) throw new RuntimeException('Missing migration');
            // These reviewed migrations contain declarative DDL without semicolons in literals.
            foreach (explode(';',$sql) as $statement) {
                if (trim($statement)!=='') $db->exec($statement);
            }
            if ((string)$version==='1005') seedCatalog($db);
            $record->execute([(string)$version]); $applied[]=(string)$version;
        }
        return $applied;
    } finally {
        $release=$db->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
}

function setupSession(array $config): void
{
    $localInstaller = empty($config['install_finalized']) && PHP_SAPI === 'cli-server'
        && preg_match('/\A(?:localhost|127\.0\.0\.1)(?::[0-9]{1,5})?\z/iD',$_SERVER['HTTP_HOST'] ?? '');
    $secure = $config['secure_cookies'] ?? (!$localInstaller && parse_url($config['url'], PHP_URL_SCHEME)==='https');
    startPrivateSession('AFAdministration', [
        'use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_secure'=>$secure,
        'cookie_httponly'=>1,'cookie_samesite'=>'Strict','cookie_path'=>'/',
    ]);
    $_SESSION['setup_token'] ??= bin2hex(random_bytes(32));
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
}

function setupText(array $source,string $key): string
{
    return is_string($source[$key] ?? null) ? $source[$key] : '';
}

function setupProtection(): void
{
    if (!hash_equals($_SESSION['setup_token'],setupText($_POST,'csrf'))) {
        http_response_code(403);
        throw new RuntimeException('Invalid token');
    }
}

function installChecks(): array
{
    return [
        'PHP 8.2 lub nowsze (obecnie '.PHP_VERSION.')'=>PHP_VERSION_ID>=80200,
        'PDO MySQL'=>extension_loaded('pdo_mysql'),
        'Zapisywalny katalog config'=>is_writable(__DIR__.'/../config'),
        'Zapisywalny katalog storage'=>is_writable(__DIR__.'/../storage'),
        'Prywatny katalog sesji storage/sessions'=>sessionStorageDirectory() !== null,
        'Plik reguł .htaccess'=>is_file(__DIR__.'/../.htaccess'),
    ];
}

function installer(array $config,string $method): array
{
    $checks=installChecks();
    $state=['checks'=>$checks,'installed'=>!empty($config['install_finalized']),'test'=>false,'message'=>'','error'=>false];
    if($state['installed']) {http_response_code(410);return $state;}
    $path=__DIR__.'/../config';
    $file=$path.'/setup-key.php';
    $key=is_file($file)?require $file:'';
    $state['armed']=is_string($key)&&strlen($key)>=24;
    if($method!=='POST')return $state;
    $lock=null;
    try {
        setupProtection();
        if(!$state['armed']||!hash_equals($key,setupText($_POST,'key'))||in_array(false,$checks,true))throw new RuntimeException('Installer requirements unmet');
        $host=trim(setupText($_POST,'host'));
        $name=trim(setupText($_POST,'database'));
        $user=trim(setupText($_POST,'db_user'));
        if($config['database']['dsn']!=='') {
            $database=$config['database'];
        } else {
            if(!preg_match('/\A[a-z0-9._-]{1,253}\z/i',$host)||!preg_match('/\A[a-z0-9_-]{1,64}\z/i',$name)||$user==='')throw new RuntimeException('Invalid database settings');
            $database=['dsn'=>"mysql:host=$host;dbname=$name;charset=utf8mb4",'user'=>$user,'password'=>setupText($_POST,'db_password')];
        }
        $db=quoteConnection($database);
        $db->query('SELECT 1');
        if(setupText($_POST,'action')==='test'){
            $state['test']=true;$state['message']='Połączenie z bazą działa. W celu instalacji ponownie wprowadź dane i zatwierdź.';return $state;
        }
        $url=rtrim(trim(setupText($_POST,'domain')),'/');
        $parts=parse_url($url);
        $localhost=in_array($parts['host']??'',['localhost','127.0.0.1'],true);
        if(!filter_var($url,FILTER_VALIDATE_URL)||(!($parts['scheme']==='https')&&!($localhost&&$parts['scheme']==='http'))||isset($parts['path'])||isset($parts['user'])||isset($parts['query'])||isset($parts['fragment']))throw new RuntimeException('Invalid site origin');
        $email=trim(setupText($_POST,'admin_email'));$password=setupText($_POST,'admin_password');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||strlen($password)<12||strlen($password)>72)throw new RuntimeException('Invalid administrator');
        $lock=fopen($path.'/.install.lock','c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Installation is locked');
        $localFile=$path.'/local.php';
        $existing=is_file($localFile)?require $localFile:[];
        if(!empty($existing['install_finalized']))throw new RuntimeException('Already installed');
        migrateDatabase($db);
        $insert=$db->prepare('INSERT INTO af_admins(email,password_hash) VALUES(?,?) ON DUPLICATE KEY UPDATE email=email');
        $insert->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
        $check=$db->prepare('SELECT password_hash FROM af_admins WHERE email=?');
        $check->execute([$email]);
        if(!password_verify($password,(string)$check->fetchColumn()))throw new RuntimeException('Existing account requires original password');
        $new=array_replace($existing,[
            'url'=>$url,'index'=>false,'database'=>$database,'install_finalized'=>true,
            'quote_rate_key'=>$config['quote_rate_key'] ?: bin2hex(random_bytes(32)),
        ]);
        $temp=tempnam($path,'af-install-');
        if($temp===false)throw new RuntimeException('Temporary file unavailable');
        try {
            chmod($temp,0600);
            if(file_put_contents($temp,"<?php\nreturn ".var_export($new,true).";\n")===false||!rename($temp,$localFile))throw new RuntimeException('Cannot write configuration');
        } finally {if(is_file($temp))unlink($temp);}
        unlink($file);
        $state['installed']=true;$state['message']='Zakończono instalację. Konto administratora jest gotowe, a instalator został zamknięty.';
    } catch (Throwable $e) {
        $state['error']=true;$state['message']='Nie udało się wykonać operacji. Sprawdź klucz, adres, uprawnienia MySQL i dane administratora.';
        if(http_response_code()!==403)http_response_code(422);
    } finally {
        if(is_resource($lock))fclose($lock);
    }
    return $state;
}

function adminPanel(array $config,string $method): array
{
    $enabled=!empty($config['install_finalized'])||(!empty($config['quote_demo'])&&$config['database']['dsn']!=='');
    $state=['message'=>'','error'=>false,'authorized'=>false,'versions'=>[],'enabled'=>$enabled];
    if (!$enabled) return $state;
    try {
        $db=quoteConnection($config['database']);
        if(time()-($_SESSION['af_admin_time']??0)>1800)unset($_SESSION['af_admin']);
        if($method==='POST') {
            setupProtection();
            $action=setupText($_POST,'action');
            if($action==='login') {
                $ip=hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'local',$config['quote_rate_key']);
                $bucket=intdiv(time(),600);
                $upsert=$db->prepare('INSERT INTO af_admin_limits VALUES(?,?,1) ON DUPLICATE KEY UPDATE attempts=IF(bucket=VALUES(bucket),attempts+1,1), bucket=VALUES(bucket)');
                $upsert->execute([$ip,$bucket]);
                $limit=$db->prepare('SELECT attempts FROM af_admin_limits WHERE visitor=?');$limit->execute([$ip]);
                $protected=erpMigrated($db,'1007.6');
                $email=strtolower(trim(setupText($_POST,'email')));
                if ((int)$limit->fetchColumn()>10 || ($protected&&!salesLimit($db,$config,'login-account-'.$email,8))) {
                    if ($protected) erpLoginEvent($db,$config,null,'limited');
                    http_response_code(429);
                    throw new RuntimeException('Rate limit');
                }
                $admin=salesOne($db,'SELECT id,password_hash FROM af_admins WHERE email=?',[$email]);
                $actor=$admin?(int)$admin['id']:null;
                $access=$actor?erpAccount($db,$actor):null;
                $valid=password_verify(setupText($_POST,'password'),$admin['password_hash']??'$2y$10$KQ2MXYyqrvz5xOEtLouL9uXmxGsJH1F.fqQkfhq8S91JLtEY5kwG.');
                if (!$actor||!$valid||$access['disabled']||$access['role']==='customer'
                    || (!empty($access['secret'])&&!erpTotpCheck($db,$config,$actor,$access['secret'],setupText($_POST,'totp')))) {
                    if ($protected) erpLoginEvent($db,$config,$actor,'denied');
                    throw new RuntimeException('Invalid login');
                }
                if ($protected) erpLoginEvent($db,$config,$actor,'success');
                session_regenerate_id(true);
                $_SESSION['setup_token']=bin2hex(random_bytes(32));
                $_SESSION['af_admin']=$admin['id'];
                $_SESSION['af_admin_fingerprint']=hash('sha256',$admin['password_hash']);
                $_SESSION['af_admin_time']=time();
            } elseif($action==='logout') {
                unset($_SESSION['af_admin']);session_regenerate_id(true);
            } elseif($action==='migrate'&&!empty($_SESSION['af_admin'])) {
                $account=erpAccount($db,(int)$_SESSION['af_admin']);
                $currentHash=salesQuery($db,'SELECT password_hash FROM af_admins WHERE id=?',[$_SESSION['af_admin']])->fetchColumn();
                if (erpInstallerEmployee($db,(int)$_SESSION['af_admin'])||!erpRight($account,'settings')
                    || ($account['enforced']&&(!$currentHash||!hash_equals(hash('sha256',$currentHash),$_SESSION['af_admin_fingerprint']??'')))) {
                    http_response_code(403);
                    throw new RuntimeException('Restricted account');
                }
                $state['message']=migrateDatabase($db)?'Zastosowano nowe migracje.':'Schemat jest aktualny.';
            }
        }
        if (!empty($_SESSION['af_admin'])) {
            $active=$db->prepare('SELECT password_hash FROM af_admins WHERE id=?');
            $active->execute([$_SESSION['af_admin']]);
            $hash=$active->fetchColumn();
            $installer=erpInstallerEmployee($db,(int)$_SESSION['af_admin']);
            $access=erpAccount($db,(int)$_SESSION['af_admin']);
            if (!$hash||$access['disabled']||$access['role']==='customer'||($installer&&!$installer['active'])
                || (($installer||$access['enforced'])&&!hash_equals(hash('sha256',$hash),$_SESSION['af_admin_fingerprint']??''))) {
                unset($_SESSION['af_admin']);
                $state['message']='Konto jest niedostępne. Zaloguj się ponownie.';
            } else {
                $state['installer']=$installer;
                $state['access']=$access;
            }
        }
        $state['authorized']=!empty($_SESSION['af_admin']);
        if($state['authorized']){
            $_SESSION['af_admin_time']=time();
            $state['versions']=$db->query('SELECT version FROM af_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN);
            if ($access['enforced']&&(time()-(int)($_SESSION['af_alert_check']??0)>300)) {
                $_SESSION['af_alert_check']=time();
                try { erpRefreshAlerts($db,(int)$_SESSION['af_admin'],$access); }
                catch (Throwable $e) { error_log('AutoFence: aktualizacja powiadomień jest niedostępna.'); }
            }
        }
    } catch(Throwable $e) {
        $state['error']=true;$state['message']='Operacja nie powiodła się. Sprawdź dane logowania, kod uwierzytelniający lub uprawnienia bazy.';
    }
    return $state;
}
