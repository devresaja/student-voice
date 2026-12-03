<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/Support/Env.php';
require BASE_PATH . '/src/Support/helpers.php';

App\Support\Env::load(BASE_PATH . '/.env');

// Hosting gratis tidak mengizinkan berkas di atas docroot, jadi di sana
// konfigurasi ikut docroot sebagai config.php yang mengembalikan array.
$configFile = BASE_PATH . '/config.php';

if (is_file($configFile)) {
    $config = require $configFile;

    if (is_array($config)) {
        App\Support\Env::set($config);
    }
}

// Aplikasi jalan di akar domain (landing) atau subfolder (/admin, /api).
// Diturunkan dari lokasi front controller supaya tidak perlu diatur manual.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));

define('BASE_URL', in_array($scriptDir, ['/', '.', ''], true) ? '' : rtrim($scriptDir, '/'));

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Jakarta'));

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }

    $path = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';

    if (is_file($path)) {
        require $path;
    }
});

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => filter_var(env('SESSION_SECURE', false), FILTER_VALIDATE_BOOLEAN),
    ]);
    session_name('sv_session');
    session_start();
}

if (env('APP_DEBUG', 'false') === 'true') {
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
    ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
}

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}
