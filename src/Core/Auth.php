<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 60;

    private static ?array $user = null;

    /** @var callable|null */
    private static $deniedHandler = null;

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

    /**
     * @return string 'ok' | 'invalid' | 'locked'
     */
    public static function attempt(string $username, string $password): string
    {
        $user = Database::first(
            'SELECT id, password_hash, aktif, failed_attempts, locked_until FROM users WHERE username = ?',
            [$username]
        );

        if ($user === null || (int) $user['aktif'] !== 1) {
            return 'invalid';
        }

        if ($user['locked_until'] !== null && strtotime((string) $user['locked_until']) > time()) {
            return 'locked';
        }

        if (!password_verify($password, $user['password_hash'])) {
            self::registerFailure($user);

            return 'invalid';
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = null;

        Database::execute(
            'UPDATE users SET last_login_at = NOW(), failed_attempts = 0, locked_until = NULL WHERE id = ?',
            [$user['id']]
        );

        return 'ok';
    }

    private static function registerFailure(array $user): void
    {
        $attempts = (int) $user['failed_attempts'] + 1;

        if ($attempts >= self::MAX_ATTEMPTS) {
            Database::execute(
                'UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?',
                [self::LOCK_MINUTES, $user['id']]
            );

            return;
        }

        Database::execute('UPDATE users SET failed_attempts = ? WHERE id = ?', [$attempts, $user['id']]);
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

    public static function onDenied(?callable $handler): void
    {
        self::$deniedHandler = $handler;
    }

    public static function require(string $permission): void
    {
        if (self::can($permission)) {
            return;
        }

        self::deny($permission);
    }

    public static function requireAny(string ...$permissions): void
    {
        foreach ($permissions as $permission) {
            if (self::can($permission)) {
                return;
            }
        }

        self::deny(implode(' / ', $permissions));
    }

    private static function deny(string $permission): void
    {
        if (self::$deniedHandler !== null) {
            (self::$deniedHandler)($permission);
        }

        http_response_code(403);
        exit('Akses ditolak.');
    }

    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();

        return $user !== null && in_array((string) $user['label_role'], $roles, true);
    }

    public static function requireRole(string ...$roles): void
    {
        if (self::hasRole(...$roles)) {
            return;
        }

        if (self::$deniedHandler !== null) {
            (self::$deniedHandler)('role');
        }

        http_response_code(403);
        exit('Akses ditolak.');
    }
}
