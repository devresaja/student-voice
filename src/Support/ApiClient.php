<?php

declare(strict_types=1);

namespace App\Support;

final class ApiClient
{
    private static ?string $base = null;

    private static function base(): string
    {
        return self::$base ??= rtrim((string) env('API_BASE_URL', 'http://localhost:8002/v1'), '/');
    }

    public static function get(string $path, array $query = []): array
    {
        $url = self::base() . '/' . ltrim($path, '/');

        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        return self::request('GET', $url);
    }

    public static function post(string $path, array $body = []): array
    {
        return self::request('POST', self::base() . '/' . ltrim($path, '/'), $body);
    }

    private static function request(string $method, string $url, ?array $body = null): array
    {
        $sessionId = session_id();

        // Lepas kunci sesi supaya API bisa membuka sesi yang sama tanpa menunggu.
        if ($sessionId !== '') {
            session_write_close();
        }

        $ch = curl_init($url);

        $headers = ['Accept: application/json'];

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_COOKIE => session_name() . '=' . session_id(),
            CURLOPT_TIMEOUT => 10,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if ($sessionId !== '') {
            session_start();
        }

        if (!is_array($decoded)) {
            return ['ok' => false, 'status' => $status, 'error' => 'API tidak merespons.'];
        }

        $decoded['status'] = $status;

        return $decoded;
    }
}
