<?php

declare(strict_types=1);

use App\Support\ApiClient;

$isCreate = !isset($id);

if ($isCreate) {
    admin_guard('kelola.user');
} else {
    admin_guard('lihat.user');
}

$target = [
    'id' => 0,
    'nama' => '',
    'username' => '',
    'label_role' => 'Admin',
    'aktif' => 1,
    'permissions' => [],
    'last_login_at' => null,
    'created_at' => null,
];

$apiError = null;

if (!$isCreate) {
    $id = (int) $id;
    $response = ApiClient::get('/admin/users');

    if (!api_ok($response)) {
        admin_unavailable(api_error($response));
        return;
    }

    $target = admin_find_user($id, $response);

    if ($target === null) {
        admin_not_found('Pengguna ini tidak ada.');
        return;
    }
}

admin_view('user-form', [
    'title' => $isCreate ? 'Tambah pengguna' : 'Ubah pengguna',
    'active' => 'pengguna',
    'isCreate' => $isCreate,
    'readOnly' => !can('kelola.user'),
    'target' => $target,
    'isSelf' => !$isCreate && admin_is_self($target),
    'apiError' => $apiError,
]);
