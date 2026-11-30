<?php

declare(strict_types=1);

use App\Support\ApiClient;

admin_guard_any(['ubah.status', 'kelola.master']);

$response = ApiClient::get('/admin/statuses');

admin_view('statuses', [
    'title' => 'Master Status',
    'active' => 'master',
    'statuses' => api_items($response),
    'apiError' => api_ok($response) ? null : api_error($response),
]);
