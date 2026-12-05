<?php
$row=$id?salesInquiry($db,$id):null;
$new=isset($_GET['nowe']);
if ($id&&!$row) { http_response_code(404); echo '<p class="af-warning">Nie znaleziono zapytania.</p>';return; }
?>
<?php if ($row):
    $attachmentRows=salesQuery($db,'SELECT id,label,mime FROM af_sales_files WHERE quote_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $suggestions=salesFindDuplicates($db,['email'=>$row['email'],'nip'=>'','phone_key'=>preg_replace('/\D/','',$row['phone'])]);
    $related=salesQuery($db,'SELECT id,number,title,status FROM af_sales_offers WHERE quote_id=? ORDER BY id DESC',[$id])->fetchAll(PDO::FETCH_ASSOC);
?>
        <?php if (in_array('1008.5',$versions,true) && ($attribution = salesOne($db,'SELECT * FROM af_seo_leads WHERE quote_id=?',[$id]))):
            $campaign = catalogData($attribution['campaign_json']);
            $details = catalogData($attribution['context_json']);
        ?>
        <section class="af-panel">
            <h2>Formularz i źródło zapytania</h2>
            <dl class="af-summary">
                <dt>Formularz</dt><dd><?= e(SEO_LEAD_FORMS[$attribution['form_key']] ?? $attribution['form_key']) ?></dd>
                <dt>Strona wejścia</dt><dd><?= e($attribution['entry_path'] ?: 'Nieznana') ?></dd>
                <dt>Źródło kampanii</dt><dd><?= e($attribution['campaign_source'] ?: 'Nieznane') ?></dd>
                <?php foreach (['utm_medium','utm_campaign','utm_content','utm_term','utm_id'] as $name): if (!isset($campaign[$name])) continue; ?>
                    <dt><?= e(strtoupper($name)) ?></dt><dd><?= e($campaign[$name]) ?></dd>
                <?php endforeach; ?>
                <?php foreach (['service'=>'Usługa','product'=>'Produkt','realization'=>'Realizacja','length'=>'Orientacyjna długość w metrach','date'=>'Proponowany dzień'] as $key=>$label): if (empty($details[$key])) continue; ?>
                    <dt><?= e($label) ?></dt><dd><?= e($key==='service'?(seoServices()[$details[$key]][0]??$details[$key]):$details[$key]) ?></dd>
                <?php endforeach; ?>
            </dl>
        </section>
        <?php endif; ?>
    <section class="af-panel">
        <div class="af-panel-top"><div><a class="af-back" href="<?= e(salesUrl('zapytania')) ?>">← Zapytania</a><?php if ($erp&&!empty($id)): ?> <a class="af-back" href="<?= e(salesUrl('lejek',['id'=>$id])) ?>">Karta lejka</a><?php endif; ?><h2><?= e($row['full_name']) ?></h2><p><?= e($row['reference'].' · '.afSalesDate($row['created_at'])) ?></p></div>
            <a class="button" href="<?= e(salesUrl('oferty',['nowa'=>1,'zapytanie'=>$id])) ?>">Utwórz ofertę na podstawie zapytania</a></div>
        <dl class="af-data af-data-grid">
            <?php foreach (['Miejscowość'=>$row['locality'],'E-mail'=>$row['email'],'Telefon'=>$row['phone'],'Rodzaj inwestycji'=>PROJECT_TYPES[$row['project_type']]??$row['project_type'],
                'Źródło'=>SALES_SOURCES[$row['source']].($row['source_detail']?' · '.$row['source_detail']:''),'Wstępna wartość'=>$row['total_cents']!==null?money((int)$row['total_cents']):'Do wyceny'] as $label=>$value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value?:'—') ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <h3>Zakres prac</h3><p class="af-pre"><?= e($row['message']?:'Zakres określony w załączonej konfiguracji.') ?></p>
        <?php if ($attachmentRows): ?><h3>Załączniki</h3><div class="af-actions"><?php foreach ($attachmentRows as $file): ?><a class="af-quiet" href="<?= e(salesUrl('zapytania',['plik'=>$file['id']])) ?>">Pobierz <?= e($file['label']) ?></a><?php endforeach; ?></div><?php endif; ?>
    </section>
    <div class="af-dashboard-grid">
        <section class="af-panel"><h2>Obsługa zapytania</h2>
            <form method="post" class="af-form-grid" action="<?= e(salesUrl('zapytania',['id'=>$id])) ?>">
                <?php adminToken('inquiry-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
                <?php afSalesSelect('Status','status',SALES_INQUIRY_STATES,$_POST['status']??$row['status']);
                afSalesText('ID karty klienta','client_id',setupText($_POST,'client_id')?:$row['client_id'],12,'number');
                afSalesArea('Notatki wewnętrzne','notes',setupText($_POST,'notes')?:($row['notes']??'')); ?>
                <div class="af-actions af-wide"><button class="button" type="submit">Zapisz zapytanie</button>
                <?php if ($row['client_id']): ?><a class="af-quiet" href="<?= e(salesUrl('klienci',['id'=>$row['client_id']])) ?>">Otwórz kartę klienta</a>
                <?php else: ?><a class="af-quiet" href="<?= e(salesUrl('klienci',['nowy'=>1,'zapytanie'=>$id])) ?>">Załóż kartę klienta</a><?php endif; ?></div>
            </form>
            <?php if ($suggestions): ?><h3>Podobne karty klientów</h3><ul><?php foreach ($suggestions as $c): ?><li><a href="<?= e(salesUrl('klienci',['id'=>$c['id']])) ?>"><?= e('#'.$c['id'].' · '.($c['company']?:$c['name'])) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
        <section class="af-panel"><h2>Projekt i konfiguracja</h2>
            <?php afSalesConfiguration($row,$pricing); ?>
        </section>
    </div>
    <section class="af-panel"><h2>Powiązane oferty i historia</h2>
        <?php if ($related): ?><ul><?php foreach ($related as $offer): ?><li><a href="<?= e(salesUrl('oferty',['id'=>$offer['id']])) ?>"><?= e($offer['number'].' · '.$offer['title']) ?></a> · <?= e(SALES_OFFER_STATES[$offer['status']]) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php afSalesActivity(salesEvents($db,'inquiry',$id)); ?>
    </section>
<?php elseif ($new): ?>
    <section class="af-panel"><a class="af-back" href="<?= e(salesUrl('zapytania')) ?>">← Zapytania</a><h2>Nowe zapytanie ręczne</h2>
        <form method="post" enctype="multipart/form-data" action="<?= e(salesUrl('zapytania',['nowe'=>1])) ?>" class="af-form-grid">
            <?php adminToken('inquiry-create');
            foreach (['full_name'=>['Imię i nazwisko','text',100,true],'locality'=>['Miejscowość','text',100,true],'email'=>['E-mail','email',254,true],
                'phone'=>['Telefon','tel',32,false],'amount'=>['Wstępna wartość brutto (PLN)','text',20,false]] as $key=>[$label,$type,$limit,$required]) {
                afSalesText($label,$key,setupText($_POST,$key),$limit,$type,$required);
            }
            afSalesSelect('Rodzaj inwestycji','project_type',PROJECT_TYPES,$_POST['project_type']??'dom');
            afSalesArea('Zakres prac','message',setupText($_POST,'message'),2000); ?>
            <label class="af-wide">Załączniki<input type="file" name="attachments[]" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple></label>
            <div><button class="button" type="submit">Dodaj zapytanie</button></div>
        </form>
    </section>
<?php else:
    $q=salesFilter();$state=salesFilter('status');$where=[];$params=[];
    if ($q!=='') {
        $where[]="(q.reference LIKE ? ESCAPE '!' OR q.full_name LIKE ? ESCAPE '!' OR q.email LIKE ? ESCAPE '!' OR q.locality LIKE ? ESCAPE '!' OR q.phone LIKE ? ESCAPE '!')";
        $params=array_fill(0,5,salesSearch($q));
    }
    if (isset(SALES_INQUIRY_STATES[$state])) { $where[]="COALESCE(s.status,'new')=?";$params[]=$state; }
    $sql="SELECT q.id,q.reference,q.created_at,q.full_name,q.email,q.phone,q.locality,q.total_cents,
        CASE WHEN s.source IS NOT NULL THEN s.source WHEN JSON_EXTRACT(q.configuration_json,'$.catalog_cart') IS NOT NULL THEN 'basket'
         WHEN JSON_EXTRACT(q.configuration_json,'$.planner_project') IS NOT NULL THEN 'planner' WHEN JSON_EXTRACT(q.configuration_json,'$.length_cm') IS NOT NULL THEN 'studio'
         WHEN q.message LIKE 'Proszę o wycenę ogrodzenia podobnego do realizacji:%' THEN 'project' ELSE 'quote' END AS source,
        COALESCE(s.status,'new') status FROM quote_requests q LEFT JOIN af_sales_requests s ON s.quote_id=q.id ".
        ($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY q.id DESC';
    [$sql,$pageno]=salesTablePage($sql);
    $rows=salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
?>
    <section class="af-panel">
        <div class="af-panel-top"><h2>Zgłoszenia</h2><a class="button" href="<?= e(salesUrl('zapytania',['nowe'=>1])) ?>">Dodaj ręcznie</a></div>
        <form method="get" class="af-toolbar" action="/administracja">
            <input type="hidden" name="modul" value="zapytania">
            <?php afSalesText('Numer, klient, e-mail lub miejscowość','q',$q,180,'search'); afSalesSelect('Status','status',[''=>'Wszystkie']+SALES_INQUIRY_STATES,$state); ?>
            <button type="submit" class="af-quiet">Szukaj</button>
        </form>
        <div class="table-scroll"><table class="af-table"><thead><tr><th>Numer / data</th><th>Klient</th><th>Źródło</th><th>Wstępna wartość</th><th>Status</th></tr></thead><tbody>
            <?php foreach (array_slice($rows,0,40) as $entry): ?><tr>
                <td><a href="<?= e(salesUrl('zapytania',['id'=>$entry['id']])) ?>"><?= e($entry['reference']) ?></a><small><?= e(afSalesDate($entry['created_at'])) ?></small></td>
                <td><?= e($entry['full_name']) ?><small><?= e($entry['locality'].' · '.$entry['email']) ?></small></td>
                <td><?= e(SALES_SOURCES[$entry['source']]) ?></td><td><?= $entry['total_cents']!==null?e(money((int)$entry['total_cents'])):'—' ?></td>
                <td><span class="af-state"><?= e(SALES_INQUIRY_STATES[$entry['status']]) ?></span></td>
            </tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5">Brak zapytań w tym widoku.</td></tr><?php endif; ?>
        </tbody></table></div>
        <?php afSalesPageLinks('zapytania',$pageno,count($rows)>40,['q'=>$q,'status'=>$state]); afSalesExportLinks('zapytania'); ?>
    </section>
<?php endif; ?>
