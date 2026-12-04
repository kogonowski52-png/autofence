<?php
declare(strict_types=1);

require __DIR__.'/../app/quotes.php';
require __DIR__.'/../app/catalog.php';
require __DIR__.'/../app/sales/bootstrap.php';
$config=require $argv[1];
if (!$config['quote_demo']||!str_contains($config['database']['dsn'],'dbname=af_build1006_')) {
    throw new RuntimeException('Run this test in an isolated Build 1006 demo database.');
}
if (!function_exists('pcntl_fork')) throw new RuntimeException('This concurrent test needs pcntl locally.');
$tag='Równoległe zapisanie '.bin2hex(random_bytes(5));
$children=[];
for ($i=0;$i<8;$i++) {
    $pid=pcntl_fork();
    if ($pid===-1) throw new RuntimeException('Could not start test process.');
    if ($pid===0) {
        try {
            $db=quoteConnection($config['database']);
            salesSaveOffer($db,['title'=>$tag,'variants'=>[['name'=>'Standard','lines'=>[salesBlankLine('Wpis testowy')]]]],salesSettings($db),1);
            exit(0);
        } catch (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1); }
    }
    $children[]=$pid;
}
foreach ($children as $pid) {
    pcntl_waitpid($pid,$status);
    if (!pcntl_wifexited($status)||pcntl_wexitstatus($status)!==0) throw new RuntimeException('A concurrent insert did not complete.');
}
$db=quoteConnection($config['database']);
$numbers=salesQuery($db,'SELECT number FROM af_sales_offers WHERE title=?',[$tag])->fetchAll(PDO::FETCH_COLUMN);
if (count($numbers)!==8||count(array_unique($numbers))!==8) throw new RuntimeException('Offer numbers were not unique.');
echo "OK osiem równoległych zapisów z unikatowymi numerami ofert\n";
