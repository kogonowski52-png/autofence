<?php
declare(strict_types=1);

const ERP_DOCUMENTS=[
    'pomiar'=>['Protokół pomiarowy','measurement'],
    'zlecenie-produkcyjne'=>['Zlecenie produkcyjne','production'],
    'karta-produkcji'=>['Karta produkcyjna','production'],
    'rozkroj'=>['Karta rozkroju','production'],
    'zlecenie-montazu'=>['Zlecenie montażowe','job'],
    'zamowienie'=>['Zamówienie materiałów','purchase'],
    'przekazanie'=>['Protokół przekazania materiałów','job'],
    'odbior'=>['Protokół odbioru','job'],
    'automatyka'=>['Protokół uruchomienia automatyki','job'],
    'usterki'=>['Protokół zgłoszenia usterek','job'],
    'serwis'=>['Karta serwisowa','job'],
    'dodatkowe'=>['Zestawienie prac dodatkowych','job'],
    'rozliczenie'=>['Rozliczenie inwestycji','job'],
    'czas'=>['Zestawienie roboczogodzin','job'],
    'stany'=>['Zestawienie materiałów magazynowych','stock'],
];

function erpDocRecord(PDO $db,string $key,int $id): ?array
{
    $scope=ERP_DOCUMENTS[$key][1]??null;
    return match ($scope) {
        'measurement'=>salesOne($db,'SELECT * FROM af_erp_measurements WHERE id=?',[$id]),
        'production'=>salesOne($db,'SELECT * FROM af_erp_production_orders WHERE id=?',[$id]),
        'purchase'=>salesOne($db,'SELECT * FROM af_erp_purchase_orders WHERE id=?',[$id]),
        'job'=>erpJob($db,$id),
        'stock'=>$id?salesOne($db,'SELECT * FROM af_erp_stock WHERE id=?',[$id]):['id'=>0,'name'=>'Magazyn'],
        default=>null,
    };
}

function erpDocTemplate(PDO $db,string $key,int $id=0): array
{
    $saved=salesOne($db,'SELECT title,heading,intro,footer FROM af_erp_document_templates WHERE template_key=?',[$key])??[];
    $notes=$id?salesOne($db,'SELECT notes FROM af_erp_document_records WHERE template_key=? AND record_id=?',[$key,$id]):null;
    return $saved+['title'=>ERP_DOCUMENTS[$key][0],'heading'=>'','intro'=>'','footer'=>'','notes'=>$notes['notes']??''];
}

