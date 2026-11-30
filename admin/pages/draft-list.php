<?php

declare(strict_types=1);

use App\Core\Request;
use App\Support\ApiClient;

admin_guard('lihat.draft');

$q = Request::query('q');
$kategori = Request::query('kategori');

$response = ApiClient::get('/admin/aspirations', array_filter([
    'tahap' => 'draft',
    'q' => $q,
    'kategori' => $kategori,
]));

$statuses = [];
$statusesResponse = null;

if (can('pindah.rilis') || can('ubah.status')) {
    $statusesResponse = ApiClient::get('/admin/statuses');
    $statuses = api_items($statusesResponse);
}

$apiError = api_ok($response) ? null : api_error($response);

if ($apiError === null && $statusesResponse !== null && !api_ok($statusesResponse)) {
    $apiError = api_error($statusesResponse);
}

$trashCode = null;

if (can('hapus.semua')) {
    $trashError = null;
    $trashCode = admin_trash_code('draft', $trashError);

    if ($apiError === null && $trashError !== null) {
        $apiError = $trashError;
    }
}

admin_view('aspirations', [
    'title' => 'Draft',
    'active' => 'draft',
    'tahap' => 'draft',
    'items' => api_items($response),
    'total' => api_total($response),
    'q' => $q,
    'kategori' => $kategori,
    'trashCode' => $trashCode,
    'statuses' => $statuses,
    'apiError' => $apiError,
]);
