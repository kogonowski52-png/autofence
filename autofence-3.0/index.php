<?php
declare(strict_types=1);

$config = require __DIR__ . '/config/example.php';
if (is_file(__DIR__ . '/config/local.php')) {
    $config = array_replace($config, require __DIR__ . '/config/local.php');
}
$pricing = require __DIR__ . '/config/pricing.php';
require __DIR__ . '/app/content.php';
require __DIR__ . '/app/estimates.php';
require __DIR__ . '/app/calculators.php';
require __DIR__ . '/app/fence-scene.php';
require __DIR__ . '/app/quotes.php';
require __DIR__ . '/app/views/components.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
if (!$config['index']) {
    header('X-Robots-Tag: noindex, nofollow');
}

if ($path === '/api/konfigurator') {
    header('X-Robots-Tag: noindex');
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
        echo '{"error":"Sprawdź długość i wybrane opcje. Automatyka wymaga dodania bramy."}';
        return;
    }
    $payload = ['costs' => estimateFence($configuration, $pricing), 'fields' => fenceFields($configuration)];
    if (($_GET['scene'] ?? '') !== '0') {
        $payload['scene'] = fenceElevation(fenceScene($configuration, $pricing));
        $payload['summary'] = fenceSummary($configuration, $pricing);
    }
    echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    return;
}

$base = rtrim($config['url'], '/');
$publicPaths = ['/', '/konfigurator', '/kalkulatory', '/poradniki'];
foreach (array_keys($calculators) as $slug) {
    $publicPaths[] = '/kalkulatory/' . $slug;
}
foreach (array_keys($articles) as $slug) {
    $publicPaths[] = '/poradniki/' . $slug;
}

if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\n", $config['index'] ? "Allow: /\nDisallow: /api/\nSitemap: " . $base . "/sitemap.xml\n" : "Disallow: /\n";
    return;
}
if ($path === '/sitemap.xml' && $config['index']) {
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($publicPaths as $route) {
        if (!isset($config['redirects'][$route]) && !in_array($route, $config['gone'], true)) {
            echo '<url><loc>', htmlspecialchars($base . $route, ENT_XML1, 'UTF-8'), '</loc></url>';
        }
    }
    echo '</urlset>';
    return;
}
if (isset($config['redirects'][$path]) && preg_match('~^/(?!/)[^\r\n]*$~D', $config['redirects'][$path])) {
    header('Location: ' . $config['redirects'][$path], true, 301);
    return;
}
if ($method !== 'GET' && $method !== 'HEAD' && !($method === 'POST' && $path === '/wycena')) {
    header('Allow: ' . ($path === '/wycena' ? 'GET, HEAD, POST' : 'GET, HEAD'));
    http_response_code(405);
    return;
}

$page = ['path' => $path, 'description' => '', 'crumbs' => []];
$redirectedGone = in_array($path, $config['gone'], true);
if ($redirectedGone) {
    $page += ['view' => 'error', 'title' => 'Strona wycofana'];
    http_response_code(410);
} elseif ($path === '/') {
    $page = array_replace($page, ['view' => 'home', 'title' => 'Ogrodzenia Łomża – produkcja, sprzedaż i montaż', 'description' => 'Ogrodzenia panelowe, palisadowe i betonowe, bramy oraz automatyka. Porównaj koszty, skonfiguruj ogrodzenie i zamów wycenę w Łomży i okolicach.']);
} elseif ($path === '/konfigurator') {
    $page = array_replace($page, [
        'view' => 'configurator', 'title' => 'Konfigurator ogrodzeń 2D',
        'description' => 'Zaprojektuj ogrodzenie z podglądem 2D. Dobierz przęsła, kolor RAL, podmurówkę, bramę, furtkę i montaż, a następnie oblicz koszty.',
        'crumbs' => [['Konfigurator 2D', $path]],
    ]);
    $configuration = fenceConfiguration($_GET, $pricing);
    $configurationError = $configuration === null;
    $configuration ??= fenceConfiguration([], $pricing);
    $estimate = estimateFence($configuration, $pricing);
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
    $page = array_replace($page, ['view' => 'article', 'title' => $article['title'], 'description' => $article['description'], 'image' => $article['image'] . '-640', 'crumbs' => [['Poradniki', '/poradniki'], [$article['title'], $path]]]);
} elseif ($path === '/wycena') {
    $page = array_replace($page, ['view' => 'quote', 'title' => 'Zamów wycenę ogrodzenia', 'description' => 'Przekaż wymiary, opisz inwestycję lub dołącz konfigurację ogrodzenia do indywidualnej wyceny.', 'crumbs' => [['Zamów wycenę', $path]]]);
    $quote = handleQuote($config, $pricing, $method);
    header('X-Robots-Tag: noindex, nofollow');
} elseif ($path === '/prywatnosc') {
    $page = array_replace($page, ['view' => 'privacy', 'title' => 'Dane w formularzu wyceny', 'description' => 'Informacja o danych zbieranych w celu przygotowania wyceny ogrodzenia.', 'crumbs' => [['Informacja o danych', $path]]]);
    header('X-Robots-Tag: noindex, nofollow');
} else {
    $page += ['view' => 'error', 'title' => 'Nie znaleziono strony'];
    http_response_code(404);
}
if ($page['view'] === 'error') {
    header('X-Robots-Tag: noindex, nofollow');
} else {
    $page = array_replace($page, array_intersect_key($config['seo'][$path] ?? [], ['title' => '', 'description' => '']));
}
require __DIR__ . '/app/views/layout.php';
