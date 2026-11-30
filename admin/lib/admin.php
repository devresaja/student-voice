<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Support\ApiClient;

const ADMIN_ROLES = ['Ketua', 'Wakil', 'Admin'];

const ADMIN_PERMISSIONS = [
    'lihat.masuk' => 'Melihat list Masuk',
    'lihat.draft' => 'Melihat list Draft',
    'lihat.rilis' => 'Melihat list Rilis',
    'pindah.draft' => 'Memindahkan item Masuk ke Draft',
    'pindah.rilis' => 'Merilis item Draft',
    'ubah.status' => 'Mengubah status kerja',
    'toggle.publik' => 'Menyembunyikan / menampilkan item rilis',
    'catatan.internal' => 'Menulis catatan publik dan internal',
    'hapus.item' => 'Menghapus satu item',
    'hapus.semua' => 'Menghapus semua item di tab aktif',
    'lihat.user' => 'Melihat daftar pengguna',
    'kelola.user' => 'Menambah dan mengubah pengguna',
    'kelola.master' => 'Mengelola master data status',
];

const ADMIN_PERMISSION_GROUPS = [
    'ASPIRASI' => ['lihat.masuk', 'lihat.draft', 'lihat.rilis', 'pindah.draft', 'pindah.rilis', 'ubah.status', 'toggle.publik', 'catatan.internal'],
    'PENGHAPUSAN' => ['hapus.item', 'hapus.semua'],
    'PENGGUNA & MASTER' => ['lihat.user', 'kelola.user', 'kelola.master'],
];

function admin_guard(string $permission): void
{
    if (Auth::user() === null) {
        Request::redirect('/login');
    }

    Auth::require($permission);
}

function admin_guard_any(array $permissions): void
{
    if (Auth::user() === null) {
        Request::redirect('/login');
    }

    foreach ($permissions as $permission) {
        if (Auth::can($permission)) {
            return;
        }
    }

    http_response_code(403);
    exit('Akses ditolak.');
}

function admin_view(string $template, array $data = []): void
{
    $data['user'] ??= Auth::user();
    $data['title'] ??= 'Panel Admin';
    $data['active'] ??= '';

    View::render('admin/' . $template, $data, 'admin/layout');

    unset($_SESSION['old']);
}

function admin_old(string $key, string $default = ''): string
{
    $value = $_SESSION['old'][$key] ?? $default;

    return is_string($value) ? $value : $default;
}

function admin_old_array(string $key, array $default = []): array
{
    $value = $_SESSION['old'][$key] ?? null;

    if (!is_array($value)) {
        return $default;
    }

    return array_values(array_filter($value, 'is_string'));
}

function admin_remember(array $values): void
{
    $_SESSION['old'] = $values;
}

function admin_not_found(string $message = 'Halaman yang kamu cari tidak ada.'): void
{
    http_response_code(404);

    admin_view('error', [
        'eyebrow' => 'TIDAK DITEMUKAN',
        'code' => '404',
        'message' => $message,
        'active' => '',
    ]);
}

function admin_unavailable(string $message): void
{
    http_response_code(503);

    admin_view('error', [
        'eyebrow' => 'API TIDAK MERESPONS',
        'code' => '503',
        'message' => $message . ' Coba muat ulang beberapa saat lagi.',
        'active' => '',
    ]);
}

function api_ok(array $response): bool
{
    return ($response['ok'] ?? false) === true;
}

function api_items(array $response): array
{
    if (!api_ok($response)) {
        return [];
    }

    $data = $response['data'] ?? null;

    if (!is_array($data)) {
        return [];
    }

    if (array_is_list($data)) {
        return array_values(array_filter($data, 'is_array'));
    }

    foreach (['items', 'data', 'rows', 'aspirations', 'users', 'statuses'] as $key) {
        if (isset($data[$key]) && is_array($data[$key])) {
            return array_values(array_filter($data[$key], 'is_array'));
        }
    }

    return [];
}

function api_total(array $response): int
{
    $data = $response['data'] ?? null;

    if (is_array($data) && isset($data['total']) && is_numeric($data['total'])) {
        return (int) $data['total'];
    }

    return count(api_items($response));
}

