<?php
declare(strict_types=1);

require_once __DIR__.'/../company.php';

const SEO_ORIGIN = 'https://autofence.pl';
const SEO_MODES = ['test'=>'Środowisko testowe', 'production'=>'Produkcja', 'maintenance'=>'Przerwa techniczna'];
const SEO_SITEMAPS = [
    'uslugi'=>'/sitemap-uslugi.xml',
    'poradniki'=>'/sitemap-poradniki.xml',
    'produkty'=>'/sitemap-produkty.xml',
    'realizacje'=>'/sitemap-realizacje.xml',
    'miejscowosci'=>'/sitemap-miejscowosci.xml',
    'uslugi-lokalne'=>'/sitemap-uslugi-lokalne.xml',
];

function seoSettings(?CatalogStore $catalog): array
{
    if (!$catalog) return [];
    try {
        $row = $catalog->db->query('SELECT settings_json FROM af_seo_settings WHERE id=1')->fetchColumn();
        return catalogData($row);
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S02') throw $error;
        return [];
    }
}

function seoSaveSettings(PDO $db, array $settings, int $actor): void
{
    salesQuery($db, 'INSERT INTO af_seo_settings (id,settings_json,updated_by) VALUES (1,?,?)
        ON DUPLICATE KEY UPDATE settings_json=VALUES(settings_json),updated_by=VALUES(updated_by)',
        [json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $actor]);
}

function seoIndexState(array $config, array $settings, string $host, string $sapi, bool $cloud = false): array
{
    $host = strtolower($host);
    $mode = $settings['mode'] ?? 'test';
    if (!is_string($mode) || !isset(SEO_MODES[$mode])) $mode = 'test';
    $canonicalConfigured = rtrim((string)($config['url'] ?? ''), '/') === SEO_ORIGIN;
    $test = $cloud || in_array($sapi, ['cli', 'cli-server'], true) || !empty($config['quote_demo']) || !empty($config['catalog_demo']);
    $productionHost = in_array($host, ['autofence.pl', 'autofence.pl:443'], true);
    $canIndex = !$test && $canonicalConfigured && $productionHost;
    $conflicts = [];
    if (!$canonicalConfigured) $conflicts[] = 'Adres witryny w konfiguracji różni się od https://autofence.pl.';
    if ($mode === 'production' && !$canIndex) $conflicts[] = 'Ten host lub tryb uruchomienia blokuje indeksowanie.';
    if (!empty($config['index']) && $mode !== 'production') $conflicts[] = 'Dotychczasowe ustawienie index jest aktywne. Obowiązuje tryb wybrany w centrum SEO.';
    return [
        'mode'=>$mode, 'index'=>$mode === 'production' && $canIndex, 'can_index'=>$canIndex,
        'maintenance'=>$mode === 'maintenance', 'conflicts'=>$conflicts,
    ];
}

function seoPath(mixed $path): ?string
{
    if ($path === '/') return '/';
    if (!is_string($path) || strlen($path) > 240) return null;
    return preg_match('~\A(?:/[A-Za-z0-9][A-Za-z0-9._-]*)+\z~D', $path) ? $path : null;
}

function seoProtected(string $path): bool
{
    return (bool)preg_match('~\A/(?:administracja|instalator|api|media|oferta|klient|reset-hasla|koszyk-wyceny|porownywarka|wycena|prywatnosc)(?:/|\z)~iD', $path);
}

function seoRedirectTarget(string $source, array $redirects, array $gone, callable $exists): ?string
{
    if (seoPath($source) === null || seoProtected($source) || in_array($source, $gone, true)) return null;
    $seen = [];
    $target = $source;
    while (array_key_exists($target, $redirects)) {
        if (isset($seen[$target]) || count($seen) >= 16) return null;
        $seen[$target] = true;
        $target = seoPath($redirects[$target]);
        if ($target === null || seoProtected($target) || in_array($target, $gone, true)) return null;
    }
    return $seen && $exists($target) ? $target : null;
}

function seoRedirect(string $target): void
{
    $query = $_SERVER['QUERY_STRING'] ?? '';
    if (is_string($query) && $query !== '' && !preg_match('/[\x00-\x20\x7f#]/', $query)) $target .= '?'.$query;
    header('Location: '.$target, true, 301);
}

function seoProductEligible(array $product, ?CatalogStore $catalog = null): bool
{
    if (($product['status'] ?? '') !== 'published' || !(int)($product['approved'] ?? 0)
        || trim($product['name'] ?? '') === '' || trim($product['intro'] ?? '') === ''
        || trim($product['description'] ?? '') === '' || empty($product['spec'])) return false;
    return seoPublicImage($product['gallery'][0] ?? null, $catalog) !== '';
}

