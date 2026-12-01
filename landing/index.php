<?php

declare(strict_types=1);

// `php -S ... landing/index.php` memakai file ini sebagai router; biarkan server
// menyajikan CSS/JS apa adanya supaya aset tidak ikut masuk ke router.
if (PHP_SAPI === 'cli-server') {
    $asset = __DIR__ . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

    if ($asset !== __DIR__ . '/' && is_file($asset)) {
        return false;
    }
}

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Router;
use App\Core\View;
use App\Support\ApiClient;

if (!RateLimit::hit('http.landing', 200, 60)) {
    http_response_code(429);
    exit('Terlalu banyak permintaan. Coba lagi sebentar.');
}

const KATEGORI_PUBLIK = ['saran' => 'Saran', 'harapan' => 'Harapan', 'kritik' => 'Kritik'];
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
        'kode' => (string) ($item['kode'] ?? ''),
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

$router->get('/lapor', function (): void {
    $errors = $_SESSION['lapor_errors'] ?? [];
    $old = $_SESSION['lapor_old'] ?? [];
    $flash = $_SESSION['lapor_flash'] ?? null;
    unset($_SESSION['lapor_errors'], $_SESSION['lapor_old'], $_SESSION['lapor_flash']);

    $draft = $_SESSION['aspirasi_draft'] ?? null;

    if ($old === [] && is_array($draft)) {
        $old = [
            'kategori' => (string) ($draft['kategori'] ?? 'saran'),
            'judul' => (string) ($draft['judul'] ?? ''),
            'isi' => (string) ($draft['isi'] ?? ''),
            'nama' => (string) ($draft['nama'] ?? ''),
            'kelas' => (string) ($draft['kelas'] ?? ''),
            'tampilNama' => (bool) ($draft['tampil_nama'] ?? false),
        ];
    }

    View::render('landing/lapor', [
        'title' => 'Sampaikan Aspirasi',
        'appBar' => ['title' => 'Sampaikan Aspirasi', 'back' => '/'],
        'errors' => is_array($errors) ? $errors : [],
        'old' => is_array($old) ? $old : [],
        'flash' => $flash,
    ], 'landing/layout');
});

$router->post('/lapor', function (): void {
    verifyForm();

    if (rateLimitBlocked('lapor', 30, 3600)) {
        $_SESSION['lapor_errors'] = ['form' => 'Terlalu banyak kiriman dari jaringan ini. Coba lagi nanti.'];
        Request::redirect('/lapor');
    }

    $kategori = strtolower(Request::string('kategori'));
    $judul = Request::string('judul');
    $isi = Request::string('isi');
    $nama = Request::string('nama');
    $kelas = Request::string('kelas');
    $tampilNama = Request::boolean('tampil_nama') && $nama !== '';

    $errors = [];

    if (!isset(KATEGORI_PUBLIK[$kategori])) {
        $errors['kategori'] = 'Pilih salah satu kategori: saran, harapan, atau kritik.';
    }
    if ($judul === '') {
        $errors['judul'] = 'Judul wajib diisi.';
    } elseif (mb_strlen($judul) > 150) {
        $errors['judul'] = 'Judul maksimal 150 karakter.';
    }
    if ($isi === '') {
        $errors['isi'] = 'Isi aspirasi wajib diisi.';
    } elseif (mb_strlen($isi) > 5000) {
        $errors['isi'] = 'Isi aspirasi maksimal 5000 karakter.';
    }
    if (mb_strlen($nama) > 100) {
        $errors['nama'] = 'Nama maksimal 100 karakter.';
    }
    if (mb_strlen($kelas) > 50) {
        $errors['kelas'] = 'Kelas / unit maksimal 50 karakter.';
    }

    if ($errors !== []) {
        $_SESSION['lapor_errors'] = $errors;
        $_SESSION['lapor_old'] = compact('kategori', 'judul', 'isi', 'nama', 'kelas', 'tampilNama');
        Request::redirect('/lapor');
    }

    $_SESSION['aspirasi_draft'] = [
        'kategori' => $kategori,
        'judul' => $judul,
        'isi' => $isi,
        'nama' => $nama,
        'kelas' => $kelas,
        'tampil_nama' => $tampilNama,
    ];

    Request::redirect('/konfirmasi');
});