function api_one(array $response): ?array
{
    if (!api_ok($response)) {
        return null;
    }

    $data = $response['data'] ?? null;

    if (!is_array($data)) {
        return null;
    }

    // Entitas detail punya id di level atas; jangan tertukar dengan relasi
    // `status` yang juga berupa array di dalam item aspirasi.
    if (isset($data['id'])) {
        return $data;
    }

    foreach (['item', 'aspiration'] as $key) {
        if (isset($data[$key]) && is_array($data[$key])) {
            $item = $data[$key];

            // Sebagian API memisahkan log di samping objek utamanya.
            if (!isset($item['log']) && isset($data['log']) && is_array($data['log'])) {
                $item['log'] = $data['log'];
            }

            return $item;
        }
    }

    foreach (['user', 'status'] as $key) {
        if (isset($data[$key]) && is_array($data[$key])) {
            return $data[$key];
        }
    }

    return null;
}

function api_error(array $response): string
{
    $error = $response['error'] ?? null;

    if (is_string($error) && $error !== '') {
        return $error;
    }

    return 'Permintaan gagal diproses.';
}

function admin_respond(array $response, string $redirect, string $success): never
{
    if (api_ok($response)) {
        flash('ok', $success);
    } else {
        flash('error', api_error($response));
    }

    Request::redirect($redirect);
}

function admin_date(?string $value, bool $withTime = true): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    if ($timestamp === false) {
        return '—';
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $formatted = date('j', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);

    return $withTime ? $formatted . ' · ' . date('H:i', $timestamp) : $formatted;
}

function admin_excerpt(?string $text, int $length = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text) ?? '');

    if ($text === '') {
        return '';
    }

    if (mb_strlen($text) <= $length) {
        return $text;
    }

    return rtrim(mb_substr($text, 0, $length)) . '…';
}

function admin_color(?string $value): string
{
    return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1 ? $value : '#6B665C';
}

function admin_action_label(?string $action): string
{
    $labels = [
        'created' => 'mengirim aspirasi',
        'dibuat' => 'mengirim aspirasi',
        'dipindah_draft' => 'memindahkan ke Draft',
        'dipindah_ke_draft' => 'memindahkan ke Draft',
        'to_draft' => 'memindahkan ke Draft',
        'dirilis' => 'merilis ke publik',
        'release' => 'merilis ke publik',
        'status' => 'mengubah status kerja',
        'visibility' => 'mengubah visibilitas publik',
        'visibilitas' => 'mengubah visibilitas publik',
        'catatan_publik' => 'mengubah catatan publik',
        'catatan_internal' => 'mengubah catatan internal',
        'dihapus' => 'menghapus item',
        'deleted' => 'menghapus item',
    ];

    $action = (string) $action;

    if (isset($labels[$action])) {
        return $labels[$action];
    }

    return str_replace('_', ' ', $action);
}

function admin_initials(?string $name): string
{
    $name = trim((string) $name);

    if ($name === '') {
        return '?';
    }

    $words = preg_split('/\s+/u', $name) ?: [];
    $initials = '';

    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }

    return $initials;
}

function admin_trash_code(string $tahap): string
{
    $key = '_trash_' . $tahap;

    if (!isset($_SESSION[$key]) || !is_string($_SESSION[$key])) {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $_SESSION[$key] = $code;
    }

    return $_SESSION[$key];
}

function admin_trash_check(string $tahap, string $typed): bool
{
    $key = '_trash_' . $tahap;
    $expected = $_SESSION[$key] ?? null;

    if (!is_string($expected) || $expected === '') {
        return false;
    }

    if (!hash_equals($expected, strtoupper(trim($typed)))) {
        return false;
    }

    unset($_SESSION[$key]);

    return true;
}

function admin_is_self(array $user): bool
{
    $current = Auth::user();

    return $current !== null && (int) $current['id'] === (int) ($user['id'] ?? 0);
}

function admin_find_user(int $id, array $response): ?array
{
    foreach (api_items($response) as $user) {
        if ((int) ($user['id'] ?? 0) === $id) {
            return $user;
        }
    }

    return null;
}

function admin_user_permissions(array $user): array
{
    $permissions = $user['permissions'] ?? $user['daftar_izin'] ?? [];

    if (!is_array($permissions)) {
        return [];
    }

    return array_values(array_filter($permissions, 'is_string'));
}
