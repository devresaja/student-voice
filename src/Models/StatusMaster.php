<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class StatusMaster
{
    public const KATEGORI_SISTEM = ['berjalan', 'selesai', 'ditunda', 'dihentikan'];

    public static function all(bool $activeOnly = false): array
    {
        $sql = 'SELECT id, nama, warna, kategori_sistem, urutan, aktif, created_at FROM status_master';

        if ($activeOnly) {
            $sql .= ' WHERE aktif = 1';
        }

        return Database::select($sql . ' ORDER BY urutan ASC, id ASC');
    }

    public static function find(int $id): ?array
    {
        return Database::first(
            'SELECT id, nama, warna, kategori_sistem, urutan, aktif, created_at FROM status_master WHERE id = ? LIMIT 1',
            [$id]
        );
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
        $sql = 'SELECT 1 AS found FROM status_master WHERE nama = ?';
        $params = [$nama];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return Database::first($sql . ' LIMIT 1', $params) !== null;
    }

    public static function create(array $fields): int
    {
        return Database::insert(
            'INSERT INTO status_master (nama, warna, kategori_sistem, urutan, aktif)
             VALUES (?, ?, ?, ?, ?)',
            [
                $fields['nama'],
                $fields['warna'],
                $fields['kategori_sistem'],
                $fields['urutan'],
                $fields['aktif'] ? 1 : 0,
            ]
        );
    }

    public static function update(int $id, array $fields): void
    {
        $sets = [];
        $params = [];

        foreach (['nama', 'warna', 'kategori_sistem', 'urutan'] as $column) {
            if (array_key_exists($column, $fields)) {
                $sets[] = $column . ' = ?';
                $params[] = $fields[$column];
            }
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
}
