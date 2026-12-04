<?php
$client=$id?salesOne($db,'SELECT * FROM af_sales_clients WHERE id=?',[$id]):null;
$inquiry=isset($_GET['zapytanie'])?salesInquiry($db,salesId($_GET['zapytanie'])):null;
if ($id&&!$client) { http_response_code(404);echo '<p class="af-warning">Nie znaleziono klienta.</p>';return; }
?>
<?php if ($client||isset($_GET['nowy'])):
    $values=($_SERVER['REQUEST_METHOD']==='POST'?$_POST:[])+($client??salesWizardCustomer($inquiry,null));
    $matches=$client?salesFindDuplicates($db,$client,$id):[];
?>
    <section class="af-panel"><div class="af-panel-top">
        <div><a class="af-back" href="<?= e(salesUrl('klienci')) ?>">← Klienci</a><h2><?= e($client?($client['company']?:$client['name']):'Nowa karta klienta') ?></h2><?php if ($id): ?><p>Numer karty <?= $id ?></p><?php endif; ?></div>
        <?php if ($client): ?><a class="button" href="<?= e(salesUrl('oferty',['nowa'=>1,'klient'=>$id])) ?>">Utwórz ofertę</a><?php endif; ?>
    </div>
        <form method="post" action="<?= e(salesUrl('klienci',$id?['id'=>$id]:['nowy'=>1,'zapytanie'=>$inquiry['id']??null])) ?>" class="af-form-grid">
            <?php adminToken('client-save'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="quote_id" value="<?= (int)($inquiry['id']??0) ?>">
            <?php afSalesSelect('Typ klienta','kind',['person'=>'Klient prywatny','company'=>'Firma'],$values['kind']??'person');
            foreach (SALES_CLIENT_FIELDS as $key=>$label) {
                if ($key==='notes') afSalesArea($label,$key,setupText($values,$key));
                else afSalesText($label,$key,setupText($values,$key),match($key) {'phone'=>32,'nip'=>24,'name'=>150,'company'=>180,'email'=>254,default=>300},
                    match($key) {'email'=>'email','phone'=>'tel',default=>'text'});
            }
            if (!$id): ?><label class="af-check af-wide"><input type="checkbox" name="duplicate_confirm" value="1">Utwórz osobną kartę, jeśli dane pasują do istniejącej</label><?php endif; ?>
            <div><button class="button" type="submit">Zapisz klienta</button></div>
        </form>
        <?php if ($matches): ?><h3>Potencjalne duplikaty</h3><ul><?php foreach ($matches as $match): ?><li><a href="<?= e(salesUrl('klienci',['id'=>$match['id']])) ?>"><?= e('#'.$match['id'].' · '.($match['company']?:$match['name']).' · '.$match['email']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
    <?php if ($client):
        $inquiries=salesQuery($db,"SELECT q.id,q.reference,q.created_at,q.locality,COALESCE(s.status,'new') status FROM quote_requests q
            LEFT JOIN af_sales_requests s ON s.quote_id=q.id WHERE s.client_id=? OR (s.client_id IS NULL AND q.email=? AND q.email<>'') ORDER BY q.id DESC LIMIT 100",
            [$id,$client['email']])->fetchAll(PDO::FETCH_ASSOC);
        $offers=salesQuery($db,'SELECT id,number,title,status FROM af_sales_offers WHERE client_id=? ORDER BY id DESC LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
    ?>
        <div class="af-dashboard-grid">
            <section class="af-panel"><h2>Historia zapytań</h2>
                <?php if (!$inquiries): ?><p class="af-muted">Brak zapytań.</p><?php endif; ?>
                <ul><?php foreach ($inquiries as $r): ?><li><a href="<?= e(salesUrl('zapytania',['id'=>$r['id']])) ?>"><?= e($r['reference']) ?></a> · <?= e(afSalesDate($r['created_at'],false).' · '.SALES_INQUIRY_STATES[$r['status']]) ?></li><?php endforeach; ?></ul>
            </section>
            <section class="af-panel"><h2>Historia ofert</h2>
                <?php if (!$offers): ?><p class="af-muted">Brak ofert.</p><?php endif; ?>
                <ul><?php foreach ($offers as $r): ?><li><a href="<?= e(salesUrl('oferty',['id'=>$r['id']])) ?>"><?= e($r['number'].' · '.$r['title']) ?></a> · <?= e(SALES_OFFER_STATES[$r['status']]) ?></li><?php endforeach; ?></ul>
            </section>
        </div>
    <?php endif; ?>
<?php else:
    $q=salesFilter();$search=salesSearch($q);
    [$sql,$pageno]=salesTablePage('SELECT id,name,company,nip,email,phone,kind FROM af_sales_clients '.
        ($q?"WHERE name LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR nip LIKE ? ESCAPE '!' OR phone_key LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' ":'').'ORDER BY id DESC');
    $rows=salesQuery($db,$sql,$q?[$search,$search,$search,$search,salesSearch(preg_replace('/\D/','',$q)?:$q),$search]:[])->fetchAll(PDO::FETCH_ASSOC);
?>
    <section class="af-panel"><div class="af-panel-top"><h2>Karty klientów</h2><a class="button" href="<?= e(salesUrl('klienci',['nowy'=>1])) ?>">Dodaj klienta</a></div>
        <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="klienci">
            <?php afSalesText('Nazwa, e-mail, telefon lub NIP','q',$q,180,'search'); ?><button class="af-quiet" type="submit">Szukaj</button>
        </form>
        <div class="table-scroll"><table class="af-table"><thead><tr><th>Klient</th><th>Kontakt</th><th>NIP</th><th>Typ</th></tr></thead><tbody>
            <?php foreach (array_slice($rows,0,40) as $r): ?><tr><td><a href="<?= e(salesUrl('klienci',['id'=>$r['id']])) ?>"><?= e($r['company']?:$r['name']) ?></a><small><?= e('#'.$r['id'].($r['company']?' · '.$r['name']:'')) ?></small></td><td><?= e($r['email']?:'—') ?><small><?= e($r['phone']) ?></small></td><td><?= e($r['nip']?:'—') ?></td><td><?= $r['kind']==='company'?'Firma':'Osoba prywatna' ?></td></tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4">Brak kart klientów w tym widoku.</td></tr><?php endif; ?>
        </tbody></table></div>
        <?php afSalesPageLinks('klienci',$pageno,count($rows)>40,['q'=>$q]);afSalesExportLinks('klienci'); ?>
    </section>
<?php endif; ?>
