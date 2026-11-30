<?php
/**
 * @var string $content
 * @var array|null $user
 * @var string $active
 */
$user = $user ?? null;
$active = $active ?? '';
$menu = [
    'dashboard' => ['Dashboard', '/'],
    'masuk' => ['Masuk', '/masuk'],
    'draft' => ['Draft', '/draft'],
    'rilis' => ['Rilis', '/rilis'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Admin') ?> — Student Voice</title>
    <link rel="stylesheet" href="/assets/admin.css">
</head>
<body class="admin">
<aside class="sidebar">
    <div class="sidebar-brand">
        <span class="line">STUDENT</span>
        <span class="line accent">VOICE</span>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($menu as $key => [$label, $href]): ?>
            <a href="<?= e($href) ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
                <i></i><?= e($label) ?>
            </a>
        <?php endforeach; ?>
        <?php if (can('lihat.user')): ?>
            <a href="/pengguna" class="<?= $active === 'pengguna' ? 'is-active' : '' ?>"><i></i>Pengguna</a>
        <?php endif; ?>
        <?php if (can('kelola.master')): ?>
            <a href="/master" class="<?= $active === 'master' ? 'is-active' : '' ?>"><i></i>Master Data</a>
        <?php endif; ?>
    </nav>
    <?php if ($user): ?>
        <div class="sidebar-user">
            <span class="muted">ADMIN</span>
            <strong><?= e($user['nama']) ?></strong>
            <span class="muted"><?= e($user['username']) ?></span>
        </div>
    <?php endif; ?>
</aside>
<main class="admin-main">
    <?= $content ?>
</main>
</body>
</html>
