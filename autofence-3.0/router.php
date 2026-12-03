<?php
if (preg_match('~^/assets/[a-zA-Z0-9._/-]+$~D', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '')
    && !str_contains($_SERVER['REQUEST_URI'], '..')
    && is_file(__DIR__ . '/public' . $_SERVER['REQUEST_URI'])) {
    return false;
}
require __DIR__ . '/index.php';
