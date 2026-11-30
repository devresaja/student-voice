<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('catatan.internal');
Csrf::verify();

$id = (int) $id;
$tahap = $tahap ?? 'masuk';

$public = Request::string('catatan_publik');
$internal = Request::string('catatan_internal');

$response = ApiClient::post('/admin/aspirations/' . $id . '/notes', [
    'catatan_publik' => $public === '' ? null : $public,
    'catatan_internal' => $internal === '' ? null : $internal,
]);

admin_respond($response, '/' . $tahap . '/' . $id, 'Catatan disimpan.');
