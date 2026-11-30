<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function verify(): void
    {
        $token = $_POST['_token'] ?? '';
        $expected = $_SESSION['_csrf'] ?? '';

        if ($expected === '' || !is_string($token) || $token === '' || !hash_equals($expected, $token)) {
            http_response_code(419);
            exit('Sesi kedaluwarsa. Muat ulang halaman.');
        }
    }
}
