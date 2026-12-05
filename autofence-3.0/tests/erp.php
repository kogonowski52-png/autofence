<?php
declare(strict_types=1);

chdir(dirname(__DIR__));
foreach (['content','estimates','design','fence-geometry','planner','quotes','catalog','install','sales/bootstrap','sales/documents'] as $module) require 'app/'.$module.'.php';

$pricing = require 'config/pricing.php';
require 'tests/erp-operations.php';
require 'tests/erp-stock.php';
require 'tests/erp-finance.php';
require 'tests/erp-aftercare.php';
require 'tests/erp-access.php';

function erpAssert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function erpReject(Closure $operation, string $message): void
{
    try { $operation(); }
    catch (DomainException) { return; }
    throw new RuntimeException($message);
}

if (($argv[1]??null)==='--stock-child') {
    $fixture=salesReadJson(stream_get_contents(STDIN));
    if (!preg_match('/\bdbname=af_build1006_test_[0-9a-f]{12}\b/',$fixture['config']['dsn']??'')) exit(2);
    $db=quoteConnection($fixture['config']);
    try {
        erpMoveStock($db,['id'=>$fixture['item'],'kind'=>'issue','quantity'=>'1','request_key'=>bin2hex(random_bytes(16))],$fixture['actor']);
        echo "issued\n";
    } catch (DomainException) { echo "denied\n"; }
    exit;
}
$config = require ($argv[1] ?? 'config/local.php');
$connection = $config['database'];
if (empty($config['quote_demo']) || !preg_match('/\bdbname=af_build1006_[a-z0-9_]+\b/i', $connection['dsn'])) {
    throw new RuntimeException('Run the ERP suite with a disposable demo database connection.');
}
$adminConnection = $connection;
$adminConnection['dsn'] = preg_replace('/;?\bdbname=[^;]+/', '', $connection['dsn']);
$server = quoteConnection($adminConnection);
$testSchema = 'af_build1006_test_'.bin2hex(random_bytes(6));
$server->exec("CREATE DATABASE `$testSchema` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $connection['dsn'] = rtrim($adminConnection['dsn'],';').';dbname='.$testSchema;
    $db = quoteConnection($connection);
    $prior = array_intersect_key(migrationFiles(), array_fill_keys(['1002','1003','1004','1005','1006'], true));
    erpAssert(migrateDatabase($db,$prior) === array_map('strval', array_keys($prior)), 'Build 1006 fixtures failed to migrate.');

    $db->exec("INSERT INTO af_admins(email,password_hash) VALUES ('erp-admin@example.test','test-fixture')");
    $actor = (int)$db->lastInsertId();
    $alice = salesSaveClient($db, ['kind'=>'person','name'=>'Karta główna','email'=>'crm@example.test','site_address'=>'Adres główny'], $actor);
    $alias = salesSaveClient($db, ['kind'=>'person','name'=>'Karta dodatkowa','email'=>'crm@example.test','site_address'=>'Drugi adres','duplicate_confirm'=>'1'], $actor);
    $other = salesSaveClient($db, ['kind'=>'person','name'=>'Inna osoba','email'=>'other@example.test'], $actor);
    salesQuery($db, "INSERT INTO quote_requests(reference,created_at,full_name,email,locality,project_type,message,total_cents)
         VALUES('TEST1007CRM00001',UTC_TIMESTAMP(),'Test CRM','crm@example.test','Łomża','dom','Dane demonstracyjne',12300)");
    $quote = (int)$db->lastInsertId();
    salesSetInquiry($db,$quote,'measurement',$alias,'Zachowaj notatkę',$actor);
    $offer = salesSaveOffer($db,['client_id'=>$alias,'quote_id'=>$quote,'title'=>'Test CRM','variants'=>[
        ['name'=>'Standard','lines'=>[array_replace(salesBlankLine('Ogrodzenie'),['sale'=>'100','material'=>'55'])]],
    ]],salesSettings($db),$actor);
    $snapshot = salesOne($db,'SELECT snapshot FROM af_sales_versions WHERE offer_id=?',[$offer['id']])['snapshot'];
    $legacyLink=salesLink($db,salesVersion($db,$offer['id']),gmdate('Y-m-d H:i:s',time()+3600),$actor);
    $legacyFile=salesStoreFile($db,['label'=>'test-historyczny.pdf','mime'=>'application/pdf','content'=>'%PDF- fixture'],
        $quote,$actor,'attachment');
    $products=(int)$db->query('SELECT COUNT(*) FROM af_catalog_products')->fetchColumn();
    erpAssert(!erpMigrated($db), 'The CRM migration should start pending.');
    erpAssert(in_array('1007',migrateDatabase($db),true), 'Upgrade failed to apply migration 1007.');
    erpAssert(migrateDatabase($db) === [], 'Migration is not repeatable.');
    $db->exec("DELETE FROM af_migrations WHERE version='1007.7'");
    erpAssert(migrateDatabase($db)===['1007.7'],'Interrupted index migration could not be repeated.');
    erpAssert((int)salesLinkByToken($db,basename($legacyLink['path']))['id']===$legacyLink['id'],'Legacy offer link was changed.');
    erpAssert(salesOne($db,'SELECT content FROM af_sales_files WHERE id=?',[$legacyFile])['content']==='%PDF- fixture','Legacy attachment was changed.');
    erpAssert((int)$db->query('SELECT COUNT(*) FROM af_catalog_products')->fetchColumn()===$products,'Catalog rows changed during the upgrade.');
    erpAssert(salesOne($db,'SELECT password_hash FROM af_admins WHERE id=?',[$actor])['password_hash']==='test-fixture', 'Administrator was changed.');
    erpAssert(salesInquiry($db,$quote)['notes']==='Zachowaj notatkę', 'Existing inquiry was changed.');

    $deal = salesOne($db,crmDealSelect().' WHERE q.id=?',[$quote]);
    erpAssert($deal['stage']==='measurement', 'A Build 1006 inquiry lost its current stage.');
    crmSaveDeal($db,['id'=>$quote,'from'=>'measurement','card_version'=>'0','owner_id'=>$actor,'due_at'=>'2027-01-21T11:30',
        'priority'=>'high'],$actor,'erp-deal-save');
    erpReject(static fn()=>crmSaveDeal($db,['id'=>$quote,'from'=>'measurement','card_version'=>'0'],$actor,'erp-deal-save'), 'Stale deal edit was accepted.');
    crmSaveDeal($db,['id'=>$quote,'from'=>'measurement','stage'=>'design'],$actor,'erp-deal-move');
    erpReject(static fn()=>crmSaveDeal($db,['id'=>$quote,'from'=>'measurement','stage'=>'lost'],$actor,'erp-deal-move'), 'Stale deal move was accepted.');
    erpAssert(salesInquiry($db,$quote)['status']==='pricing', 'Related inquiry did not retain a compatible status.');
    erpAssert(salesOne($db,crmDealSelect().' WHERE q.id=?',[$quote])['stage']==='design', 'Detailed stage was lost.');

    crmClientAction($db,'erp-client-tags',['id'=>$alias,'tags'=>'Pomiar, Bramtex'],$actor);
    crmClientAction($db,'erp-client-contact',['id'=>$alias,'kind'=>'call','body'=>'Zadzwonić po pomiarze','occurred_at'=>'2027-01-10T12:30'],$actor);
    crmClientAction($db,'erp-client-site',['id'=>$alias,'label'=>'Brama','address'=>'Testowa 2'],$actor);
    crmClientAction($db,'erp-client-archive',['id'=>$alias],$actor);
    erpReject(static fn()=>salesSaveClient($db,['id'=>$alias,'kind'=>'person','name'=>'Zmiana archiwum'],$actor), 'Archived client was editable.');
    crmClientAction($db,'erp-client-restore',['id'=>$alias],$actor);
    erpReject(static fn()=>crmMergeClients($db,$alias,$other,true,$actor), 'Unrelated clients were merged.');

    $values = ['title'=>'Przegląd miesięczny','kind'=>'call','priority'=>'high','owner_id'=>$actor,'quote_id'=>$quote,
        'due_at'=>'2027-01-31T12:30','reminder_at'=>'2027-01-30T12:30','frequency'=>'monthly','checklist'=>"Ustalić termin\nWysłać potwierdzenie"];
    $task = crmSaveTask($db,$values,$actor);
    erpReject(static fn()=>crmCompleteTask($db,['id'=>$task,'version'=>1],$actor), 'An unchecked task was completed.');
    crmMergeClients($db,$alias,$alice,true,$actor);
    erpAssert((int)crmCanonicalClient($db,$alias)['id']===$alice, 'Client alias does not resolve.');
    erpAssert((int)salesInquiry($db,$quote)['client_id']===$alice, 'Inquiry was not transferred.');
    erpAssert((int)salesVersion($db,$offer['id'])['client_id']===$alice, 'Offer was not transferred.');
    erpAssert(salesOne($db,'SELECT snapshot FROM af_sales_versions WHERE offer_id=?',[$offer['id']])['snapshot']===$snapshot, 'Offer revision was rewritten.');
    erpAssert((int)salesQuery($db,'SELECT COUNT(*) FROM af_crm_client_sites WHERE client_id=?',[$alice])->fetchColumn()===2, 'Investment addresses were lost.');
    erpAssert((int)salesOne($db,'SELECT client_id FROM af_crm_tasks WHERE id=?',[$task])['client_id']===$alice, 'Task was not transferred.');
    erpAssert((int)salesQuery($db,'SELECT COUNT(*) FROM af_crm_client_tags WHERE client_id=?',[$alice])->fetchColumn()===2, 'Tags were not copied.');
    erpAssert((int)salesQuery($db,'SELECT COUNT(*) FROM af_crm_contacts WHERE client_id=?',[$alice])->fetchColumn()===1, 'Contact history was not transferred.');

    crmSaveTask($db,$values+['id'=>$task,'version'=>1,'checked'=>array_map(static fn(string $line): string => hash('sha256',$line),explode("\n",$values['checklist']))],$actor);
    crmCompleteTask($db,['id'=>$task,'version'=>2],$actor);
    crmCompleteTask($db,['id'=>$task,'version'=>2],$actor);
    $next = salesOne($db,'SELECT * FROM af_crm_tasks WHERE previous_id=?',[$task]);
    erpAssert($next && erpLocalDate($next['due_at'])==='2027-02-28T12:30', 'Monthly recurrence did not clamp to the final day.');
    erpAssert(erpUtc(crmNextTaskDate($next))==='2027-03-31 10:30:00', 'Monthly recurrence lost its anchor across DST.');
    erpAssert(!salesReadJson($next['checklist'])[0]['done'], 'New checklist should start unchecked.');
    erpAssert(count(erpDashboard($db,'kwartal',$actor)['trend'])===4, 'Dashboard chart did not return quarterly data.');
    [$job,$measure]=testErpOperations($db,$actor,$alice,$quote,$offer['id']);
    [$purchase,$work,$item]=testErpStock($db,$connection,$actor,$job);
    testErpFinance($db,$actor,$job,$purchase,$work,$item,$measure);
    testErpAftercare($db,$actor,$alice,$job);
    testErpAccess($db,$actor,$config);
    echo "OK migracja Build 1006, CRM, scalenie, historia lejka, zadania cykliczne i dashboard\n";
} finally {
    $server->exec("DROP DATABASE `$testSchema`");
}
