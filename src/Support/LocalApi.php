<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Auth;
use App\Core\Json;
use App\Core\Request;

/**
 * Hosting gratis menolak permintaan keluar dari server, jadi admin tidak
 * bisa memanggil API lewat HTTP. Mode ini menjalankan router API di proses
 * yang sama: hasilnya identik, tanpa soket dan tanpa sesi terpisah.
 */
final class LocalApi
{
    private static bool $active = false;

    /** @var array{status:int, data:mixed}|null */
    private static ?array $last = null;

    public static function enabled(): bool
    {
        return strtolower((string) env('API_MODE', 'http')) === 'local';
    }

    public static function active(): bool
    {
        return self::$active;
    }

    public static function capture(mixed $data, int $status): void
    {
        self::$last = ['status' => $status, 'data' => $data];

        throw new LocalApiHalt();
    }

    public static function call(string $method, string $path, ?array $body = null): array
    {
        $savedMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $savedUri = $_SERVER['REQUEST_URI'] ?? null;
        $savedType = $_SERVER['CONTENT_TYPE'] ?? null;
        $savedGet = $_GET;
        $savedPost = $_POST;

        $parts = parse_url($path);
        $query = [];

        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $path;
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_GET = $query;
        $_POST = [];

        Request::setJsonBody($body ?? []);
        Json::intercept([self::class, 'capture']);

        self::$active = true;
        self::$last = null;

        $level = ob_get_level();
        ob_start();

        try {
            $router = require BASE_PATH . '/api/handler.php';
            $router->dispatch();
        } catch (LocalApiHalt) {
            // Respons sudah ditangkap.
        } catch (\Throwable $e) {
            error_log('[local-api] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

            self::$last ??= [
                'status' => 500,
                'data' => ['ok' => false, 'error' => env('APP_DEBUG', 'false') === 'true'
                    ? $e->getMessage()
                    : 'Terjadi kesalahan di server.'],
            ];
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            self::$active = false;
            Json::intercept(null);
            Request::setJsonBody(null);
            $_GET = $savedGet;
            $_POST = $savedPost;

            // Handler penolakan milik API tidak boleh menular ke panel,
            // yang memakai exit('Akses ditolak.') biasa.
            Auth::onDenied(null);

            if ($savedMethod !== null) {
                $_SERVER['REQUEST_METHOD'] = $savedMethod;
            }

            if ($savedUri !== null) {
                $_SERVER['REQUEST_URI'] = $savedUri;
            }

            if ($savedType !== null) {
                $_SERVER['CONTENT_TYPE'] = $savedType;
            }
        }

        $status = self::$last['status'] ?? 0;
        $data = self::$last['data'] ?? null;

        if (!is_array($data)) {
            return ['ok' => false, 'status' => $status, 'error' => 'API tidak merespons.'];
        }

        $data['status'] = $status;

        return $data;
    }
}
