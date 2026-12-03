<?php

declare(strict_types=1);

/**
 * Meniru .htaccess supaya paket di build/htdocs bisa dites tanpa Apache:
 *
 *     php -S 127.0.0.1:8010 tools/serve-build.php
 */

$docroot = dirname(__DIR__) . '/build/htdocs';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

$file = $docroot . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

$segment = explode('/', trim($uri, '/'))[0] ?? '';

if (in_array($segment, ['admin', 'api'], true)) {
    $entry = $docroot . '/' . $segment . '/index.php';
    $_SERVER['SCRIPT_NAME'] = '/' . $segment . '/index.php';

    require $entry;

    return true;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';

require $docroot . '/index.php';

return true;
