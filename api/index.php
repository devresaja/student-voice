<?php

declare(strict_types=1);

// `php -S ... api/index.php` memakai file ini sebagai router; biarkan server
// menyajikan aset apa adanya supaya tidak ikut masuk ke router.
if (PHP_SAPI === 'cli-server') {
    $asset = __DIR__ . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

    if ($asset !== __DIR__ . '/' && is_file($asset)) {
        return false;
    }
}

$srcDir = __DIR__ . '/src';

if (!is_file($srcDir . '/bootstrap.php')) {
    $srcDir = __DIR__ . '/../src';
}

require $srcDir . '/bootstrap.php';

header('X-Content-Type-Options: nosniff');

$allowedOrigins = array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:8000,http://localhost:8001'))
));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, Accept, X-Requested-With');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$router = require __DIR__ . '/handler.php';

$router->dispatch();
