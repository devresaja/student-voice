<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Support\ApiClient;

admin_guard('kelola.master');
Auth::require('kelola.master');

$isCreate = !isset($id);

$target = [
    'id' => 0,
    'nama' => '',
    'warna' => '#191814',
    'kategori_sistem' => 'berjalan',
    'urutan' => 0,
    'aktif' => 1,
];

$apiError = null;

if (!$isCreate) {
    $response = ApiClient::get('/admin/statuses');

    if (!api_ok($response)) {
        admin_unavailable(api_error($response));
        return;
    }

    $found = null;

    foreach (api_items($response) as $row) {
        if ((int) ($row['id'] ?? 0) === (int) $id) {
            $found = $row;
            break;
        }
    }

    if ($found === null) {
        admin_not_found('Status ini tidak ada.');
        return;
    }

    $target = $found;
}

admin_view('status-form', [
    'title' => $isCreate ? 'Tambah status' : 'Ubah status',
    'active' => 'master',
    'isCreate' => $isCreate,
    'target' => $target,
    'apiError' => $apiError,
]);