$router->get('/konfirmasi', function (): void {
    $draft = $_SESSION['aspirasi_draft'] ?? null;

    if (!is_array($draft)) {
        Request::redirect('/lapor');
    }

    $error = $_SESSION['konfirmasi_error'] ?? null;
    unset($_SESSION['konfirmasi_error']);

    View::render('landing/konfirmasi', [
        'title' => 'Periksa Sebelum Kirim',
        'appBar' => ['title' => 'Periksa Sebelum Kirim', 'back' => '/lapor'],
        'draft' => $draft,
        'error' => $error,
    ], 'landing/layout');
});

$router->post('/konfirmasi', function (): void {
    verifyForm();

    $draft = $_SESSION['aspirasi_draft'] ?? null;

    if (!is_array($draft)) {
        Request::redirect('/lapor');
    }

    if (rateLimitBlocked('kirim', 30, 3600)) {
        $_SESSION['konfirmasi_error'] = 'Batas kiriman tercapai. Coba lagi nanti.';
        Request::redirect('/konfirmasi');
    }

    $response = ApiClient::post('/aspirations', [
        'kategori' => (string) $draft['kategori'],
        'judul' => (string) $draft['judul'],
        'isi' => (string) $draft['isi'],
        'nama' => (string) $draft['nama'],
        'kelas' => (string) $draft['kelas'],
        'tampil_nama' => (bool) $draft['tampil_nama'],
    ]);

    $kode = (string) (apiData($response)['kode'] ?? '');

    if (($response['ok'] ?? false) !== true || $kode === '') {
        $pesan = (string) ($response['error'] ?? '');
        $_SESSION['konfirmasi_error'] = $pesan !== ''
            ? $pesan
            : 'Aspirasi belum terkirim. Coba lagi sebentar lagi.';
        Request::redirect('/konfirmasi');
    }

    unset($_SESSION['aspirasi_draft']);
    $_SESSION['kode_sukses'] = $kode;

    Request::redirect('/lapor/sukses');
});

$router->get('/lapor/sukses', function (): void {
    $kode = (string) ($_SESSION['kode_sukses'] ?? '');
    unset($_SESSION['kode_sukses']);

    if ($kode === '') {
        Request::redirect('/lacak');
    }

    View::render('landing/sukses', [
        'title' => 'Aspirasi Terkirim',
        'appBar' => ['title' => 'Aspirasi Terkirim', 'back' => '/'],
        'kode' => $kode,
    ], 'landing/layout');
});

$router->get('/lacak', function (): void {
    $kode = strtoupper(Request::query('kode'));

    if ($kode !== '') {
        Request::redirect('/lacak/' . rawurlencode($kode));
    }

    View::render('landing/lacak', [
        'title' => 'Lacak Aspirasi',
        'appBar' => ['title' => 'Lacak Aspirasi', 'back' => '/'],
        'kode' => '',
        'error' => null,
    ], 'landing/layout');
});

