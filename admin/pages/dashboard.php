<?php

declare(strict_types=1);

use App\Support\ApiClient;

admin_guard_any(['lihat.masuk', 'lihat.draft', 'lihat.rilis']);

$masukRes = can('lihat.masuk') ? ApiClient::get('/admin/aspirations', ['tahap' => 'masuk']) : null;
$draftRes = can('lihat.draft') ? ApiClient::get('/admin/aspirations', ['tahap' => 'draft']) : null;
$rilisRes = can('lihat.rilis') ? ApiClient::get('/admin/aspirations', ['tahap' => 'rilis']) : null;
$statsRes = ApiClient::get('/public/stats');

$apiError = null;

foreach ([$masukRes, $draftRes, $rilisRes] as $response) {
    if ($response !== null && !api_ok($response)) {
        $apiError = api_error($response);
        break;
    }
}

if ($apiError === null && !api_ok($statsRes)) {
    $apiError = api_error($statsRes);
}

$counts = [
    'masuk' => $masukRes !== null && api_ok($masukRes) ? api_total($masukRes) : null,
    'draft' => $draftRes !== null && api_ok($draftRes) ? api_total($draftRes) : null,
    'rilis' => $rilisRes !== null && api_ok($rilisRes) ? api_total($rilisRes) : null,
    'selesai' => api_ok($statsRes) ? (int) ($statsRes['data']['selesai'] ?? 0) : null,
];

admin_view('dashboard', [
    'title' => 'Dashboard',
    'active' => 'dashboard',
    'counts' => $counts,
    'perlu' => $masukRes !== null ? array_slice(api_items($masukRes), 0, 4) : [],
    'apiError' => $apiError,
]);
