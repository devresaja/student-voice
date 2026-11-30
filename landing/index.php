<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Router;
use App\Core\View;
use App\Support\ApiClient;

// Kritik hanya untuk rapat internal; form publik sengaja tidak menawarkannya.
const KATEGORI_PUBLIK = ['saran' => 'Saran', 'harapan' => 'Harapan'];
const LABEL_KATEGORI = ['saran' => 'Saran', 'harapan' => 'Harapan', 'kritik' => 'Kritik'];
const BULAN = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const BULAN_SINGKAT = [
    1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

function apiData(array $response): array
{
    if (($response['ok'] ?? false) !== true) {
        return [];
    }

    $data = $response['data'] ?? [];

    return is_array($data) ? $data : [];
}

function listItems(array $data, array $keys = ['items', 'aspirations', 'results', 'data']): array
{
    foreach ($keys as $key) {
        if (isset($data[$key]) && is_array($data[$key])) {
            return array_values(array_filter($data[$key], 'is_array'));
        }
    }

    return array_is_list($data) ? array_values(array_filter($data, 'is_array')) : [];
}

function publicAspirations(array $query = []): array
{
    return listItems(apiData(ApiClient::get('/public/aspirations', $query)));
}

function publicStats(): array
{
    $data = apiData(ApiClient::get('/public/stats'));

    if (isset($data['stats']) && is_array($data['stats'])) {
        $data = $data['stats'];
    }

    return [
        'terbit' => max(0, (int) ($data['terbit'] ?? 0)),
        'selesai' => max(0, (int) ($data['selesai'] ?? 0)),
        'persen_selesai' => min(100, max(0, (int) round((float) ($data['persen_selesai'] ?? 0)))),
        'rata_hari' => max(0, (int) round((float) ($data['rata_hari'] ?? 0))),
        'masih_diproses' => max(0, (int) ($data['masih_diproses'] ?? 0)),
        'per_kategori' => categoriesFromStats($data['per_kategori'] ?? []),
        'per_status' => statusesFromStats($data['per_status'] ?? []),
    ];
}

function categoriesFromStats(mixed $raw): array
{
    if (!is_array($raw)) {
        return [];
    }

    $rows = [];

    if (array_is_list($raw)) {
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = [
                'kategori' => strtolower((string) ($row['kategori'] ?? $row['nama'] ?? '')),
                'jumlah' => max(0, (int) ($row['jumlah'] ?? $row['total'] ?? 0)),
            ];
        }
    } else {
        foreach ($raw as $name => $count) {
            $rows[] = [
                'kategori' => strtolower((string) $name),
                'jumlah' => max(0, (int) $count),
            ];
        }
    }

    $rows = array_values(array_filter(
        $rows,
        static fn (array $row): bool => $row['kategori'] !== 'kritik' && isset(LABEL_KATEGORI[$row['kategori']])
    ));

    $total = array_sum(array_column($rows, 'jumlah'));

    return array_map(static fn (array $row): array => [
        'nama' => LABEL_KATEGORI[$row['kategori']],
        'jumlah' => $row['jumlah'],
        'persen' => $total > 0 ? (int) round($row['jumlah'] / $total * 100) : 0,
    ], $rows);
}

function statusesFromStats(mixed $raw): array
{
    if (!is_array($raw)) {
        return [];
    }

    $rows = [];

    foreach ($raw as $key => $row) {
        if (is_array($row)) {
            $nama = (string) ($row['nama'] ?? (is_string($key) ? $key : ''));
            $rows[] = [
                'nama' => $nama,
                'kategori_sistem' => kategoriSistem((string) ($row['kategori_sistem'] ?? ''), $nama),
                'jumlah' => max(0, (int) ($row['jumlah'] ?? $row['total'] ?? 0)),
            ];
        } elseif (is_string($key)) {
            $rows[] = [
                'nama' => $key,
                'kategori_sistem' => kategoriSistem('', $key),
                'jumlah' => max(0, (int) $row),
            ];
        }
    }

    return array_values(array_filter($rows, static fn (array $row): bool => $row['nama'] !== ''));
}

function kategoriOf(array $item): string
{
    return strtolower((string) ($item['kategori'] ?? ''));
}

function isPublik(array $item): bool
{
    return kategoriOf($item) !== 'kritik';
}

function statusOf(array $item): array
{
    $status = $item['status'] ?? null;

    if (is_array($status)) {
        $nama = (string) ($status['nama'] ?? '');

        return [
            'nama' => $nama,
            'kategori' => kategoriSistem((string) ($status['kategori_sistem'] ?? ''), $nama),
        ];
    }

    $nama = (string) ($item['status_nama'] ?? '');

    return [
        'nama' => $nama,
        'kategori' => kategoriSistem((string) ($item['status_kategori_sistem'] ?? $item['kategori_sistem'] ?? ''), $nama),
    ];
}

function kategoriSistem(string $kategori, string $nama): string
{
    if ($kategori !== '') {
        return $kategori;
    }

    $nama = strtolower($nama);

    return match (true) {
        str_contains($nama, 'selesai') => 'selesai',
        str_contains($nama, 'ditunda') => 'ditunda',
        str_contains($nama, 'dihentikan') => 'dihentikan',
        str_contains($nama, 'dikerjakan'), str_contains($nama, 'berjalan') => 'berjalan',
        default => '',
    };
}

function statusTone(string $kategori): string
{
    return match ($kategori) {
        'selesai' => 'green',
        'berjalan' => 'red',
        'ditunda', 'dihentikan' => 'mute',
        default => 'red',
    };
}

