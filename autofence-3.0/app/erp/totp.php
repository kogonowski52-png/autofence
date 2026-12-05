<?php
declare(strict_types=1);

function erpTotpKey(array $config): string
{
    if (strlen($config['quote_rate_key'])<32) throw new DomainException('Konfiguracja instalacji wymaga klucza sesji o długości co najmniej 32 znaków.');
    return hash_hmac('sha256','autofence-totp',$config['quote_rate_key'],true);
}

function erpBase32(string $bytes): string
{
    $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits='';
    foreach (str_split($bytes) as $byte) $bits.=str_pad(decbin(ord($byte)),8,'0',STR_PAD_LEFT);
    return implode('',array_map(static fn(string $group): string => $alphabet[bindec(str_pad($group,5,'0'))],str_split($bits,5)));
}

function erpTotpCode(string $bytes,int $step): string
{
    $mac=hash_hmac('sha1',pack('N2',intdiv($step,4294967296),$step%4294967296),$bytes,true);
    $offset=ord($mac[19])&15;
    $number=unpack('N',substr($mac,$offset,4))[1]&0x7fffffff;
    return str_pad((string)($number%1000000),6,'0',STR_PAD_LEFT);
}

function erpTotpStep(string $bytes,string $code): ?int
{
    if (!preg_match('/\A[0-9]{6}\z/D',$code)) return null;
    $step=intdiv(time(),30);
    foreach ([$step,$step-1,$step+1] as $candidate) if (hash_equals(erpTotpCode($bytes,$candidate),$code)) return $candidate;
    return null;
}

function erpTotpCheck(PDO $db,array $config,int $actor,string $sealed,string $code): bool
{
    $secret=openssl_decrypt(substr($sealed,28),'aes-256-gcm',erpTotpKey($config),OPENSSL_RAW_DATA,substr($sealed,0,12),substr($sealed,12,16),(string)$actor);
    $step=is_string($secret)?erpTotpStep($secret,$code):null;
    if ($step===null) return false;
    return salesQuery($db,'UPDATE af_erp_user_access SET totp_counter=? WHERE user_id=? AND totp_secret=? AND (totp_counter IS NULL OR totp_counter<?)',
        [$step,$actor,$sealed,$step])->rowCount()===1;
}

function erpAccountAction(PDO $db,array $config,string $action,array $post,int $actor): array
{
    if ($action==='erp-totp-start') {
        erpTotpKey($config);
        $_SESSION['af_totp_pending']=['at'=>time(),'secret'=>bin2hex(random_bytes(20))];
        return [];
    }
    $password=setupText($post,'current_password');
    $hash=salesQuery($db,'SELECT password_hash FROM af_admins WHERE id=?',[$actor])->fetchColumn();
    $access=erpAccount($db,$actor);
    if (!$hash||!password_verify($password,$hash)) throw new DomainException('Sprawdź obecne hasło.');
    if ($access['secret']&&!erpTotpCheck($db,$config,$actor,$access['secret'],setupText($post,'current_code'))) {
        throw new DomainException('Wpisz aktualny kod uwierzytelniający.');
    }
    if ($action==='erp-self-password') {
        $new=erpPassword(setupText($post,'new_password'));
        salesQuery($db,'UPDATE af_admins SET password_hash=? WHERE id=?',[$new,$actor]);
        $_SESSION['af_admin_fingerprint']=hash('sha256',$new);
        session_regenerate_id(true);
    } elseif ($action==='erp-totp-disable') {
        salesQuery($db,'UPDATE af_erp_user_access SET totp_secret=NULL,totp_counter=NULL WHERE user_id=?',[$actor]);
    } elseif ($action==='erp-totp-enable') {
        $pending=$_SESSION['af_totp_pending']??[];
        $secret=isset($pending['secret'])&&$pending['at']>=time()-600?hex2bin($pending['secret']):false;
        $step=$secret?erpTotpStep($secret,setupText($post,'new_code')):null;
        if ($step===null) throw new DomainException('Wygeneruj klucz i wpisz kod z aplikacji uwierzytelniającej.');
        $iv=random_bytes(12);
        $encrypted=openssl_encrypt($secret,'aes-256-gcm',erpTotpKey($config),OPENSSL_RAW_DATA,$iv,$tag,(string)$actor);
        if ($encrypted===false) throw new RuntimeException('Nie można zabezpieczyć klucza.');
        salesQuery($db,'INSERT INTO af_erp_user_access(user_id,role_key,totp_secret,totp_counter) VALUES(?,?,?,?)
            ON DUPLICATE KEY UPDATE totp_secret=VALUES(totp_secret),totp_counter=VALUES(totp_counter)',[$actor,$access['role'],$iv.$tag.$encrypted,$step]);
        unset($_SESSION['af_totp_pending']);
    } else throw new DomainException('Wybierz operację konta.');
    salesEvent($db,'user',$actor,'erp_account_security',$actor);
    return [];
}
