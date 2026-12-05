<?php
$job=$id?erpJob($db,$id):null;
if ($id&&!$job) { echo '<p class="af-warning">Nie znaleziono realizacji.</p>'; return; }
if ($job):
    $totals=erpFinanceTotals($db,$job);
    $rows=erpFinanceRows($db,$id);
    $today=(new DateTimeImmutable('today',erpWarsaw()))->format('Y-m-d');
    $financeUrl=salesUrl('finanse',['id'=>$id]);
    $formatPct=static fn(?float $value): string => $value===null?'—':number_format($value,2,',',' ').'%';
?>
<section class="af-panel"><a class="af-back" href="<?= e(salesUrl('finanse')) ?>">← Zestawienie rozliczeń</a>
    <div class="af-panel-top"><div><h2><?= e($job['number'].' · '.$job['title']) ?></h2><p>Ewidencja rozliczeń realizacji</p></div>
        <div class="af-actions"><a class="af-quiet" href="<?= e(salesUrl('zlecenia',['id'=>$id])) ?>">Realizacja</a>
            <a class="button" href="<?= e(salesUrl('dokumenty',['typ'=>'rozliczenie','id'=>$id,'format'=>'pdf'])) ?>">Rozliczenie PDF</a></div>
    </div>
    <?php afSalesMetrics([
        ['Przychód umowny netto',money($totals['contractNet']),'Z zatwierdzonymi pracami dodatkowymi'],
        ['Umowa brutto',money($totals['contractGross']),''],
        ['Faktyczne wpłaty',money($totals['cash']),'Potwierdzone brutto'],
        ['Pozostało do zapłaty',money($totals['balance']),'Brutto'],
        ['Planowany koszt',money((int)$job['planned_cost']),'Z kosztorysu umownego'],
        ['Rzeczywisty koszt',money($totals['actual']),'Wpisy netto, rozchód i ewidencja pracy'],
        ['Różnica kosztów',money($totals['actual']-(int)$job['planned_cost']),'Koszt rzeczywisty minus koszt planowany'],
        ['Planowany zysk',money($totals['forecast']),'Przychód umowny netto minus planowany koszt'],
        ['Wynik na wpłatach',money($totals['result']),'Wpłaty netto minus koszty netto'],
        ['Marża / narzut',$formatPct($totals['margin']).' / '.$formatPct($totals['markup']),'Według wpłat netto i kosztów'],
    ]); ?>
</section>
<section class="af-panel"><h2>Dodaj pozycję rozliczenia</h2>
    <form method="post" class="af-form-grid" action="<?= e($financeUrl) ?>">
        <?php adminToken('erp-finance-save'); ?><input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="request_key" value="<?= e(bin2hex(random_bytes(16))) ?>">
        <?php afSalesSelect('Rodzaj operacji','kind',ERP_MONEY_KINDS,'due'); afSalesSelect('Kategoria','category',ERP_MONEY_CATEGORIES,'advance');
        afSalesText('Tytuł wpisu','title','',180,'text',true); afSalesText('Data lub termin','entry_date',$today,10,'date',true);
        afSalesText('Kwota netto w PLN','net','',14,'text',true); afSalesText('Kwota brutto w PLN','gross','',14,'text',true);
        afSalesText('Numer należności (przy wpłacie)','due_id','',20,'number'); afSalesArea('Opis','notes','',2400); ?>
        <div class="af-wide"><button class="button" type="submit">Zapisz wpis rozliczeniowy</button></div>
    </form>
</section>
<section class="af-panel"><h2>Harmonogram i historia rozliczeń</h2>
    <div class="table-scroll"><table class="af-table"><thead><tr><th>Numer, data i operacja</th><th>Netto</th><th>Brutto</th><th>Stan</th><th>Korekta</th></tr></thead><tbody>
        <?php foreach ($rows as $row): $remaining=(int)$row['gross_cents']-(int)$row['paid']; ?>
            <tr><td><strong><?= e('#'.$row['id'].' · '.$row['title']) ?></strong>
                <small><?= e(implode(' · ',array_filter([$row['entry_date'],ERP_MONEY_KINDS[$row['kind']],ERP_MONEY_CATEGORIES[$row['category']],
                    $row['due_id']?'Należność #'.$row['due_id']:null]))) ?></small></td>
                <td><?= e(money((int)$row['net_cents'])) ?></td><td><?= e(money((int)$row['gross_cents'])) ?></td>
                <td><?= e($row['voided_at']?'Wycofano':($row['kind']==='due'?($remaining?'Pozostało '.money($remaining):'Rozliczona'):'Zapisano')) ?>
                    <?php if (!$row['voided_at']&&$row['kind']==='due'&&$remaining>0&&$row['entry_date']<$today): ?><small class="erp-priority" data-priority="urgent">Po terminie</small><?php endif; ?></td>
                <td><?php if (!$row['voided_at']): ?><details><summary>Korekta</summary><form method="post" action="<?= e($financeUrl) ?>">
                    <?php adminToken('erp-finance-void'); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="entry_id" value="<?= (int)$row['id'] ?>">
                    <label class="af-check"><input type="checkbox" name="confirm" value="1" required> Potwierdzam</label><button type="submit" class="af-quiet">Wycofaj wpis</button>
                </form></details><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5">Brak zarejestrowanych pozycji rozliczeniowych.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php return; endif;
$q=salesFilter();
[$sql,$pageNo]=salesTablePage("SELECT j.id,j.number,j.title,j.contract_gross,
    COALESCE((SELECT SUM(gross_cents) FROM af_erp_finance_entries e WHERE e.job_id=j.id AND e.kind='receipt' AND e.voided_at IS NULL),0) AS receipts,
    COALESCE((SELECT SUM(gross_cents) FROM af_erp_finance_entries e WHERE e.job_id=j.id AND e.kind='extra' AND e.voided_at IS NULL),0) AS extras
    FROM af_erp_jobs j WHERE j.status<>'cancelled'".($q!==''?" AND (j.number LIKE ? ESCAPE '!' OR j.title LIKE ? ESCAPE '!')":'').' ORDER BY j.id DESC');
$list=salesQuery($db,$sql,$q!==''?array_fill(0,2,salesSearch($q)):[])->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="af-panel"><h2>Rozliczenia inwestycji</h2>
    <form method="get" action="/administracja" class="af-toolbar"><input type="hidden" name="modul" value="finanse">
        <?php afSalesText('Realizacja lub numer','q',$q,180,'search'); ?><button class="af-quiet" type="submit">Szukaj</button></form>
    <div class="table-scroll"><table class="af-table" data-sortable><thead><tr><th>Realizacja</th><th>Umowa brutto</th><th>Wpłaty brutto</th><th>Należność brutto</th></tr></thead><tbody>
        <?php foreach (array_slice($list,0,40) as $row): $gross=(int)$row['contract_gross']+(int)$row['extras']; ?>
            <tr><td><a href="<?= e(salesUrl('finanse',['id'=>$row['id']])) ?>"><?= e($row['number']) ?></a><small><?= e($row['title']) ?></small></td>
                <td><?= e(money($gross)) ?></td><td><?= e(money((int)$row['receipts'])) ?></td><td><?= e(money(max(0,$gross-(int)$row['receipts']))) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="4">Brak realizacji w tym widoku.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php afSalesPageLinks('finanse',$pageNo,count($list)>40,['q'=>$q]); ?>
    <p class="af-muted">Ewidencja wewnętrzna służy do zarządzania projektami i rentownością.</p>
</section>
