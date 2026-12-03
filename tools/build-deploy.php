<?php

declare(strict_types=1);

/**
 * Menyusun paket deploy:
 *
 *     php tools/build-deploy.php
 *
 * Hasilnya di build/:
 *   htdocs/          isi yang diunggah ke htdocs hosting
 *   database/        setup.sql untuk phpMyAdmin
 *   PANDUAN-DEPLOY.md
 */

$root = dirname(__DIR__);
$build = $root . '/build';
$out = $build . '/htdocs';

function copyTree(string $from, string $to): void
{
    if (!is_dir($from)) {
        throw new RuntimeException("Folder sumber tidak ada: {$from}");
    }

    if (!is_dir($to) && !mkdir($to, 0775, true) && !is_dir($to)) {
        throw new RuntimeException("Gagal membuat folder: {$to}");
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($items as $item) {
        $target = $to . '/' . $items->getSubPathname();

        if ($item->isDir()) {
            if (!is_dir($target)) {
                mkdir($target, 0775, true);
            }

            continue;
        }

        copy($item->getPathname(), $target);
    }
}

function wipe(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($dir);
}

/** @return array<string, string> */
function readEnvFile(string $path): array
{
    $values = [];

    if (!is_file($path)) {
        return $values;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);

        if (strlen($value) > 1 && ($value[0] === '"' || $value[0] === "'")) {
            $value = substr($value, 1, -1);
        }

        $values[trim($key)] = $value;
    }

    return $values;
}

wipe($build);
mkdir($out, 0775, true);

copyTree($root . '/landing', $out);
copyTree($root . '/admin', $out . '/admin');
copyTree($root . '/api', $out . '/api');
copyTree($root . '/src', $out . '/src');

mkdir($out . '/storage/logs', 0775, true);
file_put_contents($out . '/storage/logs/.htaccess', "Require all denied\n");
file_put_contents($out . '/storage/logs/.gitkeep', '');

$env = readEnvFile($root . '/.env');
$local = in_array('--local', $argv ?? [], true);
$appUrl = $env['APP_URL'] ?? '';

if (!$local && ($appUrl === '' || str_contains($appUrl, '127.0.0.1') || str_contains($appUrl, 'localhost'))) {
    $appUrl = 'https://ganti-dengan-domain.infinityfreeapp.com';
}

$config = [
    'APP_NAME' => $env['APP_NAME'] ?? 'Student Voice',
    'APP_ENV' => $local ? 'local' : 'production',
    'APP_DEBUG' => $local ? 'true' : 'false',
    'APP_TIMEZONE' => $env['APP_TIMEZONE'] ?? 'Asia/Jakarta',
    'APP_URL' => $appUrl,

    'DB_HOST' => $env['DB_HOST'] ?? 'sql000.infinityfree.com',
    'DB_PORT' => $env['DB_PORT'] ?? '3306',
    'DB_NAME' => $env['DB_NAME'] ?? 'if0_00000000_student_voice',
    'DB_USER' => $env['DB_USER'] ?? 'if0_00000000',
    'DB_PASS' => $env['DB_PASS'] ?? '',
    'DB_CHARSET' => $env['DB_CHARSET'] ?? 'utf8mb4',

    'SESSION_SECURE' => $local ? 'false' : 'true',

    // Hosting gratis menolak permintaan keluar dari server.
    'API_MODE' => 'local',
];

$lines = ["<?php", '', 'declare(strict_types=1);', '', '// Konfigurasi produksi. Berkas .env tidak ikut diunggah.', '', 'return ['];

foreach ($config as $key => $value) {
    $lines[] = "    '" . $key . "' => '" . str_replace("'", "\\'", (string) $value) . "',";
}

$lines[] = '];';
$lines[] = '';

file_put_contents($out . '/config.php', implode("\n", $lines));

// Satu berkas impor: aman dijalankan dua kali, jadi tidak bingung
// kalau tombol import sempat ditekan lagi.
$schema = (string) file_get_contents($root . '/database/schema.sql');
$seed = (string) file_get_contents($root . '/database/seed.sql');

$schema = (string) preg_replace('/^CREATE TABLE /m', 'CREATE TABLE IF NOT EXISTS ', $schema);
$seed = (string) preg_replace('/^INSERT INTO /m', 'INSERT IGNORE INTO ', $seed);

$setup = implode("\n", [
    '-- Student Voice - setup database',
    '--',
    '-- Cara pakai:',
    '--   1. Buka phpMyAdmin, pilih database yang sudah dibuat hosting.',
    '--   2. Tab Import, pilih berkas ini, lalu Go.',
    '--',
    '-- Aman diimpor ulang: tabel tidak dibuat dua kali dan data tidak',
    '-- menjadi ganda. Akun bawaan: ketua.osis / wakil.osis / admin.osis,',
    '-- semuanya berpassword admin123. Ganti setelah bisa masuk.',
    '',
    $schema,
    '',
    $seed,
    '',
]);

mkdir($build . '/database', 0775, true);
file_put_contents($build . '/database/setup.sql', $setup);

copy($root . '/PANDUAN-DEPLOY.md', $build . '/PANDUAN-DEPLOY.md');

$bytes = 0;

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($out, FilesystemIterator::SKIP_DOTS)) as $file) {
    $bytes += $file->getSize();
}

printf("Paket siap: %s\n", $build);
printf("Berkas    : %d\n", iterator_count(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($out, FilesystemIterator::SKIP_DOTS))));
printf("Ukuran    : %.1f KB\n", $bytes / 1024);
printf("\nSebelum unggah, sesuaikan DB_HOST / DB_NAME / DB_USER / DB_PASS\n");
printf("dan APP_URL di %s/config.php\n", $out);
printf("\nImport %s/database/setup.sql sekali di phpMyAdmin.\n", $build);
