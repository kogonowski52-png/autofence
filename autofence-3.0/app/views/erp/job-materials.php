<?php
$needs=erpJobRequirements($db,$id);
$source=salesFilter('zrodlo');
$sourceId=salesId($_GET['dokument']??null);
$sourceLines=[];
$sourceError='';
if ($source!==''&&isset(ERP_MATERIAL_SOURCES[$source])&&$source!=='manual') {
    try { $sourceLines=array_values(erpMaterialSources($db,$job,$source,$sourceId)); }
    catch (DomainException $e) { $sourceError=$e->getMessage(); }
}
?>
<section class="af-panel" id="materialy"><div class="af-panel-top"><h2>Zapotrzebowanie materiałowe</h2>
    <div class="af-actions"><a class="af-quiet" href="<?= e(salesUrl('warsztat',['realizacja'=>$id])) ?>">Zlecenia produkcyjne</a>
        <a class="button" href="<?= e(salesUrl('zamowienia',['nowe'=>1,'realizacja'=>$id])) ?>">Zamów brakujące materiały</a></div>
    </div>
    <div class="table-scroll"><table class="af-table"><thead><tr><th>Materiał</th><th>Potrzeba</th><th>Rezerwa</th><th>Wydano</th><th>W zamówieniach</th><th>Do zamówienia</th></tr></thead><tbody>
        <?php foreach ($needs as $need): ?><tr>
            <td><a href="<?= e(salesUrl('magazyn',['id'=>$need['id'],'realizacja'=>$id])) ?>"><?= e($need['name']) ?></a><small><?= e($need['sku']) ?></small></td>
            <?php foreach ([(int)$need['needed'],(int)$need['own_reserved'],(int)$need['issued'],(int)$need['ordered'],erpNeededPurchase($need)] as $amount): ?>
                <td><?= e(salesQuantity($amount).' '.$need['unit']) ?></td>
            <?php endforeach; ?>
        </tr><?php endforeach; ?>
        <?php if (!$needs): ?><tr><td colspan="6">Brak zapisanych potrzeb materiałowych.</td></tr><?php endif; ?>
    </tbody></table></div>
    <div class="erp-detail-grid erp-separate">
        <form method="get" class="af-form-grid" action="/administracja#materialy">
            <input type="hidden" name="modul" value="zlecenia"><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesSelect('Źródło danych','zrodlo',array_diff_key(ERP_MATERIAL_SOURCES,['manual'=>1]),$source);
            afSalesText('Numer kosztorysu RMS lub zlecenia produkcyjnego','dokument',$sourceId?:'',20,'number'); ?>
            <div class="af-wide"><button class="af-quiet" type="submit">Pokaż pozycje źródłowe</button></div>
        </form>
        <form method="post" class="af-form-grid" action="<?= e($jobUrl) ?>">
            <?php adminToken('erp-job-material'); ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesSelect('Indeks magazynowy','item_id',erpStockOptions($db),'');
            afSalesSelect('Pochodzenie pozycji','source',ERP_MATERIAL_SOURCES,$source?:'manual');
            afSalesText('Numer źródła','source_id',$sourceId?:'',20,'number');
            afSalesText('Numer wiersza źródłowego','line','',5,'number');
            afSalesText('Ilość ręczna (0 usuwa pozycję)','quantity','',18); ?>
            <label class="af-check"><input type="checkbox" name="use_source" value="1" <?= $sourceLines?'checked':'' ?>> Wczytaj ilość ze źródła</label>
            <div class="af-wide"><button class="button" type="submit">Zapisz potrzebę materiałową</button></div>
        </form>
    </div>
    <?php if ($sourceError): ?><p class="af-warning"><?= e($sourceError) ?></p><?php endif; ?>
    <?php if ($sourceLines): ?><ol class="erp-separate"><?php foreach ($sourceLines as [$name,$unit,$amount]): ?>
        <li><?= e($name.' · '.salesQuantity($amount).' '.$unit) ?></li>
    <?php endforeach; ?></ol><?php endif; ?>
</section>
