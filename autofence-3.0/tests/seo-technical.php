<?php
declare(strict_types=1);

require __DIR__.'/../app/catalog.php';
require __DIR__.'/../app/catalog-media.php';
require __DIR__.'/../app/seo/technical.php';

function seoCheck(bool $value, string $message): void
{
    if (!$value) throw new RuntimeException($message);
}

$config = ['url'=>SEO_ORIGIN, 'index'=>false];
$production = ['mode'=>'production'];
seoCheck(seoIndexState($config, $production, 'autofence.pl', 'fpm-fcgi')['index'], 'Production opt-in failed.');
foreach ([
    [$config, [], 'autofence.pl', 'fpm-fcgi', false],
    [$config, $production, 'autofence.pl', 'cli-server', false],
    [$config, $production, 'autofence.pl', 'fpm-fcgi', true],
    [$config + ['quote_demo'=>true], $production, 'autofence.pl', 'fpm-fcgi', false],
    [$config, $production, 'preview.chatgpt.site', 'fpm-fcgi', false],
    [array_replace($config,['url'=>'http://autofence.pl']), $production, 'autofence.pl', 'fpm-fcgi', false],
] as $input) seoCheck(!seoIndexState(...$input)['index'], 'A test context allowed indexing.');
seoCheck(seoIndexState($config, ['mode'=>'maintenance'], 'autofence.pl', 'cgi-fcgi')['maintenance'], 'Maintenance mode missing.');
seoCheck(str_contains(seoRobots(true), SEO_ORIGIN.'/sitemap.xml') && str_contains(seoRobots(false), 'Disallow: /'), 'Incorrect robots policy.');

$exists = static fn(string $path): bool => in_array($path, ['/katalog','/planer-ogrodzenia','/'], true);
seoCheck(seoRedirectTarget('/stary', ['/stary'=>'/posredni','/posredni'=>'/katalog'], [], $exists) === '/katalog', 'Expected a direct permanent redirect.');
foreach (['//example.net','/api/konfigurator','/wycena','/./katalog','/%2f%2fexample.net','/brak','/stary','/katalog?x=1'] as $target) {
    seoCheck(seoRedirectTarget('/stary', ['/stary'=>$target], [], $exists) === null, 'Unsafe redirect target accepted.');
}
seoCheck(seoRedirectTarget('/stary', ['/stary'=>'/posredni','/posredni'=>'/stary'], [], $exists) === null, 'Redirect loop accepted.');
seoCheck(seoRedirectTarget('/stary', ['/stary'=>'/katalog'], ['/katalog'], $exists) === null, 'Redirect to removed page accepted.');

$sample = ['status'=>'published','approved'=>1,'name'=>'Próbka testowa','intro'=>'Opis skrócony','description'=>'Opis',
    'spec'=>['tool'=>'item'],'gallery'=>['/assets/real-mur-kamienny-i-brama-640.webp']];
seoCheck(seoProductEligible($sample), 'A complete quote-only product should be eligible.');
foreach (['status'=>'demo','approved'=>0,'description'=>'','gallery'=>[],'spec'=>[]] as $key=>$value) {
    seoCheck(!seoProductEligible(array_replace($sample, [$key=>$value])), 'An ineligible product passed.');
}
$groups = seoSitemapGroups(['/', '/konfigurator', '/api/konfigurator', '/zamknieta', '/poradniki/tekst', '/poradniki/roboczy'], ['zdjecie'=>['slug'=>'zdjecie','title'=>'Zdjęcie testowe','description'=>str_repeat('Treść ',15),'photos'=>$sample['gallery'],'updated_at'=>'2026-07-14 08:14:00']], null, ['/konfigurator'=>'/'], ['/zamknieta'], [], ['/poradniki/roboczy'=>['noindex'=>true]]);
$index = seoXml($groups, '/sitemap.xml');
seoCheck(str_contains($index, SEO_ORIGIN.'/sitemap-uslugi.xml') && !str_contains($index, '/sitemap-produkty.xml'), 'Sitemap index contains an incorrect group.');
$guides = seoXml($groups, '/sitemap-poradniki.xml');
seoCheck(str_contains($index, '/sitemap-poradniki.xml') && str_contains($guides, '/poradniki/tekst')
    && !str_contains($guides, '/poradniki/roboczy'), 'Guide sitemap has incorrect publication filtering.');
$xml = seoXml($groups, '/sitemap-realizacje.xml');
seoCheck(str_contains($xml, '<lastmod>2026-07-14</lastmod>') && substr_count($xml, '<lastmod>') === 1, 'Measured update date missing.');
seoCheck(count($groups['uslugi']) === 1 && array_key_exists('/', $groups['uslugi']), 'Ineligible address found in sitemap.');
$p = ['path'=>'/katalog/przyklad','view'=>'catalog-product','title'=>'Przykład','description'=>'Opis','product_schema'=>['@type'=>'Product','name'=>'Przykład']];
$schema = seoSchema($p, [], SEO_ORIGIN.$p['path'], SEO_ORIGIN.$sample['gallery'][0]);
seoCheck($schema[0]['@id'] === SEO_ORIGIN.'/#firma' && !isset(end($schema)['offers']), 'Organization entity or quote-only product schema is incorrect.');
seoCheck(seoSchema($p, [], '', '') === [], 'Protected page exposed schema.');
echo "OK — tryby, prywatne trasy, przekierowania, kwalifikacja produktów, sitemap i schema\n";
