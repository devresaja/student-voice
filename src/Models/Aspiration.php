<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\ApiException;
use App\Core\Database;
use PDOException;

final class Aspiration
{
    public const KATEGORI = ['kritik', 'saran', 'harapan'];
    public const PUBLIC_KATEGORI = ['saran', 'harapan'];
    public const TAHAP = ['masuk', 'draft', 'rilis'];

    private const CODE_ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const SELECT_BASE = 'SELECT a.*, s.nama AS status_nama, s.warna AS status_warna,
            s.kategori_sistem AS status_kategori_sistem, s.urutan AS status_urutan
        FROM aspirations a
        LEFT JOIN status_master s ON s.id = a.status_id';

    public static function submit(array $data): array
    {
        $kategori = (string) ($data['kategori'] ?? '');

        if ($kategori === 'kritik') {
            throw new ApiException('Kategori kritik hanya dipakai internal OSIS.', 422);
        }

        if (!in_array($kategori, self::PUBLIC_KATEGORI, true)) {
            throw new ApiException('Kategori tidak valid.', 422);
        }

        $judul = trim((string) ($data['judul'] ?? ''));
        $isi = trim((string) ($data['isi'] ?? ''));
        $nama = trim((string) ($data['nama'] ?? ''));
        $kelas = trim((string) ($data['kelas'] ?? ''));
        $tampilNama = (int) ($data['tampil_nama'] ?? false) === 1;

        if ($judul === '' || $isi === '') {
            throw new ApiException('Judul dan isi wajib diisi.', 422);
        }

        if ($nama === '') {
            // Anonim berarti tidak ada identitas yang disimpan, termasuk kelas.
            $nama = null;
            $kelas = null;
            $tampilNama = false;
        }

        if ($kelas === '') {
            $kelas = null;
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $kode = self::generateCode();

            try {
                $id = Database::transaction(static function () use ($kategori, $judul, $isi, $nama, $kelas, $tampilNama, $kode): int {
                    $id = Database::insert(
                        'INSERT INTO aspirations (kode, kategori, judul, isi, nama, kelas, tampil_nama, tahap, tampil_publik)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)',
                        [$kode, $kategori, $judul, $isi, $nama, $kelas, $tampilNama ? 1 : 0, 'masuk']
                    );

                    // Pengirim tidak punya akun: user_id null, user_nama salinan tetap ditulis.
                    ActivityLog::record($id, 'created', null, null, null, 'Pengirim');

                    return $id;
                });
            } catch (PDOException $e) {
                if (self::isDuplicate($e)) {
                    continue;
                }

                throw $e;
            }

            return ['id' => $id, 'kode' => $kode];
        }

        throw new ApiException('Gagal membuat kode pelacakan. Coba lagi.', 503);
    }

    public static function findByKode(string $kode): ?array
    {
        // Endpoint lacak bersifat publik: kritik tidak boleh ikut terbaca.
        return Database::first(
            self::SELECT_BASE . " WHERE a.kode = ? AND a.kategori <> 'kritik' AND a.deleted_at IS NULL LIMIT 1",
            [$kode]
        );
    }

    public static function find(int $id): ?array
    {
        return Database::first(
            self::SELECT_BASE . ' WHERE a.id = ? AND a.deleted_at IS NULL LIMIT 1',
            [$id]
        );
    }

