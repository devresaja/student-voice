<?php

declare(strict_types=1);

use App\Core\Request;
use App\Support\ApiClient;

admin_guard('lihat.rilis');

$q = Request::query('q');
$kategori = Request::query('kategori');

$response = ApiClient::get('/admin/aspirations', array_filter([
    'tahap' => 'rilis',
    'q' => $q,
    'kategori' => $kategori,
]));

admin_view('aspirations', [
    'title' => 'Rilis',
    'active' => 'rilis',
    'tahap' => 'rilis',
    'items' => api_items($response),
    'total' => api_total($response),
    'q' => $q,
    'kategori' => $kategori,
    'trashCode' => null,
    'statuses' => [],
    'apiError' => api_ok($response) ? null : api_error($response),
]);
