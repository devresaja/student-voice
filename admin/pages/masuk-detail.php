<?php

declare(strict_types=1);

use App\Core\Request;
use App\Support\ApiClient;

admin_guard('lihat.masuk');

$id = (int) $id;
$response = ApiClient::get('/admin/aspirations/' . $id);

$httpStatus = (int) ($response['status'] ?? 0);

if (!api_ok($response) && ($httpStatus === 0 || $httpStatus >= 500)) {
    admin_unavailable(api_error($response));
    return;
}

$item = api_one($response);

if ($item === null) {
    admin_not_found('Aspirasi ini tidak ada atau sudah dihapus.');
    return;
}

if (($item['tahap'] ?? '') !== 'masuk') {
    Request::redirect('/' . ($item['tahap'] === 'rilis' ? 'rilis' : 'draft') . '/' . $id);
}

admin_view('aspiration', [
    'title' => $item['judul'] ?? 'Detail aspirasi',
    'active' => 'masuk',
    'mode' => 'masuk',
    'item' => $item,
    'statuses' => [],
    'apiError' => api_ok($response) ? null : api_error($response),
]);
