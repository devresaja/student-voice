<?php

declare(strict_types=1);

namespace App\Core;

final class Json
{
    /** @var callable|null */
    private static $interceptor = null;

    /**
     * Dipakai pemanggilan API in-process: alih-alih mengirim respons lalu
     * exit, respons diserahkan ke pemanggil.
     */
    public static function intercept(?callable $interceptor): void
    {
        self::$interceptor = $interceptor;
    }

    public static function send(mixed $data, int $status = 200): void
    {
        if (self::$interceptor !== null) {
            (self::$interceptor)($data, $status);

            return;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function ok(mixed $data = null): void
    {
        self::send(['ok' => true, 'data' => $data]);
    }

    public static function error(string $message, int $status = 400, array $extra = []): void
    {
        self::send(['ok' => false, 'error' => $message] + $extra, $status);
    }
}
