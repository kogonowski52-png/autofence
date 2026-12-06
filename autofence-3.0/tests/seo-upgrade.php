<?php
declare(strict_types=1);

foreach (['quotes','estimates','catalog','install','sales/bootstrap'] as $name) require __DIR__.'/../app/'.$name.'.php';

function upgradeCheck(bool $ok,string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

$config = require ($argv[1] ?? __DIR__.'/../config/local.php');
if (empty($config['quote_demo']) || !str_contains($config['database']['dsn'],'dbname=af_build1006_')) {
    throw new RuntimeException('Run this upgrade test with a disposable demo database.');
}
$database = $config['database'];
$database['dsn'] = preg_replace('/;dbname=[^;]+/','',$database['dsn']);
$server = quoteConnection($database);
$schema = 'af_build1006_upgrade_'.bin2hex(random_bytes(6));
$server->exec('CREATE DATABASE '.$schema.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
try {
    $database['dsn'] .= ';dbname='.$schema;
    $db = quoteConnection($database);
    $prior = array_filter(migrationFiles(),static fn($key): bool => version_compare((string)$key,'1008','<'),ARRAY_FILTER_USE_KEY);
    migrateDatabase($db,$prior);
    $db->exec("INSERT INTO af_admins(email,password_hash) VALUES ('upgrade-fixture@example.test','qa-hash')");
    $db->exec("INSERT INTO quote_requests(reference,created_at,full_name,email,locality,project_type,message,total_cents)
        VALUES ('AF1007UPGRADE001',UTC_TIMESTAMP(),'Test migracji','upgrade-fixture@example.test','Łomża','dom','Dane zachowane w teście',12300)");
    $quote = (int)$db->lastInsertId();
    salesRecordInquiry($db,$quote,'project','Realizacja testowa',[],1);
    $offer = salesSaveOffer($db,['quote_id'=>$quote,'title'=>'Wersja przed aktualizacją','variants'=>[
        ['name'=>'Standard','lines'=>[salesBlankLine('Wpis testowy')]],
    ]],salesSettings($db),1);
    salesStoreFile($db,['label'=>'zachowany.pdf','mime'=>'application/pdf','content'=>'%PDF- fixture'],$quote,1,'attachment');
    $versions = migrateDatabase($db);
    upgradeCheck($versions===['1008','1008.2','1008.3','1008.4','1008.5','1008.6','1010.5'], 'SEO migration order changed.');
    upgradeCheck(migrateDatabase($db)===[], 'The upgrade cannot be repeated safely.');
    upgradeCheck((int)$db->query('SELECT COUNT(*) FROM af_catalog_products')->fetchColumn()>=86, 'A catalog item was lost.');
    upgradeCheck(salesInquiry($db,$quote)['message']==='Dane zachowane w teście', 'The inquiry changed.');
    upgradeCheck(salesVersion($db,$offer['id'])['snapshot']['title']==='Wersja przed aktualizacją', 'The offer changed.');
    upgradeCheck(salesOne($db,'SELECT content FROM af_sales_files WHERE quote_id=?',[$quote])['content']==='%PDF- fixture', 'The attachment changed.');
    upgradeCheck(salesOne($db,'SELECT password_hash FROM af_admins WHERE id=1')['password_hash']==='qa-hash','The administrator changed.');
    echo "OK aktualizacja Build 1007, zachowane zapytanie, oferta, plik, konto i katalog\n";
} finally {
    $server->exec('DROP DATABASE '.$schema);
}
