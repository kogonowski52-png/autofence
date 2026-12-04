<?php
$from=$copy?salesVersion($db,$copy,$revision):$current;
if ($copy&&!$from) { http_response_code(404);echo '<p class="af-warning">Nie znaleziono oferty do skopiowania.</p>';return; }
$inquiryId=salesId($_GET['zapytanie']??($from['snapshot']['quote_id']??null));
$inquiry=$inquiryId?salesInquiry($db,$inquiryId):null;
$clientId=salesId($_GET['klient']??($from['snapshot']['client_id']??($inquiry['client_id']??null)));
$client=$clientId?salesOne($db,'SELECT * FROM af_sales_clients WHERE id=?',[$clientId]):null;
$back=$id?salesUrl('oferty',['id'=>$id]):salesUrl('oferty');
$draft=($from['snapshot']['editor']??[])+[
    'title'=>$inquiry?'Ogrodzenie · '.$inquiry['locality']:'','description'=>$inquiry?$inquiry['message']:'',
    'customer'=>salesWizardCustomer($inquiry,$client),'files'=>[],'primary'=>0,'variants'=>[['name'=>'Standard','scope'=>'','lines'=>[]]],
    'policy'=>$settings['defaults'],
];
if ($copy) $draft['title']='Kopia · '.$draft['title'];
$draft['id']=$id;$draft['base']=(int)($current['revision']??0);$draft['copy_id']=$copy;
$draft['quote_id']=$inquiryId;$draft['client_id']=$clientId;
$works=salesQuery($db,'SELECT id,kind,title FROM af_sales_worksheets ORDER BY updated_at DESC LIMIT 80')->fetchAll(PDO::FETCH_ASSOC);
$templates=array_column($db->query('SELECT template_key,label FROM af_sales_templates')->fetchAll(PDO::FETCH_ASSOC),'label','template_key')+SALES_TEMPLATE_NAMES;
$boot=['draft'=>$draft,'visuals'=>salesVisualMetadata($db,$draft['files']),'units'=>array_values(array_unique([...SALES_UNITS,...$settings['units']])),
    'costs'=>SALES_COSTS,'resources'=>SALES_RESOURCES,'rms'=>SALES_RMS,'policies'=>SALES_POLICIES,'visualKinds'=>SALES_VISUALS,'csrf'=>$_SESSION['setup_token'],
    'api'=>salesUrl('oferty',['api'=>1]),'redirect'=>salesUrl('oferty'),'kind'=>'offer','vat'=>(string)$pricing['design_rates']['vat']];