function publicItem(array $item, int $index): array
{
    $kategori = kategoriOf($item);
    $status = statusOf($item);
    $nama = trim((string) ($item['nama'] ?? ''));
    $tampilNama = array_key_exists('tampil_nama', $item) ? (bool) $item['tampil_nama'] : true;

    return [
        'nomor' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
        'kategori' => LABEL_KATEGORI[$kategori] ?? ucfirst($kategori),
        'judul' => (string) ($item['judul'] ?? ''),
        'status' => $status['nama'],
        'tone' => statusTone($status['kategori']),
        'nama' => $tampilNama && $nama !== '' ? $nama : 'Anonim',
        'tanggal' => tanggalSingkat((string) ($item['released_at'] ?? $item['created_at'] ?? '')),
    ];
}

function parseTanggal(string $value): ?DateTimeImmutable
{
    if ($value === '') {
        return null;
    }

    try {
        return new DateTimeImmutable($value);
    } catch (Exception) {
        return null;
    }
}

function tanggalSingkat(string $value): string
{
    $date = parseTanggal($value);

    return $date === null ? '—' : $date->format('j') . ' ' . BULAN_SINGKAT[(int) $date->format('n')] . ' ' . $date->format('Y');
}

function tanggalPanjang(string $value): string
{
    $date = parseTanggal($value);

    return $date === null ? '—' : $date->format('j') . ' ' . BULAN[(int) $date->format('n')] . ' ' . $date->format('Y');
}

function tanggalRiwayat(string $value): string
{
    $date = parseTanggal($value);

    return $date === null ? '—' : $date->format('j') . ' ' . BULAN_SINGKAT[(int) $date->format('n')];
}

function rekapBulan(): string
{
    $now = new DateTimeImmutable();

    return BULAN[(int) $now->format('n')] . ' ' . $now->format('Y');
}

function diperbarui(): string
{
    $now = new DateTimeImmutable();

    return $now->format('j') . ' ' . BULAN_SINGKAT[(int) $now->format('n')] . ' ' . $now->format('Y');
}

function timelineFor(array $aspirasi): array
{
    $riwayat = $aspirasi['riwayat'] ?? [];
    $riwayat = is_array($riwayat) ? $riwayat : [];

    $cari = static function (array $needles) use ($riwayat): string {
        foreach ($riwayat as $row) {
            if (!is_array($row)) {
                continue;
            }
            $aksi = strtolower((string) ($row['aksi'] ?? ''));
            foreach ($needles as $needle) {
                if (str_contains($aksi, $needle)) {
                    return (string) ($row['created_at'] ?? '');
                }
            }
        }

        return '';
    };

    $tahap = strtolower((string) ($aspirasi['tahap'] ?? 'masuk'));
    $status = statusOf($aspirasi);
    $rilis = $tahap === 'rilis';
    $draft = $rilis || $tahap === 'draft';
    $statusSelesai = $rilis && $status['kategori'] === 'selesai';

    $langkah = [
        ['nama' => 'Diterima', 'tanggal' => (string) ($aspirasi['created_at'] ?? ''), 'selesai' => true],
        ['nama' => 'Dipilih rapat', 'tanggal' => $cari(['draft', 'dipilih']), 'selesai' => $draft],
        ['nama' => 'Dirilis & dikerjakan', 'tanggal' => $cari(['rilis', 'release', 'terbit']), 'selesai' => $rilis],
        [
            'nama' => $status['nama'] !== '' ? $status['nama'] : 'Selesai',
            'tanggal' => $statusSelesai ? $cari(['selesai', 'status']) : '',
            'selesai' => $statusSelesai,
        ],
    ];

    return array_map(static fn (array $row, int $index): array => [
        'nomor' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
        'nama' => $row['nama'],
        'tanggal' => tanggalRiwayat($row['tanggal']),
        'selesai' => $row['selesai'],
    ], $langkah, array_keys($langkah));
}

function rateLimitBlocked(string $bucket, int $max, int $seconds): bool
{
    try {
        return !RateLimit::hit($bucket, $max, $seconds);
    } catch (Throwable) {
        // Tanpa database, batas tetap berlaku lewat sesi pengunjung.
        $now = time();
        $window = (int) ($_SESSION[$bucket . '_window'] ?? 0);

        if ($now - $window >= $seconds) {
            $_SESSION[$bucket . '_window'] = $now;
            $_SESSION[$bucket . '_hits'] = 1;

            return false;
        }

        $_SESSION[$bucket . '_hits'] = (int) ($_SESSION[$bucket . '_hits'] ?? 0) + 1;

        return $_SESSION[$bucket . '_hits'] > $max;
    }
}

function verifyForm(): void
{
    // Csrf::verify() meloloskan POST yang membawa token kosong saat sesi belum punya token.
    Csrf::token();
    Csrf::verify();
}

function kodeValid(string $kode): bool
{
    return preg_match('/^[A-Z0-9-]{4,20}$/', $kode) === 1;
}

$router = new Router();

$router->get('/', function (): void {
    $stats = publicStats();

    $terbaru = array_slice(array_values(array_filter(
        publicAspirations(['page' => 1]),
        'isPublik'
    )), 0, 3);

    View::render('landing/beranda', [
        'title' => 'Beranda',
        'active' => 'beranda',
        'stats' => $stats,
        'terbaru' => array_map('publicItem', $terbaru, array_keys($terbaru)),
    ], 'landing/layout');
});

$router->dispatch();