function erpDocSave(PDO $db,string $action,array $post,int $actor): array
{
    $key=salesChoice($post,'template',ERP_DOCUMENTS);
    $id=salesId($post['id']??null);
    return salesAtomic($db,static function()use($db,$action,$post,$actor,$id,$key): array {
        if ($action==='erp-doc-template') {
            $fields=[$key,salesText($post,'title',150,true),salesText($post,'heading',130),
                salesText($post,'intro',1800),salesText($post,'footer',1400)];
            salesQuery($db,'INSERT INTO af_erp_document_templates(template_key,title,heading,intro,footer,updated_at)
                VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE title=VALUES(title),heading=VALUES(heading),intro=VALUES(intro),
                footer=VALUES(footer),updated_at=VALUES(updated_at)',$fields);
        } elseif ($action==='erp-doc-note') {
            if (!$id||!erpDocRecord($db,$key,$id)) throw new DomainException('Wybierz zapisany rekord dokumentu.');
            salesQuery($db,'INSERT INTO af_erp_document_records(template_key,record_id,notes,updated_at) VALUES(?,?,?,UTC_TIMESTAMP())
                ON DUPLICATE KEY UPDATE notes=VALUES(notes),updated_at=VALUES(updated_at)',[$key,$id,salesText($post,'notes',4000)]);
        } else throw new DomainException('Wybierz operację dokumentu.');
        salesEvent($db,'erp_doc',$id,'erp_doc_saved',$actor,['status'=>ERP_DOCUMENTS[$key][0]]);
        return ['typ'=>$key,'id'=>$id?:null];
    });
}

function erpDocIntro(SalesPdf $doc,array $template,string $default): void
{
    $doc->SetCreator('AutoFence 3.0 Build 1007',true);
    $doc->heading($template['title']??$default,22);
    $doc->paragraph($template['intro']??'');
}

function erpDocEnd(SalesPdf $doc,array $template): string
{
    if (!empty($template['notes'])) {
        $doc->heading(($template['heading']??'')?:'Ustalenia i uwagi',12);
        $doc->paragraph($template['notes']);
    }
    $doc->paragraph($template['footer']??'');
    return $doc->Output('S');
}

function erpGenerateDocument(PDO $db,string $key,array $record): string
{
    [$label,$scope]=ERP_DOCUMENTS[$key];
    $id=(int)$record['id'];
    $template=erpDocTemplate($db,$key,$id);
    if ($scope==='measurement') return erpMeasurementPdf($db,$record,$template);
    if ($scope==='purchase') return erpPurchasePdf($db,$record,$template);
    if ($key==='karta-produkcji'||$key==='rozkroj') return erpWorkshopPdf($record,$template,$key==='rozkroj');
    $doc=new SalesPdf($template['title'],$record['number']??'AF/'.$id,true);
    erpDocIntro($doc,$template,$label);
    if ($scope==='stock') {
        $rows=$id?[$record]:$db->query('SELECT * FROM af_erp_stock ORDER BY sku LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);
        $doc->grid([['Indeks i materiał',71],['Stan',26],['Rezerwacje',26],['Dostępne',26],['Wartość netto',29]],
            array_map(static fn(array $r): array => [$r['sku'].' · '.$r['name'],salesQuantity((int)$r['on_hand']).' '.$r['unit'],
                salesQuantity((int)$r['reserved']),salesQuantity((int)$r['on_hand']-(int)$r['reserved']),
                money(salesScale((int)$r['unit_cost'],(int)$r['on_hand'],1000))],$rows));
        return erpDocEnd($doc,$template);
    }
    if ($scope==='production') {
        $snapshot=salesReadJson($record['snapshot']);
        $doc->paragraph($record['title']."\n".$snapshot['result']['product'].' · realizacja #'.$record['job_id']);
        $rows=salesQuery($db,'SELECT s.*,a.email FROM af_erp_production_steps s LEFT JOIN af_admins a ON a.id=s.owner_id WHERE s.production_id=?',[$id])->fetchAll(PDO::FETCH_ASSOC);
        $doc->grid([['Etap',52],['Status',31],['Termin',36],['Odpowiedzialny',59]],array_map(static fn(array $r): array =>
            [ERP_WORKSHOP_STAGES[$r['stage']],ERP_STEP_STATES[$r['status']],erpLocalDate($r['due_at'],'d.m.Y H:i'),$r['email']??''], $rows));
        $doc->paragraph($record['fittings']);
        return erpDocEnd($doc,$template);
    }
    $doc->paragraph(implode("\n",array_filter([$record['title'],$record['customer'],$record['address'],$record['crew']])));
    if (in_array($key,['zlecenie-montazu','odbior','automatyka'],true)) $doc->paragraph($record['work_scope']);
    if ($key==='odbior') {
        $checks=salesReadJson($record['checklist']);
        $doc->grid([['Punkt odbioru',140],['Stan',38]],array_map(static fn(array $r): array => [$r['label'],$r['done']?'Wykonano':'Oczekuje'],$checks));
    }
    if ($key==='zlecenie-montazu') {
        $tasks=salesQuery($db,'SELECT t.title,t.due_at FROM af_crm_tasks t JOIN af_erp_job_tasks jt ON jt.task_id=t.id WHERE jt.job_id=? ORDER BY t.due_at LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
        $doc->grid([['Zadanie',132],['Termin',46]],array_map(static fn(array $t): array => [$t['title'],erpLocalDate($t['due_at'],'d.m.Y H:i')],$tasks));
    }
    if ($key==='przekazanie') {
        $rows=salesQuery($db,"SELECT s.sku,s.name,s.unit,m.created_at,m.kind,m.quantity FROM af_erp_stock_moves m JOIN af_erp_stock s ON s.id=m.item_id
            WHERE m.job_id=? AND m.kind IN ('issue','return') ORDER BY m.id LIMIT 500",[$id])->fetchAll(PDO::FETCH_ASSOC);
        $doc->grid([['Materiał',87],['Data',37],['Operacja',26],['Ilość',28]],array_map(static fn(array $r): array =>
            [$r['sku'].' · '.$r['name'],erpLocalDate($r['created_at'],'d.m.Y H:i'),ERP_STOCK_MOVES[$r['kind']],salesQuantity((int)$r['quantity']).' '.$r['unit']],$rows));
    }
    if (in_array($key,['usterki','serwis','dodatkowe','czas'],true)) {
        $types=match($key) {'usterki'=>['issue'],'serwis'=>['issue','stage'],'dodatkowe'=>['extra'],default=>['work']};
        $rows=salesQuery($db,'SELECT l.*,e.name FROM af_erp_job_logs l LEFT JOIN af_erp_employees e ON e.id=l.employee_id
            WHERE l.job_id=? AND l.kind IN ('.implode(',',array_fill(0,count($types),'?')).') ORDER BY l.entry_date,l.id LIMIT 250',[$id,...$types])->fetchAll(PDO::FETCH_ASSOC);
        $doc->grid([['Data',25],['Osoba',37],['Wpis',89],['Czas',27]],array_map(static fn(array $r): array =>
            [$r['entry_date'],$r['name']??'',$r['body'],$r['minutes']===null?'':$r['minutes'].' min'],$rows));
    }
    if ($key==='rozliczenie'||$key==='dodatkowe') {
        $summary=erpFinanceTotals($db,$record);
        if ($key==='rozliczenie') foreach (['contractNet'=>'Umowa netto','cash'=>'Wpłacono brutto','balance'=>'Pozostało brutto','actual'=>'Koszty netto','result'=>'Wynik na wpłatach netto'] as $field=>$caption) {
            $doc->total($caption,$summary[$field]);
        }
        $rows=array_filter(erpFinanceRows($db,$id,250),static fn(array $r): bool => !$r['voided_at']&&($key==='rozliczenie'||$r['kind']==='extra'));
        $doc->grid([['Data',25],['Rodzaj i tytuł',87],['Netto',33],['Brutto',33]],array_map(static fn(array $r): array =>
            [$r['entry_date'],ERP_MONEY_KINDS[$r['kind']].' · '.$r['title'],money((int)$r['net_cents']),money((int)$r['gross_cents'])],array_values($rows)));
    }
    if (in_array($key,['odbior','automatyka','przekazanie'],true)) $doc->paragraph("Podpis przedstawiciela: ____________________\nPodpis odbiorcy: ____________________");
    return erpDocEnd($doc,$template);
}
