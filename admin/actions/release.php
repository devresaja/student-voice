<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('pindah.rilis');
Csrf::verify();

$id = (int) $id;
$statusId = Request::int('status_id');

if ($statusId <= 0) {
    flash('error', 'Pilih status kerja sebelum merilis.');
    Request::redirect('/draft/' . $id);
}

$response = ApiClient::post('/admin/aspirations/' . $id . '/release', [
    'status_id' => $statusId,
]);

admin_respond($response, '/rilis/' . $id, 'Aspirasi sudah dirilis ke publik.');
