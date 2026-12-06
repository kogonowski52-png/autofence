<?php
declare(strict_types=1);

$config = require __DIR__ . '/config/example.php';
if (is_file(__DIR__ . '/config/local.php')) {
    $config = array_replace($config, require __DIR__ . '/config/local.php');
}
$pricing = require __DIR__ . '/config/pricing.php';
require_once __DIR__ . '/app/company.php';
require __DIR__ . '/app/content.php';
require __DIR__ . '/app/estimates.php';
require __DIR__ . '/app/design.php';
require __DIR__ . '/app/fence-geometry.php';
require __DIR__ . '/app/planner.php';
require __DIR__ . '/app/planner-estimate.php';
require __DIR__ . '/app/planner-api.php';
require __DIR__ . '/app/calculators.php';
require __DIR__ . '/app/fence-scene.php';
require __DIR__ . '/app/quotes.php';
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/catalog-tools.php';
require __DIR__ . '/app/catalog-pages.php';
require __DIR__ . '/app/catalog-cart.php';
require __DIR__ . '/app/catalog-admin.php';
require __DIR__ . '/app/catalog-media.php';
require __DIR__ . '/app/install.php';
require __DIR__ . '/app/sales/bootstrap.php';
require __DIR__ . '/app/views/components.php';
require __DIR__ . '/app/seo/technical.php';
require __DIR__ . '/app/seo/services.php';
require __DIR__ . '/app/seo/prices.php';
require __DIR__ . '/app/seo/locations.php';
require __DIR__ . '/app/seo/local-services.php';
require __DIR__ . '/app/seo/articles.php';
require __DIR__ . '/app/seo/examples.php';
require __DIR__ . '/app/seo/quality.php';
require __DIR__ . '/app/seo/management.php';
require __DIR__ . '/app/seo/search-console.php';
require __DIR__ . '/app/seo/leads.php';
require __DIR__ . '/app/seo/tracking.php';