    public static function publicList(?string $kategori, int $limit, int $offset): array
    {
        $params = [];
        $where = self::publicWhere($kategori, $params);

        return Database::select(
            self::SELECT_BASE . ' WHERE ' . $where . '
             ORDER BY a.released_at DESC, a.id DESC
             LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset),
            $params
        );
    }

    public static function publicCount(?string $kategori): int
    {
        $params = [];
        $where = self::publicWhere($kategori, $params);

        $row = Database::first('SELECT COUNT(*) AS total FROM aspirations a WHERE ' . $where, $params);

        return (int) ($row['total'] ?? 0);
    }

    public static function publicStats(): array
    {
        $base = "a.tahap = 'rilis' AND a.tampil_publik = 1 AND a.kategori <> 'kritik' AND a.deleted_at IS NULL";

        $summary = Database::first(
            'SELECT COUNT(*) AS terbit,
                    COALESCE(SUM(s.kategori_sistem = \'selesai\'), 0) AS selesai,
                    COALESCE(SUM(s.kategori_sistem = \'berjalan\'), 0) AS masih_diproses,
                    AVG(DATEDIFF(a.released_at, a.created_at)) AS rata_hari
             FROM aspirations a
             LEFT JOIN status_master s ON s.id = a.status_id
             WHERE ' . $base
        ) ?? [];

        $perKategori = Database::select(
            'SELECT a.kategori, COUNT(*) AS jumlah
             FROM aspirations a
             WHERE ' . $base . '
             GROUP BY a.kategori
             ORDER BY a.kategori ASC'
        );

        $perStatus = Database::select(
            'SELECT s.id, s.nama, s.warna, s.urutan, COUNT(*) AS jumlah
             FROM aspirations a
             INNER JOIN status_master s ON s.id = a.status_id
             WHERE ' . $base . '
             GROUP BY s.id, s.nama, s.warna, s.urutan
             ORDER BY s.urutan ASC, s.id ASC'
        );

        return [
            'terbit' => (int) ($summary['terbit'] ?? 0),
            'selesai' => (int) ($summary['selesai'] ?? 0),
            'masih_diproses' => (int) ($summary['masih_diproses'] ?? 0),
            'rata_hari' => $summary['rata_hari'] === null ? null : round((float) $summary['rata_hari'], 1),
            'per_kategori' => $perKategori,
            'per_status' => $perStatus,
        ];
    }

    public static function adminList(array $stages, string $q, ?string $kategori): array
    {
        if ($stages === []) {
            return [];
        }

        $params = $stages;
        $placeholders = implode(', ', array_fill(0, count($stages), '?'));
        $where = 'a.tahap IN (' . $placeholders . ') AND a.deleted_at IS NULL';

        if ($q !== '') {
            $where .= ' AND (a.kode LIKE ? OR a.judul LIKE ? OR a.isi LIKE ? OR a.nama LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        if ($kategori !== null && $kategori !== '') {
            $where .= ' AND a.kategori = ?';
            $params[] = $kategori;
        }

        return Database::select(
            self::SELECT_BASE . ' WHERE ' . $where . ' ORDER BY a.created_at DESC, a.id DESC',
            $params
        );
    }

    public static function countsByStage(array $stages): array
    {
        $counts = ['masuk' => 0, 'draft' => 0, 'rilis' => 0];

        foreach ($stages as $stage) {
            $counts[$stage] = 0;
        }

        if ($stages === []) {
            return $counts;
        }

        $placeholders = implode(', ', array_fill(0, count($stages), '?'));
        $rows = Database::select(
            'SELECT tahap, COUNT(*) AS jumlah
             FROM aspirations
             WHERE tahap IN (' . $placeholders . ') AND deleted_at IS NULL
             GROUP BY tahap',
            $stages
        );

        foreach ($rows as $row) {
            $counts[$row['tahap']] = (int) $row['jumlah'];
        }

        return $counts;
    }

    public static function moveToDraft(int $id, array $user): void
    {
        Database::transaction(static function () use ($id, $user): void {
            Database::execute(
                "UPDATE aspirations SET tahap = 'draft', drafted_at = NOW() WHERE id = ? AND tahap = 'masuk'",
                [$id]
            );

            ActivityLog::record($id, 'to_draft', $user, 'masuk', 'draft');
        });
    }

    public static function release(int $id, int $statusId, string $statusName, array $user): void
    {
        Database::transaction(static function () use ($id, $statusId, $statusName, $user): void {
            Database::execute(
                "UPDATE aspirations
                 SET tahap = 'rilis', status_id = ?, released_at = NOW(), tampil_publik = 1
                 WHERE id = ? AND tahap = 'draft'",
                [$statusId, $id]
            );

            ActivityLog::record($id, 'release', $user, 'draft', 'rilis · ' . $statusName);
        });
    }

    public static function changeStatus(int $id, int $statusId, ?string $oldName, string $newName, array $user): void
    {
        Database::transaction(static function () use ($id, $statusId, $oldName, $newName, $user): void {
            Database::execute('UPDATE aspirations SET status_id = ? WHERE id = ?', [$statusId, $id]);
            ActivityLog::record($id, 'status', $user, $oldName, $newName);
        });
    }

    public static function setVisibility(int $id, bool $visible, array $user): void
    {
        Database::transaction(static function () use ($id, $visible, $user): void {
            Database::execute('UPDATE aspirations SET tampil_publik = ? WHERE id = ?', [$visible ? 1 : 0, $id]);
            ActivityLog::record($id, 'visibility', $user, $visible ? '0' : '1', $visible ? '1' : '0');
        });
    }

    public static function updateNotes(
        int $id,
        bool $publicProvided,
        ?string $publicNote,
        bool $internalProvided,
        ?string $internalNote,
        array $user
    ): void {
        $sets = [];
        $params = [];

        if ($publicProvided) {
            $sets[] = 'catatan_publik = ?';
            $params[] = $publicNote;
        }

        if ($internalProvided) {
            $sets[] = 'catatan_internal = ?';
            $params[] = $internalNote;
        }

        if ($sets === []) {
            return;
        }

        $params[] = $id;

        Database::transaction(static function () use ($sets, $params, $id, $user): void {
            Database::execute('UPDATE aspirations SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
            ActivityLog::record($id, 'notes', $user, null, null);
        });
    }

    public static function deleteItem(int $id, array $user): void
    {
        $row = self::find($id);

        if ($row === null) {
            throw new ApiException('Aspirasi tidak ditemukan.', 404);
        }

        Database::transaction(static function () use ($id, $row, $user): void {
            // Log ditulis sebelum baris hilang; aspiration_logs tidak punya foreign key.
            ActivityLog::record($id, 'delete', $user, (string) $row['tahap'], null);
            Database::execute('DELETE FROM aspirations WHERE id = ?', [$id]);
        });
    }

    public static function trashAllInStage(string $tahap, array $user): int
    {
        if (!in_array($tahap, ['masuk', 'draft'], true)) {
            throw new ApiException('Hapus semua hanya tersedia untuk tahap masuk atau draft.', 422);
        }

        return Database::transaction(static function () use ($tahap, $user): int {
            $ids = array_map(
                'intval',
                array_column(
                    Database::select('SELECT id FROM aspirations WHERE tahap = ? AND deleted_at IS NULL', [$tahap]),
                    'id'
                )
            );

            if ($ids === []) {
                return 0;
            }

            // Log dan hapus memakai daftar id yang sama supaya tidak ada baris terhapus tanpa log.
            foreach ($ids as $id) {
                ActivityLog::record($id, 'delete', $user, $tahap, null);
            }

            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            Database::execute('DELETE FROM aspirations WHERE id IN (' . $placeholders . ')', $ids);

            return count($ids);
        });
    }

    public static function generateCode(): string
    {
        $bytes = random_bytes(5);
        $bits = '';

        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $chars = '';

        for ($i = 0; $i < 8; $i++) {
            $index = bindec(substr($bits, $i * 5, 5));
            $chars .= self::CODE_ALPHABET[$index];
        }

        return 'SV-' . substr($chars, 0, 4) . '-' . substr($chars, 4, 4);
    }

    private static function publicWhere(?string $kategori, array &$params): string
    {
        $where = "a.tahap = 'rilis' AND a.tampil_publik = 1 AND a.kategori <> 'kritik' AND a.deleted_at IS NULL";

        if ($kategori !== null && $kategori !== '') {
            if (!in_array($kategori, self::PUBLIC_KATEGORI, true)) {
                // Nilai di luar kategori publik tidak boleh membuka data kritik.
                $where .= ' AND 1 = 0';
            } else {
                $where .= ' AND a.kategori = ?';
                $params[] = $kategori;
            }
        }

        return $where;
    }

    private static function isDuplicate(PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === 1062
            || str_contains($e->getMessage(), 'Duplicate entry');
    }
}
