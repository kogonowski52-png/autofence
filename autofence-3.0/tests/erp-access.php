<?php
declare(strict_types=1);

function testErpAccess(PDO $db,int $owner,array $config): void
{
    erpAssert(erpAccount($db,$owner)['role']==='owner','Default owner lost the inherited administrator access.');
    $expected=['administrator'=>['sprzedaz-ustawienia',null],'sales'=>['lejek','uzytkownicy'],'estimator'=>['rms','magazyn'],
        'workshop'=>['warsztat','finanse'],'warehouse'=>['magazyn','oferty'],'technician'=>['serwis','klienci']];
    foreach ($expected as $role=>[$allow,$deny]) {
        [$id]=erpAccessSave($db,'erp-user-save',[
            'email'=>$role.'@account.example.test','password'=>'fixture-autorization-1007','role'=>$role,
        ],$owner);
        $access=erpAccount($db,$id);
        erpAssert(erpAllowRoute($access,$allow)&&(!$deny||!erpAllowRoute($access,$deny)),'Incorrect baseline access for '.$role);
        if ($role==='warehouse') {
            erpAssert(!erpActionRight($access,'magazyn','offer-save'),'Offer API could be reached through a warehouse route.');
            erpAssert(!erpDocumentAllowed($access,'rozliczenie'),'Warehouse access includes private settlement PDF.');
            [$id]=erpAccessSave($db,'erp-user-save',['id'=>$id,'email'=>$role.'@account.example.test','role'=>$role,'custom'=>'1','rights'=>['tasks']],$owner);
            erpAssert(!erpAllowRoute(erpAccount($db,$id),'magazyn')&&erpAllowRoute(erpAccount($db,$id),'zadania'),'Edited rights were ignored.');
            $path=erpIssueReset($db,$id,$owner);
            $token=basename($path);
            erpResetPassword($db,$token,'fixture-noweh aslo-1007');
            erpReject(static fn()=>erpResetPassword($db,$token,'fixture-powtorzone-1007'),'Reset link was reusable.');
            erpAssert(password_verify('fixture-noweh aslo-1007',salesQuery($db,'SELECT password_hash FROM af_admins WHERE id=?',[$id])->fetchColumn()),'Password reset did not change the stored hash.');
        }
    }
    $installer=(int)$db->query('SELECT account_id FROM af_erp_employees WHERE account_id IS NOT NULL LIMIT 1')->fetchColumn();
    erpAssert(erpAllowRoute(erpAccount($db,$installer),'montaz')&&!erpAllowRoute(erpAccount($db,$installer),'finanse'),'Installer lacks isolation.');
    erpAssert(!erpAllowRoute(['enforced'=>true,'role'=>'customer','disabled'=>false,'rights'=>[]],'dashboard'),'Customer role can enter the office.');
    erpAssert(erpBase32('foo')==='MZXW6'&&erpTotpCode('12345678901234567890',1)==='287082','TOTP primitives differ from the RFC fixtures.');
    $secret=random_bytes(20);
    $iv=random_bytes(12);
    $key=erpTotpKey($config+['quote_rate_key'=>str_repeat('f',64)]);
    $cipher=openssl_encrypt($secret,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,(string)$owner);
    $sealed=$iv.$tag.$cipher;
    salesQuery($db,'UPDATE af_erp_user_access SET totp_secret=? WHERE user_id=?',[$sealed,$owner]);
    $code=erpTotpCode($secret,intdiv(time(),30));
    erpAssert(erpTotpCheck($db,$config+['quote_rate_key'=>str_repeat('f',64)],$owner,$sealed,$code),'Current valid TOTP was rejected.');
    erpAssert(!erpTotpCheck($db,$config+['quote_rate_key'=>str_repeat('f',64)],$owner,$sealed,$code),'TOTP accepted a replay.');
    erpRefreshAlerts($db,$owner,erpAccount($db,$owner));
    $first=(int)salesQuery($db,'SELECT COUNT(*) FROM af_erp_alerts WHERE user_id=?',[$owner])->fetchColumn();
    erpRefreshAlerts($db,$owner,erpAccount($db,$owner));
    erpAssert($first>0&&(int)salesQuery($db,'SELECT COUNT(*) FROM af_erp_alerts WHERE user_id=?',[$owner])->fetchColumn()===$first,'Refreshing alerts created duplicates.');
    echo "OK role, dostęp do API i dokumentów, reset jednorazowy, TOTP i powiadomienia bez CRON\n";
}
