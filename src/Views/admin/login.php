<?php
/**
 * @var string|null $error
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Student Voice</title>
    <link rel="stylesheet" href="/assets/admin.css">
</head>
<body class="login">
<form class="login-card" method="post" action="/login">
    <span class="brand-mark"></span>
    <h1>Masuk Pengelola</h1>
    <p class="muted">Khusus Ketua, Wakil Ketua, dan Admin OSIS.</p>

    <?php if ($message = flash('error')): ?>
        <p class="alert"><?= e($message) ?></p>
    <?php endif; ?>

    <?= csrf_field() ?>

    <label>
        <span>USERNAME</span>
        <input type="text" name="username" required autofocus>
    </label>
    <label>
        <span>PASSWORD</span>
        <input type="password" name="password" required>
    </label>

    <button class="btn btn-solid" type="submit">MASUK &rarr;</button>
    <p class="hint">Halaman ini tidak ditautkan dari menu publik.</p>
</form>
</body>
</html>
