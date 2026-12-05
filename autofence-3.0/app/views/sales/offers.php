<?php
$revision=salesId($_GET['rewizja']??null);
$copy=salesId($_GET['kopiuj']??null);
$current=$id?salesVersion($db,$id,$revision):null;
if ($id&&!$current) { http_response_code(404); echo '<p class="af-warning">Nie znaleziono zapisanej wersji.</p>';return; }
if ($copy||isset($_GET['nowa'])||($current&&isset($_GET['edytuj']))) {
    require __DIR__.'/offer-editor.php';
    return;
}
if (!$current):
    $q=salesFilter();$state=salesFilter('status');$where=[];$params=[];
    if ($q!=='') { $where[]="(number LIKE ? ESCAPE '!' OR title LIKE ? ESCAPE '!')";$params=array_fill(0,2,salesSearch($q)); }
    if (isset(SALES_OFFER_STATES[$state])) { $where[]='status=?';$params[]=$state; }
    [$sql,$pageno]=salesTablePage('SELECT * FROM af_sales_offers '.($where?'WHERE '.implode(' AND ',$where):'').' ORDER BY id DESC');
    $rows=salesQuery($db,$sql,$params)->fetchAll(PDO::FETCH_ASSOC);
?>
    <section class="af-panel"><div class="af-panel-top"><h2>Wszystkie oferty</h2><a class="button" href="<?= e(salesUrl('oferty',['nowa'=>1])) ?>">Utwórz ofertę</a></div>
        <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="oferty">
            <?php afSalesText('Numer lub nazwa inwestycji','q',$q,180,'search');afSalesSelect('Status','status',[''=>'Wszystkie']+SALES_OFFER_STATES,$state); ?>
            <button type="submit" class="af-quiet">Szukaj</button>
        </form>
        <div class="table-scroll"><table class="af-table"><thead><tr><th>Oferta</th><th>Status</th><th>Netto</th><th>Koszt</th><th>Przewidywany zysk</th><th>Aktualizacja</th></tr></thead><tbody>
            <?php foreach (array_slice($rows,0,40) as $row): ?><tr>
                <td><a href="<?= e(salesUrl('oferty',['id'=>$row['id']])) ?>"><?= e($row['number']) ?></a><small><?= e($row['title'].' · v'.$row['revision']) ?></small></td>
                <td><span class="af-state"><?= e(SALES_OFFER_STATES[$row['status']]) ?></span></td><td><?= e(money((int)$row['net_cents'])) ?></td><td><?= e(money((int)$row['cost_cents'])) ?></td>
                <td><?= e(money((int)$row['net_cents']-(int)$row['cost_cents'])) ?></td><td><?= e(afSalesDate($row['updated_at'])) ?></td>
            </tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6">Brak ofert w tym widoku.</td></tr><?php endif; ?>
        </tbody></table></div>
        <?php afSalesPageLinks('oferty',$pageno,count($rows)>40,['q'=>$q,'status'=>$state]);afSalesExportLinks('oferty'); ?>
    </section>
