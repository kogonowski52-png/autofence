<?php
declare(strict_types=1);

const SEO_ARTICLE_TOPICS = [
    'panelowe'=>'Ogrodzenia panelowe','palisadowe'=>'Ogrodzenia palisadowe','grzebieniowe'=>'Ogrodzenia grzebieniowe',
    'zaluzjowe'=>'Ogrodzenia żaluzjowe','joniec'=>'Ogrodzenia JONIEC','betonowe'=>'Ogrodzenia betonowe',
    'bramy'=>'Bramy i furtki','automatyka'=>'Automatyka','monitoring'=>'Monitoring','wideodomofony'=>'Wideodomofony',
    'fundamenty'=>'Fundamenty','montaz'=>'Montaż','koszty'=>'Koszty','planowanie'=>'Planowanie inwestycji',
    'serwis'=>'Konserwacja i serwis',
];
const SEO_ARTICLE_STATES = [
    'draft'=>'Szkic','review'=>'Do weryfikacji','scheduled'=>'Zaplanowany','published'=>'Opublikowany','archived'=>'Archiwalny',
];
const SEO_ARTICLE_TEMPLATES = [
    'guide'=>['Poradnik techniczny',['Przygotowanie','Kolejne kroki','Przykład','Kontrola wyniku']],
    'comparison'=>['Porównanie',['Warunki wyboru','Różnice między wariantami','Przykład','Decyzja']],
    'budget'=>['Kosztorys poglądowy',['Założenia','Przedmiar','Wyposażenie i prace','Co przekazać do wyceny']],
];

function seoArticleTopic(array $article): string
{
    if (isset(SEO_ARTICLE_TOPICS[$article['category'] ?? ''])) return $article['category'];
    return match ($article['topic'] ?? '') {
        'Bramy i automatyka'=>'bramy','Montaż'=>'montaz','Koszty'=>'koszty',default=>'planowanie',
    };
}

function seoArticleRecords(?CatalogStore $catalog, array $original): array
{
    $records = array_map(static fn(array $article): array => $article + [
        'category'=>seoArticleTopic($article),'status'=>'published','publish_at'=>null,'review_on'=>null,'updated_at'=>null,
        'sources'=>[$article['link']=>'Powiązane narzędzie lub opis usługi AutoFence'],
    ],$original);
    if (!$catalog) return $records;
    try {
        $rows = $catalog->db->query('SELECT slug,status,payload,publish_at,review_on,updated_at FROM af_seo_articles ORDER BY slug');
        foreach ($rows as $row) {
            $records[$row['slug']] = catalogData($row['payload']) + [
                'status'=>$row['status'],'publish_at'=>$row['publish_at'],'review_on'=>$row['review_on'],'updated_at'=>$row['updated_at'],
            ];
        }
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S02') throw $error;
    }
    return $records;
}

function seoArticleReady(array $article): bool
{
    return !empty($article['title']) && !empty($article['description']) && !empty($article['image'])
        && isset(SEO_ARTICLE_TOPICS[$article['category'] ?? '']) && count($article['sections'] ?? []) >= 3
        && !empty($article['sources']) && !empty($article['link']) && !empty($article['action']);
}

function seoPublishedArticles(array $records,array $static): array
{
    $now = gmdate('Y-m-d H:i:s');
    return array_filter($records,static function(array $entry,string $slug) use ($static,$now): bool {
        $availability = $entry['status'] === 'published' || ($entry['status'] === 'scheduled'
            && $entry['publish_at'] !== null && $entry['publish_at'] <= $now);
        return $availability && ($entry['updated_at'] === null && isset($static[$slug]) || seoArticleReady($entry));
    },ARRAY_FILTER_USE_BOTH);
}

function seoArticleImage(string $image): string
{
    if (catalogImage($image) !== '') return $image;
    if (preg_match('/\A[a-z0-9_-]+\z/iD',$image) && catalogImage('/assets/'.$image.'-640.webp') !== '') return $image;
    return '';
}

