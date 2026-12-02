<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class StatusMaster
{
    public const KATEGORI_SISTEM = ['berjalan', 'selesai', 'ditunda', 'dihentikan'];

    public const SISTEM_DIKIRIM = 'Dikirim';
    public const SISTEM_DITERIMA = 'Diterima';

    private const SELECT = 'SELECT id, nama, warna, kategori_sistem, urutan, aktif, sistem, created_at FROM status_master';

    public static function all(bool $activeOnly = false): array
    {
        $sql = self::SELECT;

        if ($activeOnly) {
            $sql .= ' WHERE aktif = 1';
        }

        return Database::select($sql . ' ORDER BY sistem DESC, urutan ASC, id ASC');
    }

    public static function find(int $id): ?array
    {
        return Database::first(self::SELECT . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public static function idByName(string $nama): ?int
    {
        $row = Database::first('SELECT id FROM status_master WHERE LOWER(nama) = ? LIMIT 1', [mb_strtolower($nama)]);

        return $row === null ? null : (int) $row['id'];
    }

    public static function existsActive(int $id): bool
    {
        return Database::first(
            'SELECT 1 AS found FROM status_master WHERE id = ? AND aktif = 1 LIMIT 1',
            [$id]
        ) !== null;
    }

    public static function nameExists(string $nama, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 AS found FROM status_master WHERE LOWER(nama) = ?';
        $params = [mb_strtolower($nama)];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return Database::first($sql . ' LIMIT 1', $params) !== null;
    }

    public static function create(array $fields): int
    {
        return Database::insert(
            'INSERT INTO status_master (nama, warna, kategori_sistem, urutan, aktif, sistem)
             VALUES (?, ?, ?, 0, ?, 0)',
            [
                $fields['nama'],
                $fields['warna'],
                self::deriveKategori((string) $fields['nama']),
                $fields['aktif'] ? 1 : 0,
            ]
        );
    }

    public static function update(int $id, array $fields): void
    {
        $sets = [];
        $params = [];

        foreach (['nama', 'warna'] as $column) {
            if (array_key_exists($column, $fields)) {
                $sets[] = $column . ' = ?';
                $params[] = $fields[$column];
            }
        }

        if (array_key_exists('nama', $fields)) {
            $sets[] = 'kategori_sistem = ?';
            $params[] = self::deriveKategori((string) $fields['nama']);
        }

        if (array_key_exists('aktif', $fields)) {
            $sets[] = 'aktif = ?';
            $params[] = $fields['aktif'] ? 1 : 0;
        }

        if ($sets === []) {
            return;
        }

        $params[] = $id;
        Database::execute('UPDATE status_master SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    /**
     * Kategori dipakai hitungan transparansi. Diturunkan dari nama supaya
     * admin tidak perlu memilih apa pun.
     */
    private static function deriveKategori(string $nama): string
    {
        $nama = mb_strtolower($nama);

        if (str_contains($nama, 'selesai')) {
            return 'selesai';
        }

        if (str_contains($nama, 'tunda')) {
            return 'ditunda';
        }

        if (str_contains($nama, 'henti') || str_contains($nama, 'batal')) {
            return 'dihentikan';
        }

        return 'berjalan';
    }
}
