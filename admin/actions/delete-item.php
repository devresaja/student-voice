<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('hapus.item');
Csrf::verify();

$id = (int) $id;
$tahap = $tahap ?? 'masuk';

if (!in_array($tahap, ['masuk', 'draft'], true)) {
    flash('error', 'Tab ini tidak memiliki aksi hapus.');
    Request::redirect('/masuk');
}

$response = ApiClient::post('/admin/aspirations/' . $id . '/delete', [
    'alasan' => Request::string('alasan'),
]);

admin_respond($response, '/' . $tahap, 'Item dihapus permanen.');
