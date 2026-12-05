<?php
$access=$salesAdmin['access'];
$available=array_filter(ERP_DOCUMENTS,static fn(string $key): bool => erpDocumentAllowed($access,$key),ARRAY_FILTER_USE_KEY);
if (!$available) { echo '<p class="af-panel">Konto nie ma dostępu do danych źródłowych dokumentów.</p>'; return; }
$key=salesFilter('typ');
$key=isset($available[$key])?$key:array_key_first($available);
$record=erpDocRecord($db,$key,$id);
$template=erpDocTemplate($db,$key,$id);
$options=array_map(static fn(array $item): string => $item[0],$available);
$url=salesUrl('dokumenty',['typ'=>$key,'id'=>$id?:null]);
?>
<section class="af-panel">
    <div class="af-panel-top"><h2>Wybierz dokument</h2>
        <?php if ($record): ?><a href="<?= e($url.'&format=pdf') ?>" class="button">Pobierz PDF</a><?php endif; ?></div>
    <form method="get" class="af-toolbar" action="/administracja"><input type="hidden" name="modul" value="dokumenty">
        <?php afSalesSelect('Typ dokumentu','typ',$options,$key); afSalesText('Numer rekordu źródłowego','id',$id?:'',20,'number'); ?>
        <button class="af-quiet" type="submit">Wybierz dokument</button>
    </form>
    <?php if ($id&&!$record): ?><p class="af-warning">Nie znaleziono rekordu dla tego typu dokumentu.</p><?php endif; ?>
    <?php if ($record): ?><p><?= e($record['number']??$record['title']??$record['name']??('Rekord #'.$id)) ?></p><?php endif; ?>
    <p class="af-muted">Użyj numeru pomiaru, produkcji, zamówienia lub realizacji zgodnego z typem dokumentu. Raport stanów bez numeru obejmuje magazyn.</p>
</section>
<div class="af-dashboard-grid">
    <?php if (erpRight($access,'settings')): ?><section class="af-panel"><h2>Szablon dokumentu</h2>
        <form class="af-form-grid" method="post" action="<?= e($url) ?>">
            <?php adminToken('erp-doc-template'); ?><input type="hidden" name="template" value="<?= e($key) ?>"><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesText('Tytuł PDF','title',$template['title'],150,'text',true);
            afSalesText('Nagłówek sekcji ustaleń','heading',$template['heading'],130);
            afSalesArea('Wprowadzenie','intro',$template['intro'],1800); afSalesArea('Zakończenie','footer',$template['footer'],1400); ?>
            <div class="af-wide"><button class="button" type="submit">Zapisz szablon</button></div>
        </form>
    </section><?php endif; ?>
    <?php if ($id&&$record): ?><section class="af-panel"><h2>Ustalenia dla tego dokumentu</h2>
        <form class="af-form-grid" method="post" action="<?= e($url) ?>">
            <?php adminToken('erp-doc-note'); ?><input type="hidden" name="template" value="<?= e($key) ?>"><input type="hidden" name="id" value="<?= $id ?>">
            <?php afSalesArea('Zatwierdzone dane i uwagi','notes',$template['notes'],4000,8); ?>
            <div class="af-wide"><button class="af-quiet" type="submit">Zapisz ustalenia</button></div>
        </form>
    </section><?php endif; ?>
</div>
