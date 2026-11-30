<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Database;
use App\Core\Json;
use App\Core\Router;

$router = new Router();

$router->get('/v1/health', function (): void {
    $status = 'ok';

    try {
        Database::connection()->query('SELECT 1');
    } catch (\Throwable $e) {
        $status = 'database_unreachable';
    }

    Json::send(['ok' => $status === 'ok', 'status' => $status, 'time' => date('c')]);
});

$router->dispatch();
