<?php

declare(strict_types=1);

/**
 * @var string $title
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Student Voice</title>
    <link rel="icon" href="/assets/favicon.ico" sizes="any">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/admin.css">
</head>
<body class="login-page">
<section class="login-brand">
    <a class="topbar-brand" href="/login">
        <span class="brand-mark"></span>
        <span class="brand-name">STUDENT VOICE</span>
        <span class="brand-meta">SMK MEDIKACOM</span>
    </a>

    <div>
        <h1>
            <span>DENGAR SUARA.</span>
            <span class="accent">KELOLA</span>
            <span>PERUBAHAN.</span>
        </h1>
        <p style="margin-top: 18px;">
            Panel pengelola untuk meninjau aspirasi, merilis yang dipilih rapat,
            dan menjaga setiap langkahnya tercatat.
        </p>
    </div>

    <div class="brand-bottom">
        <span>PANEL PENGELOLA OSIS</span>
        <span>2026 / 2027</span>
    </div>
</section>

<div class="login-panel">
    <form class="login-card" method="post" action="/login">
        <?= csrf_field() ?>

        <div>
            <span class="eyebrow">AKSES TERBATAS</span>
            <h2>Masuk pengelola</h2>
        </div>

        <p class="page-sub">
            Khusus Ketua, Wakil Ketua, dan Admin OSIS. Setiap akun membawa izinnya sendiri.
        </p>

        <?php if ($message = flash('error')): ?>
            <p class="flash flash-error" role="alert"><?= e($message) ?></p>
        <?php endif; ?>

        <?php if ($message = flash('ok')): ?>
            <p class="flash flash-ok" role="status"><?= e($message) ?></p>
        <?php endif; ?>

        <label class="field">
            <span class="field-label">USERNAME <span class="req">WAJIB</span></span>
            <input class="input" type="text" name="username" autocomplete="username" required autofocus>
        </label>

        <label class="field">
            <span class="field-label">PASSWORD <span class="req">WAJIB</span></span>
            <input class="input" type="password" name="password" autocomplete="current-password" required>
        </label>

        <button class="btn btn-solid btn-block" type="submit">MASUK &rarr;</button>

        <p class="hint">
            Halaman ini tidak ditautkan dari menu publik. Lupa password? Hubungi Ketua OSIS
            untuk pengaturan ulang.
        </p>
    </form>
</div>
</body>
</html>
