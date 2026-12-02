<?php

declare(strict_types=1);

/**
 * @var string $content
 * @var array|null $user
 * @var string $active
 * @var string|null $apiError
 */
$user = $user ?? null;
$active = $active ?? '';
$apiError = $apiError ?? null;
$flashOk = flash('ok');
$flashError = flash('error');

$menu = [];

if (can('lihat.masuk')) {
    $menu['masuk'] = ['Masuk', '/masuk'];
}

if (can('lihat.draft')) {
    $menu['draft'] = ['Draft', '/draft'];
}

if (can('lihat.rilis')) {
    $menu['rilis'] = ['Rilis', '/rilis'];
}

$aside = [];

if (has_role('Ketua', 'Wakil')) {
    $aside['pengguna'] = ['Pengguna', '/pengguna'];
}

if (can('kelola.master') || can('ubah.status')) {
    $aside['master'] = ['Master Status', '/master'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Panel Admin') ?> — Student Voice</title>
    <link rel="icon" href="/assets/favicon.ico" sizes="any">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/admin.css">
</head>
<body class="admin">
<a class="skip-link" href="#konten">LEWATI KE KONTEN</a>

<header class="topbar">
    <a class="topbar-brand" href="/">
        <span class="brand-mark"></span>
        <span class="brand-name">STUDENT VOICE</span>
        <span class="brand-meta">PANEL PENGELOLA</span>
    </a>
    <details class="panel-menu">
        <summary>MENU</summary>
        <nav aria-label="Navigasi panel">
            <a href="/" class="<?= $active === 'dashboard' ? 'is-active' : '' ?>">Ringkasan</a>
            <?php foreach ($menu as $key => [$label, $href]): ?>
                <a href="<?= e($href) ?>" class="<?= $active === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php foreach ($aside as $key => [$label, $href]): ?>
                <a href="<?= e($href) ?>" class="<?= $active === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <form method="post" action="/logout" class="panel-menu-logout">
                <?= csrf_field() ?>
                <button type="submit" class="link-button">KELUAR</button>
            </form>
        </nav>
    </details>
</header>

<div class="shell">
    <aside class="sidebar">
        <a class="sidebar-brand" href="/">
            <span class="line">STUDENT</span>
            <span class="line accent">VOICE</span>
            <span class="sidebar-tag">PANEL PENGELOLA</span>
        </a>

        <nav class="sidebar-nav" aria-label="Menu utama">
            <a href="/" class="<?= $active === 'dashboard' ? 'is-active' : '' ?>">
                <i></i><span>Ringkasan</span>
            </a>
            <?php foreach ($menu as $key => [$label, $href]): ?>
                <a href="<?= e($href) ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
                    <i></i><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>

            <?php if ($aside !== []): ?>
                <span class="sidebar-label">PENGATURAN</span>
                <?php foreach ($aside as $key => [$label, $href]): ?>
                    <a href="<?= e($href) ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
                        <i></i><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </nav>

        <?php if ($user): ?>
            <div class="sidebar-user">
                <span class="avatar"><?= e(admin_initials($user['nama'] ?? '')) ?></span>
                <div class="sidebar-user-copy">
                    <strong><?= e($user['nama'] ?? '') ?></strong>
                    <span><?= e($user['label_role'] ?? 'Admin') ?> · <?= e($user['username'] ?? '') ?></span>
                </div>
                <form method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button">KELUAR</button>
                </form>
            </div>
        <?php endif; ?>
    </aside>

    <main class="admin-main" id="konten">
        <?php if ($flashOk !== null): ?>
            <p class="flash flash-ok" role="status"><?= e($flashOk) ?></p>
        <?php endif; ?>

        <?php if ($flashError !== null): ?>
            <p class="flash flash-error" role="alert"><?= e($flashError) ?></p>
        <?php endif; ?>

        <?php if ($apiError !== null): ?>
            <p class="flash flash-warn" role="alert">
                API belum bisa dihubungi: <?= e($apiError) ?> Data di bawah bisa kosong.
            </p>
        <?php endif; ?>

        <?= $content ?>
    </main>
</div>

<dialog id="dialog-konfirmasi" class="dialog" aria-labelledby="dialog-konfirmasi-judul">
    <form method="dialog" class="dialog-form">
        <span class="dialog-kicker">KONFIRMASI</span>
        <h2 id="dialog-konfirmasi-judul">Lanjutkan aksi ini?</h2>
        <p class="dialog-copy" id="dialog-konfirmasi-teks"></p>

        <div class="dialog-actions">
            <button class="btn btn-outline" value="cancel">BATAL</button>
            <button class="btn btn-solid" value="ok" id="dialog-konfirmasi-aksi">LANJUTKAN</button>
        </div>
    </form>
</dialog>

<script src="/assets/admin.js" defer></script>
</body>
</html>
