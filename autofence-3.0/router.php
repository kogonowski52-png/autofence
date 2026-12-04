<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_string($path)
    && preg_match('~^/assets/[a-zA-Z0-9_-]+\.(?:css|js|svg|webp|woff2)$~D', $path)
    && is_file(__DIR__ . '/public' . $path)) {
    return false;
}
require __DIR__ . '/index.php';