?>
<form method="post" action="<?= e(salesUrl('oferty')) ?>" class="af-editor" data-sales-editor>
    <noscript><p class="af-warning">Edytor wymaga JavaScript w przeglądarce.</p></noscript>
    <template data-editor-bootstrap><?= e(salesJson($boot)) ?></template>
    <section class="af-panel">
        <div class="af-panel-top"><div><a class="af-back" href="<?= e($back) ?>">← Oferty</a><h2><?= $id?'Nowa wersja '.$current['number']:'Nowa oferta' ?></h2>
            <?php if ($from): ?><p>Dane wejściowe z wersji <?= (int)$from['stored_revision'] ?>.</p><?php endif; ?></div>
            <?php if ($inquiry): ?><a class="af-quiet" href="<?= e(salesUrl('zapytania',['id'=>$inquiryId])) ?>">Zapytanie <?= e($inquiry['reference']) ?></a><?php endif; ?>
        </div>
        <div class="af-form-grid">
            <?php afSalesText('Nazwa inwestycji','title',$draft['title'],180,'text',true);
            afSalesText('ID karty klienta','client_id',$clientId?:'',12,'number');
            afSalesArea('Opis zakresu oferty','description',$draft['description'],2500); ?>
            <div class="af-actions af-wide"><button class="af-quiet" type="button" data-import-customer>Wczytaj dane z karty klienta</button></div>
        </div>
        <details class="af-details" open><summary>Dane klienta i adres inwestycji</summary><div class="af-form-grid">
            <?php foreach (array_diff_key(SALES_CLIENT_FIELDS,['notes'=>true]) as $key=>$label) afSalesText($label,'customer.'.$key,$draft['customer'][$key]??'',
                match($key) {'nip'=>24,'phone'=>32,'name'=>150,'company'=>180,'email'=>254,default=>300},$key==='email'?'email':'text'); ?>
        </div></details>
    </section>
    <section class="af-panel">
        <div class="af-panel-top"><div><h2>Warianty i pozycje</h2><p>Import dodaje pozycje do aktualnie otwartego wariantu. Stawki z formularza klienta przenoszą ceny sprzedaży. Koszty uzupełnij w pozycjach oferty.</p></div>
        </div>
        <details class="af-details" <?= !$id?'open':'' ?>><summary>Źródła pozycji i wizualizacji</summary>
            <?php if ($inquiry&&$inquiry['configuration']): ?><p><button class="af-quiet" type="button" data-import-inquiry="<?= $inquiryId ?>">Wczytaj pozycje i podgląd zgłoszenia</button></p><?php endif; ?>
            <div class="af-import-grid">
                <div>
                    <h3>Katalog</h3>
                    <div class="af-form-grid">
                        <?php afSalesText('SKU produktu','item_sku','',65);afSalesText('SKU wariantu','item_variant','',65);
                        afSalesSelect('Grupa cenowa','item_group',$settings['groups'],'standard');afSalesSelect('Poziom cen','item_tier',SALES_TIERS,'retail'); ?>
                    </div>
                    <label class="af-check"><input type="checkbox" name="item_install" value="1">Dołącz montaż</label>
                    <button class="af-quiet" data-import-catalog type="button">Dodaj produkt z katalogu</button>
                </div>
                <div>
                    <h3>Projekt lub kosztorys</h3>
                    <label>JSON konfiguratora, planera lub koszyka<input type="file" name="project_file" accept=".json,application/json"></label>
                    <button class="af-quiet" data-import-project type="button">Wczytaj projekt JSON</button>
                    <?php if ($works):
                        $options=[''=>'Wybierz zapisany kosztorys'];
                        foreach ($works as $work) $options[$work['kind'].'-'.$work['id']]=$work['title'];
                        afSalesSelect('Kosztorys RMS lub produkcji','worksheet',$options,''); ?>
                        <button class="af-quiet" data-import-worksheet type="button">Wczytaj kosztorys</button>
                    <?php endif; ?>
                </div>
                <div>
                    <h3>Szablon oferty</h3>
                    <?php afSalesSelect('Zakres robót','template',$templates,'panel'); ?>
                    <button class="af-quiet" data-import-template type="button">Dodaj pozycje szablonu</button>
                    <p class="af-muted">Ceny demonstracyjne można oznaczyć jako zatwierdzone po sprawdzeniu każdej pozycji.</p>
                </div>
            </div>
        </details>
        <div id="af-variant-editor" data-variants></div>
        <button class="af-quiet" type="button" data-add-variant>Dodaj wariant</button>
    </section>
    <section class="af-panel">
        <h2>Ceny i rentowność</h2>
        <p>Marżę obliczamy od ceny netto. Narzut odnosimy do kosztu. Rabaty są naliczane kolejno od obniżonej kwoty, a VAT od wartości netto pozycji.</p>
        <div class="af-form-grid af-four"><?php foreach (SALES_POLICIES as $key=>$label) afSalesText($label.' (%)','policy.'.$key,$draft['policy'][$key]??'',10); ?></div>
        <div class="af-actions"><button class="af-quiet" type="button" data-preview-cost>Przelicz wszystkie warianty</button></div>
        <div data-editor-results aria-live="polite"></div>
    </section>
    <section class="af-panel">
        <h2>Wizualizacje i zdjęcia</h2>
        <p>Wczytaj np. obraz PNG z widoku 3D konfiguratora. Rysunki z importowanego projektu pojawią się w galerii poniżej.</p>
        <div class="af-toolbar">
            <?php afSalesSelect('Rodzaj obrazu','visual_kind',SALES_VISUALS,'photo'); ?>
            <label>Wybierz obraz <input type="file" name="visual_file" accept=".jpg,.jpeg,.png,.webp" multiple></label>
            <button class="af-quiet" data-upload-visual type="button">Dołącz wizualizację</button>
        </div>
        <div data-editor-visuals class="af-gallery"></div>
    </section>
    <section class="af-panel">
        <h2>Warunki płatności, montażu i gwarancji</h2>
        <div class="af-form-grid">
            <?php foreach (SALES_TERMS as $key=>$label) {
                afSalesSelect($label.' – sposób','payments.'.$key.'.mode',[''=>'Nie dotyczy','percent'=>'Procent','amount'=>'Kwota PLN'],$draft['payments'][$key]['mode']??'');
                afSalesText($label.' – wartość','payments.'.$key.'.value',$draft['payments'][$key]['value']??'',15);
            }
            foreach (SALES_SCHEDULE as $key=>$label) afSalesText($label,'schedule.'.$key,$draft['schedule'][$key]??'',150,$key==='valid_until'?'date':'text');
            afSalesArea('Warunki gwarancji','warranty',$draft['warranty']??'',1500,3); ?>
            <label class="af-check af-wide"><input type="checkbox" name="warranty_approved" <?= empty($draft['warranty_approved'])?'':'checked' ?>>Warunki gwarancji zatwierdzone do publikacji</label>
            <?php afSalesArea('Uwagi dla klienta','notes',$draft['notes']??'',2200,3);afSalesArea('Notatki wewnętrzne','internal_notes',$draft['internal_notes']??'',2200,3); ?>
        </div>
    </section>
    <div class="af-editor-actions">
        <div data-editor-status role="status" tabindex="-1"></div>
        <button class="af-quiet" type="submit" value="draft">Zapisz roboczą</button>
        <button class="button" type="submit" value="publish">Zapisz gotową wersję</button>
    </div>
</form>
