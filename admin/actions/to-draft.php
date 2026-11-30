<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Support\ApiClient;

admin_guard('pindah.draft');
Csrf::verify();

$id = (int) $id;
$response = ApiClient::post('/admin/aspirations/' . $id . '/to-draft');

admin_respond($response, '/masuk/' . $id, 'Aspirasi dipindah ke Draft.');
