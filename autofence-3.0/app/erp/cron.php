<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
chdir(dirname(__DIR__,2));
require 'app/quotes.php';
require 'app/catalog.php';
require 'app/catalog-admin.php';
require 'app/install.php';
require 'app/sales/bootstrap.php';
$config=array_replace(require 'config/example.php',require 'config/local.php');
$db=quoteConnection($config['database']);
if (!erpMigrated($db,'1007.6')) { fwrite(STDERR,"Zastosuj migrację 1007.6.\n"); exit(1); }
$mail=in_array('--mail',$argv,true);
$actors=$db->query('SELECT id FROM af_admins ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$processed=$failed=0;
foreach ($actors as $id) {
    $id=(int)$id;
    $access=erpAccount($db,$id);
    try {
        $processed+=erpRefreshAlerts($db,$id,$access);
        if ($mail) erpMailAlerts($db,$config,$id,$access);
    } catch (Throwable $e) {
        ++$failed;
        fwrite(STDERR,'AutoFence: błąd powiadomień dla konta #'.$id.'.'.PHP_EOL);
    }
}
printf("Powiadomienia: %d pozycji zaktualizowanych, %d błędów.\n",$processed,$failed);
exit($failed?1:0);
