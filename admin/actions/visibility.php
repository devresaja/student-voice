<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Support\ApiClient;

admin_guard('toggle.publik');
Csrf::verify();

$id = (int) $id;
$visible = Request::boolean('tampil_publik');

$allowedRedirects = ['/rilis', '/rilis/' . $id];
$redirect = Request::string('redirect', '/rilis/' . $id);

if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = '/rilis/' . $id;
}

$response = ApiClient::post('/admin/aspirations/' . $id . '/visibility', [
    'tampil_publik' => $visible,
]);

admin_respond(
    $response,
    $redirect,
    $visible ? 'Aspirasi ditampilkan di publik.' : 'Aspirasi disembunyikan dari publik.'
);
