<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('toggle.publik');
Csrf::verify();

$id = (int) $id;
$visible = Request::boolean('tampil_publik');

$response = ApiClient::post('/admin/aspirations/' . $id . '/visibility', [
    'tampil_publik' => $visible,
]);

admin_respond(
    $response,
    '/rilis/' . $id,
    $visible ? 'Aspirasi ditampilkan di publik.' : 'Aspirasi disembunyikan dari publik.'
);
