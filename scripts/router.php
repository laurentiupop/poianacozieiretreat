<?php

declare(strict_types=1);

// PHP built-in server router for local API during `npm run dev:php`
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$root = $_SERVER['DOCUMENT_ROOT'] ?: dirname(__DIR__) . '/public';
$file = $root . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
echo "Not found\n";
