<?php
declare(strict_types=1);

const ERP_PURCHASE_STATES = ['draft'=>'Robocze','approved'=>'Zatwierdzone','ordered'=>'Zamówione','received'=>'Odebrane','cancelled'=>'Anulowane'];
const ERP_PURCHASE_SOURCES = ['manual'=>'Tworzenie ręczne','minimum'=>'Minimalne stany magazynowe','job'=>'Zapotrzebowanie realizacji'];
const ERP_PAYMENT_STATES = ['unpaid'=>'Nieopłacone','partial'=>'Częściowo opłacone','paid'=>'Opłacone'];

function erpStockOptions(PDO $db): array
{
    return [''=>'Wybierz materiał'] + $db->query("SELECT id,CONCAT(sku,' · ',name,' [',unit,']') FROM af_erp_stock WHERE active=1 ORDER BY sku LIMIT 400")->fetchAll(PDO::FETCH_KEY_PAIR);
}

function erpSupplierSave(PDO $db,string $action,array $post,array $files,int $actor): int
{
    $id=salesId($post['id']??null);
    if ($action==='erp-supplier-price') {
        $item=salesId($post['item_id']??null);
        if (!salesOne($db,'SELECT id FROM af_erp_suppliers WHERE id=? AND active=1',[$id])
            || !salesOne($db,'SELECT id FROM af_erp_stock WHERE id=? AND active=1',[$item])) throw new DomainException('Sprawdź dostawcę i materiał.');
        $price=salesAmount($post['unit_price']??null,'Cena zakupu');
        $discount=salesDecimal($post['discount']??null,2,10000,'Rabat');
        $days=erpInteger($post['lead_days']??'0',0,730,'Termin dostawy w dniach');
        return salesAtomic($db,static function()use($db,$id,$item,$price,$discount,$days,$actor): int {
            salesQuery($db,'INSERT INTO af_erp_supplier_prices(supplier_id,item_id,unit_price,discount,lead_days) VALUES(?,?,?,?,?)
                ON DUPLICATE KEY UPDATE unit_price=VALUES(unit_price),discount=VALUES(discount),lead_days=VALUES(lead_days)',[$id,$item,$price,$discount,$days]);
            salesEvent($db,'supplier',$id,'erp_supplier_price',$actor);
            return $id;
        });
    }
    if ($action!=='erp-supplier-save') throw new DomainException('Wybierz operację dostawcy.');
    $value=[salesText($post,'name',180,true),salesText($post,'nip',24),salesText($post,'address',300),salesText($post,'representative',150),
        salesEmail($post,'email'),salesText($post,'phone',32),salesText($post,'terms',3500),salesText($post,'notes',3500),(int)(($post['active']??'')==='1')];
    $uploads=salesReadUploads($files,true);
    return salesAtomic($db,static function()use($db,$id,$value,$actor,$uploads): int {
        if ($id) {
            if (!salesOne($db,'SELECT id FROM af_erp_suppliers WHERE id=? FOR UPDATE',[$id])) throw new DomainException('Nie znaleziono dostawcy.');
            salesQuery($db,'UPDATE af_erp_suppliers SET name=?,nip=?,address=?,representative=?,email=?,phone=?,terms=?,notes=?,active=? WHERE id=?',[...$value,$id]);
        } else {
            salesQuery($db,'INSERT INTO af_erp_suppliers(name,nip,address,representative,email,phone,terms,notes,active) VALUES(?,?,?,?,?,?,?,?,?)',$value);
            $id=(int)$db->lastInsertId();
        }
        erpSaveFiles($db,'supplier',$id,$actor,$uploads);
        salesEvent($db,'supplier',$id,'erp_supplier_saved',$actor);
        return $id;
    });
}

function erpProcurementLock(PDO $db): void
{
    salesQuery($db,'INSERT INTO af_erp_procurement_lock(id) VALUES(1) ON DUPLICATE KEY UPDATE id=id');
}

function erpSupplierRate(array $row): int
{
    return (int)$row['unit_price']-salesScale((int)$row['unit_price'],(int)$row['discount'],10000);
}

function erpPurchaseLine(PDO $db,int $order,int $item,int $quantity,int $rate): void
{
    $stock=salesOne($db,'SELECT sku,name,unit FROM af_erp_stock WHERE id=? AND active=1',[$item]);
    if (!$stock) throw new DomainException('Wybierz aktywny materiał.');
    erpWholeUnits($stock['unit'],$quantity);
    if (!$quantity) {
        salesQuery($db,'DELETE FROM af_erp_purchase_lines WHERE purchase_id=? AND item_id=?',[$order,$item]);
        return;
    }
    salesQuery($db,'INSERT INTO af_erp_purchase_lines(purchase_id,item_id,sku,name,unit,quantity,rate_cents) VALUES(?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),rate_cents=VALUES(rate_cents),sku=VALUES(sku),name=VALUES(name),unit=VALUES(unit)',
        [$order,$item,$stock['sku'],$stock['name'],$stock['unit'],$quantity,$rate]);
}

function erpPurchaseCreate(PDO $db,array $post,int $actor): int
{
    $supplier=salesId($post['supplier_id']??null);
    $source=salesChoice($post,'source',ERP_PURCHASE_SOURCES);
    $job=erpOptionalId($post['job_id']??null);
    $delivery=salesDate($post['delivery_due']??null);
    $notes=salesText($post,'notes',2400);
    return salesAtomic($db,static function()use($db,$supplier,$source,$job,$delivery,$notes,$actor): int {
        erpProcurementLock($db);
        $vendor=salesOne($db,'SELECT * FROM af_erp_suppliers WHERE id=? AND active=1',[$supplier]);
        if (!$vendor) throw new DomainException('Wybierz aktywnego dostawcę.');
        if (($source==='job'&&!$job)||($job&&!erpJob($db,$job))) throw new DomainException('Wskaż istniejącą realizację.');
        $rates=salesQuery($db,'SELECT * FROM af_erp_supplier_prices WHERE supplier_id=?',[$supplier])->fetchAll(PDO::FETCH_ASSOC);
        $rates=array_column($rates,null,'item_id');
        $needs=[];
        if ($source==='job') {
            foreach (erpJobRequirements($db,$job) as $need) {
                if (isset($rates[$need['id']])&&($qty=erpNeededPurchase($need))) $needs[$need['id']]=$qty;
            }
        } elseif ($source==='minimum') {
            $needs=salesQuery($db,"SELECT s.id,GREATEST(CAST(s.minimum_qty AS SIGNED)-CAST(s.on_hand AS SIGNED)+CAST(s.reserved AS SIGNED)-COALESCE(
                (SELECT SUM(CAST(l.quantity AS SIGNED)) FROM af_erp_purchase_lines l JOIN af_erp_purchase_orders o ON o.id=l.purchase_id
                WHERE l.item_id=s.id AND o.job_id IS NULL AND o.status IN ('draft','approved','ordered')),0),0) AS needed
                FROM af_erp_stock s JOIN af_erp_supplier_prices sp ON sp.item_id=s.id AND sp.supplier_id=?
                WHERE s.active=1 AND s.on_hand-s.reserved<s.minimum_qty HAVING needed>0",[$supplier])->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        if ($source!=='manual'&&!$needs) throw new DomainException('Brak brakujących materiałów w cenniku dostawcy.');
        if (count($needs)>150) throw new DomainException('Podziel zamówienie na partie do 150 pozycji.');
        if (!$delivery && $needs) {
            $maximum=max(array_map(static fn(int $id): int => (int)$rates[$id]['lead_days'],array_keys($needs)));
            $delivery=(new DateTimeImmutable('today',erpWarsaw()))->modify('+'.$maximum.' days')->format('Y-m-d');
        }
        $snapshot=array_intersect_key($vendor,array_fill_keys(['name','nip','address','representative','email','phone','terms'],true));
        salesQuery($db,'INSERT INTO af_erp_purchase_orders(supplier_id,job_id,source,delivery_due,supplier_snapshot,notes,created_at,updated_at)
            VALUES(?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',[$supplier,$job,$source,$delivery?:null,salesJson($snapshot),$notes]);
        $id=(int)$db->lastInsertId();
        $number='ZM/'.(new DateTimeImmutable('now',erpWarsaw()))->format('Y').'/'.str_pad((string)$id,5,'0',STR_PAD_LEFT);
        salesQuery($db,'UPDATE af_erp_purchase_orders SET number=? WHERE id=?',[$number,$id]);
        foreach ($needs as $item=>$qty) erpPurchaseLine($db,$id,(int)$item,(int)$qty,erpSupplierRate($rates[$item]));
        salesEvent($db,'purchase',$id,'erp_purchase_created',$actor,['status'=>$number]);
        return $id;
    });
}

function erpPurchaseUpdate(PDO $db,string $action,array $post,int $actor): int
{
    $id=salesId($post['id']??null);
    $version=salesId($post['version']??null);
    return salesAtomic($db,static function()use($db,$id,$version,$action,$post,$actor): int {
        erpProcurementLock($db);
        $order=salesOne($db,'SELECT * FROM af_erp_purchase_orders WHERE id=? FOR UPDATE',[$id]);
        if (!$order||(int)$order['version']!==$version) throw new DomainException('Zamówienie zostało zmienione. Odśwież kartę.');
        if ($action==='erp-purchase-line') {
            if ($order['status']!=='draft') throw new DomainException('Pozycje można zmieniać w zamówieniu roboczym.');
            $item=salesId($post['item_id']??null);
            $qty=salesDecimal($post['quantity']??null,3,1000000000,'Ilość');
            $raw=setupText($post,'rate');
            $price=salesOne($db,'SELECT unit_price,discount FROM af_erp_supplier_prices WHERE supplier_id=? AND item_id=?',[$order['supplier_id'],$item]);
            if ($qty&&$raw===''&&!$price) throw new DomainException('Podaj cenę lub wpisz ją w cenniku dostawcy.');
            if ($qty && !salesOne($db,'SELECT item_id FROM af_erp_purchase_lines WHERE purchase_id=? AND item_id=?',[$id,$item])
                && (int)salesQuery($db,'SELECT COUNT(*) FROM af_erp_purchase_lines WHERE purchase_id=?',[$id])->fetchColumn()>=150) {
                throw new DomainException('Zamówienie może obejmować do 150 pozycji.');
            }
            erpPurchaseLine($db,$id,$item,$qty,$raw===''?($price?erpSupplierRate($price):0):salesAmount($raw,'Cena netto'));
        } elseif ($action==='erp-purchase-payment') {
            $payment=salesChoice($post,'payment',ERP_PAYMENT_STATES);
            if (in_array($order['status'],['draft','cancelled'],true)) throw new DomainException('Wybierz aktywne zatwierdzone zamówienie.');
            salesQuery($db,'UPDATE af_erp_purchase_orders SET payment=? WHERE id=?',[$payment,$id]);
        } elseif ($action==='erp-purchase-status') {
            $next=salesChoice($post,'status',ERP_PURCHASE_STATES);
            $allowed=['draft'=>['approved','cancelled'],'approved'=>['ordered','cancelled'],'ordered'=>['received','cancelled']];
            if (!in_array($next,$allowed[$order['status']]??[],true) || $order['mail_status']==='sending') {
                throw new DomainException('Ta zmiana statusu jest niedostępna.');
            }
            if ($next==='cancelled'&&$order['payment']!=='unpaid') throw new DomainException('Zaktualizuj rozliczenie przed anulowaniem.');
            $items=salesQuery($db,'SELECT * FROM af_erp_purchase_lines WHERE purchase_id=? ORDER BY item_id',[$id])->fetchAll(PDO::FETCH_ASSOC);
            if ($next==='approved'&&!$items) throw new DomainException('Dodaj pozycje zamówienia.');
            if ($next==='received') foreach ($items as $item) {
                $key=substr(hash('sha256','af-purchase:'.$id.':'.$item['item_id']),0,32);
                erpPostStockMove($db,(int)$item['item_id'],$order['job_id']===null?null:(int)$order['job_id'],'receipt',(int)$item['quantity'],
                    (int)$item['rate_cents'],$key,'Odbiór zamówienia '.$order['number'],$actor,$id);
            }
            salesQuery($db,'UPDATE af_erp_purchase_orders SET status=? WHERE id=?',[$next,$id]);
        } else throw new DomainException('Wybierz operację zamówienia.');
        salesQuery($db,'UPDATE af_erp_purchase_orders SET version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$id]);
        salesEvent($db,'purchase',$id,'erp_purchase_updated',$actor,['status'=>isset($next)?ERP_PURCHASE_STATES[$next]:'Zaktualizowano kartę']);
        return $id;
    });
}

function erpPurchasePdf(PDO $db,array $order,array $template=[]): string
{
    $vendor=salesReadJson($order['supplier_snapshot']);
    $pdf=new SalesPdf($template['title']??'Zamówienie materiałów',$order['number']);
    erpDocIntro($pdf,$template,'Zamówienie materiałów');
    $pdf->paragraph(implode("\n",array_filter([$vendor['name'],$vendor['address'],$vendor['nip']?'NIP '.$vendor['nip']:'',$vendor['representative'],$vendor['email']])));
    if ($order['delivery_due']) $pdf->paragraph('Oczekiwana dostawa: '.$order['delivery_due']);
    $pdf->paragraph($vendor['terms']);
    $rows=erpPurchaseItems($db,(int)$order['id']);
    $total=0;
    $table=[];
    foreach ($rows as $item) {
        $sum=salesScale((int)$item['rate_cents'],(int)$item['quantity'],1000);
        $table[]=[$item['sku'].' · '.$item['name'],salesQuantity((int)$item['quantity']).' '.$item['unit'],money((int)$item['rate_cents']),money($sum)];
        $total+=$sum;
    }
    $pdf->grid([['Materiał',87],['Ilość',25],['Cena netto',33],['Netto',33]],$table);
    $pdf->total('Razem netto',$total,true);
    $pdf->paragraph($order['notes']);
    return erpDocEnd($pdf,$template);
}

function erpPurchaseItems(PDO $db,int $order): array
{
    return salesQuery($db,'SELECT * FROM af_erp_purchase_lines WHERE purchase_id=? ORDER BY sku',[$order])->fetchAll(PDO::FETCH_ASSOC);
}

function erpPurchaseSend(PDO $db,array $config,int $id,int $actor): ?string
{
    $mailer=salesMailer($config);
    $order=salesAtomic($db,static function()use($db,$id): array {
        erpProcurementLock($db);
        $order=salesOne($db,'SELECT * FROM af_erp_purchase_orders WHERE id=? FOR UPDATE',[$id]);
        if (!$order||!in_array($order['status'],['approved','ordered'],true)||!in_array($order['mail_status'],['','failed'],true)) {
            throw new DomainException('Zamówienie wymaga zatwierdzenia albo wysyłka jest już odnotowana.');
        }
        $vendor=salesReadJson($order['supplier_snapshot']);
        if (!$vendor['email']) throw new DomainException('Zamówienie nie ma adresu e-mail dostawcy.');
        salesQuery($db,"UPDATE af_erp_purchase_orders SET mail_status='sending',version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=?",[$id]);
        return $order+['recipient'=>$vendor['email']];
    });
    try {
        $mailer->addAddress($order['recipient']);
        $mailer->Subject='AutoFence · zamówienie '.$order['number'];
        $mailer->Body="Dzień dobry,\n\nprzesyłamy zatwierdzone zamówienie ".$order['number'].". Prosimy o potwierdzenie terminu dostawy.\n\nAutoFence";
        $pdf=erpMigrated($db,'1007.4')?erpGenerateDocument($db,'zamowienie',$order):erpPurchasePdf($db,$order);
        $mailer->addStringAttachment($pdf,'zamowienie-materialow.pdf','base64','application/pdf');
        $mailer->send();
    } catch (Throwable $e) {
        $error=salesMailError($e,$config);
    }
    $sent=empty($error);
    salesQuery($db,"UPDATE af_erp_purchase_orders SET mail_status=?,status=IF(? AND status='approved','ordered',status),
        version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=?",[$sent?'sent':'failed',(int)$sent,$id]);
    salesEvent($db,'purchase',$id,$sent?'mail_sent':'mail_failed',$actor);
    return $error??null;
}
