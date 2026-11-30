<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Database;
use App\Core\Router;
use App\Core\View;

$router = new Router();

$router->get('/', function (): void {
    $terbit = (int) Database::first(
        "SELECT COUNT(*) AS n FROM aspirations WHERE tahap = 'rilis' AND deleted_at IS NULL"
    )['n'];

    $selesai = (int) Database::first(
        "SELECT COUNT(*) AS n FROM aspirations a
         JOIN status_master s ON s.id = a.status_id
         WHERE a.tahap = 'rilis' AND a.deleted_at IS NULL AND s.kategori_sistem = 'selesai'"
    )['n'];

    $terbaru = Database::select(
        "SELECT a.judul, a.kategori, s.nama AS status_nama, s.kategori_sistem
         FROM aspirations a
         JOIN status_master s ON s.id = a.status_id
         WHERE a.tahap = 'rilis' AND a.tampil_publik = 1 AND a.deleted_at IS NULL
         ORDER BY a.released_at DESC
         LIMIT 3"
    );

    View::render('landing/beranda', [
        'title' => 'Beranda',
        'terbit' => $terbit,
        'selesai' => $selesai,
        'persenSelesai' => $terbit > 0 ? (int) round($selesai / $terbit * 100) : 0,
        'terbaru' => $terbaru,
    ], 'landing/layout');
});

$router->dispatch();
