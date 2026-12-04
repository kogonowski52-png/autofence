<?php
$key=catalogKey($_GET['szablon']??'panel',65)?:'panel';
$options=array_column($db->query('SELECT template_key,label FROM af_sales_templates ORDER BY label')->fetchAll(PDO::FETCH_ASSOC),'label','template_key')+SALES_TEMPLATE_NAMES;
$custom=isset($_GET['nowy']);
if (!$custom&&!isset($options[$key])) $key='panel';
$template=$custom?['label'=>'','scope'=>'','lines'=>[]]:salesTemplate($db,$key);
$boot=['draft'=>$template,'csrf'=>$_SESSION['setup_token'],'api'=>salesUrl($module,['api'=>1]),'redirect'=>salesUrl($module),
    'kind'=>'template','costs'=>SALES_COSTS,'resources'=>SALES_RESOURCES,'rms'=>SALES_RMS,'units'=>array_values(array_unique([...SALES_UNITS,...$settings['units']])),
    'vat'=>(string)$pricing['design_rates']['vat']];
?>
<section class="af-panel">
    <div class="af-panel-top"><h2>Biblioteka zakresów</h2><a class="af-quiet" href="<?= e(salesUrl('szablony',['nowy'=>1])) ?>#szablon">Nowy szablon</a></div>
    <div class="af-actions"><?php foreach ($options as $slug=>$name): ?><a class="<?= !$custom&&$key===$slug?'af-selected':'af-quiet' ?>" href="<?= e(salesUrl('szablony',['szablon'=>$slug])) ?>#szablon"><?= e($name) ?></a><?php endforeach; ?></div>
</section>
<section class="af-panel" id="szablon">
    <h2><?= $custom?'Nowy szablon':e($template['label']) ?></h2>
    <form method="post" class="af-editor" action="<?= e(salesUrl('szablony',$custom?['nowy'=>1]:['szablon'=>$key])) ?>#szablon" data-sales-editor>
        <template data-editor-bootstrap><?= e(salesJson($boot)) ?></template>
        <?php adminToken('template-save'); ?>
        <div class="af-form-grid">
            <?php afSalesText('Identyfikator','key',$custom?'':$key,65,'text',true);
            afSalesText('Nazwa','label',setupText($_POST,'label')?:$template['label'],155,'text',true);
            afSalesArea('Opis zakresu','scope',setupText($_POST,'scope')?:$template['scope'],1500); ?>
            <label class="af-check af-wide"><input type="checkbox" name="approved" value="1">Zatwierdzam stawki szablonu</label>
        </div>
        <input type="hidden" name="lines" value=""><div data-worksheet-lines></div>
        <div data-editor-status role="status"></div><button class="button" type="submit">Zapisz szablon</button>
    </form>
</section>
<section class="af-panel"><h2>Dostępne dokumenty</h2><div class="af-dashboard-grid"><div><h3>Dla klienta</h3><ul>
    <?php foreach (SALES_CUSTOMER_DOCUMENTS as $label): ?><li><?= e($label) ?></li><?php endforeach; ?></ul></div><div><h3>Wewnętrzne</h3><ul>
    <?php foreach (SALES_INTERNAL_DOCUMENTS as $label): ?><li><?= e($label) ?></li><?php endforeach; ?></ul></div>
</div></section>
