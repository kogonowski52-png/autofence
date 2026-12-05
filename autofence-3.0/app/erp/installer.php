<?php
declare(strict_types=1);

function erpInstallerEmployee(PDO $db,int $actor): ?array
{
    if (!erpMigrated($db,'1007.2')) return null;
    return salesOne($db,'SELECT id,name,active FROM af_erp_employees WHERE account_id=?',[$actor]);
}

function erpInstallerJob(PDO $db,int $employee,int $job): ?array
{
    return salesOne($db,"SELECT j.id,j.number,j.title,j.address,j.work_scope,j.snapshot,j.project_json,j.status,j.progress,c.name AS crew
        FROM af_erp_jobs j JOIN af_erp_crews c ON c.id=j.crew_id AND c.active=1
        JOIN af_erp_crew_members m ON m.crew_id=j.crew_id JOIN af_erp_employees e ON e.id=m.employee_id AND e.active=1
        WHERE e.id=? AND j.id=? AND j.status NOT IN ('closed','cancelled')",[$employee,$job]);
}

function erpInstallerAccount(PDO $db,array $post,int $actor): int
{
    $id = salesId($post['id']??null);
    $password = salesText($post,'password',72,true);
    if (strlen($password)<12 || strlen($password)>72) {
        throw new DomainException('Użyj hasła o długości co najmniej 12 znaków i maksymalnie 72 bajtów.');
    }
    $hash = password_hash($password,PASSWORD_DEFAULT);
    return salesAtomic($db,static function () use ($db,$id,$hash,$actor): int {
        $employee = salesOne($db,'SELECT * FROM af_erp_employees WHERE id=? FOR UPDATE',[$id]);
        if (!$employee||!$employee['active']) throw new DomainException('Wybierz aktywną kartę pracownika.');
        $email = salesEmail($employee,'email',true);
        if (salesOne($db,'SELECT id FROM af_admins WHERE email=? AND id<>?',[$email,$employee['account_id']??0])) {
            throw new DomainException('Istnieje konto z tym adresem. Użyj oddzielnego adresu pracownika.');
        }
        if ($employee['account_id']) {
            salesQuery($db,'UPDATE af_admins SET email=?,password_hash=? WHERE id=?',[$email,$hash,$employee['account_id']]);
        } else {
            salesQuery($db,'INSERT INTO af_admins(email,password_hash) VALUES(?,?)',[$email,$hash]);
            salesQuery($db,'UPDATE af_erp_employees SET account_id=? WHERE id=?',[(int)$db->lastInsertId(),$id]);
        }
        salesEvent($db,'employee',$id,'erp_installer_account',$actor);
        return $id;
    });
}

function erpInstallerPanel(PDO $db,array $employee,array $versions,string $method): array
{
    salesPrivacy();
    $actor=(int)$_SESSION['af_admin'];
    $id=salesId($_GET['id']??null);
    $job=$id?erpInstallerJob($db,(int)$employee['id'],$id):null;
    $flash=$_SESSION['sales_flash']??[];
    unset($_SESSION['sales_flash']);
    if (($id&&!$job)||isset($_GET['plik'])||isset($_GET['api'])) {
        http_response_code(404);
        return ['responded'=>true];
    }
    if ($method==='POST' && setupText($_POST,'action')!=='login') {
        try {
            setupProtection();
            if (!$id||setupText($_POST,'action')!=='erp-installer-log') {
                http_response_code(403);
                return ['responded'=>true];
            }
            erpJobLog($db,['id'=>$id]+$_POST,$_FILES['documents']??[],$actor,(int)$employee['id']);
            salesFlash('Dodano wpis wykonawczy.',salesUrl('montaz',['id'=>$id]));
            return ['responded'=>true];
        } catch (DomainException $e) {
            http_response_code(422);
            $error=$e->getMessage();
        } catch (Throwable) {
            if (http_response_code()<400) http_response_code(503);
            $error='Nie udało się zapisać wpisu. Odśwież formularz i spróbuj ponownie.';
        }
    }
    if ($job && ($_GET['format']??'')==='json') {
        salesJsonDownload('autofence-projekt-montazu-'.$id,salesReadJson($job['project_json']));
        return ['responded'=>true];
    }
    if ($job && isset($_GET['zalacznik'])) {
        $file = salesOne($db,"SELECT content,mime,label FROM af_erp_files WHERE scope='job' AND record_id=? AND id=? AND uploaded_by=?",
            [$id,salesId($_GET['zalacznik']),$actor]);
        if (!$file) http_response_code(404);
        else salesFileResponse($file,true);
        return ['responded'=>true];
    }
    return ['responded'=>false,'db'=>$db,'module'=>'montaz','settings'=>[],'versions'=>$versions,'actor'=>$actor,
        'flash'=>$flash,'error'=>$error??'','id'=>$id,'installer'=>$employee,'job'=>$job,'access'=>erpAccount($db,$actor)];
}
