<?php
declare(strict_types=1);

$config = require __DIR__ . '/config/example.php';
if (is_file(__DIR__ . '/config/local.php')) {
    $config = array_replace($config, require __DIR__ . '/config/local.php');
}
require __DIR__ . '/app/content.php';
$pricing = require __DIR__ . '/config/pricing.php';
require __DIR__ . '/app/views/components.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
if (!$config['index']) {
    header('X-Robots-Tag: noindex, nofollow');
}
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\n", $config['index'] ? "Allow: /\nSitemap: " . rtrim($config['url'], '/') . "/sitemap.xml\n" : "Disallow: /\n";
    return;
}
if ($path === '/sitemap.xml' && $config['index']) {
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>',
        htmlspecialchars(rtrim($config['url'], '/') . '/', ENT_XML1, 'UTF-8'), '</loc></url></urlset>';
    return;
}
if (isset($config['redirects'][$path]) && preg_match('~^/(?!/)[^\r\n]*$~D', $config['redirects'][$path])) {
    header('Location: ' . $config['redirects'][$path], true, 301);
    return;
}
$home = $path === '/';
if (!$home) {
    $gone = in_array($path, $config['gone'], true);
    http_response_code($gone ? 410 : 404);
    header('X-Robots-Tag: noindex, nofollow', true);
}
require __DIR__ . '/app/views/home.php';