function seoArticleLinks(string $raw,callable $validate): array
{
    $links = [];
    foreach (preg_split('/\R/u',$raw,-1,PREG_SPLIT_NO_EMPTY) as $line) {
        [$label,$url] = array_pad(array_map('trim',explode('|',$line,2)),2,'');
        if ($label === '' || strlen($label) > 160 || !$validate($url)) throw new DomainException('Użyj formatu „Etykieta | adres” i sprawdź adresy odsyłaczy.');
        $links[$url] = $label;
    }
    return $links;
}

function seoArticleSave(PDO $db,array $config,array $post,int $actor,array $records): string
{
    $slug = strtolower(catalogRequireKey($post,'slug',90));
    $status = salesChoice($post,'status',SEO_ARTICLE_STATES);
    $topic = salesChoice($post,'category',SEO_ARTICLE_TOPICS);
    $template = salesChoice($post,'template',SEO_ARTICLE_TEMPLATES);
    $data = ['category'=>$topic,'topic'=>SEO_ARTICLE_TOPICS[$topic],'template'=>$template,'examples'=>$records[$slug]['examples'] ?? []];
    foreach (['title'=>140,'description'=>260,'heading'=>140,'image'=>125,'image_alt'=>220,'author'=>100,'link'=>240] as $field=>$limit) {
        $data[$field] = catalogText($post,$field,$limit);
    }
    $data['action'] = catalogText($post,'link_label',100);
    if ($data['title'] === '') throw new DomainException('Podaj tytuł poradnika.');
    $path = '/poradniki/'.$slug;
    $local = static fn(string $url): bool => seoPath($url) !== null && !seoProtected($url) && $url !== $path && ($config['seo_path_exists'])($url);
    $external = static fn(string $url): bool => catalogHttps($url) !== '';
    if ($data['link'] !== '' && !$local($data['link'])) throw new DomainException('Sprawdź główny odsyłacz poradnika.');
    $data['sources'] = seoArticleLinks(catalogText($post,'sources',4200),static fn(string $url): bool => $local($url) || $external($url));
    $data['related'] = seoArticleLinks(catalogText($post,'related',3000),$local);
    $data['pdf'] = seoArticleLinks(catalogText($post,'pdf',2400),$external);
    $tags = preg_split('/\s*,\s*/u',catalogText($post,'tags',350),-1,PREG_SPLIT_NO_EMPTY);
    $data['tags'] = array_values(array_unique(array_filter(array_map('trim',$tags))));
    if ($data['image'] !== '') {
        if (seoArticleImage($data['image']) === '') throw new DomainException('Wybierz zdjęcie z biblioteki lub nazwę istniejącej fotografii.');
        catalogGalleryInput([str_starts_with($data['image'],'/') ? $data['image'] : '/assets/'.$data['image'].'-640.webp'],$db);
    }
    $data['sections'] = [];
    for ($i=1;$i<=8;$i++) {
        $heading = catalogText($post,'heading_'.$i,110);
        $body = catalogText($post,'body_'.$i,3500);
        if ($heading === '' && $body === '') continue;
        if ($heading === '' || $body === '' || isset($data['sections'][$heading])) throw new DomainException('Uzupełnij odrębne nagłówki i treść sekcji.');
        $data['sections'][$heading] = $body;
    }
    foreach (['faqs'=>'FAQ','comparison'=>'porównanie'] as $name=>$label) {
        $data[$name] = [];
        foreach (preg_split('/\R/u',catalogText($post,$name,3500),-1,PREG_SPLIT_NO_EMPTY) as $line) {
            [$key,$val] = array_pad(array_map('trim',explode('|',$line,2)),2,'');
            if ($key === '' || $val === '' || isset($data[$name][$key])) throw new DomainException('Popraw pole '.$label.' w formacie „Etykieta | treść”.');
            $data[$name][$key] = $val;
        }
    }
    $publishAt = catalogText($post,'publish_at',16);
    $reviewOn = catalogText($post,'review_on',10);
    if ($publishAt !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$publishAt,erpWarsaw());
        if (!$date || $date->format('Y-m-d\TH:i') !== $publishAt) throw new DomainException('Podaj poprawny termin publikacji.');
        $publishAt = $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
    if ($reviewOn !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d',$reviewOn,erpWarsaw());
        if (!$date || $date->format('Y-m-d') !== $reviewOn) throw new DomainException('Podaj poprawną datę przeglądu.');
    }
    if ($status === 'scheduled' && $publishAt === '') throw new DomainException('Ustal termin zaplanowanej publikacji.');
    if (in_array($status,['published','scheduled'],true) && (!seoArticleReady($data) || ($post['review_confirmed'] ?? '') !== '1')) {
        throw new DomainException('Publikacja wymaga zdjęcia, minimum trzech sekcji, źródeł, linku i potwierdzonego przeglądu.');
    }
    return salesAtomic($db,static function() use ($db,$slug,$status,$data,$publishAt,$reviewOn,$actor,$records,$post,$config): string {
        if (in_array($status,['published','scheduled'],true)) {
            seoSettingsLock($db);
            seoQualityAssert($config,'/poradniki/'.$slug,seoQualityArticle($data+['status'=>$status]));
        }
        $old = salesOne($db,'SELECT * FROM af_seo_articles WHERE slug=? FOR UPDATE',[$slug]);
        $baseline = $records[$slug] ?? [];
        if (($post['article_revision'] ?? '') !== seoArticleFingerprint($baseline)
            || ($old && seoArticleFingerprint(catalogData($old['payload']) + [
                'status'=>$old['status'],'publish_at'=>$old['publish_at'],'review_on'=>$old['review_on'],'updated_at'=>$old['updated_at'],
            ]) !== seoArticleFingerprint($baseline))) {
            throw new DomainException('Poradnik zmienił się podczas pracy. Otwórz aktualny zapis przed zapisem.');
        }
        $stamp = $publishAt ?: null;
        $review = $reviewOn ?: null;
        if ($old && catalogData($old['payload']) === $data && $old['status'] === $status
            && $old['publish_at'] === $stamp && $old['review_on'] === $review) return $slug;
        if ($baseline) {
            salesQuery($db,'INSERT INTO af_seo_article_revisions(slug,payload,changed_by) VALUES(?,?,?)',[$slug,salesJson($baseline),$actor]);
        }
        salesQuery($db,'INSERT INTO af_seo_articles(slug,status,payload,publish_at,review_on,updated_by) VALUES(?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE status=VALUES(status),payload=VALUES(payload),publish_at=VALUES(publish_at),
            review_on=VALUES(review_on),updated_by=VALUES(updated_by),updated_at=CURRENT_TIMESTAMP',
            [$slug,$status,salesJson($data),$stamp,$review,$actor]);
        return $slug;
    });
}

