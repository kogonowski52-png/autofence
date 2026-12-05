<?php
declare(strict_types=1);

const ERP_ROLES=['owner'=>'Właściciel','administrator'=>'Administrator','sales'=>'Handlowiec','estimator'=>'Kosztorysant',
    'workshop'=>'Kierownik produkcji','warehouse'=>'Magazynier','installer'=>'Monter','technician'=>'Serwisant','customer'=>'Klient'];

const ERP_RIGHTS=[
    'dashboard'=>'Dashboard','leads'=>'Zapytania i lejek','customers'=>'CRM','offers'=>'Oferty','tasks'=>'Zadania',
    'calendar'=>'Kalendarz','measurements'=>'Pomiary','jobs'=>'Realizacje','teams'=>'Ekipy','estimating'=>'Kalkulatory i cenniki',
    'workshop'=>'Produkcja','stock'=>'Magazyn','procurement'=>'Zakupy','finance'=>'Finanse','documents'=>'Dokumenty',
    'service'=>'Serwis','tenders'=>'Przetargi','catalog'=>'Katalog','settings'=>'Ustawienia systemu',
];

const ERP_ROUTE_RIGHTS=[
    'dashboard'=>'dashboard','zapytania'=>'leads','lejek'=>'leads','klienci'=>'customers','oferty'=>'offers','zadania'=>'tasks',
    'kalendarz'=>'calendar','pomiary'=>'measurements','zlecenia'=>'jobs','ekipy'=>'teams','rms'=>'estimating','produkcja'=>'estimating',
    'cenniki'=>'estimating','warsztat'=>'workshop','magazyn'=>'stock','dostawcy'=>'procurement','zamowienia'=>'procurement','finanse'=>'finance',
    'dokumenty'=>'documents','serwis'=>'service','przetargi'=>'tenders','szablony'=>'settings','sprzedaz-ustawienia'=>'settings',
    'ustawienia'=>'settings','migracje'=>'settings','seo-centrum'=>'settings',
];

function erpAccount(PDO $db,int $id): array
{
    if (!erpMigrated($db,'1007.6')) return ['role'=>'owner','rights'=>array_keys(ERP_RIGHTS),'disabled'=>false,'enforced'=>false];
    $row=salesOne($db,'SELECT * FROM af_erp_user_access WHERE user_id=?',[$id]);
    $employee=erpInstallerEmployee($db,$id);
    if (!$row) {
        $anyOwner=(bool)$db->query("SELECT 1 FROM af_erp_user_access WHERE role_key='owner' LIMIT 1")->fetchColumn();
        $role=$employee?'installer':($anyOwner?'administrator':'owner');
    } else $role=$row['role_key'];
    $rights=match ($role) {
        'owner','administrator'=>array_keys(ERP_RIGHTS),
        'sales'=>['dashboard','leads','customers','offers','tasks','calendar','measurements','jobs','documents','tenders'],
        'estimator'=>['leads','customers','offers','tasks','estimating','measurements','documents','tenders'],
        'workshop'=>['dashboard','tasks','calendar','jobs','teams','estimating','workshop','stock','documents'],
        'warehouse'=>['tasks','calendar','stock','procurement','documents'],
        'technician'=>['service'],
        default=>[],
    };
    if (isset($row['permissions'])&&!in_array($role,['owner','installer','customer','technician'],true)) {
        $rights=array_values(array_intersect(array_keys(ERP_RIGHTS),catalogData($row['permissions'])));
    }
    return ['role'=>$role,'rights'=>$rights,'disabled'=>!empty($row['disabled_at'])||($role==='installer'&&empty($employee['active'])),
        'enforced'=>true,'secret'=>$row['totp_secret']??null,'employee'=>$employee];
}

function erpRight(array $access,string $right): bool
{
    return !$access['disabled']&&in_array($right,$access['rights'],true);
}

function erpAllowRoute(array $access,string $module): bool
{
    if ($access['disabled']) return false;
    if (!$access['enforced']) return true;
    if ($access['role']==='customer') return false;
    if (in_array($module,['konto','powiadomienia'],true)) return true;
    if ($access['role']==='installer') return $module==='montaz';
    if ($access['role']==='technician') return $module==='serwis';
    if ($module==='uzytkownicy') return $access['role']==='owner';
    if ($module==='szukaj') return (bool)$access['rights'];
    return erpRight($access,ERP_ROUTE_RIGHTS[$module]??(isset(CATALOG_ADMIN_MODULES[$module])?'catalog':''));
}

