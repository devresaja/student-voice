<?php

declare(strict_types=1);

// `php -S ... admin/index.php` memakai file ini sebagai router; biarkan server
// menyajikan CSS/JS apa adanya supaya aset tidak ikut masuk ke router.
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
require __DIR__ . '/lib/admin.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Router;
use App\Core\View;

header('Cache-Control: no-store, no-cache, must-revalidate');

$router = new Router();

$router->get('/login', function (): void {
    if (current_user() !== null) {
        Request::redirect('/');
    }

    View::render('admin/login', ['title' => 'Masuk']);
});

$router->post('/login', function (): void {
    Csrf::verify();

    if (!RateLimit::hit('login', 20, 300)) {
        http_response_code(429);
        exit('Terlalu banyak percobaan dari jaringan ini. Coba lagi dalam 5 menit.');
    }

    $result = Auth::attempt(Request::string('username'), Request::string('password'));

    if ($result === 'locked') {
        flash('error', 'Akun ini terkunci sementara karena salah password berulang. Coba lagi dalam 60 menit.');
        Request::redirect('/login');
    }

    if ($result !== 'ok') {
        flash('error', 'Username atau password salah.');
        Request::redirect('/login');
    }

    Request::redirect('/');
});

$router->post('/logout', function (): void {
    Csrf::verify();
    Auth::logout();
    flash('ok', 'Kamu sudah keluar dari panel.');
    Request::redirect('/login');
});

$router->get('/', function (): void {
    require __DIR__ . '/pages/dashboard.php';
});

$router->get('/masuk', function (): void {
    require __DIR__ . '/pages/masuk-list.php';
});

$router->get('/masuk/{id}', function (string $id): void {
    require __DIR__ . '/pages/masuk-detail.php';
});

$router->post('/masuk/{id}/draft', function (string $id): void {
    require __DIR__ . '/actions/to-draft.php';
});

$router->post('/masuk/{id}/catatan', function (string $id): void {
    $tahap = 'masuk';
    require __DIR__ . '/actions/notes.php';
});

$router->post('/masuk/{id}/hapus', function (string $id): void {
    $tahap = 'masuk';
    require __DIR__ . '/actions/delete-item.php';
});

$router->post('/masuk/hapus-semua', function (): void {
    $tahap = 'masuk';
    require __DIR__ . '/actions/trash-all.php';
});

$router->get('/draft', function (): void {
    require __DIR__ . '/pages/draft-list.php';
});

$router->get('/draft/{id}', function (string $id): void {
    require __DIR__ . '/pages/draft-detail.php';
});

$router->post('/draft/{id}/rilis', function (string $id): void {
    require __DIR__ . '/actions/release.php';
});

$router->post('/draft/{id}/catatan', function (string $id): void {
    $tahap = 'draft';
    require __DIR__ . '/actions/notes.php';
});

$router->post('/draft/{id}/hapus', function (string $id): void {
    $tahap = 'draft';
    require __DIR__ . '/actions/delete-item.php';
});

$router->post('/draft/hapus-semua', function (): void {
    $tahap = 'draft';
    require __DIR__ . '/actions/trash-all.php';
});

$router->get('/rilis', function (): void {
    require __DIR__ . '/pages/rilis-list.php';
});

$router->get('/rilis/{id}', function (string $id): void {
    require __DIR__ . '/pages/rilis-detail.php';
});

$router->post('/rilis/{id}/tampil', function (string $id): void {
    require __DIR__ . '/actions/visibility.php';
});

$router->post('/rilis/{id}/status', function (string $id): void {
    require __DIR__ . '/actions/status.php';
});

$router->post('/rilis/{id}/catatan', function (string $id): void {
    $tahap = 'rilis';
    require __DIR__ . '/actions/notes.php';
});

$router->get('/pengguna', function (): void {
    require __DIR__ . '/pages/users-list.php';
});

$router->get('/pengguna/tambah', function (): void {
    require __DIR__ . '/pages/user-form.php';
});

$router->post('/pengguna/tambah', function (): void {
    require __DIR__ . '/actions/user-save.php';
});

$router->get('/pengguna/{id}', function (string $id): void {
    require __DIR__ . '/pages/user-form.php';
});

$router->post('/pengguna/{id}', function (string $id): void {
    require __DIR__ . '/actions/user-save.php';
});

$router->get('/master', function (): void {
    require __DIR__ . '/pages/statuses-list.php';
});

$router->get('/master/tambah', function (): void {
    require __DIR__ . '/pages/status-form.php';
});

$router->post('/master/tambah', function (): void {
    require __DIR__ . '/actions/status-save.php';
});

$router->get('/master/{id}', function (string $id): void {
    require __DIR__ . '/pages/status-form.php';
});

$router->post('/master/{id}', function (string $id): void {
    require __DIR__ . '/actions/status-save.php';
});

$router->dispatch();
