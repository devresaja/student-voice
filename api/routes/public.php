<?php

declare(strict_types=1);

use App\Core\ApiException;
use App\Core\Input;
use App\Core\Json;
use App\Core\RateLimit;
use App\Core\Request;
use App\Models\ActivityLog;
use App\Models\Aspiration;

$router->post('/v1/aspirations', api_route(static function (): void {
    if (!RateLimit::hit('aspiration.submit', 3, 3600)) {
        throw new ApiException('Batas 3 kiriman per jam tercapai. Coba lagi nanti.', 429);
    }

    $body = Request::json();
    $kategori = Input::requiredString($body, 'kategori', 'Kategori');

    if ($kategori === 'kritik') {
        throw new ApiException('Kategori kritik hanya dipakai internal OSIS.', 422);
    }

    if (!in_array($kategori, Aspiration::PUBLIC_KATEGORI, true)) {
        throw new ApiException('Kategori tidak valid.', 422);
    }

    $result = Aspiration::submit([
        'kategori' => $kategori,
        'judul' => Input::requiredString($body, 'judul', 'Judul', 150),
        'isi' => Input::requiredString($body, 'isi', 'Isi aspirasi', 20000),
        'nama' => Input::optionalString($body, 'nama', 100),
        'kelas' => Input::optionalString($body, 'kelas', 50),
        'tampil_nama' => Input::boolean($body, 'tampil_nama', false),
    ]);

    Json::ok(['kode' => $result['kode']]);
}));

$router->get('/v1/aspirations/track/{kode}', api_route(static function (string $kode): void {
    $kode = strtoupper(trim(urldecode($kode)));
    $row = Aspiration::findByKode($kode);

    if ($row === null) {
        throw new ApiException('Kode pelacakan tidak ditemukan.', 404);
    }

    Json::ok(api_track_payload($row, ActivityLog::publicHistory((int) $row['id'])));
}));

$router->get('/v1/public/aspirations', api_route(static function (): void {
    $kategori = Request::query('kategori');
    $kategori = $kategori === '' ? null : $kategori;

    if ($kategori !== null && !in_array($kategori, Aspiration::PUBLIC_KATEGORI, true)) {
        throw new ApiException('Kategori tidak valid.', 422);
    }

    $page = max(1, (int) Request::query('page', '1'));
    $perPage = 12;
    $total = Aspiration::publicCount($kategori);
    $rows = Aspiration::publicList($kategori, $perPage, ($page - 1) * $perPage);

    Json::ok([
        'items' => array_map('api_public_payload', $rows),
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => (int) ceil($total / $perPage),
    ]);
}));

$router->get('/v1/public/stats', api_route(static function (): void {
    $raw = Aspiration::publicStats();

    $byKategori = ['saran' => 0, 'harapan' => 0];

    foreach ($raw['per_kategori'] as $row) {
        if (array_key_exists($row['kategori'], $byKategori)) {
            $byKategori[$row['kategori']] = (int) $row['jumlah'];
        }
    }

    $perKategori = [];

    foreach ($byKategori as $kategori => $jumlah) {
        $perKategori[] = ['kategori' => $kategori, 'jumlah' => $jumlah];
    }

    $terbit = $raw['terbit'];

    Json::ok([
        'terbit' => $terbit,
        'selesai' => $raw['selesai'],
        'persen_selesai' => $terbit > 0 ? round($raw['selesai'] / $terbit * 100, 1) : 0.0,
        'rata_hari' => $raw['rata_hari'],
        'masih_diproses' => $raw['masih_diproses'],
        'per_kategori' => $perKategori,
        'per_status' => array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nama' => $row['nama'],
            'warna' => $row['warna'],
            'jumlah' => (int) $row['jumlah'],
        ], $raw['per_status']),
    ]);
}));