function erpDefaultRoute(array $access): string
{
    if (erpAllowRoute($access,'dashboard')) return 'dashboard';
    if ($access['role']==='installer') return 'montaz';
    foreach (array_keys(ERP_ROUTE_RIGHTS) as $module) if (erpAllowRoute($access,$module)) return $module;
    return 'konto';
}

function erpActionRight(array $access,string $module,string $action): bool
{
    if (!$access['enforced']) return true;
    if (!erpAllowRoute($access,$module)) return false;
    if (str_starts_with($action,'erp-')) {
        return match ($action) {
            'erp-employee-account'=>$access['role']==='owner',
            'erp-doc-template'=>erpRight($access,'settings'),
            'erp-job-create'=>erpRight($access,'offers')&&erpRight($access,'jobs'),
            'erp-customer-link','erp-customer-revoke','erp-customer-share','erp-customer-answer'=>erpRight($access,'customers'),
            default=>true,
        };
    }
    $right=match($action) {
        'inquiry-save','inquiry-create','import-inquiry'=>'leads',
        'client-save','import-customer'=>'customers',
        'calculate','offer-save','offer-state','link-create','link-revoke','offer-send','visual-upload','visual-raster'=>'offers',
        'worksheet-calculate','worksheet-save','profiles','import-worksheet','rate-save-sales'=>'estimating',
        'import-project','import-catalog','import-template'=>'offers',
        'template-save','sales-settings','smtp-save','smtp-test','smtp-send-test','smtp-retry','mail-templates'=>'settings',
        default=>'',
    };
    return erpRight($access,$right);
}

function erpDocumentAllowed(array $access,string $key): bool
{
    $right=match($key) {
        'pomiar'=>'measurements','zlecenie-produkcyjne','karta-produkcji','rozkroj'=>'workshop',
        'zamowienie'=>'procurement','stany'=>'stock','rozliczenie','dodatkowe','czas'=>'finance',
        default=>'jobs',
    };
    return erpRight($access,$right);
}

function erpPassword(string $raw): string
{
    if (strlen($raw)<12||strlen($raw)>72||preg_match('/[\x00-\x1f\x7f]/',$raw)) {
        throw new DomainException('Użyj od 12 do 72 bajtów hasła, bez znaków sterujących.');
    }
    return password_hash($raw,PASSWORD_DEFAULT);
}

