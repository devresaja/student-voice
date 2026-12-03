<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\Json;
use App\Core\Router;

require_once __DIR__ . '/support.php';

Auth::onDenied(static function (string $permission): void {
    if (Auth::user() === null) {
        Json::error('Silakan masuk terlebih dahulu.', 401);
    }

    Json::error('Akses ditolak.', 403);
});

$router = new Router();

$router->get('/v1/health', static function (): void {
    $required = ['mbstring', 'pdo_mysql', 'json', 'openssl', 'session'];
    $missing = array_values(array_filter(
        $required,
        static fn (string $extension): bool => !extension_loaded($extension)
    ));

    $status = 'ok';

    try {
        Database::connection()->query('SELECT 1');
    } catch (\Throwable $e) {
        $status = 'database_unreachable';
    }

    Json::send([
        'ok' => $status === 'ok' && $missing === [],
        'status' => $status,
        'missing_extensions' => $missing,
        'time' => date('c'),
    ]);
});

// `require`, bukan `require_once`: router baru dibangun setiap panggilan
// in-process, jadi pendaftaran rute harus ikut berjalan lagi.
require __DIR__ . '/routes/public.php';
require __DIR__ . '/routes/auth.php';
require __DIR__ . '/routes/admin.php';

$router->fallback(static function (): void {
    Json::error('Endpoint tidak ditemukan.', 404);
});

return $router;
