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

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Json;
use App\Core\Router;

require __DIR__ . '/support.php';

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

Auth::onDenied(static function (string $permission): void {
    if (Auth::user() === null) {
        Json::error('Silakan masuk terlebih dahulu.', 401);
    }

    Json::error('Akses ditolak.', 403);
});

$router = new Router();

$router->get('/v1/health', static function (): void {
    $status = 'ok';

    try {
        Database::connection()->query('SELECT 1');
    } catch (\Throwable $e) {
        $status = 'database_unreachable';
    }

    Json::send(['ok' => $status === 'ok', 'status' => $status, 'time' => date('c')]);
});

require __DIR__ . '/routes/public.php';
require __DIR__ . '/routes/auth.php';
require __DIR__ . '/routes/admin.php';

$router->fallback(static function (): void {
    Json::error('Endpoint tidak ditemukan.', 404);
});

$router->dispatch();
