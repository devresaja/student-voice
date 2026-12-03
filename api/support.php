<?php

declare(strict_types=1);

use App\Core\ApiException;
use App\Core\Json;
use App\Support\LocalApiHalt;

function api_route(callable $handler): callable
{
    return static function (...$params) use ($handler): void {
        try {
            $handler(...$params);
        } catch (LocalApiHalt $e) {
            // Respons sudah ditangkap pemanggil in-process, bukan error.
            throw $e;
        } catch (ApiException $e) {
            Json::error($e->getMessage(), $e->status());
        } catch (\Throwable $e) {
            error_log('[api] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            Json::error('Terjadi kesalahan pada server.', 500);
        }
    };
}

function api_me_payload(array $user): array
{
    return [
        'id' => (int) $user['id'],
        'nama' => $user['nama'],
        'username' => $user['username'],
        'label_role' => $user['label_role'],
    ];
}

function api_admin_user_payload(array $user): array
{
    return [
        'id' => (int) $user['id'],
        'nama' => $user['nama'],
        'username' => $user['username'],
        'label_role' => $user['label_role'],
        'aktif' => (int) $user['aktif'] === 1,
        'permissions' => $user['permissions'] ?? [],
        'last_login_at' => $user['last_login_at'],
        'created_at' => $user['created_at'],
        'updated_at' => $user['updated_at'],
    ];
}

function api_status_payload(?array $row): ?array
{
    if ($row === null || ($row['status_id'] ?? null) === null) {
        return null;
    }

    return [
        'id' => (int) $row['status_id'],
        'nama' => $row['status_nama'],
        'warna' => $row['status_warna'],
    ];
}

function api_public_payload(array $row): array
{
    return [
        'kode' => $row['kode'],
        'kategori' => $row['kategori'],
        'judul' => $row['judul'],
        'isi' => $row['isi'],
        'nama' => (int) $row['tampil_nama'] === 1 ? $row['nama'] : null,
        'status' => api_status_payload($row),
        'catatan_publik' => $row['catatan_publik'],
        'created_at' => $row['created_at'],
        'released_at' => $row['released_at'],
    ];
}

function api_track_payload(array $row, array $history): array
{
    $status = api_status_payload($row);

    $payload = [
        'kode' => $row['kode'],
        'kategori' => $row['kategori'],
        'judul' => $row['judul'],
        'tahap' => $row['tahap'],
        'status' => $status === null ? null : [
            'nama' => $status['nama'],
            'warna' => $status['warna'],
        ],
        'catatan_publik' => $row['catatan_publik'],
        'created_at' => $row['created_at'],
    ];

    // Isi aspirasi hanya publik setelah item dirilis.
    if ($row['tahap'] === 'rilis') {
        $payload['isi'] = $row['isi'];
        $payload['nama'] = (int) $row['tampil_nama'] === 1 ? $row['nama'] : null;
        $payload['released_at'] = $row['released_at'];
    }

    $payload['riwayat'] = array_map(
        static fn (array $log): array => [
            'aksi' => $log['aksi'],
            'nilai_lama' => $log['nilai_lama'] ?? null,
            'nilai_baru' => $log['nilai_baru'] ?? null,
            'created_at' => $log['created_at'],
        ],
        $history
    );

    return $payload;
}

function api_log_payload(array $logs): array
{
    return array_map(
        static fn (array $log): array => [
            'aksi' => $log['aksi'],
            'user_nama' => $log['user_nama'],
            'created_at' => $log['created_at'],
        ],
        $logs
    );
}

function api_admin_aspiration_payload(array $row, array $logs = []): array
{
    return [
        'id' => (int) $row['id'],
        'kode' => $row['kode'],
        'kategori' => $row['kategori'],
        'judul' => $row['judul'],
        'isi' => $row['isi'],
        'nama' => $row['nama'],
        'kelas' => $row['kelas'],
        'tampil_nama' => (int) $row['tampil_nama'] === 1,
        'tahap' => $row['tahap'],
        'tampil_publik' => (int) $row['tampil_publik'] === 1,
        'status' => api_status_payload($row),
        'catatan_publik' => $row['catatan_publik'],
        'catatan_internal' => $row['catatan_internal'],
        'created_at' => $row['created_at'],
        'drafted_at' => $row['drafted_at'],
        'released_at' => $row['released_at'],
        'log' => api_log_payload($logs),
    ];
}

function api_stage_permission(string $tahap): string
{
    return 'lihat.' . $tahap;
}

/**
 * Dikirim dan Diterima terjadi otomatis di alur, jadi tidak boleh dipilih
 * manual walau id-nya dikirim langsung ke API.
 */
function api_assert_selectable_status(?array $status): void
{
    if ($status === null || (int) ($status['aktif'] ?? 0) !== 1) {
        throw new ApiException('Status tidak valid atau tidak aktif.', 422);
    }

    $nama = mb_strtolower((string) ($status['nama'] ?? ''));

    if ((int) ($status['sistem'] ?? 0) === 1 && $nama !== 'selesai') {
        throw new ApiException('Status sistem tidak bisa dipilih manual.', 422);
    }
}

function api_admin_status_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'nama' => $row['nama'],
        'warna' => $row['warna'],
        'aktif' => (int) $row['aktif'] === 1,
        'sistem' => (int) ($row['sistem'] ?? 0) === 1,
        'dipilih' => (int) ($row['sistem'] ?? 0) !== 1
            || mb_strtolower((string) $row['nama']) === 'selesai',
        'created_at' => $row['created_at'],
    ];
}
