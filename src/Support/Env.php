<?php

declare(strict_types=1);

namespace App\Support;

final class Env
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if (strlen($value) > 1 && ($value[0] === '"' || $value[0] === "'")) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }

    /**
     * Isi environment dari array, dipakai config.php di hosting
     * yang tidak boleh menyimpan .env di dalam docroot.
     */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (!is_string($key) || $key === '' || $value === null || $value === '') {
                continue;
            }

            $value = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;

            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}
