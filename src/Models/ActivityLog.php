<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ActivityLog
{
    public static function record(
        int $aspirationId,
        string $aksi,
        ?array $user,
        ?string $nilaiLama = null,
        ?string $nilaiBaru = null,
        string $actorName = 'Sistem'
    ): void {
        Database::execute(
            'INSERT INTO aspiration_logs (aspiration_id, aksi, nilai_lama, nilai_baru, user_id, user_nama)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $aspirationId,
                $aksi,
                $nilaiLama,
                $nilaiBaru,
                $user['id'] ?? null,
                $user['nama'] ?? $actorName,
            ]
        );
    }

    public static function forAspiration(int $aspirationId): array
    {
        return Database::select(
            'SELECT aksi, nilai_lama, nilai_baru, user_id, user_nama, created_at
             FROM aspiration_logs
             WHERE aspiration_id = ?
             ORDER BY created_at ASC, id ASC',
            [$aspirationId]
        );
    }

    public static function publicHistory(int $aspirationId): array
    {
        return Database::select(
            'SELECT aksi, nilai_lama, nilai_baru, created_at
             FROM aspiration_logs
             WHERE aspiration_id = ?
             ORDER BY created_at ASC, id ASC',
            [$aspirationId]
        );
    }

    /**
     * @param array<int, int> $aspirationIds
     * @return array<int, array<int, array>>
     */
    public static function forItems(array $aspirationIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $aspirationIds)));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $rows = Database::select(
            'SELECT aspiration_id, aksi, nilai_lama, nilai_baru, user_id, user_nama, created_at
             FROM aspiration_logs
             WHERE aspiration_id IN (' . $placeholders . ')
             ORDER BY created_at ASC, id ASC',
            $ids
        );

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row['aspiration_id']][] = $row;
        }

        return $grouped;
    }
}