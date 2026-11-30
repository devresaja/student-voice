<?php

declare(strict_types=1);

use App\Support\ApiClient;

admin_guard('lihat.user');

$response = ApiClient::get('/admin/users');

admin_view('users', [
    'title' => 'Pengguna',
    'active' => 'pengguna',
    'users' => api_items($response),
    'apiError' => api_ok($response) ? null : api_error($response),
]);