function detailItem(array $data, array $timeline): array
{
    $status = statusOf($data);
    $nama = trim((string) ($data['nama'] ?? ''));
    $tampil = array_key_exists('tampil_nama', $data) ? (bool) $data['tampil_nama'] : true;
    $warna = (string) ($data['status']['warna'] ?? '#191814');

    return [
        'kode' => (string) ($data['kode'] ?? ''),
        'kategori' => LABEL_KATEGORI[kategoriOf($data)] ?? ucfirst(kategoriOf($data)),
        'judul' => (string) ($data['judul'] ?? ''),
        'isi' => (string) ($data['isi'] ?? ''),
        'nama' => $tampil && $nama !== '' ? $nama : '',
        'status' => $status['nama'],
        'warna' => $warna,
        'catatan_publik' => (string) ($data['catatan_publik'] ?? ''),
        'tanggal' => tanggalPanjang((string) ($data['created_at'] ?? '')),
        'timeline' => $timeline,
    ];
}
$router->get('/lacak/{kode}', function (string $kode): void {
    $kode = strtoupper(trim(rawurldecode($kode)));
    $item = null;
    $error = null;
    $response = [];

    if (!kodeValid($kode)) {
        $error = 'Format kode pelacakan tidak dikenali.';
    } else {
        $response = ApiClient::get('/aspirations/track/' . rawurlencode($kode));

        if (($response['ok'] ?? false) === true) {
            $data = apiData($response);

            if (isset($data['aspirasi']) && is_array($data['aspirasi'])) {
                $data = $data['aspirasi'];
            }

            if (is_array($data) && $data !== []) {
                $item = detailItem($data, timelineFor($data));
            }
        } else {
            $error = (int) ($response['status'] ?? 0) === 404
                ? 'Kode tidak ditemukan. Periksa kembali penulisannya.'
                : 'Status belum bisa dimuat. Coba beberapa saat lagi.';
        }
    }

    if ($item === null && $error === null) {
        $error = 'Kode tidak ditemukan. Periksa kembali penulisannya.';
    }

    if ($item === null && (int) ($response['status'] ?? 0) === 404) {
        http_response_code(404);
    }

    View::render('landing/aspirasi-detail', [
        'title' => $item === null ? 'Aspirasi tidak ditemukan' : 'Detail Aspirasi',
        'active' => 'lacak',
        'item' => $item,
        'kode' => $kode,
        'error' => $error,
    ], 'landing/layout');
});
$router->get('/aspirasi-terbit', function (): void {
    $filter = strtolower(Request::query('kategori', 'semua'));

    if (!in_array($filter, ['semua', 'saran', 'harapan'], true)) {
        $filter = 'semua';
    }

    $query = $filter === 'semua' ? [] : ['kategori' => $filter];
    $items = array_values(array_filter(publicAspirations($query), 'isPublik'));

    if ($filter !== 'semua') {
        $items = array_values(array_filter(
            $items,
            static fn (array $item): bool => kategoriOf($item) === $filter
        ));
    }

    View::render('landing/aspirasi-terbit', [
        'title' => 'Aspirasi Terbit',
        'active' => 'terbit',
        'appBar' => ['title' => 'Aspirasi Terbit', 'back' => '/'],
        'filter' => $filter,
        'items' => array_map('publicItem', $items, array_keys($items)),
    ], 'landing/layout');
});

$router->get('/aspirasi-terbit/{kode}', function (string $kode): void {
    $kode = strtoupper(trim(rawurldecode($kode)));
    $item = null;
    $response = ApiClient::get('/aspirations/track/' . rawurlencode($kode));

    if (($response['ok'] ?? false) === true) {
        $data = apiData($response);

        if (isset($data['aspirasi']) && is_array($data['aspirasi'])) {
            $data = $data['aspirasi'];
        }

        if (is_array($data) && ($data['tahap'] ?? '') === 'rilis') {
            $item = detailItem($data, timelineFor($data));
        }
    }

    if ($item === null) {
        http_response_code(404);
    }

    View::render('landing/aspirasi-detail', [
        'title' => $item === null ? 'Aspirasi tidak ditemukan' : 'Detail Aspirasi',
        'active' => 'terbit',
        'item' => $item,
        'kode' => $kode,
        'error' => 'Item ini belum terbit atau sudah tidak tersedia.',
    ], 'landing/layout');
});
$router->get('/transparansi', function (): void {
    View::render('landing/transparansi', [
        'title' => 'Transparansi',
        'active' => 'transparansi',
        'appBar' => ['title' => 'Transparansi', 'back' => '/'],
        'stats' => publicStats(),
        'rekap' => rekapBulan(),
        'diperbarui' => diperbarui(),
    ], 'landing/layout');
});

$router->get('/tentang', function (): void {
    View::render('landing/tentang', [
        'title' => 'Tentang',
        'active' => 'tentang',
        'appBar' => ['title' => 'Tentang', 'back' => '/'],
    ], 'landing/layout');
});

$router->dispatch();
