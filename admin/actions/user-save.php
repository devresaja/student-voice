<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('kelola.user');
Csrf::verify();

$isCreate = !isset($id);
$id = $isCreate ? 0 : (int) $id;
$back = $isCreate ? '/pengguna/tambah' : '/pengguna/' . $id;

$nama = Request::string('nama');
$username = Request::string('username');
$role = Request::string('label_role');
$password = Request::string('password');
$aktif = Request::boolean('aktif');

$rawPermissions = $_POST['permissions'] ?? [];
$permissions = is_array($rawPermissions)
    ? array_values(array_intersect(array_map('strval', $rawPermissions), array_keys(ADMIN_PERMISSIONS)))
    : [];

$isSelf = !$isCreate && admin_is_self(['id' => $id]);

if ($isSelf) {
    $current = current_user() ?? [];
    $permissions = admin_user_permissions($current);
    $aktif = (int) ($current['aktif'] ?? 1) === 1;
}

admin_remember([
    'nama' => $nama,
    'username' => $username,
    'label_role' => $role,
    'permissions' => $permissions,
    'aktif' => $aktif ? '1' : '',
]);

$error = null;

if ($nama === '') {
    $error = 'Nama wajib diisi supaya log aktivitas bisa dibaca.';
} elseif ($username === '') {
    $error = 'Username wajib diisi.';
} elseif (!in_array($role, ADMIN_ROLES, true)) {
    $error = 'Peran harus Ketua, Wakil, atau Admin.';
} elseif ($isCreate && strlen($password) < 8) {
    $error = 'Password baru minimal 8 karakter.';
} elseif (!$isCreate && $password !== '' && strlen($password) < 8) {
    $error = 'Password baru minimal 8 karakter.';
}

if ($error !== null) {
    flash('error', $error);
    Request::redirect($back);
}

$body = [
    'nama' => $nama,
    'username' => $username,
    'label_role' => $role,
];

if ($password !== '') {
    $body['password'] = $password;
}

// Izin dan status akun sendiri dikunci server; jangan dikirim supaya tidak
// terbaca sebagai percobaan perubahan.
if (!$isSelf) {
    $body['permissions'] = $permissions;
    $body['aktif'] = $aktif;
}

$response = ApiClient::post(
    $isCreate ? '/admin/users' : '/admin/users/' . $id,
    $body
);

admin_respond(
    $response,
    $isCreate ? '/pengguna' : '/pengguna/' . $id,
    $isCreate ? 'Pengguna baru ditambahkan.' : 'Data pengguna diperbarui.'
);
