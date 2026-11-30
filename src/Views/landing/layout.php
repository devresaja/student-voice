<?php
/**
 * @var string $content
 * @var string|null $title
 */
$title = $title ?? 'Student Voice';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — Student Voice</title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="/">
        <span class="brand-mark"></span>
        <span class="brand-name">STUDENT VOICE</span>
        <span class="brand-meta">SMK MEDIKACOM</span>
    </a>
    <nav class="site-nav">
        <a href="/" class="is-active">BERANDA</a>
        <a href="/aspirasi-terbit">ASPIRASI TERBIT</a>
        <a href="/transparansi">TRANSPARANSI</a>
        <a href="/tentang">TENTANG</a>
    </nav>
</header>

<main>
    <?= $content ?>
</main>

<footer class="site-footer">
    <span>DIKELOLA OSIS SMK MEDIKACOM</span>
    <span>2026/2027</span>
</footer>
</body>
</html>
