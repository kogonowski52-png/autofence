<?php
$group=salesFilter('grupa');if (!isset($settings['groups'][$group])) $group='standard';
$priceSku=catalogKey($_GET['sku']??'',65);
$variant=catalogKey($_GET['wariant']??'',65);
$saved=$priceSku?salesOne($db,'SELECT * FROM af_sales_rates WHERE sku=? AND variant=? AND group_key=?',[$priceSku,$variant,$group]):null;
$rates=catalogData($saved['rates']??null);
[$sql,$pageno]=salesTablePage('SELECT sku,variant,label,approved,rates FROM af_sales_rates WHERE group_key=? ORDER BY sku,variant');
$items=salesQuery($db,$sql,[$group])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel">
    <div class="af-panel-top"><h2>Stawki grupy <?= e($settings['groups'][$group]) ?></h2>
        <div class="af-actions"><a class="af-quiet" href="<?= e(salesUrl('ceny')) ?>">Centralne stawki katalogu</a><a class="af-quiet" href="<?= e(salesUrl('sprzedaz-ustawienia').'#grupy') ?>">Edytuj grupy cenowe</a></div></div>
    <p>Przypisz cenę zakupu, produkcji, sprzedaży i montażu do SKU. Zapisane wersje ofert zachowują stawki użyte podczas sporządzania.</p>
    <form method="get" action="/administracja" class="af-toolbar"><input name="modul" type="hidden" value="cenniki"><?php afSalesSelect('Grupa cenowa','grupa',$settings['groups'],$group); ?>
        <button class="af-quiet" type="submit">Pokaż grupę</button></form>
    <div class="table-scroll"><table class="af-table"><thead><tr><th>SKU / wariant</th><th>Opis</th><th>Zakup</th><th>Detal</th><th>Status</th></tr></thead><tbody>
       <?php foreach (array_slice($items,0,40) as $rate): $r=catalogData($rate['rates']); ?>
           <tr><td><a href="<?= e(salesUrl('cenniki',['grupa'=>$group,'sku'=>$rate['sku'],'wariant'=>$rate['variant']])) ?>#stawka"><?= e($rate['sku'].($rate['variant']?' / '.$rate['variant']:'')) ?></a></td>
               <td><?= e($rate['label']) ?></td><td><?= isset($r['purchase'])?e(money($r['purchase'])):'—' ?></td>
               <td><?= isset($r['retail'])?e(money($r['retail'])):'—' ?></td><td><span class="af-state"><?= $rate['approved']?'Zatwierdzona':'Demonstracyjna' ?></span></td></tr>
       <?php endforeach; if (!$items): ?><tr><td colspan="5">Brak stawek wewnętrznych w tej grupie.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('cenniki',$pageno,count($items)>40,['grupa'=>$group]); ?>
</section>
<section class="af-panel" id="stawka"><h2><?= $saved?'Edycja stawki':'Dodaj stawkę' ?></h2>
    <form method="post" class="af-form-grid af-four" action="<?= e(salesUrl('cenniki',['grupa'=>$group,'sku'=>$priceSku,'wariant'=>$variant])) ?>#stawka">
        <?php adminToken('rate-save-sales'); afSalesText('SKU produktu','sku',setupText($_POST,'sku')?:$priceSku,65,'text',true);
        afSalesText('SKU wariantu','variant',setupText($_POST,'variant')?:$variant,65);
        afSalesSelect('Grupa cenowa','group',$settings['groups'],$_POST['group']??$group);afSalesText('Opis stawki','label',setupText($_POST,'label')?:($saved['label']??''),150);
        foreach (SALES_RATE_FIELDS as $key=>$label) afSalesText($label.' netto (PLN)',''.$key,setupText($_POST,$key)?:salesPrice($rates[$key]??null),15);
        ?>
        <label class="af-check af-wide"><input type="checkbox" name="approved" value="1" <?= !empty($saved['approved'])?'checked':'' ?>>Zatwierdzam stawki do wykorzystania w ofertach</label>
        <div class="af-wide"><button class="button" type="submit">Zapisz stawkę</button></div>
    </form>
</section>
