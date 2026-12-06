<?php
$inventory = $config['seo_inventory'];
$managed = $config['seo_pages'];
$chosen = seoPath($_GET['adres'] ?? null);
if ($chosen === null || !($config['seo_path_exists'])($chosen) || seoProtected($chosen)) $chosen = '/';
$rule = $managed[$chosen] ?? [];
$legacyMeta = $config['seo'][$chosen] ?? [];
$editing = array_replace($legacyMeta,$rule);
$revisionRows = salesQuery($db, 'SELECT id,changed_by,created_at,payload FROM af_seo_revisions WHERE path=? ORDER BY id DESC LIMIT 20',[$chosen])->fetchAll(PDO::FETCH_ASSOC);
$resources = match($seoTab) {
    'uslugi'=>array_intersect_key($inventory,array_fill_keys(seoServicePaths(),true)),
    'poradniki'=>array_filter($inventory,static fn(array $item): bool => $item['group']==='poradniki'),
    'produkty'=>array_filter($inventory,static fn(array $item): bool => $item['group']==='produkty'),
    'realizacje'=>array_filter($inventory,static fn(array $item): bool => $item['group']==='realizacje'),
    default=>$inventory,
};
?>
<section class="af-panel">
    <h2><?= e($seoTabs[$seoTab]) ?></h2>
    <p>Adresy poniżej są dostępne w katalogu stron. Status uwzględnia wykluczenia ustawione w centrum SEO. Tryb środowiska obowiązuje w całej witrynie.</p>
    <div class="af-actions">
        <?php if ($seoTab==='produkty'): ?><a class="af-quiet" href="<?= e(salesUrl('produkty')) ?>">Produkty i statusy katalogu</a><?php endif; ?>
        <?php if ($seoTab==='realizacje'): ?><a class="af-quiet" href="<?= e(salesUrl('realizacje')) ?>">Edycja zdjęć i parametrów realizacji</a><?php endif; ?>
        <a class="af-quiet" href="<?= e($chosen) ?>">Otwórz wybraną stronę</a>
    </div>
    <?php if (!$resources): ?><p>Brak stron spełniających kryteria publikacji w tej sekcji.</p><?php endif; ?>
    <form method="get" action="/administracja" class="af-actions">
        <input type="hidden" name="modul" value="seo-centrum">
        <input type="hidden" name="sekcja" value="<?= e($seoTab) ?>">
        <label>Wybierz adres <select name="adres"><?php optionList(array_keys($resources) ? array_combine(array_keys($resources),array_keys($resources)) : ['/'=>'/'],$chosen); ?></select></label>
        <button class="af-quiet" type="submit">Edytuj</button>
    </form>
</section>
<?php if (!$resources && $seoTab !== 'strony') return; ?>
<section class="af-panel">
    <h2>Treść strony <?= e($chosen) ?></h2>
    <p>Wpisy bez znaczników HTML są wyświetlane po zapisie. Puste pola używają ustawień strony.</p>
    <form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>$seoTab,'adres'=>$chosen])) ?>" data-seo-editor>
        <?php adminToken('erp-seo-page'); ?>
        <input type="hidden" name="path" value="<?= e($chosen) ?>">
        <div class="af-form-grid">
            <?php afSalesText('Title','title',$editing['title']??'',140);
                afSalesText('H1','heading',$editing['heading']??'',140);
                afSalesText('Główna fraza','keyword',$editing['keyword']??'',120);
                afSalesArea('Frazy dodatkowe i long tail','secondary',$editing['secondary']??'',320,2);
                afSalesSelect('Intencja wyszukiwania','intent',[''=>'Według typu strony']+
                    array_combine(['zakupowa','usługowa','lokalna','lokalno-usługowa','informacyjna','porównawcza','techniczna'],
                        ['Zakupowa','Usługowa','Lokalna','Lokalno-usługowa','Informacyjna','Porównawcza','Techniczna']),$editing['intent']??'');
                afSalesArea('Meta description','description',$editing['description']??'',300,2);
                afSalesArea('Wprowadzenie','lead',$editing['lead']??'',600,3);
                afSalesArea('Dodatkowa treść podstrony','body',$editing['body']??'',4200,5);
                afSalesText('Powiązany adres wewnętrzny','related',$editing['related']??'',240);
                afSalesText('Etykieta linku','related_label',$editing['related_label']??'',120);
                if ($chosen !== '/') afSalesText('Docelowy canonical dla treści powielonej','canonical',$editing['canonical']??'',240); ?>
            <label class="af-check"><input type="checkbox" name="noindex" value="1" <?= !empty($editing['noindex'])?'checked':'' ?>> Dodaj noindex do tej strony</label>
        </div>
        <section class="seo-result-sample" aria-label="Symulacja wyniku wyszukiwania">
            <h3>Symulacja wyniku wyszukiwania</h3>
            <p class="af-muted"><?= e(SEO_ORIGIN.$chosen) ?></p>
            <p class="seo-result-title" data-preview-title><?= e(($editing['title']??'Tytuł z podstrony').' | AutoFence') ?></p>
            <p data-preview-description><?= e($editing['description']??'Opis z podstrony') ?></p>
        </section>
        <button class="button" type="submit">Zapisz treść i metadane</button>
    </form>
</section>
<section class="af-panel">
    <h2>Historia zmian</h2>
    <?php if (!$revisionRows): ?><p>Brak zapisanych wersji dla tego adresu.</p><?php endif; ?>
    <div class="table-scroll"><table class="af-table">
        <thead><tr><th scope="col">Data</th><th scope="col">Tytuł wersji</th><th scope="col">Konto</th><th scope="col">Przywrócenie</th></tr></thead>
        <tbody><?php foreach ($revisionRows as $revision): $previous=catalogData($revision['payload']); ?>
            <tr><td><?= e($revision['created_at']) ?></td><td><?= e($previous['title']??'Ustawienia strony') ?></td><td><?= e($revision['changed_by']) ?></td>
                <td><form method="post" action="<?= e(salesUrl('seo-centrum',['sekcja'=>$seoTab,'adres'=>$chosen])) ?>"><?php adminToken('erp-seo-restore'); ?>
                    <input type="hidden" name="path" value="<?= e($chosen) ?>"><button class="af-quiet" name="revision" value="<?= e($revision['id']) ?>" type="submit">Przywróć wersję</button>
                </form></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</section>
