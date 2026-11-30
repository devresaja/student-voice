<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public const PERMISSIONS = [
        'lihat.masuk',
        'lihat.draft',
        'lihat.rilis',
        'pindah.draft',
        'pindah.rilis',
        'hapus.item',
        'hapus.semua',
        'ubah.status',
        'toggle.publik',
        'catatan.internal',
        'kelola.user',
        'lihat.user',
        'kelola.master',
    ];

    private const SELECT_BASE = 'SELECT id, nama, username, label_role, aktif, last_login_at, created_at, updated_at
        FROM users';

    public static function all(): array
    {
        $users = Database::select(self::SELECT_BASE . ' ORDER BY nama ASC, id ASC');
        $permissions = self::permissionsForUsers(array_column($users, 'id'));

        foreach ($users as &$user) {
            $user['permissions'] = $permissions[(int) $user['id']] ?? [];
        }

        return $users;
    }

    public static function find(int $id): ?array
    {
        $user = Database::first(self::SELECT_BASE . ' WHERE id = ? LIMIT 1', [$id]);

        if ($user === null) {
            return null;
        }

        $user['permissions'] = self::permissions($id);

        return $user;
    }

    public static function permissions(int $userId): array
    {
        return array_column(
            Database::select('SELECT permission FROM user_permissions WHERE user_id = ? ORDER BY permission ASC', [$userId]),
            'permission'
        );
    }

    public static function hasPermission(int $userId, string $permission): bool
    {
        return Database::first(
            'SELECT 1 AS found FROM user_permissions WHERE user_id = ? AND permission = ? LIMIT 1',
            [$userId, $permission]
        ) !== null;
    }

    public static function usernameExists(string $username, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 AS found FROM users WHERE username = ?';
        $params = [$username];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return Database::first($sql . ' LIMIT 1', $params) !== null;
    }

    public static function countActiveWithPermission(string $permission, ?int $exceptUserId = null): int
    {
        $sql = 'SELECT COUNT(*) AS total
            FROM users u
            INNER JOIN user_permissions p ON p.user_id = u.id
            WHERE u.aktif = 1 AND p.permission = ?';
        $params = [$permission];

        if ($exceptUserId !== null) {
            $sql .= ' AND u.id <> ?';
            $params[] = $exceptUserId;
        }

        $row = Database::first($sql, $params);

        return (int) ($row['total'] ?? 0);
    }

    public static function create(array $fields, array $permissions): int
    {
        return Database::transaction(static function () use ($fields, $permissions): int {
            $id = Database::insert(
                'INSERT INTO users (nama, username, password_hash, label_role, aktif)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    $fields['nama'],
                    $fields['username'],
                    $fields['password_hash'],
                    $fields['label_role'],
                    $fields['aktif'] ? 1 : 0,
                ]
            );

            self::replacePermissions($id, $permissions);

            return $id;
        });
    }

    public static function update(int $id, array $fields, ?array $permissions): void
    {
        Database::transaction(static function () use ($id, $fields, $permissions): void {
            $sets = [];
            $params = [];

            foreach (['nama', 'username', 'password_hash', 'label_role'] as $column) {
                if (array_key_exists($column, $fields)) {
                    $sets[] = $column . ' = ?';
                    $params[] = $fields[$column];
                }
            }

            if (array_key_exists('aktif', $fields)) {
                $sets[] = 'aktif = ?';
                $params[] = $fields['aktif'] ? 1 : 0;
            }

            if ($sets !== []) {
                $params[] = $id;
                Database::execute('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
            }

            if ($permissions !== null) {
                self::replacePermissions($id, $permissions);
            }
        });
    }

    /**
     * @param array<int, int|string> $ids
     * @return array<int, array<int, string>>
     */
    private static function permissionsForUsers(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $rows = Database::select(
            'SELECT user_id, permission FROM user_permissions
             WHERE user_id IN (' . $placeholders . ')
             ORDER BY permission ASC',
            $ids
        );

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row['user_id']][] = $row['permission'];
        }

        return $grouped;
    }

    private static function replacePermissions(int $userId, array $permissions): void
    {
        Database::execute('DELETE FROM user_permissions WHERE user_id = ?', [$userId]);

        foreach (array_values(array_unique($permissions)) as $permission) {
            Database::execute(
                'INSERT INTO user_permissions (user_id, permission) VALUES (?, ?)',
                [$userId, $permission]
            );
        }
    }
}
