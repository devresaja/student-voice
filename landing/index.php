<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Router;
use App\Core\View;
use App\Support\ApiClient;

$router = new Router();

$router->get('/', function (): void {
    $stats = ApiClient::get('/public/stats')['data'] ?? [];
    $list = ApiClient::get('/public/aspirations', ['limit' => 3])['data'] ?? [];

    View::render('landing/beranda', [
        'title' => 'Beranda',
        'terbit' => (int) ($stats['terbit'] ?? 0),
        'selesai' => (int) ($stats['selesai'] ?? 0),
        'persenSelesai' => (int) ($stats['persen_selesai'] ?? 0),
        'terbaru' => $list,
    ], 'landing/layout');
});

$router->dispatch();
