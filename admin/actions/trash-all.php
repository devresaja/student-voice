<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('hapus.semua');
Csrf::verify();

$tahap = $tahap ?? '';

if (!in_array($tahap, ['masuk', 'draft'], true)) {
    flash('error', 'Hapus semua hanya tersedia untuk tab Masuk dan Draft.');
    Request::redirect('/masuk');
}

$typed = strtoupper(Request::string('kode_konfirmasi'));

if ($typed === '') {
    flash('error', 'Ketik kode konfirmasi sebelum menghapus semua item.');
    Request::redirect('/' . $tahap);
}

$response = ApiClient::post('/admin/aspirations/trash-all', [
    'tahap' => $tahap,
    'kode_konfirmasi' => $typed,
]);

admin_respond($response, '/' . $tahap, 'Semua item di tab ' . $tahap . ' sudah dihapus.');
