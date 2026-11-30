<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;

    /** @var callable|null */
    private static $deniedHandler = null;

    public static function onDenied(?callable $handler): void
    {
        self::$deniedHandler = $handler;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $id = $_SESSION['user_id'] ?? null;

        if ($id === null) {
            return null;
        }

        $user = Database::first(
            'SELECT id, nama, username, label_role, aktif FROM users WHERE id = ?',
            [$id]
        );

        if ($user === null || (int) $user['aktif'] !== 1) {
            self::logout();

            return null;
        }

        $user['permissions'] = array_column(
            Database::select('SELECT permission FROM user_permissions WHERE user_id = ?', [$id]),
            'permission'
        );

        self::$user = $user;

        return $user;
    }

    public static function attempt(string $username, string $password): bool
    {
        $user = Database::first(
            'SELECT id, password_hash, aktif FROM users WHERE username = ?',
            [$username]
        );

        if ($user === null || (int) $user['aktif'] !== 1) {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = null;

        Database::execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);

        return true;
    }

    public static function logout(): void
    {
        self::$user = null;
        unset($_SESSION['user_id']);
    }

    public static function can(string $permission): bool
    {
        $user = self::user();

        return $user !== null && in_array($permission, $user['permissions'], true);
    }

    public static function require(string $permission): void
    {
        if (self::can($permission)) {
            return;
        }

        if (self::$deniedHandler !== null) {
            (self::$deniedHandler)($permission);
        }

        http_response_code(403);
        exit('Akses ditolak.');
    }
}