function erpAccessSave(PDO $db,string $action,array $post,int $actor): array
{
    $id=salesId($post['id']??null);
    if ($action==='erp-reset-issue') {
        $link=erpIssueReset($db,$id,$actor);
        return [$id,['link'=>$link]];
    }
    if ($action!=='erp-user-save') throw new DomainException('Wybierz operację użytkownika.');
    $email=salesEmail($post,'email',true);
    $role=salesChoice($post,'role',array_diff_key(ERP_ROLES,['owner'=>1,'installer'=>1,'customer'=>1]));
    $selected=$post['rights']??[];
    if (!is_array($selected)||count($selected)>count(ERP_RIGHTS)) throw new DomainException('Sprawdź zakres uprawnień.');
    foreach ($selected as $right) if (!is_string($right)||!isset(ERP_RIGHTS[$right])) throw new DomainException('Sprawdź pozycję uprawnienia.');
    $rights=($post['custom']??'')==='1'&&!in_array($role,['technician'],true)?salesJson(array_values(array_unique($selected))):null;
    $disabled=($post['disabled']??'')==='1'?gmdate('Y-m-d H:i:s'):null;
    $password=setupText($post,'password');
    return salesAtomic($db,static function()use($db,$id,$actor,$email,$role,$rights,$disabled,$password): array {
        if ($id===$actor) throw new DomainException('Do zmiany własnych danych użyj ustawień konta.');
        if (salesOne($db,'SELECT id FROM af_admins WHERE email=? AND id<>?',[$email,$id])) throw new DomainException('Adres e-mail jest już używany.');
        if ($id) {
            if (!salesOne($db,'SELECT id FROM af_admins WHERE id=? FOR UPDATE',[$id])) throw new DomainException('Nie znaleziono użytkownika.');
            $existing=erpAccount($db,$id);
            if (in_array($existing['role'],['owner','installer','customer'],true)) throw new DomainException('To konto jest zarządzane w swoim module.');
            salesQuery($db,'UPDATE af_admins SET email=? WHERE id=?',[$email,$id]);
            if ($password!=='') salesQuery($db,'UPDATE af_admins SET password_hash=? WHERE id=?',[erpPassword($password),$id]);
        } else {
            salesQuery($db,'INSERT INTO af_admins(email,password_hash) VALUES(?,?)',[$email,erpPassword($password)]);
            $id=(int)$db->lastInsertId();
        }
        salesQuery($db,'INSERT INTO af_erp_user_access(user_id,role_key,permissions,disabled_at) VALUES(?,?,?,?)
            ON DUPLICATE KEY UPDATE role_key=VALUES(role_key),permissions=VALUES(permissions),disabled_at=VALUES(disabled_at)',[$id,$role,$rights,$disabled]);
        salesEvent($db,'user',$id,'erp_access_saved',$actor,['status'=>ERP_ROLES[$role]]);
        return [$id,[]];
    });
}

function erpIssueReset(PDO $db,int $user,int $actor): string
{
    if (!salesOne($db,'SELECT id FROM af_admins WHERE id=?',[$user])||erpAccount($db,$user)['disabled']) {
        throw new DomainException('Wybierz aktywne konto.');
    }
    $token=bin2hex(random_bytes(32));
    salesAtomic($db,static function()use($db,$user,$actor,$token): void {
        salesOne($db,'SELECT id FROM af_admins WHERE id=? FOR UPDATE',[$user]);
        salesQuery($db,'UPDATE af_erp_password_resets SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL',[$user]);
        salesQuery($db,'INSERT INTO af_erp_password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE))',
            [$user,hash('sha256',$token,true)]);
        salesEvent($db,'user',$user,'erp_reset_issued',$actor);
    });
    return '/reset-hasla/'.$token;
}

function erpResetRow(PDO $db,string $token,bool $lock=false): ?array
{
    return salesOne($db,'SELECT id,user_id FROM af_erp_password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>UTC_TIMESTAMP()'.($lock?' FOR UPDATE':''),
        [hash('sha256',$token,true)]);
}

function erpResetPassword(PDO $db,string $token,string $password): void
{
    $hash=erpPassword($password);
    salesAtomic($db,static function()use($db,$token,$hash): void {
        $candidate=erpResetRow($db,$token);
        if (!$candidate) throw new DomainException('Link wygasł lub został już użyty.');
        salesOne($db,'SELECT id FROM af_admins WHERE id=? FOR UPDATE',[$candidate['user_id']]);
        $row=erpResetRow($db,$token,true);
        if (!$row||erpAccount($db,(int)$row['user_id'])['disabled']) throw new DomainException('Link wygasł lub został już użyty.');
        salesQuery($db,'UPDATE af_admins SET password_hash=? WHERE id=?',[$hash,$row['user_id']]);
        salesQuery($db,'UPDATE af_erp_password_resets SET used_at=UTC_TIMESTAMP() WHERE id=?',[$row['id']]);
        salesEvent($db,'user',(int)$row['user_id'],'erp_password_reset',null);
    });
}

function erpLoginEvent(PDO $db,array $config,?int $actor,string $result): void
{
    $hash=hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'local',$config['quote_rate_key'],true);
    salesQuery($db,'INSERT INTO af_erp_login_history(user_id,outcome,visitor,created_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$actor,$result,$hash]);
}

function erpResetController(string $path,string $method,array $config): void
{
    salesPrivacy();
    $ready=false; $done=false; $message='';
    try {
        if (!in_array($method,['GET','HEAD','POST'],true)) {
            http_response_code(405); header('Allow: GET, HEAD, POST'); return;
        }
        if (!preg_match('~\A/reset-hasla/([a-f0-9]{64})\z~D',$path,$match)||$config['database']['dsn']==='') {
            http_response_code(404);
        } else {
            setupSession($config);
            salesPrivacy();
            $db=quoteConnection($config['database']);
            $ready=erpMigrated($db,'1007.6')&&erpResetRow($db,$match[1])!==null;
            if (!$ready) http_response_code(404);
            elseif ($method==='POST') {
                try {
                    setupProtection();
                    if (!salesLimit($db,$config,'private-reset',10)) { http_response_code(429); throw new DomainException('Spróbuj później.'); }
                    $password=setupText($_POST,'password');
                    if (!hash_equals($password,setupText($_POST,'confirmation'))) throw new DomainException('Podane hasła różnią się.');
                    erpResetPassword($db,$match[1],$password);
                    unset($_SESSION['af_admin']);
                    session_regenerate_id(true);
                    $ready=false; $done=true;
                } catch (DomainException $e) {
                    if (http_response_code()<400) http_response_code(422);
                    $message=$e->getMessage();
                }
            }
        }
    } catch (Throwable) { if (http_response_code()<400) http_response_code(503); $ready=false; }
    require __DIR__.'/../views/erp/reset.php';
}
