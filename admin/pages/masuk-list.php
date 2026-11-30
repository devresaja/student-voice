<?php

declare(strict_types=1);

use App\Core\Request;
use App\Support\ApiClient;

admin_guard('lihat.masuk');

$q = Request::query('q');
$kategori = Request::query('kategori');

$response = ApiClient::get('/admin/aspirations', array_filter([
    'tahap' => 'masuk',
    'q' => $q,
    'kategori' => $kategori,
]));

$apiError = api_ok($response) ? null : api_error($response);
$trashCode = null;

if (can('hapus.semua')) {
    $trashError = null;
    $trashCode = admin_trash_code('masuk', $trashError);

    if ($apiError === null && $trashError !== null) {
        $apiError = $trashError;
    }
}

admin_view('aspirations', [
    'title' => 'Masuk',
    'active' => 'masuk',
    'tahap' => 'masuk',
    'items' => api_items($response),
    'total' => api_total($response),
    'q' => $q,
    'kategori' => $kategori,
    'trashCode' => $trashCode,
    'statuses' => [],
    'apiError' => $apiError,
]);
