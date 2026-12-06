<?php
$editorUrl = salesUrl('seo-centrum',['sekcja'=>'redakcja']);
$slug = catalogKey($_GET['tekst'] ?? '');
$currentArticle = $articleRecords[$slug] ?? [];
$editing = $currentArticle;
$posted = ($salesAdmin['error'] ?? '') && ($_POST['action'] ?? '') === 'erp-seo-article' ? $_POST : [];
$stateQuery = catalogKey($_GET['status'] ?? '');
$categoryQuery = catalogKey($_GET['kat'] ?? '');
$now = gmdate('Y-m-d H:i:s');
$filtered = array_filter($articleRecords,static fn(array $item): bool => (!isset(SEO_ARTICLE_TOPICS[$categoryQuery]) || $item['category'] === $categoryQuery)
    && (!isset(SEO_ARTICLE_STATES[$stateQuery]) || $item['status'] === $stateQuery));
$articlePage = min(max(1,(int)ceil(count($filtered)/20)),max(1,(int)catalogKey($_GET['strona']??'',5)));
$visible = array_slice($filtered,($articlePage-1)*20,20,true);
$template = $editing['template'] ?? catalogKey($_GET['szablon'] ?? '') ?: 'guide';
if (!isset(SEO_ARTICLE_TEMPLATES[$template])) $template = 'guide';
$sections = $editing['sections'] ?? [];
$input = static fn(string $name,string $fallback=''): string => is_string($posted[$name] ?? null) ? $posted[$name] : $fallback;
$listText = static function(array $links,bool $reverse=false): string {
    $lines = [];
    foreach ($links as $key=>$value) $lines[] = $reverse ? $value.' | '.$key : $key.' | '.$value;
    return implode("\n",$lines);
};
$publishInput = !empty($editing['publish_at']) ? (new DateTimeImmutable($editing['publish_at'],new DateTimeZone('UTC')))->setTimezone(erpWarsaw())->format('Y-m-d\TH:i') : '';
?>
<section class="af-panel">
    <h2>Centrum wiedzy</h2>
    <form method="get" class="af-toolbar">
        <input type="hidden" name="modul" value="seo-centrum"><input type="hidden" name="sekcja" value="redakcja">
        <?php afSalesSelect('Kategoria','kat',[''=>'Wszystkie']+SEO_ARTICLE_TOPICS,$categoryQuery);
        afSalesSelect('Status','status',[''=>'Wszystkie']+SEO_ARTICLE_STATES,$stateQuery); ?>
        <button class="af-quiet" type="submit">Pokaż poradniki</button>
    </form>
    <p><a class="button" href="<?= e($editorUrl.'&nowy=1#edytor-poradnika') ?>">Nowy poradnik</a></p>
    <div class="table-scroll"><table class="af-table" data-sortable>
        <thead><tr><th>Tytuł</th><th>Kategoria</th><th>Status</th><th>Termin</th><th>Przegląd</th></tr></thead>
        <tbody>
        <?php foreach ($visible as $key=>$item): ?>
            <tr><th scope="row"><a href="<?= e($editorUrl.'&tekst='.$key) ?>#edytor-poradnika"><?= e($item['title']) ?></a></th>
                <td><?= e(SEO_ARTICLE_TOPICS[$item['category']]) ?></td>
                <td><?= e(isset($articles[$key]) ? 'Opublikowany' : SEO_ARTICLE_STATES[$item['status']]) ?></td>
                <td><?= $item['publish_at'] ? e(afSalesDate($item['publish_at'])) : '—' ?></td>
                <td><?= e($item['review_on'] ?? '—') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php afSalesPageLinks('seo-centrum',$articlePage,$articlePage*20 < count($filtered),['sekcja'=>'redakcja','kat'=>$categoryQuery,'status'=>$stateQuery]); ?>
