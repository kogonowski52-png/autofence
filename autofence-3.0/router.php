<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_string($path)
    && preg_match('~^/assets/[a-zA-Z0-9._-]+\.(css|js|svg|webp|woff2|ttf)$~D', $path, $match)
    && is_file($file = __DIR__ . '/public' . $path)) {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    if (!in_array($method, ['GET','HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        return;
    }
    $types = ['css'=>'text/css; charset=UTF-8','js'=>'application/javascript; charset=UTF-8',
        'svg'=>'image/svg+xml','webp'=>'image/webp','woff2'=>'font/woff2','ttf'=>'font/ttf'];
    $size = filesize($file);
    $updated = filemtime($file);
    $etag = '"'.dechex($updated).'-'.dechex($size).'"';
    header('Content-Type: '.$types[$match[1]]);
    header('Cache-Control: public, max-age=604800');
    header('ETag: '.$etag);
    header('Last-Modified: '.gmdate('D, d M Y H:i:s', $updated).' GMT');
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        return;
    }
    header('Content-Length: '.$size);
    if ($method === 'GET') readfile($file);
    return;
}
require __DIR__ . '/index.php';
