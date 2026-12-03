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
        $path = '/' . ltrim($path, '/');

        if ($query !== []) {
            $path .= '?' . http_build_query($query);
        }

        if (LocalApi::enabled()) {
            return LocalApi::call('GET', '/v1' . $path);
        }

        return self::request('GET', self::base() . $path);
    }

    public static function post(string $path, array $body = []): array
    {
        $path = '/' . ltrim($path, '/');

        if (LocalApi::enabled()) {
            return LocalApi::call('POST', '/v1' . $path, $body);
        }

        return self::request('POST', self::base() . $path, $body);
    }

    private static function request(string $method, string $url, ?array $body = null): array
    {
        $sessionActive = session_status() === PHP_SESSION_ACTIVE;
        $sessionName = session_name();
        $sessionId = session_id();

        // API memakai session file yang sama. Kalau lock PHP masih dipegang,
        // panggilan ini menunggu API yang justru menunggu lock tersebut.
        if ($sessionActive) {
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
            CURLOPT_COOKIE => $sessionName . '=' . $sessionId,
            CURLOPT_TIMEOUT => 10,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($sessionActive && session_status() !== PHP_SESSION_ACTIVE) {
            session_id($sessionId);
            session_start();
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($decoded)) {
            return ['ok' => false, 'status' => $status, 'error' => 'API tidak merespons.'];
        }

        $decoded['status'] = $status;

        return $decoded;
    }
}