function seoPublicImage(mixed $value, ?CatalogStore $catalog): string
{
    $image = catalogImage($value);
    if ($image === '' || !str_starts_with($image, '/media/')) return $image;
    $extension = $catalog?->media(substr($image, 7))['extension'] ?? null;
    return $extension && is_file(__DIR__.'/../../storage/catalog-media/'.substr($image, 7).'.'.$extension) ? $image : '';
}

function seoSitemapGroups(array $public, array $projects, ?CatalogStore $catalog, array $redirects, array $gone, array $cities = [], array $pages = [], array $local = [], array $articleDates = []): array
{
    $allowed = static fn(string $path): bool => seoPath($path) !== null && !seoProtected($path)
        && !array_key_exists($path, $redirects) && !in_array($path, $gone, true)
        && empty($pages[$path]['noindex']) && empty($pages[$path]['canonical']);
    $groups = array_fill_keys(array_keys(SEO_SITEMAPS), []);
    foreach ($public as $path) {
        if (!$allowed($path)) continue;
        $group = $path === '/poradniki' || str_starts_with($path,'/poradniki/') ? 'poradniki' : 'uslugi';
        $groups[$group][$path] = $articleDates[$path] ?? null;
    }
    foreach ($catalog?->seoProducts() ?? [] as $path=>$product) {
        if (!$allowed($path)) continue;
        $category = '/katalog/'.$product['category'];
        foreach (['/katalog', $category] as $listing) {
            if ($allowed($listing)) $groups['produkty'][$listing] = null;
        }
        $groups['produkty'][$path] = $product['updated_at'];
    }
    foreach ($projects as $slug=>$project) {
        $path = '/realizacje/'.$slug;
        if ($allowed($path) && catalogProjectIsIndexable($project,$catalog)) $groups['realizacje'][$path] = $project['updated_at'] ?? null;
    }
    if ($allowed('/realizacje')) $groups['realizacje'] = ['/realizacje'=>null] + $groups['realizacje'];
    foreach ($cities as $path=>$lastmod) {
        if ($allowed($path)) $groups['miejscowosci'][$path] = $lastmod;
    }
    foreach ($local as $path=>$entry) {
        if ($allowed($path)) $groups['uslugi-lokalne'][$path] = $entry['updated_at'] ?? null;
    }
    foreach ($groups as &$entries) {
        foreach ($entries as $path=>&$lastmod) {
            $update = $pages[$path]['updated_at'] ?? null;
            if ($update !== null && ($lastmod === null || $update > $lastmod)) $lastmod = $update;
        }
        unset($lastmod);
    }
    unset($entries);
    return array_filter($groups);
}

function seoXml(array $groups, string $path): ?string
{
    $isIndex = $path === '/sitemap.xml';
    $group = array_search($path, SEO_SITEMAPS, true);
    if ((!$isIndex && ($group === false || !isset($groups[$group]))) || !$groups) return null;
    $tag = $isIndex ? 'sitemapindex' : 'urlset';
    $entry = $isIndex ? 'sitemap' : 'url';
    $entries = $isIndex ? array_fill_keys(array_intersect_key(SEO_SITEMAPS, $groups), null) : $groups[$group];
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<$tag xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($entries as $url=>$lastmod) {
        $xml .= '<'.$entry.'><loc>'.htmlspecialchars(SEO_ORIGIN.$url, ENT_XML1, 'UTF-8').'</loc>';
        if (is_string($lastmod) && preg_match('/\A\d{4}-\d{2}-\d{2}(?: |\z)/', $lastmod)) {
            $xml .= '<lastmod>'.substr($lastmod, 0, 10).'</lastmod>';
        }
        $xml .= '</'.$entry.">\n";
    }
    return $xml.'</'.$tag.">\n";
}

function seoRobots(bool $index): string
{
    if (!$index) return "User-agent: *\nDisallow: /\n";
    return "User-agent: *\nAllow: /\nDisallow: /api/\nDisallow: /administracja\nDisallow: /instalator\n"
        ."Disallow: /oferta/\nDisallow: /klient/\nDisallow: /reset-hasla/\nDisallow: /koszyk-wyceny\n"
        ."Disallow: /*?*projekt=\nDisallow: /*?*pomiar=\nSitemap: ".SEO_ORIGIN."/sitemap.xml\n";
}

function seoExcerpt(string $text, int $limit): string
{
    $text = trim(preg_replace('/\s+/u',' ',$text) ?? '');
    if (preg_match('/\A.{0,'.$limit.'}\z/u',$text)) return $text;
    if (preg_match('/\A(.{1,'.$limit.'})(?=\s+\S)/u',$text,$match)) return (preg_replace('/[ ,;–]+$/u','',$match[1]) ?? $match[1]).'…';
    preg_match('/\A.{0,'.$limit.'}/u',$text,$match);
    return ($match[0] ?? '').'…';
}

