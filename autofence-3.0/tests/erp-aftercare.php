<?php
declare(strict_types=1);

function testErpAftercare(PDO $db,int $actor,int $client,int $job): void
{
    $tender=erpTenderSave($db,'erp-tender-save',['person_id'=>$client,'title'=>'Przetarg testowy','buyer'=>'Jednostka przykładowa',
        'locality'=>'Łomża','industry'=>'automation','deadline'=>'2027-02-02T10:00','scope'=>'Modernizacja bramy',
        'quote_net'=>'1000','quote_gross'=>'1230','expected_cost'=>'750','status'=>'won','checklist'=>'Referencje',
        'rivals'=>"Oferta A | 980\nOferta B | 1100"],[],$actor);
    $second=erpTenderConvert($db,$tender,$actor);
    erpAssert($second===erpTenderConvert($db,$tender,$actor),'Won tender was converted twice.');
    erpAssert((int)erpJob($db,$second)['contract_gross']===123000,'Tender terms were not copied.');
    $fixture=['label'=>'zdjecie.webp','mime'=>'image/webp','content'=>file_get_contents('public/assets/product-slat-320.webp')];
    salesAtomic($db,static function()use($db,$job,$second,$actor,$fixture): void {
        erpSaveFiles($db,'job',$job,$actor,[$fixture]); erpSaveFiles($db,'job',$second,$actor,[$fixture]);
    });
    $file=(int)erpFiles($db,'job',$job)[0]['id'];
    $foreign=(int)erpFiles($db,'job',$second)[0]['id'];
    erpReject(static fn()=>erpCustomerManage($db,'erp-customer-share',['id'=>$job,'file_id'=>$foreign,'shared'=>'1'],$actor),
        'A different job attachment could be shared.');
    erpAssert(erpCustomerFile($db,$job,$file)===null,'Private attachment appeared without permission.');
    erpCustomerManage($db,'erp-customer-share',['id'=>$job,'file_id'=>$file,'shared'=>'1'],$actor);
    erpAssert(erpCustomerFile($db,$second,$file)===null && erpCustomerFile($db,$job,$file)!==null,'File scope was not enforced.');
    $token=basename(erpCustomerLink($db,$job,gmdate('Y-m-d H:i:s',time()+1800),$actor));
    $link=erpCustomerLinkRow($db,$token);
    erpAssert((int)$link['job_id']===$job,'Private link did not resolve its own job.');
    erpCustomerSubmit($db,$token,['category'=>'question','subject'=>'Termin','body'=>'Proszę o potwierdzenie.']);
    erpCustomerSubmit($db,$token,['category'=>'service','subject'=>'Brama się zatrzymuje','body'=>'Urządzenie zatrzymuje się w trakcie ruchu.','device'=>'motor']);
    $portal=erpCustomerView($db,$job);
    erpAssert(count($portal['tickets'])===1 && count($portal['messages'])===1 && erpCustomerView($db,$second)['messages']===[],
        'Message and service ticket were not scoped.');
    erpAssert(!isset($portal['snapshot'],$portal['client_id'],$portal['publicOffer']['variant']['cost']), 'Private investment included internal data.');
    $ticket=(int)$portal['tickets'][0]['id'];
    $date=(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d');
    erpServiceSave($db,'erp-service-repair',['id'=>$ticket,'repaired_on'=>$date,'work_done'=>'Wykonano test poprawności pracy.',
        'materials'=>'Przewód','cost'=>'65'],[],$actor);
    $service=salesOne($db,'SELECT * FROM af_erp_service WHERE id=?',[$ticket]);
    erpAssert(str_starts_with(erpServicePdf($db,$service,false),'%PDF-'),'Could not generate repair PDF.');
    erpAssert(!str_contains(salesJson(erpCustomerView($db,$job)),'Wykonano test poprawności pracy.'),'Repair notes appeared in the public view.');
    erpCustomerManage($db,'erp-customer-revoke',['id'=>$job,'link_id'=>$link['id']],$actor);
    erpAssert(erpCustomerLinkRow($db,$token)===null,'Revoked link remains usable.');
    echo "OK izolacja strefy klienta, zgłoszenie i naprawa, przetarg i powtórzenie konwersji\n";
}