<?php else:
    $snapshot=$current['snapshot'];$shown=(int)$current['stored_revision'];$head=(int)$current['revision'];
    $record=['id'=>$id,'rewizja'=>$shown];
    $actionUrl=salesUrl('oferty',$record);
    $links=salesQuery($db,'SELECT id,revision,expires_at,revoked_at,expires_at>UTC_TIMESTAMP() AS active FROM af_sales_links WHERE offer_id=? ORDER BY id DESC LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $revisions=salesQuery($db,'SELECT revision,created_at,actor FROM af_sales_versions WHERE offer_id=? ORDER BY revision DESC',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $tasks=array_column($snapshot['variants'],'name');
    $expiry=(new DateTimeImmutable('+14 days',new DateTimeZone('Europe/Warsaw')))->format('Y-m-d\TH:i');
    $customer=$snapshot['customer'];
?>
    <section class="af-panel"><div class="af-panel-top">
        <div><a class="af-back" href="<?= e(salesUrl('oferty')) ?>">← Oferty</a><h2><?= e($current['number'].' · '.$snapshot['title']) ?></h2>
            <p>Wersja <?= $shown ?> z <?= e($snapshot['date']) ?> · <span class="af-state"><?= e($shown===$head?SALES_OFFER_STATES[$current['status']]:'Wersja archiwalna') ?></span></p>
        </div><div class="af-actions"><a class="button" href="<?= e(salesUrl('oferty',$record+['edytuj'=>1])) ?>">Przygotuj kolejną wersję</a>
        <a class="af-quiet" href="<?= e(salesUrl('oferty',['kopiuj'=>$id,'rewizja'=>$shown])) ?>">Skopiuj jako nową ofertę</a></div>
    </div>
    <dl class="af-data af-data-grid">
        <div><dt>Klient</dt><dd><?= e($customer['company']?:($customer['name']?:'—')) ?></dd></div>
        <div><dt>Kontakt</dt><dd><?= e(implode(' · ',array_filter([$customer['email'],$customer['phone']]))?:'—') ?></dd></div>
        <div><dt>Adres inwestycji</dt><dd><?= e($customer['site_address']?:'—') ?></dd></div>
        <?php if ($snapshot['quote_id']): ?><div><dt>Zapytanie</dt><dd><a href="<?= e(salesUrl('zapytania',['id'=>$snapshot['quote_id']])) ?>">Otwórz powiązane zapytanie</a></dd></div><?php endif; ?>
        <?php if ($snapshot['client_id']): ?><div><dt>Karta klienta</dt><dd><a href="<?= e(salesUrl('klienci',['id'=>$snapshot['client_id']])) ?>">Otwórz klienta</a></dd></div><?php endif; ?>
    </dl>
    <?php if ($snapshot['description']): ?><p class="af-pre"><?= e($snapshot['description']) ?></p><?php endif; ?>
    <?php if ($snapshot['internal_notes']): ?><h3>Notatki wewnętrzne</h3><p class="af-pre"><?= e($snapshot['internal_notes']) ?></p><?php endif; ?>
    <?php if ($shown===$head): ?>
        <form method="post" class="af-toolbar" action="<?= e($actionUrl) ?>">
            <?php adminToken('offer-state'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= $shown ?>">
            <?php afSalesSelect('Status','status',SALES_OFFER_STATES,$current['status']);afSalesSelect('Wariant do sprzedaży','variant',$tasks,(int)$current['selected_variant']); ?>
            <button type="submit" class="af-quiet">Zapisz status</button>
        </form>
    <?php endif; ?>
    <?php if (in_array('1007.2',$versions,true)):
        $job=salesOne($db,'SELECT id,number FROM af_erp_jobs WHERE offer_id=?',[$id]); ?>
        <?php if ($job): ?><a class="af-quiet" href="<?= e(salesUrl('zlecenia',['id'=>$job['id']])) ?>">Otwórz realizację <?= e($job['number']) ?></a>
        <?php elseif ($shown===$head&&$current['status']==='accepted'): ?>
            <form method="post" class="af-toolbar erp-separate" action="<?= e(salesUrl('zlecenia')) ?>">
                <?php adminToken('erp-job-create'); ?><input type="hidden" name="offer_id" value="<?= $id ?>">
                <input type="hidden" name="revision" value="<?= $head ?>">
                <?php afSalesText('Adres realizacji','address',$customer['site_address']??'',300,'text',true); ?>
                <button class="button" type="submit">Utwórz realizację</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
    </section>
    <section class="af-panel"><h2>Porównanie rentowności</h2>
        <div class="af-option-grid">
        <?php foreach ($snapshot['variants'] as $i=>$v): ?>
            <article class="af-option <?= $snapshot['primary']===$i?'af-option-main':'' ?>">
                <h3><?= e($v['name']) ?></h3>
                <strong class="af-big-price"><?= e(money($v['gross'])) ?> <small>brutto</small></strong>
                <dl class="af-data">
                    <?php foreach (['Przychód netto'=>$v['net'],'VAT'=>$v['vat'],'Rabat netto'=>$v['rebate'],'Całkowity koszt'=>$v['cost'],'Zysk przed podatkiem'=>$v['profit']] as $label=>$amount): ?>
                        <div><dt><?= e($label) ?></dt><dd><?= e(money($amount)) ?></dd></div>
                    <?php endforeach; ?>
                    <div><dt>Marża / narzut</dt><dd><?= e(($v['margin']??'—').'% / '.($v['markup']??'—').'%') ?></dd></div>
                </dl>
                <?php if ($v['below_cost']): ?><p class="af-warning">Cena wariantu jest niższa od kosztu.</p><?php endif; ?>
                <?php if ($v['below_margin']): ?><p class="af-warning">Marża poniżej progu <?= e(salesPrice($snapshot['policy']['minimum'])) ?>%.</p><?php endif; ?>
                <?php if ($v['demo']||$v['pending']||!empty($v['review_costs'])): ?><p class="af-warning"><?= e(implode(' · ',array_filter([$v['demo']?'Stawki demonstracyjne':'',$v['pending']?'Pozycje do wyceny':'',!empty($v['review_costs'])?'Uzupełnij koszty pozycji zaimportowanych':'']))) ?></p><?php endif; ?>
                <details><summary>Rozbicie kosztów</summary><dl class="af-data"><?php foreach ($v['costs'] as $key=>$cost): ?>
                    <div><dt><?= e(SALES_COSTS[$key]??'Koszty pośrednie') ?></dt><dd><?= e(money($cost)) ?></dd></div>
                <?php endforeach; ?></dl></details>
                <details><summary>Pozycje i ceny</summary><ul class="af-public-lines"><?php foreach ($v['lines'] as $line): ?>
                    <li><div><strong><?= e($line['name']) ?></strong><small><?= e(salesQuantity($line['quantity']).' '.$line['unit']) ?></small></div>
                        <span><?= e(money($line['net']).' netto') ?></span></li>
                <?php endforeach; ?></ul></details>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
    <div class="af-dashboard-grid">
        <section class="af-panel"><h2>Dokumenty PDF i eksport</h2><h3>Dla klienta</h3>
            <div class="af-actions"><?php foreach (SALES_CUSTOMER_DOCUMENTS as $code=>$label): ?><a class="af-quiet" href="<?= e(salesUrl('oferty',$record+['format'=>'pdf','szablon'=>$code])) ?>"><?= e($label) ?></a><?php endforeach; ?></div>
            <h3>Wewnętrzne</h3><div class="af-actions">
                <?php foreach (array_diff_key(SALES_INTERNAL_DOCUMENTS,['production'=>true]) as $code=>$label): ?><a class="af-quiet" href="<?= e(salesUrl('oferty',$record+['format'=>'pdf','szablon'=>$code])) ?>"><?= e($label) ?></a><?php endforeach; ?>
                <?php foreach (['material'=>'Materiały CSV','labor'=>'Robocizna CSV','equipment'=>'Sprzęt CSV','costs'=>'Koszty CSV'] as $code=>$label): ?>
                    <a class="af-quiet" href="<?= e(salesUrl('oferty',$record+['format'=>'csv','szablon'=>$code])) ?>"><?= e($label) ?></a><?php endforeach; ?>
                <a class="af-quiet" href="<?= e(salesUrl('oferty',$record+['format'=>'json'])) ?>">Zapis wersji JSON</a>
            </div>
        </section>
        <section class="af-panel"><h2>Wersje oferty</h2><ol class="af-activity">
            <?php foreach ($revisions as $v): ?><li><div><a href="<?= e(salesUrl('oferty',['id'=>$id,'rewizja'=>$v['revision']])) ?>">Wersja <?= (int)$v['revision'] ?></a><?= (int)$v['revision']===$shown?' · przeglądana':'' ?></div><time><?= e(afSalesDate($v['created_at'])) ?></time></li><?php endforeach; ?>
        </ol></section>
    </div>
    <div class="af-dashboard-grid">
        <section class="af-panel"><h2>Prywatne linki</h2><p>Link prowadzi do wersji <?= $shown ?>. Skopiuj go po utworzeniu.</p>
            <form method="post" class="af-toolbar" action="<?= e($actionUrl) ?>">
                <?php adminToken('link-create'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= $shown ?>">
                <?php afSalesText('Wygasa w czasie polskim','expires',$expiry,16,'datetime-local',true); ?>
                <button class="button" type="submit">Utwórz prywatny link</button>
            </form>
            <?php if ($links): ?><ul class="af-activity">
                <?php foreach ($links as $link): ?><li><div><strong><?= e('#'.$link['id'].' · Wersja '.$link['revision']) ?></strong><span><?= e($link['revoked_at']?'Unieważniony':($link['active']?'Aktywny do '.afSalesDate($link['expires_at']):'Wygasł')) ?></span></div>
                <?php if (!$link['revoked_at']&&$link['active']): ?><form method="post" action="<?= e($actionUrl) ?>"><?php adminToken('link-revoke'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= $shown ?>"><input type="hidden" name="link_id" value="<?= (int)$link['id'] ?>"><button class="af-quiet" type="submit">Unieważnij</button></form><?php endif; ?>
                </li><?php endforeach; ?>
            </ul><?php endif; ?>
        </section>
        <section class="af-panel"><h2>Wyślij ofertę</h2>
            <?php if (!$customer['email']): ?><p>Uzupełnij e-mail klienta w kolejnej wersji, aby wysłać dokument.</p>
            <?php else: ?><p>Odbiorca <?= e($customer['email']) ?> · wersja <?= $shown ?>.</p>
                <form method="post" class="af-form-grid" action="<?= e($actionUrl) ?>">
                    <?php adminToken('offer-send'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= $shown ?>">
                    <?php afSalesSelect('Załącz PDF','document',[''=>'Bez PDF']+SALES_CUSTOMER_DOCUMENTS,'standard'); ?>
                    <label class="af-check"><input type="checkbox" name="with_link" value="1">Dołącz nowy prywatny link</label>
                    <?php afSalesText('Ważność linku','expires',$expiry,16,'datetime-local'); ?>
                    <div class="af-wide"><button class="button" type="submit">Wyślij e-mail</button></div>
                </form>
            <?php endif; ?>
            <a class="text-link" href="<?= e(salesUrl('sprzedaz-ustawienia').'#smtp') ?>">Konfiguracja i historia SMTP</a>
        </section>
    </div>
    <section class="af-panel"><h2>Historia zmian i odpowiedzi klienta</h2><?php afSalesActivity(salesEvents($db,'offer',$id)); ?></section>
<?php endif; ?>
