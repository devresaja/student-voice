<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('kelola.master');
Csrf::verify();

$isCreate = !isset($id);
$id = $isCreate ? 0 : (int) $id;
$back = $isCreate ? '/master/tambah' : '/master/' . $id;

$nama = Request::string('nama');
$warna = strtoupper(Request::string('warna'));
$kategori = Request::string('kategori_sistem');
$urutan = Request::int('urutan');
$aktif = Request::boolean('aktif');

admin_remember([
    'nama' => $nama,
    'warna' => $warna,
    'kategori_sistem' => $kategori,
    'urutan' => $urutan,
    'aktif' => $aktif ? '1' : '',
]);

$categories = ['berjalan', 'selesai', 'ditunda', 'dihentikan'];
$error = null;

if ($nama === '') {
    $error = 'Nama status wajib diisi.';
} elseif (preg_match('/^#[0-9A-F]{6}$/', $warna) !== 1) {
    $error = 'Warna harus format hex, misalnya #B33A24.';
} elseif (!in_array($kategori, $categories, true)) {
    $error = 'Kategori sistem tidak dikenal.';
}

if ($error !== null) {
    flash('error', $error);
    Request::redirect($back);
}

$response = ApiClient::post(
    $isCreate ? '/admin/statuses' : '/admin/statuses/' . $id,
    [
        'nama' => $nama,
        'warna' => $warna,
        'kategori_sistem' => $kategori,
        'urutan' => $urutan,
        'aktif' => $aktif,
    ]
);

admin_respond(
    $response,
    $isCreate ? '/master' : '/master/' . $id,
    $isCreate ? 'Status baru ditambahkan.' : 'Status diperbarui.'
);
