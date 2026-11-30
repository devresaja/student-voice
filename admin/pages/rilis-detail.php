<?php

declare(strict_types=1);

use App\Support\ApiClient;

admin_guard('lihat.rilis');

$id = (int) $id;
$response = ApiClient::get('/admin/aspirations/' . $id);

$httpStatus = (int) ($response['status'] ?? 0);

if (!api_ok($response) && ($httpStatus === 0 || $httpStatus >= 500)) {
    admin_unavailable(api_error($response));
    return;
}

$item = api_one($response);

if ($item === null) {
    admin_not_found('Item rilis ini tidak ada.');
    return;
}

$statuses = [];
$apiError = api_ok($response) ? null : api_error($response);

if (can('ubah.status')) {
    $statusesResponse = ApiClient::get('/admin/statuses');
    $statuses = api_items($statusesResponse);

    if ($apiError === null && !api_ok($statusesResponse)) {
        $apiError = api_error($statusesResponse);
    }
}

admin_view('aspiration', [
    'title' => $item['judul'] ?? 'Kelola rilis',
    'active' => 'rilis',
    'mode' => 'rilis',
    'item' => $item,
    'statuses' => $statuses,
    'apiError' => $apiError,
]);
