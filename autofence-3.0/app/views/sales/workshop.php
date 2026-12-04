<?php
$kind=$module==='rms'?'rms':'production';
$production=$kind==='production';
$record=$id?salesWorksheet($db,$id,$kind):null;
if ($id&&!$record) { http_response_code(404);echo '<p class="af-warning">Nie znaleziono kosztorysu.</p>';return; }
$list=salesQuery($db,'SELECT id,title,updated_at FROM af_sales_worksheets WHERE kind=? ORDER BY updated_at DESC LIMIT 100',[$kind])->fetchAll(PDO::FETCH_ASSOC);
$defaults=$production?[
    'title'=>'','product'=>'horizontal','width'=>'2500','height'=>'1500','batches'=>'1','pitch'=>'120',
    'stock'=>'6000','steel_rate'=>'','kerf'=>'3','counterweight'=>'1600','profiles'=>[],'operations'=>[],
]:['title'=>'','sector'=>'panel','lines'=>[],'policy'=>$settings['defaults']];
$draft=($record['inputs']??[])+$defaults;$draft['id']=$id;
$result=$record['result']??null;
$boot=['draft'=>$draft,'result'=>$result,'units'=>array_values(array_unique([...SALES_UNITS,...$settings['units']])),
    'costs'=>SALES_COSTS,'resources'=>SALES_RESOURCES,'rms'=>SALES_RMS,'policies'=>SALES_POLICIES,'sections'=>SALES_SECTIONS,
    'csrf'=>$_SESSION['setup_token'],'api'=>salesUrl($module,['api'=>1]),'redirect'=>salesUrl($module),
    'kind'=>$kind,'vat'=>(string)$pricing['design_rates']['vat']];