function seoSchema(array $page, array $config, string $canonical, string $image): array
{
    if ($canonical === '' || seoProtected($page['path']) || !empty($page['no_schema'])) return [];
    $org = SEO_ORIGIN.'/#firma';
    $site = SEO_ORIGIN.'/#witryna';
    $company = ['@type'=>'Organization', '@id'=>$org, 'name'=>$config['company_name'] ?? COMPANY_DEFAULTS['company_name'], 'url'=>SEO_ORIGIN.'/',
        'areaServed'=>array_map(static fn(string $name): array => ['@type'=>'City','name'=>$name], $config['seo_cities'] ?? ['Łomża'])];
    if (!empty($config['phone'])) $company['telephone'] = companyPhoneUri($config['phone']);
    if (!empty($config['email'])) $company['email'] = $config['email'];
    $imageObject = ['@type'=>'ImageObject', '@id'=>$canonical.'#zdjecie','contentUrl'=>$image];
    $webPage = ['@type'=>$page['view'] === 'contact' ? 'ContactPage' : 'WebPage','@id'=>$canonical.'#strona','url'=>$canonical,
        'name'=>$page['title'],'description'=>$page['description'],'inLanguage'=>'pl-PL',
        'isPartOf'=>['@id'=>$site], 'publisher'=>['@id'=>$org], 'primaryImageOfPage'=>['@id'=>$imageObject['@id']]];
    $schema = [$company, ['@type'=>'WebSite','@id'=>$site,'name'=>$company['name'],'url'=>SEO_ORIGIN.'/','inLanguage'=>'pl-PL','publisher'=>['@id'=>$org]], $webPage, $imageObject];
    if (!empty($page['crumbs'])) {
        $items = [];
        foreach ([['Strona główna', '/'], ...$page['crumbs']] as $i=>[$label,$href]) {
            $items[] = ['@type'=>'ListItem','position'=>$i+1,'name'=>$label,'item'=>SEO_ORIGIN.$href];
        }
        $schema[] = ['@type'=>'BreadcrumbList','@id'=>$canonical.'#nawigacja','itemListElement'=>$items];
    }
    if ($page['view'] === 'article') {
        $record = ['@type'=>'Article', '@id'=>$canonical.'#artykul', 'headline'=>$page['title'], 'description'=>$page['description'],
            'image'=>[$image], 'author'=>empty($page['article_author']) ? ['@id'=>$org] : ['@type'=>'Person','name'=>$page['article_author']],
            'publisher'=>['@id'=>$org], 'mainEntityOfPage'=>['@id'=>$webPage['@id']]];
        if (!empty($page['article_date'])) $record['dateModified'] = str_replace(' ','T',$page['article_date']).'+00:00';
        $schema[] = $record;
    }
    if (!empty($page['service_schema'])) {
        $area = isset($page['service_area'])
            ? array_map(static fn(string $name): array => ['@type'=>'City','name'=>$name],$page['service_area'])
            : $company['areaServed'];
        $schema[] = ['@type'=>'Service','@id'=>$canonical.'#usluga','name'=>$page['title'],'description'=>$page['description'],
            'url'=>$canonical,'provider'=>['@id'=>$org],'areaServed'=>$area,'image'=>$image];
    }
    if (!empty($page['faqs'])) {
        $faq = [];
        foreach ($page['faqs'] as $question=>$answer) {
            $faq[] = ['@type'=>'Question','name'=>$question,'acceptedAnswer'=>['@type'=>'Answer','text'=>$answer]];
        }
        $schema[] = ['@type'=>'FAQPage','@id'=>$canonical.'#pytania','mainEntity'=>$faq];
    }
    if (isset($page['product_schema'])) {
        $product = $page['product_schema'];
        $product['@id'] = $canonical.'#produkt';
        $product['url'] = $canonical;
        $product['image'] = $image;
        if (isset($product['offers'])) $product['offers']['url'] = $canonical;
        $schema[] = $product;
    }
    return $schema;
}

function seoSaveMode(PDO $db, array $config, array $post, int $actor): void
{
    $mode = $post['mode'] ?? '';
    if (!is_string($mode) || !isset(SEO_MODES[$mode])) throw new DomainException('Wybierz tryb indeksowania.');
    if ($mode === 'production' && (($post['confirm'] ?? '') !== '1' || !$config['seo_state']['can_index'])) {
        throw new DomainException('Potwierdź indeksowanie na produkcyjnej domenie AutoFence.');
    }
    seoUpdateSettings($db,$actor,static fn(array $settings): array => ['mode'=>$mode]+$settings);
}