$requestPath = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
$path = rtrim($requestPath, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$catalogSettings=require __DIR__.'/config/catalog.php';
$catalog=CatalogStore::connect($config);
$catalogRates = $catalog?->rates() ?? [];
$catalogOptions = $catalog?->options() ?? [];
$config = array_replace($config, companySettings($config, $catalogOptions['site:settings'] ?? []));
if ($catalog) {
    $pricing=catalogApplyRates($pricing,$catalogRates);
    $pricing['catalog_store']=$catalog;
    foreach ($catalogOptions as $key=>$option) {
        if (str_starts_with($key,'site:seo:')) $config['seo'][substr($key,9)]=$option;
    }
}
$approvedRates = array_filter(seoApprovedRates($catalog), static fn(int $amount, string $key): bool => isset($catalogRates[$key]) && (int)$catalogRates[$key] === $amount, ARRAY_FILTER_USE_BOTH);
$adminPricing = $pricing;
$pricing['demo'] = !empty($config['quote_demo']) || !empty($config['catalog_demo']);
if (!$pricing['demo']) $pricing['public_rates'] = $approvedRates;
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin');
$config['seo_settings'] = seoSettings($catalog);
$config['redirects'] = array_replace(require __DIR__.'/app/seo/legacy-1010.php',$config['redirects']);
$config['seo_legacy_redirects'] = $config['redirects'];
$config['redirects'] = array_replace($config['redirects'], $config['seo_settings']['redirects'] ?? []);
$config['seo_state'] = seoIndexState($config, $config['seo_settings'], $_SERVER['HTTP_HOST'] ?? '', PHP_SAPI,
    (bool)getenv('CODEX_CLOUD_ENVIRONMENT_ID'));
$tags = seoAnalyticsRequestTags($config,$path,$_GET);
header('Content-Security-Policy: '.seoContentSecurity($tags));
if ($path === '/oferta' && in_array($method,['GET','HEAD'],true) && $_GET === []) {
    seoRedirect('/uslugi');
    return;
}
if ($path==='/oferta'||str_starts_with($path,'/oferta/')) {
    salesPublicController($path,$method,$config);
    return;
}
if (str_starts_with($path,'/reset-hasla/')) {
    erpResetController($path,$method,$config);
    return;
}
if ($path==='/klient'||str_starts_with($path,'/klient/')) {
    erpCustomerController($path,$method,$config);
    return;
}
if (!$config['seo_state']['index'] || seoProtected($path)) header('X-Robots-Tag: noindex, nofollow');

if (in_array($path,['/api/planer','/api/planer/warianty','/api/planer/udostepnij'],true)) {
    handlePlannerAPI($path,$method,$config,$pricing);
    return;
}

if (in_array($path,['/api/katalog/podpowiedzi','/api/katalog/produkty'],true)) {
    catalogPublicApi($catalog,$pricing,$method,$path);
    return;
}
if ($path==='/api/koszyk') {
    catalogCartApi($pricing,$method);
    return;
}
if (str_starts_with($path,'/media/')) {
    catalogServeMedia($catalog,$path,$method,$config);
    return;
}

if ($path === '/api/konfigurator') {
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header('Content-Type: application/json; charset=UTF-8');
    if ($method !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        echo '{"error":"Niedozwolona metoda."}';
        return;
    }
    $configuration = fenceConfiguration($_GET, $pricing);
    if ($configuration === null) {
        http_response_code(422);
        $message=($_GET['type']??'')==='joniec'
            ? 'Sprawdź wymiary odcinka, położenie otworów i wybrane bloczki. W podanej długości muszą zmieścić się pełne światła otworów oraz słupki.'
            : 'Sprawdź wymiary, sumę własnych odcinków i przypisanie automatyki do bramy. Otwory muszą zmieścić się na wybranym boku, a każde pole przęsła musi mieć co najmniej 0,50 m.';
        echo json_encode(['error'=>$message],JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return;
    }
    $payload = ['costs' => estimateFence($configuration, $pricing), 'fields' => fenceFields($configuration)];
    if (($_GET['scene'] ?? '') !== '0') {
        $payload['model3d'] = fenceScene($configuration, $pricing);
        $payload['scene'] = fenceElevation($payload['model3d'], $configuration['type']);
        if ($payload['model3d']['runs']) {
            $payload['drawing'] = fenceDrawingSummary($payload['model3d']);
        }
        $payload['summary'] = fenceSummary($configuration, $pricing);
    }
    echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    return;
}

$staticProjects = array_column(json_decode(file_get_contents(__DIR__ . '/app/projects.json'), true, 512, JSON_THROW_ON_ERROR),null,'slug');
$projects = $catalog ? catalogMergeProjects($catalog,$staticProjects) : $staticProjects;
$towns = seoTowns($catalog);
$townPaths = seoTownPaths($towns);
$localRecords = seoLocalServiceRecords($catalog?->options('seo:local:') ?? []);
$localPages = seoLocalServicePages($localRecords,$towns);
$originalArticles = $articles;
$articleRecords = seoArticleRecords($catalog,$originalArticles);
$articles = seoPublishedArticles($articleRecords,$articles);
$articleDates = [];
foreach ($articles as $slug=>$item) {
    $articleDates['/poradniki/'.$slug] = max($item['updated_at'] ?? '',$item['publish_at'] ?? '') ?: null;
}
$config['seo_cities'] = array_column($towns,'name');
$projectCategories=['palisadowe'=>'Palisadowe','zaluzjowe'=>'Żaluzjowe','murowane'=>'Murowane i mieszane'];
$projectServices=['ogrodzenie'=>'Ogrodzenia','brama'=>'Bramy','furtka'=>'Furtki','wideodomofon'=>'Wideodomofony'];
$toolPages = seoToolPages();
$toolSlug = str_starts_with($path, '/konfigurator/') ? substr($path, 14) : '';
$publicPaths = ['/', '/konfigurator', '/planer-ogrodzenia', '/kalkulatory', '/poradniki', '/uslugi', '/kontakt', '/cennik-ogrodzen', ...seoServicePaths()];
foreach (array_keys($toolPages) as $slug) $publicPaths[] = '/konfigurator/'.$slug;
foreach (array_keys($calculators) as $slug) $publicPaths[] = '/kalkulatory/' . $slug;
foreach (array_keys($articles) as $slug) $publicPaths[] = '/poradniki/' . $slug;
$reading = in_array($method, ['GET','HEAD'], true);
$exists = static function(string $target) use ($publicPaths, $townPaths, $localPages, $projects, $catalog): bool {
    if (in_array($target, $publicPaths, true) || array_key_exists($target, $townPaths) || isset($localPages[$target]) || $target === '/realizacje'
        || (str_starts_with($target, '/realizacje/') && isset($projects[substr($target, strlen('/realizacje/'))]))) return true;
    if ($target === '/katalog') return $catalog !== null;
    if (!str_starts_with($target, '/katalog/') || !$catalog) return false;
    $parts = explode('/', $target);
    return count($parts) === 3 ? isset($catalog->categories()[$parts[2]]) : isset($catalog->seoProducts()[$target]);
};
if ($reading && $path === '/index.php') {
    seoRedirect('/');
    return;
}
if ($reading && $requestPath !== $path && $path === '/robots.txt') {
    seoRedirect($path);
    return;
}
if ($reading && $config['seo_state']['mode'] === 'production' && !seoProtected($path)
    && in_array(strtolower($_SERVER['HTTP_HOST'] ?? ''),['www.autofence.pl','www.autofence.pl:443'],true)
    && seoIndexState($config,$config['seo_settings'],'autofence.pl',PHP_SAPI,(bool)getenv('CODEX_CLOUD_ENVIRONMENT_ID'))['can_index']
    && $exists($path)) {
    seoRedirect(SEO_ORIGIN.$path);
    return;
}
$config['seo_path_exists'] = $exists;
$config['seo_redirects_active'] = [];
foreach ($config['redirects'] as $source=>$unused) {
    $target = seoRedirectTarget($source,$config['redirects'],$config['gone'],$exists);
    if ($target !== null) $config['seo_redirects_active'][$source] = $target;
}
$config['seo_pages'] = seoManagedPages($catalog);
$config['seo_quality_review'] = seoQualityReviewStates($catalog?->options('seo:quality:') ?? []);
foreach ($config['seo_quality_review'] as $address=>$review) {
    if (seoQualityHold($review)) $config['seo_pages'][$address]['noindex'] = true;
}
$config['seo_quality_corpus'] = static function() use ($catalog,$towns,$staticProjects,$originalArticles,$calculators,$config): array {
    $records = seoArticleRecords($catalog,$originalArticles);
    $context = ['pages'=>$config['seo_pages'],'local'=>seoLocalServiceRecords($catalog?->options('seo:local:') ?? []),
        'articles'=>$records,'public_articles'=>seoPublishedArticles($records,$originalArticles),
        'towns'=>$towns,'static_projects'=>$staticProjects,'calculators'=>$calculators];
    return seoQualityCorpus($context,$catalog);
};
$sitemap = static fn(array $pages = []): array => seoSitemapGroups($publicPaths,$projects,$catalog,$config['seo_redirects_active'],$config['gone'],$townPaths,$pages,$localPages,$articleDates);
$validatedSitemap = static fn(): array => seoQualityScreen($sitemap($config['seo_pages']),($config['seo_quality_corpus'])(),
    $config['seo_quality_review'],seoQualityThresholds($config['seo_settings']));
if ($reading && $path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo seoRobots($config['seo_state']['index']);
    return;
}
if ($reading && ($path === '/sitemap.xml' || in_array($path, SEO_SITEMAPS, true))) {
    $document = $config['seo_state']['index']
        ? seoXml($validatedSitemap(), $path)
        : null;
    if ($document !== null) {
        if ($requestPath !== $path) {
            seoRedirect($path);
            return;
        }
        header('Content-Type: application/xml; charset=UTF-8');
        echo $document;
        return;
    }
}
if ($reading && isset($config['seo_redirects_active'][$path])) {
    seoRedirect($config['seo_redirects_active'][$path]);
    return;
}
if ($method !== 'GET' && $method !== 'HEAD' && !($method === 'POST' && in_array($path,['/wycena','/kontakt','/instalator','/administracja'],true))) {
    header('Allow: ' . (in_array($path,['/wycena','/kontakt'],true) ? 'GET, HEAD, POST' : 'GET, HEAD'));
    http_response_code(405);
    return;
}

$page = ['path' => $path, 'description' => '', 'crumbs' => []];
if ($config['seo_state']['maintenance'] && !seoProtected($path)) {
    $page += ['view'=>'error','title'=>'Przerwa techniczna'];
    header('Retry-After: 3600');
    header('Cache-Control: no-store');
    http_response_code(503);
} elseif (in_array($path, $config['gone'], true)) {
    $page += ['view' => 'error', 'title' => 'Strona wycofana'];
    http_response_code(410);
} elseif ($path === '/') {
    $page = array_replace($page, ['view' => 'home', 'title' => 'Ogrodzenia Łomża – produkcja, sprzedaż i montaż', 'description' => 'Ogrodzenia panelowe, palisadowe i betonowe, bramy oraz automatyka. Porównaj koszty, skonfiguruj ogrodzenie i zamów wycenę w Łomży i okolicach.']);
    $page['faqs'] = $faqs;
} elseif ($path === '/obszar-dzialania') {
    $page = array_replace($page, ['view'=>'service-area','title'=>'Obszar działania i dojazd na pomiar',
        'description'=>'Sprawdź miejscowości z potwierdzoną obsługą, warunki dojazdu z Łomży i zasady pomiaru, transportu oraz rozładunku ogrodzenia.',
        'crumbs'=>[['Obszar działania',$path]]]);
} elseif (isset($localPages[$path])) {
    $local = $localPages[$path];
    $town = $towns[$local['town']];
    $offer = seoServicePage($local['service'],$projects,$catalog);
    $service = $offer['service'];
    $localProjects = array_filter($service['examples'], static fn(array $entry): bool => !empty($entry['locality_ok']) && ($entry['town'] ?? '') === $town['slug']);
    $page = array_replace($page, ['view'=>'local-service','title'=>$local['title'],'description'=>$local['description'],
        'lead'=>$local['lead'],'image'=>$offer['image'],'service_schema'=>true,'service_area'=>[$town['name']],
        'faqs'=>[$local['question']=>$local['answer']],
        'crumbs'=>[['Obszar działania','/obszar-dzialania'],[$town['name'],'/miejscowosci/'.$town['slug']],[$local['title'],$path]]]);
} elseif (str_starts_with($path, '/miejscowosci/') && isset($towns[substr($path, strlen('/miejscowosci/'))])) {
    $town = $towns[substr($path,strlen('/miejscowosci/'))];
    $localProjects = array_filter($projects, static fn(array $entry): bool => !empty($entry['locality_ok']) && ($entry['town'] ?? '') === $town['slug']);
    $page = array_replace($page, ['view'=>'local-area','title'=>$town['title'],'description'=>$town['intro'],
        'crumbs'=>[['Obszar działania','/obszar-dzialania'],[$town['name'],$path]]]);
} elseif ($path === '/uslugi') {
    $page += ['view'=>'services','title'=>'Usługi ogrodzeniowe i bramowe',
        'lead'=>'Przejdź do zakresu produkcji, pomiaru, montażu i serwisu. Porównaj typy ogrodzeń i sposób przygotowania wjazdu.',
        'crumbs'=>[['Usługi',$path]]];
    $page['description'] = $page['lead'];
} elseif ($path === '/cennik-ogrodzen') {
    $page += ['view'=>'price-guide','title'=>'Cennik ogrodzeń, bram i montażu',
        'lead'=>'Sprawdź zakres wyceny ogrodzenia. Porównaj odcinki panelowe i oddziel koszt materiałów, robocizny oraz dojazdu.',
        'crumbs'=>[['Cennik ogrodzeń',$path]]];
    $page['description'] = $page['lead'];
} elseif (array_key_exists(substr($path, 1), seoServices())) {
    $page = array_replace($page, seoServicePage(substr($path, 1), $projects, $catalog));
} elseif ($path === '/konfigurator' || isset($toolPages[$toolSlug])) {
    $page = array_replace($page, [
        'view'=>'configurator','title'=>'Konfigurator ogrodzeń 3D',
        'description'=>'Zaprojektuj ogrodzenie z podglądem 3D i 2D. Dobierz przęsła, kolor RAL, podmurówkę, bramę, furtkę i montaż.',
        'crumbs'=>[['Konfigurator 3D','/konfigurator']],
    ]);
    $defaults = ['length'=>'16'];
    if (isset($toolPages[$toolSlug])) {
        [$title,$description,$guide,$preset,$serviceLink,$calculatorLink] = $toolPages[$toolSlug];
        $page = array_replace($page, ['title'=>$title,'description'=>$description,'guide'=>$guide,
            'service_link'=>$serviceLink,'calculator_link'=>$calculatorLink,
            'crumbs'=>[...$page['crumbs'],[$title,$path]]]);
        $defaults = $preset + $defaults;
    }
    $configuration = fenceConfiguration(['advanced'=>'1'] + $_GET + $defaults, $pricing);
    $configurationError = $configuration === null;
    $configuration ??= fenceConfiguration(['advanced'=>'1'] + $defaults, $pricing);
    $estimate = estimateFence($configuration, $pricing);
    $selectedCatalogProduct=isset($configuration['catalog_ref'])?catalogSelected($pricing,$configuration['catalog_ref']):null;
} elseif ($path === '/planer-ogrodzenia') {
    $page=array_replace($page, ['view'=>'planner','title'=>'Planer ogrodzenia działki 2D i 3D',
        'heading'=>'AutoFence Smart Property Planner',
        'description'=>'Zaprojektuj ogrodzenie całej działki online. Narysuj obwód, rozplanuj bramy i furtki, zobacz model 3D i oblicz koszt materiałów oraz montażu.',
        'lead'=>'Narysuj działkę, zaplanuj wjazd i policz koszt ogrodzenia dla każdego boku.',
        'crumbs'=>[['Planer ogrodzenia działki',$path]]]);
    $planCatalogChoice=null;
    if (isset($_GET['produkt'])) {
        $product=catalogResolve($pricing,$_GET['produkt'],$_GET['wariant']??'');
        $planCatalogChoice=$product?catalogPlannerChoice($product,$pricing):null;
    }
    $sharedProject=null;
    $sharedError=false;
    if (isset($_GET['projekt'])) {
        $page['private'] = true;
        salesPrivacy();
        try {
            $sharedProject=is_string($_GET['projekt'])?readSharedPlanner($_GET['projekt'],$config,$pricing):null;
        } catch (Throwable $e) { error_log('AutoFence shared plan could not be loaded'); }
        if (!$sharedProject) { http_response_code(404); $sharedError=true; }
    } elseif (isset($_GET['pomiar'])) {
        $page['private'] = true;
        try {
            setupSession($config);
        } catch (SessionUnavailable) {
            sessionUnavailableResponse();
            return;
        }
        salesPrivacy();
        $access=adminPanel($config,'GET');
        $transfer=$_SESSION['af_measurement_plan']??[];
        if ($access['authorized']&&empty($access['installer'])&&erpRight($access['access'],'measurements')&&in_array('1007.2',$access['versions'],true)
            && ($transfer['actor']??null)===(int)$_SESSION['af_admin']&&($transfer['expires']??0)>=time()) {
            try {
                $store=$catalog?->db??quoteConnection($config['database']);
                $measurement=salesOne($store,'SELECT id,payload FROM af_erp_measurements WHERE id=?',[$transfer['id']]);
                if ($measurement) $sharedProject=erpMeasurementProject($measurement,$pricing);
            } catch (DomainException) { $sharedProject=null; }
        }
        if (!$sharedProject) { http_response_code(404); $sharedError=true; }
        $measurementPlan=$sharedProject!==null;
    }
} elseif ($path==='/katalog'||str_starts_with($path,'/katalog/')) {
    $page=array_replace($page,catalogPage($catalog,$path,$pricing,$config));
    if ($page['view']==='error') http_response_code(404);
    if ($page['view']==='catalog-product'&&($page['product']['spec']['tool']??'')==='studio') {
        $params=catalogFenceParameters($page['product']);
        $params['length']=(string)(($params['module']??250)/100);
        if (!empty($params['sliding'])||!empty($params['swing'])||!empty($params['wicket'])) $params['length']='8';
        $drawingConfig=fenceConfiguration($params+['advanced'=>'1'],$pricing);
        if ($drawingConfig) $page['technical_svg']=fenceElevation(fenceScene($drawingConfig,$pricing),$drawingConfig['type']);
    }
} elseif ($path==='/porownywarka'||$path==='/koszyk-wyceny') {
    $cart=$path==='/koszyk-wyceny';
    $title=$cart?'Koszyk wyceny':'Porównywarka produktów';
    $description = $cart ? 'Zbierz wybrane produkty, ilości i dane montażu do indywidualnej wyceny AutoFence.'
        : 'Porównaj karty wybranych produktów, ich wymiary, materiały i warianty.';
    $page=array_replace($page,['view'=>$cart?'catalog-cart':'catalog-compare','title'=>$title,'description'=>$description,'crumbs'=>[[$title,$path]]]);
    if ($cart&&isset($_GET['zestaw'])) {
        $kit=catalogResolve($pricing,$_GET['zestaw']);
        if (($kit['spec']['tool']??'')==='basket') $page['kit']=$kit;
    }
    header('X-Robots-Tag: noindex, nofollow');
} elseif ($path === '/kalkulatory') {
    $page = array_replace($page, ['view' => 'calculators', 'title' => 'Kalkulatory kosztów i materiałów', 'description' => 'Oblicz koszt ogrodzenia, bramy i automatyki, oszacuj robociznę lub policz panele i słupki.', 'crumbs' => [['Kalkulatory', $path]]]);
} elseif (str_starts_with($path, '/kalkulatory/') && isset($calculators[substr($path, strlen('/kalkulatory/'))])) {
    $slug = substr($path, strlen('/kalkulatory/'));
    $calculator = $calculators[$slug];
    $page = array_replace($page, ['view' => 'calculator', 'title' => $calculator['title'], 'description' => $calculator['description'], 'lead' => $calculator['intro'], 'heading' => $calculator['title'], 'crumbs' => [['Kalkulatory', '/kalkulatory'], [$calculator['name'], $path]]]);
    $toolFields = calculatorFields($slug, $calculator, $pricing);
    [$toolInput, $toolResult, $toolError] = calculateTool($slug, $calculator, $pricing, $_GET);
    if ($toolError) {
        http_response_code(422);
    }
} elseif ($path === '/poradniki') {
    $page = array_replace($page, ['view' => 'articles', 'title' => 'Poradniki o ogrodzeniach i bramach', 'description' => 'Sprawdź jak rozplanować przęsła, wybrać bramę i przygotować działkę do montażu.', 'crumbs' => [['Poradniki', $path]]]);
} elseif (str_starts_with($path, '/poradniki/') && isset($articles[substr($path, 11)])) {
    $article = $articles[substr($path, 11)];
    $page = array_replace($page, ['view' => 'article', 'title' => $article['title'], 'description' => $article['description'], 'heading'=>($article['heading'] ?? '') ?: $article['title'],
        'share_image'=>str_starts_with($article['image'],'/') ? $article['image'] : '/assets/'.$article['image'].'-640.webp',
        'faqs'=>$article['faqs'] ?? [], 'article_author'=>$article['author'] ?? '',
        'article_date'=>$articleDates[$path], 'crumbs' => [['Poradniki', '/poradniki'], [$article['title'], $path]]]);
} elseif ($path === '/realizacje' || (str_starts_with($path,'/realizacje/') && isset($projects[substr($path,strlen('/realizacje/'))]))) {
    $project=$projects[substr($path,strlen('/realizacje/'))] ?? null;
    $name=$project ? $project['title'] : 'Realizacje ogrodzeń i bram';
    $summary = $project['description'] ?? '';
    $projectDescription = $summary === '' ? $name.' · zdjęcia i detale ogrodzenia.' : seoExcerpt($summary, 165);
    $projectTown = $project && !empty($project['locality_ok']) ? ($towns[$project['town'] ?? ''] ?? null) : null;
    $page=array_replace($page, ['view'=>$project?'project':'projects','title'=>$name,
        'description'=>$project ? $projectDescription : 'Zobacz rzeczywiste zdjęcia ogrodzeń, bram, furtek i wyposażenia. Filtruj przykłady według typu ogrodzenia i usługi.',
        'share_image'=>$project ? catalogProjectImage($project,$catalog) : '/assets/real-mur-kamienny-i-brama-640.webp',
        'noindex'=>$project && !catalogProjectIsIndexable($project,$catalog),
        'crumbs'=>$project?[['Realizacje','/realizacje'],[$name,$path]]:[['Realizacje',$path]]]);
    $projectType=allowedKey($_GET['typ'] ?? '',$projectCategories)?$_GET['typ']:'';
    $projectService=allowedKey($_GET['usluga'] ?? '',$projectServices)?$_GET['usluga']:'';
    $visibleProjects=array_filter($projects,static fn($r)=>(!$projectType||$r['category']===$projectType)&&(!$projectService||$r['service']===$projectService));
} elseif ($path === '/instalator' || $path === '/administracja') {
    try {
        setupSession($config);
    } catch (SessionUnavailable) {
        sessionUnavailableResponse();
        return;
    }
    if ($path==='/instalator') {
        $page=array_replace($page,['view'=>'install','title'=>'Instalator AutoFence','lead'=>'Sprawdź PHP, połącz bazę danych i utwórz konto administratora.','crumbs'=>[['Instalator',$path]]]);
        $install=installer($config,$method);
    } else {
        $page=array_replace($page,['view'=>'admin','title'=>'Administracja AutoFence','lead'=>'Zarządzaj ofertą, cenami, zdjęciami i aktualizacjami bazy.','crumbs'=>[['Administracja',$path]]]);
        $admin=adminPanel($config,$method);
        if ($admin['authorized']&&in_array('1005',$admin['versions'],true)) {
            $store=$catalog??new CatalogStore(quoteConnection($config['database']),true);
            $salesEnabled=in_array('1006',$admin['versions'],true);
            $access=$admin['access'];
            $module=catalogKey($_GET['modul']??'')?:($admin['installer']?'montaz':erpDefaultRoute($access));
            if ((!empty($admin['installer'])&&!$access['enforced']&&$module!=='montaz')||!erpAllowRoute($access,$module)) {
                salesPrivacy(); http_response_code(403);
                $page=array_replace($page,['view'=>'error','title'=>'Brak dostępu do modułu']);
            } elseif (!empty($admin['installer'])&&$module==='montaz') {
                $salesAdmin=erpInstallerPanel($store->db,$admin['installer'],$admin['versions'],$method);
                if ($salesAdmin['responded']) return;
            } elseif ($salesEnabled&&(isset(SALES_MODULES[$module])||erpModuleReady($module,$admin['versions']))) {
                if ($module === 'seo-centrum') {
                    $config['seo_article_records'] = $articleRecords;
                    $config['seo_inventory'] = seoFlatInventory($sitemap());
                    $config['seo_index_inventory'] = seoFlatInventory($validatedSitemap());
                }
                $salesAdmin=salesAdmin($store->db,$config,$adminPricing,$module,$method,$admin['versions'],$access);
                if ($salesAdmin['responded']) return;
            } else {
                if ($module === 'realizacje') $projects = catalogMergeProjects($store,$staticProjects,true);
                $catalogAdmin=catalogAdmin($store,$adminPricing,$projects,$config,$method,$access);
                if ($catalogAdmin['responded']) return;
            }
        }
    }
} elseif ($path === '/wycena' || $path === '/kontakt') {
    $contactPage = $path === '/kontakt';
    $config['quote_endpoint'] = $path;
    $page = array_replace($page, ['view' => 'quote', 'title' => 'Zamów wycenę ogrodzenia', 'description' => 'Przekaż wymiary, opisz inwestycję lub dołącz konfigurację ogrodzenia do indywidualnej wyceny.', 'crumbs' => [['Zamów wycenę', $path]]]);
    $realization=$method==='POST'?($_POST['realization']??''):($_GET['realizacja']??'');
    if (allowedKey($realization,$projects)) {
        $config['quote_project_slug']=$realization;
        $config['quote_project_title']=$projects[$realization]['title'];
    }
    if (($_GET['typ']??'')==='contact'||($_POST['quote_source']??'')==='contact') {
        $page['title']='Formularz kontaktowy';
        $page['crumbs']=[['Kontakt',$path]];
    }
    if ($contactPage) {
        $page = array_replace($page, ['view'=>'contact','title'=>'Kontakt i zamówienie pomiaru',
            'description'=>'Zadzwoń lub napisz do AutoFence. Zamów pomiar ogrodzenia, bramy lub automatyki w Łomży i okolicach.',
            'lead'=>'Ustalimy zakres, dojazd i dane potrzebne do wyceny lub pomiaru.', 'crumbs'=>[['Kontakt','/kontakt']]]);
        if ($method === 'POST' || ($_GET['wyslano'] ?? '') === '1') salesPrivacy();
    }
    $config['seo_quote_towns'] = $towns;
    $quoteTown = catalogKey($_GET['miasto'] ?? '');
    if (isset($towns[$quoteTown])) $config['quote_town_name'] = $towns[$quoteTown]['name'];
    $salesEnabled=$catalog&&salesAvailable($catalog->db);
    try {
        $quote = handleQuote($config, $pricing, $method, $path);
    } catch (SessionUnavailable) {
        sessionUnavailableResponse();
        return;
    }
    if (!$contactPage && $quote['form'] !== 'inwestycja') {
        $page['title'] = SEO_LEAD_FORMS[$quote['form']];
        $page['crumbs'] = [[$page['title'],$path]];
    }
    if ($contactPage) {
        $page['private'] = $method === 'POST' || ($_GET['wyslano'] ?? '') === '1';
    } else {
        header('X-Robots-Tag: noindex, nofollow');
    }
} elseif ($path === '/prywatnosc') {
    $page = array_replace($page, ['view' => 'privacy', 'title' => 'Dane w formularzu wyceny', 'description' => 'Informacja o danych zbieranych w celu przygotowania wyceny ogrodzenia.', 'crumbs' => [['Informacja o danych', $path]]]);
    header('X-Robots-Tag: noindex, nofollow');
} else {
    $page += ['view' => 'error', 'title' => 'Nie znaleziono strony'];
    http_response_code(404);
}
$protected = seoProtected($path) || !empty($page['private']);
$statusOk = (http_response_code() ?: 200) === 200;
if ($statusOk && $page['view'] !== 'error') {
    $page = array_replace($page, array_intersect_key($config['seo'][$path] ?? [], ['title'=>'', 'description'=>'']));
    $canonicalPath = $page['canonical_path'] ?? $path;
    if ($reading && !$protected && $requestPath !== $canonicalPath && seoPath($canonicalPath) !== null) {
        seoRedirect($canonicalPath);
        return;
    }
    $editor = $config['seo_pages'][$canonicalPath] ?? [];
    if (!$protected && $editor) {
        $page = array_replace($page, array_intersect_key($editor, array_flip(['title','description','heading','lead'])));
        $page['editor'] = $editor;
        if (!empty($editor['related']) && !$exists($editor['related'])) unset($page['editor']['related']);
        if (!empty($editor['canonical'])) {
            $destination = $editor['canonical'];
            $inventory = seoFlatInventory($sitemap($config['seo_pages']));
            if (isset($inventory[$destination])) $page['canonical_path'] = $destination;
            $page['noindex'] = true;
            $page['no_schema'] = true;
        }
        if (!empty($editor['noindex'])) $page['noindex']=true;
    }
}
if ($method === 'GET' && !$protected && !$config['seo_state']['maintenance'] && http_response_code() === 404) seoRemember404($catalog,$path);
$page['robots'] = !$config['seo_state']['index'] || !$statusOk || $protected ? 'noindex, nofollow'
    : (($_GET || !empty($page['noindex'])) ? 'noindex, follow' : null);
if ($protected && (!empty($page['private']) || in_array($path, ['/administracja','/instalator','/wycena','/koszyk-wyceny','/porownywarka'], true))) {
    salesPrivacy();
    $page['robots'] = 'noindex, nofollow, noarchive, nosnippet';
} elseif ($page['robots'] !== null) {
    header('X-Robots-Tag: '.$page['robots']);
}
$page['canonical'] = $statusOk && !$protected && $page['view'] !== 'error' ? SEO_ORIGIN.($page['canonical_path'] ?? $path) : '';
require __DIR__ . '/app/views/layout.php';
