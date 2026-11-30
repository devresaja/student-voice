<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('ubah.status');
Csrf::verify();

$id = (int) $id;
$statusId = Request::int('status_id');

if ($statusId <= 0) {
    flash('error', 'Pilih status kerja terlebih dahulu.');
    Request::redirect('/rilis/' . $id);
}

$response = ApiClient::post('/admin/aspirations/' . $id . '/status', [
    'status_id' => $statusId,
]);

admin_respond($response, '/rilis/' . $id, 'Status kerja diperbarui.');
