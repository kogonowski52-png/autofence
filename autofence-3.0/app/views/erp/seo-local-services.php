<?php
$localAdminUrl = salesUrl('seo-centrum',['sekcja'=>'uslugi-lokalne']);
$pair = is_string($_GET['para'] ?? null) && isset($localRecords[$_GET['para']]) ? $_GET['para'] : '';
$edit = $localRecords[$pair] ?? [];
[$placeKey,$serviceKey] = array_pad(explode('/',$pair,2),2,'');
$allTowns = seoTowns($catalog,true);
$serviceOptions = array_column(seoServices(),0);
$serviceOptions = array_combine(array_keys(seoServices()),$serviceOptions);
$sections = $edit['sections'] ?? [];
if (($_POST['action'] ?? '') === 'erp-seo-local' && !empty($salesAdmin['error'])) {
    foreach (['town','service','title','description','lead','question','answer','related','status'] as $name) {
        if (is_string($_POST[$name] ?? null)) $edit[$name] = $_POST[$name];
    }
    $placeKey = $edit['town'] ?? $placeKey;
    $serviceKey = $edit['service'] ?? $serviceKey;
}
?>
<section class="af-panel">
    <h2>Usługi lokalne</h2>
    <p>Każdy wpis obejmuje jedną usługę i jedną miejscowość. Publikacja wymaga kompletnej treści, osobnego FAQ i aktywnej strony miejscowości.</p>
    <p><a class="af-quiet" href="<?= e($localAdminUrl) ?>#edycja-uslugi-lokalnej">Dodaj wpis</a></p>
    <div class="table-scroll"><table class="af-table" data-sortable>
        <thead><tr><th>Tytuł</th><th>Miejscowość</th><th>Status</th><th>Aktualizacja</th><th>Podgląd</th></tr></thead>
        <tbody>
        <?php foreach ($localRecords as $key=>$entry): [$place] = explode('/',$key,2); ?>
            <tr><th scope="row"><a href="<?= e($localAdminUrl.'&para='.rawurlencode($key)) ?>#edycja-uslugi-lokalnej"><?= e($entry['title'] ?: $key) ?></a></th>
                <td><?= e($allTowns[$place]['name'] ?? $place) ?></td>
                <td><?= e(SEO_LOCAL_SERVICE_STATES[$entry['status']] ?? '') ?></td>
                <td><?= $entry['updated_at'] ? e(afSalesDate($entry['updated_at'])) : '—' ?></td>
                <td><?php if (isset($localPages['/miejscowosci/'.$key])): ?><a href="<?= e('/miejscowosci/'.$key) ?>">Otwórz stronę</a><?php else: ?>Szkic w edytorze<?php endif; ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</section>
<section class="af-panel" id="edycja-uslugi-lokalnej">
    <h2><?= $pair ? 'Edycja usługi lokalnej' : 'Nowa usługa lokalna' ?></h2>
    <form method="post" action="<?= e($localAdminUrl.($pair?'&para='.rawurlencode($pair):'')) ?>#edycja-uslugi-lokalnej">
        <?php adminToken('erp-seo-local'); ?>
        <div class="af-form-grid">
            <?php if ($pair): ?><input type="hidden" name="town" value="<?= e($placeKey) ?>"><input type="hidden" name="service" value="<?= e($serviceKey) ?>">
            <p><?= e($allTowns[$placeKey]['name'] ?? $placeKey) ?> · <?= e($serviceOptions[$serviceKey] ?? $serviceKey) ?></p>
            <?php else:
                afSalesSelect('Miejscowość','town',[''=>'Wybierz']+array_column($allTowns,'name','slug'),$placeKey);
                afSalesSelect('Usługa','service',[''=>'Wybierz']+$serviceOptions,$serviceKey);
            endif;
            afSalesSelect('Status','status',SEO_LOCAL_SERVICE_STATES,$edit['status']??'draft');
            afSalesText('Tytuł','title',$edit['title']??'',140,'text',true);
            afSalesText('Meta description','description',$edit['description']??'',260);
            afSalesText('Powiązany adres','related',$edit['related']??'',240);
            afSalesArea('Wprowadzenie','lead',$edit['lead']??'',1000);
            for ($n=1;$n<=5;$n++) {
                $head = array_keys($sections)[$n-1] ?? '';
                $body = $sections[$head] ?? '';
                if (!empty($salesAdmin['error']) && ($_POST['action'] ?? '') === 'erp-seo-local') {
                    $head = setupText($_POST,'heading_'.$n);
                    $body = setupText($_POST,'body_'.$n);
                }
                afSalesText('Nagłówek sekcji '.$n,'heading_'.$n,$head,110);
                afSalesArea('Treść sekcji '.$n,'body_'.$n,$body,2400);
            }
            afSalesText('Pytanie FAQ','question',$edit['question']??'',190);
            afSalesArea('Odpowiedź FAQ','answer',$edit['answer']??'',1400); ?>
        </div><button class="button" type="submit">Zapisz usługę lokalną</button>
    </form>
</section>
