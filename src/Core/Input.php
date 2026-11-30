<?php

declare(strict_types=1);

namespace App\Core;

final class Input
{
    public static function has(array $data, string $key): bool
    {
        return array_key_exists($key, $data);
    }

    public static function string(array $data, string $key): ?string
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        if (!is_scalar($data[$key])) {
            throw new ApiException('Nilai ' . $key . ' tidak valid.', 422);
        }

        return trim((string) $data[$key]);
    }

    public static function requiredString(array $data, string $key, string $label, int $max = 0): string
    {
        $value = self::string($data, $key);

        if ($value === null || $value === '') {
            throw new ApiException($label . ' wajib diisi.', 422);
        }

        self::assertLength($value, $label, $max);

        return $value;
    }

    public static function optionalString(array $data, string $key, int $max = 0): ?string
    {
        $value = self::string($data, $key);

        if ($value === null || $value === '') {
            return null;
        }

        self::assertLength($value, $key, $max);

        return $value;
    }

    public static function integer(array $data, string $key): ?int
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return null;
        }

        if (is_int($data[$key])) {
            return $data[$key];
        }

        if (!is_scalar($data[$key]) || !preg_match('/^-?\d+$/', (string) $data[$key])) {
            throw new ApiException('Nilai ' . $key . ' harus berupa angka.', 422);
        }

        return (int) $data[$key];
    }

    public static function requiredInteger(array $data, string $key, string $label): int
    {
        $value = self::integer($data, $key);

        if ($value === null) {
            throw new ApiException($label . ' wajib diisi.', 422);
        }

        return $value;
    }

    public static function boolean(array $data, string $key, ?bool $default = null): ?bool
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return $default;
        }

        $value = $data[$key];

        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, [1, '1', 'true', 'on', 'ya'], true)) {
            return true;
        }

        if (in_array($value, [0, '0', 'false', 'off', 'tidak', ''], true)) {
            return false;
        }

        throw new ApiException('Nilai ' . $key . ' harus berupa boolean.', 422);
    }

    public static function stringList(array $data, string $key): ?array
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        if (!is_array($data[$key]) || !array_is_list($data[$key])) {
            throw new ApiException('Nilai ' . $key . ' harus berupa daftar.', 422);
        }

        $result = [];

        foreach ($data[$key] as $item) {
            if (!is_string($item)) {
                throw new ApiException('Nilai ' . $key . ' harus berisi teks.', 422);
            }

            $result[] = $item;
        }

        return array_values(array_unique($result));
    }

    private static function assertLength(string $value, string $label, int $max): void
    {
        if ($max > 0 && self::length($value) > $max) {
            throw new ApiException($label . ' maksimal ' . $max . ' karakter.', 422);
        }
    }

    private static function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }
}