function seoArticleFingerprint(array $article): string
{
    return hash('sha256',salesJson($article));
}

function seoArticleRestore(PDO $db,string $slug,int $revision,int $actor,array $current): void
{
    salesAtomic($db,static function() use ($db,$slug,$revision,$actor,$current): void {
        $active = salesOne($db,'SELECT status,payload,publish_at,review_on,updated_at FROM af_seo_articles WHERE slug=? FOR UPDATE',[$slug]);
        $old = salesOne($db,'SELECT payload FROM af_seo_article_revisions WHERE slug=? AND id=?',[$slug,$revision]);
        if (!$active || !$old || !$current) throw new DomainException('Nie znaleziono zapisanej wersji artykułu.');
        $payload = catalogData($active['payload']);
        unset($active['payload']);
        if (seoArticleFingerprint($payload + $active) !== seoArticleFingerprint($current)) throw new DomainException('Poradnik zmienił się. Odśwież przed przywróceniem.');
        $copy = catalogData($old['payload']);
        unset($copy['updated_at'],$copy['status'],$copy['publish_at'],$copy['review_on']);
        salesQuery($db,'INSERT INTO af_seo_article_revisions(slug,payload,changed_by) VALUES(?,?,?)',[$slug,salesJson($current),$actor]);
        salesQuery($db,"UPDATE af_seo_articles SET status='draft',payload=?,publish_at=NULL,review_on=NULL,updated_by=?,updated_at=CURRENT_TIMESTAMP WHERE slug=?",
            [salesJson($copy),$actor,$slug]);
    });
}

function seoArticleImagePublic(CatalogStore $catalog,string $url): bool
{
    $current = seoPublishedArticles(seoArticleRecords($catalog,[]),[]);
    foreach ($current as $article) if (($article['image'] ?? '') === $url) return true;
    return false;
}