</section>
<section class="af-panel" id="edytor-poradnika">
    <h2><?= $currentArticle?'Edytuj poradnik':'Nowy poradnik' ?></h2>
    <?php if (!$currentArticle): ?>
        <div class="af-actions"><?php foreach (SEO_ARTICLE_TEMPLATES as $key=>[$label]): ?>
            <a class="af-quiet" href="<?= e($editorUrl.'&nowy=1&szablon='.$key) ?>#edytor-poradnika"><?= e($label) ?></a>
        <?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e($editorUrl.($currentArticle?'&tekst='.$slug:'')) ?>#edytor-poradnika" data-article-editor>
        <?php adminToken('erp-seo-article'); ?>
        <input type="hidden" name="article_revision" value="<?= e(seoArticleFingerprint($currentArticle)) ?>">
        <input type="hidden" name="template" value="<?= e($template) ?>">
        <?php if ($currentArticle): ?><input type="hidden" name="slug" value="<?= e($slug) ?>"><?php endif; ?>
        <div class="af-form-grid">
            <?php if (!$currentArticle) afSalesText('Identyfikator URL','slug',$input('slug'),90,'text',true);
            afSalesSelect('Status','status',SEO_ARTICLE_STATES,$input('status',$editing['status']??'draft'));
            afSalesSelect('Kategoria','category',SEO_ARTICLE_TOPICS,$input('category',$editing['category']??'planowanie'));
            afSalesText('Tytuł','title',$input('title',$editing['title']??''),140,'text',true);
            afSalesText('H1, jeśli inny niż tytuł','heading',$input('heading',$editing['heading']??''),140);
            afSalesArea('Opis do wyników wyszukiwania','description',$input('description',$editing['description']??''),260,2);
            afSalesText('Autor (rzeczywiste imię i nazwisko)','author',$input('author',$editing['author']??''),100);
            afSalesText('Tagi oddzielone przecinkiem','tags',$input('tags',implode(', ',$editing['tags']??[])),350);
            afSalesText('Zdjęcie z mediów lub nazwa lokalnego zdjęcia','image',$input('image',$editing['image']??''),125);
            afSalesText('Tekst alternatywny zdjęcia','image_alt',$input('image_alt',$editing['image_alt']??''),220);
            afSalesText('Publikacja (czas Warszawy)','publish_at',$input('publish_at',$publishInput),16,'datetime-local');
            afSalesText('Data przeglądu','review_on',$input('review_on',$editing['review_on']??''),10,'date'); ?>
        </div>
        <details open><summary>Sekcje poradnika</summary>
            <div class="af-form-grid">
                <?php for ($i=1;$i<=8;$i++):
                    $currentHead = array_keys($sections)[$i-1] ?? '';
                    $prompt = SEO_ARTICLE_TEMPLATES[$template][1][$i-1] ?? 'Nagłówek sekcji '.$i;
                    afSalesText($prompt,'heading_'.$i,$input('heading_'.$i,$currentHead),110);
                    afSalesArea('Treść sekcji '.$i,'body_'.$i,$input('body_'.$i,$sections[$currentHead]??''),3500,4);
                endfor; ?>
            </div>
        </details>
        <details><summary>Źródła, materiały i powiązania</summary>
            <div class="af-form-grid">
                <?php afSalesArea('Źródła · etykieta | adres','sources',$input('sources',$listText($editing['sources']??[],true)),4200);
                afSalesArea('Materiały PDF · etykieta | adres HTTPS','pdf',$input('pdf',$listText($editing['pdf']??[],true)),2400);
                afSalesArea('Powiązane strony · etykieta | adres','related',$input('related',$listText($editing['related']??[],true)),3000);
                afSalesArea('FAQ · pytanie | odpowiedź','faqs',$input('faqs',$listText($editing['faqs']??[])),3500);
                afSalesArea('Porównanie · wariant | różnice','comparison',$input('comparison',$listText($editing['comparison']??[])),3500);
                afSalesText('Główny odsyłacz','link',$input('link',$editing['link']??''),240);
                afSalesText('Etykieta głównego odsyłacza','link_label',$input('link_label',$editing['action']??''),100); ?>
            </div>
            <p>Powiązane materiały w tej kategorii</p>
            <ul class="offer-link-list">
                <?php $suggestions = array_filter($articles,static fn(array $item,string $key): bool => $key !== $slug && $item['category'] === ($editing['category'] ?? 'planowanie'),ARRAY_FILTER_USE_BOTH);
                foreach (array_slice($suggestions,0,4,true) as $key=>$suggestion): ?><li><a href="/poradniki/<?= e($key) ?>"><?= e($suggestion['title']) ?></a></li><?php endforeach; ?>
            </ul>
        </details>
        <label class="af-check"><input type="checkbox" name="review_confirmed" value="1"> Potwierdzam przegląd treści, źródeł i linków przed publikacją</label>
        <div class="af-actions">
            <button type="submit" class="button">Zapisz poradnik</button>
            <button type="button" class="af-quiet" data-article-preview>Podgląd treści</button>
            <?php if (isset($articles[$slug])): ?><a class="af-quiet" href="/poradniki/<?= e($slug) ?>">Otwórz publiczny poradnik</a><?php endif; ?>
        </div>
        <dialog aria-labelledby="article-preview-heading" data-article-dialog><div class="af-panel">
            <h2 id="article-preview-heading">Podgląd poradnika</h2><div data-preview-body></div>
            <button type="button" class="af-quiet" data-article-close>Zamknij</button>
        </div></dialog>
    </form>
</section>
<?php if ($currentArticle): $revisions = salesQuery($db,'SELECT id,changed_by,payload,created_at FROM af_seo_article_revisions WHERE slug=? ORDER BY id DESC LIMIT 20',[$slug])->fetchAll(PDO::FETCH_ASSOC); ?>
    <?php if ($revisions): ?><section class="af-panel">
        <h2>Historia zmian</h2>
        <div class="table-scroll"><table class="af-table"><thead><tr><th>Data</th><th>Autor zmiany</th><th>Tytuł w wersji</th><th>Operacja</th></tr></thead><tbody>
            <?php foreach ($revisions as $revision): ?><tr>
                <td><?= e(afSalesDate($revision['created_at'])) ?></td><td><?= (int)$revision['changed_by'] ?></td>
                <td><?= e(catalogData($revision['payload'])['title'] ?? '') ?></td>
                <td><form method="post" action="<?= e($editorUrl.'&tekst='.$slug) ?>" data-admin-confirm="Przywrócić wybraną treść jako szkic?">
                    <?php adminToken('erp-seo-article-restore'); ?><input type="hidden" name="slug" value="<?= e($slug) ?>">
                    <input type="hidden" name="revision" value="<?= (int)$revision['id'] ?>"><button type="submit" class="af-quiet">Przywróć jako szkic</button>
                </form></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section><?php endif; ?>
<?php endif; ?>