?>
<?php if ($list): ?>
<section class="af-panel"><div class="af-panel-top"><h2>Zapisane kosztorysy</h2><a class="af-quiet" href="<?= e(salesUrl($module)) ?>#af-workshop-editor">Nowy kosztorys</a></div>
    <div class="table-scroll"><table class="af-table"><thead><tr><th>Nazwa</th><th>Zapisano</th><th>Dokument</th></tr></thead><tbody>
    <?php foreach ($list as $sheet): $sel=['id'=>$sheet['id']]; ?><tr>
        <td><a href="<?= e(salesUrl($module,$sel)) ?>#af-workshop-editor"><?= e($sheet['title']) ?></a></td><td><?= e(afSalesDate($sheet['updated_at'])) ?></td>
        <td><a href="<?= e(salesUrl($module,$sel+['format'=>'pdf','szablon'=>$kind])) ?>">PDF</a> · <a href="<?= e(salesUrl($module,$sel+['format'=>'csv'])) ?>">CSV</a></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<form method="post" action="<?= e(salesUrl($module)) ?>" class="af-editor" id="af-workshop-editor" data-sales-editor>
    <noscript><p class="af-warning">Edytor wymaga JavaScript w przeglądarce.</p></noscript>
    <template data-editor-bootstrap><?= e(salesJson($boot)) ?></template>
    <section class="af-panel">
        <h2><?= $production?'Parametry wyrobu':'Parametry kosztorysu RMS' ?></h2>
        <div class="af-form-grid af-four">
        <?php afSalesText('Nazwa kosztorysu','title',$draft['title'],180,'text',true);
        if ($production):
            afSalesSelect('Wyrób','product',SALES_PRODUCTS,$draft['product']);
            foreach (['width'=>'Szerokość w świetle (mm)','height'=>'Wysokość (mm)','batches'=>'Liczba wyrobów','pitch'=>'Rozstaw profili (mm)',
                'stock'=>'Domyślny odcinek handlowy (mm)','steel_rate'=>'Domyślna cena stali (PLN/kg)','kerf'=>'Szerokość rzazu (mm)','counterweight'=>'Przeciwwaga bramy przesuwnej (mm)'] as $key=>$label) afSalesText($label,$key,$draft[$key],15);
        else:
            afSalesSelect('Zakres robót','sector',SALES_RMS_WORK,$draft['sector']);
        endif; ?>
        </div>
        <?php if ($production): ?>
            <p>Wygeneruj listę profili na podstawie wymiarów i skoryguj części przed obliczeniem. Na zakup składają się całe odcinki handlowe, a ich resztki i straty na rzaz raportujemy oddzielnie.</p>
            <div class="af-actions"><button class="af-quiet" type="button" data-generate-profiles>Wygeneruj listę profili</button></div>
            <p class="af-muted">Orientacyjna kalkulacja warsztatowa. Dobór przekrojów i nośność wymagają osobnego projektu konstrukcyjnego.</p>
        <?php else: ?>
            <p>Przy każdej pozycji dodaj własne nakłady jednostkowe robocizny, materiałów lub sprzętu. Nakłady naliczają się dla całej ilości robót. Stawki wprowadź zgodnie z własnym cennikiem lub normami firmy.</p>
        <?php endif; ?>
    </section>
    <?php if ($production): ?>
        <section class="af-panel"><h2>Profile stalowe</h2><div data-production-profiles></div><button class="af-quiet" type="button" data-add-profile>Dodaj własny profil</button></section>
        <section class="af-panel"><h2>Koszty operacji</h2>
            <div class="table-scroll"><table class="af-table af-ops"><thead><tr><th>Operacja</th><th>Ilość</th><th>Jednostka</th><th>Stawka netto PLN</th></tr></thead><tbody>
            <?php foreach (SALES_PRODUCTION_OPERATIONS as $key=>$label): ?><tr><th scope="row"><?= e($label) ?></th>
                <?php foreach (['qty'=>'Ilość','unit'=>'Jednostka','rate'=>'Stawka'] as $field=>$caption): ?><td><input aria-label="<?= e($label.' – '.$caption) ?>" name="operations.<?= e($key.'.'.$field) ?>" value="<?= e($draft['operations'][$key][$field]??'') ?>"></td><?php endforeach; ?>
            </tr><?php endforeach; ?>
            </tbody></table></div>
            <label class="af-check"><input type="checkbox" name="approved" <?= empty($draft['approved'])?'':'checked' ?>>Stawki sprawdzone i zatwierdzone</label>
        </section>
    <?php else: ?>
        <section class="af-panel"><h2>Pozycje i nakłady</h2><div data-worksheet-lines></div></section>
        <section class="af-panel"><h2>Zasady wyceny</h2><div class="af-form-grid af-four">
            <?php foreach (SALES_POLICIES as $key=>$label) afSalesText($label.' (%)','policy.'.$key,$draft['policy'][$key]??'',10); ?>
        </div></section>
    <?php endif; ?>
    <section class="af-panel"><h2><?= $production?'Plan cięcia i rozbicie kosztów':'Zestawienie i rentowność' ?></h2>
        <div data-editor-results aria-live="polite"></div>
        <?php if ($record): ?><div class="af-actions af-document-links">
            <?php if ($production): ?><a class="af-quiet" href="<?= e(salesUrl($module,['id'=>$id,'format'=>'pdf','szablon'=>'production'])) ?>">Kosztorys produkcji PDF</a>
            <?php else:
                foreach (['detail'=>'Kosztorys szczegółowy','simple'=>'Kosztorys uproszczony','summary'=>'Zbiorcze RMS'] as $mode=>$label):
                    ?><a class="af-quiet" href="<?= e(salesUrl($module,['id'=>$id,'format'=>'pdf','szablon'=>'rms','tryb'=>$mode])) ?>"><?= e($label) ?> PDF</a><?php
                endforeach;
                foreach (['material'=>'Materiały','labor'=>'Robocizna','equipment'=>'Sprzęt'] as $key=>$label): ?><a class="af-quiet" href="<?= e(salesUrl($module,['id'=>$id,'format'=>'csv','szablon'=>$key])) ?>"><?= e($label) ?> CSV</a><?php endforeach;
            endif; ?>
            <a class="af-quiet" href="<?= e(salesUrl($module,['id'=>$id,'format'=>'csv'])) ?>"><?= $production?'Plan cięcia':'Zestawienie kosztów' ?> CSV</a>
            <a class="af-quiet" href="<?= e(salesUrl($module,['id'=>$id,'format'=>'json'])) ?>">Zapis JSON</a>
        </div><?php endif; ?>
    </section>
    <div class="af-editor-actions">
        <div data-editor-status role="status" tabindex="-1"></div>
        <button class="af-quiet" type="button" data-preview-cost>Przelicz kosztorys</button>
        <button class="button" type="submit">Zapisz kosztorys</button>
    </div>
</form>
