<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Router;
use App\Core\View;

$router = new Router();

$router->get('/login', function (): void {
    View::render('admin/login', ['title' => 'Masuk']);
});

$router->post('/login', function (): void {
    Csrf::verify();

    if (!RateLimit::hit('login', 5, 300)) {
        http_response_code(429);
        exit('Terlalu banyak percobaan. Coba lagi dalam 5 menit.');
    }

    if (!Auth::attempt(Request::string('username'), Request::string('password'))) {
        flash('error', 'Username atau password salah.');
        Request::redirect('/login');
    }

    Request::redirect('/');
});

$router->get('/logout', function (): void {
    Auth::logout();
    Request::redirect('/login');
});

$router->get('/', function (): void {
    if (Auth::user() === null) {
        Request::redirect('/login');
    }

    $counts = Database::first(
        "SELECT
            SUM(tahap = 'masuk') AS masuk,
            SUM(tahap = 'draft') AS draft,
            SUM(tahap = 'rilis') AS rilis
         FROM aspirations WHERE deleted_at IS NULL"
    );

    View::render('admin/dashboard', [
        'title' => 'Dashboard',
        'active' => 'dashboard',
        'user' => Auth::user(),
        'counts' => $counts,
    ], 'admin/layout');
});

$router->dispatch();
