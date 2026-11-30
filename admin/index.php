<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Router;
use App\Core\View;
use App\Support\ApiClient;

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
    $user = Auth::user();

    if ($user === null) {
        Request::redirect('/login');
    }

    $counts = ApiClient::get('/admin/summary')['data'] ?? [];

    View::render('admin/dashboard', [
        'title' => 'Dashboard',
        'active' => 'dashboard',
        'user' => $user,
        'counts' => $counts,
    ], 'admin/layout');
});

$router->dispatch();
