<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function string(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) ($_POST[$key] ?? $default);
    }

    public static function boolean(string $key): bool
    {
        return isset($_POST[$key]) && in_array($_POST[$key], ['1', 'on', 'true', true], true);
    }

    public static function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    public static function json(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '[]', true);

        return is_array($data) ? $data : [];
    }

    public static function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
