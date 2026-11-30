<?php

declare(strict_types=1);

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Input;
use App\Core\Json;
use App\Core\RateLimit;
use App\Core\Request;

$router->post('/v1/auth/login', api_route(static function (): void {
    if (!RateLimit::hit('auth.login', 20, 300)) {
        throw new ApiException('Terlalu banyak percobaan masuk dari jaringan ini. Coba lagi dalam 5 menit.', 429);
    }

    $body = Request::json();
    $username = Input::requiredString($body, 'username', 'Username', 50);
    $password = Input::requiredString($body, 'password', 'Password');

    $result = Auth::attempt($username, $password);

    if ($result === 'locked') {
        throw new ApiException('Akun ini terkunci sementara karena salah password berulang. Coba lagi dalam 60 menit.', 423);
    }

    if ($result !== 'ok') {
        throw new ApiException('Username atau password salah.', 401);
    }

    $user = Auth::user();

    Json::ok([
        'user' => api_me_payload($user),
        'permissions' => $user['permissions'],
    ]);
}));

$router->post('/v1/auth/logout', api_route(static function (): void {
    Auth::logout();
    Json::ok(null);
}));

$router->get('/v1/auth/me', api_route(static function (): void {
    $user = Auth::user();

    if ($user === null) {
        throw new ApiException('Silakan masuk terlebih dahulu.', 401);
    }

    Json::ok([
        'user' => api_me_payload($user),
        'permissions' => $user['permissions'],
    ]);
}));
