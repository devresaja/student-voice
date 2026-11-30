<?php
/** @var string $content */
/** @var string|null $title */
/** @var string|null $active */
/** @var array{title:string, back:string}|null $appBar */

$title = $title ?? 'Student Voice';
$active = $active ?? '';
$appBar = $appBar ?? null;
$nav = [
    'beranda' => ['Beranda', '/'],
    'terbit' => ['Aspirasi Terbit', '/aspirasi-terbit'],
    'transparansi' => ['Transparansi', '/transparansi'],
    'tentang' => ['Tentang', '/tentang'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Student Voice — ruang aspirasi warga SMK MedikaCom. Sampaikan saran dan harapan, lalu lacak dengan satu kode.">
    <title><?= e($title) ?> — Student Voice</title>
    <link rel="icon" href="/assets/favicon.ico" sizes="any">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke konten</a>

<header class="site-header<?= $appBar !== null ? ' is-appbar' : '' ?>">
    <div class="shell header-inner">
        <a class="brand" href="/">
            <span class="brand-name">STUDENT VOICE</span>
            <span class="brand-meta brand-meta-mobile">MEDIKACOM</span>
            <span class="brand-meta brand-meta-desktop">SMK MEDIKACOM &middot; 2026/2027</span>
        </a>

        <nav class="site-nav" aria-label="Navigasi utama">
            <?php foreach ($nav as $key => [$label, $href]): ?>
                <a href="<?= e($href) ?>"<?= $active === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e(strtoupper($label)) ?></a>
            <?php endforeach; ?>
        </nav>

        <details class="menu">
            <summary>MENU</summary>
            <nav class="menu-panel" aria-label="Navigasi utama">
                <?php foreach ($nav as $key => [$label, $href]): ?>
                    <a href="<?= e($href) ?>"<?= $active === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e(strtoupper($label)) ?></a>
                <?php endforeach; ?>
            </nav>
        </details>
    </div>
</header>

<?php if ($appBar !== null): ?>
    <div class="appbar">
        <div class="shell appbar-inner">
            <a class="appbar-back" href="<?= e($appBar['back']) ?>" aria-label="Kembali">&larr;</a>
            <span class="appbar-title"><?= e($appBar['title']) ?></span>
        </div>
    </div>
<?php endif; ?>

<main id="konten">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="shell footer-inner">
        <span>DIKELOLA OSIS SMK MEDIKACOM</span>
        <span>DIPERBARUI <?= e(strtoupper(diperbarui())) ?></span>
    </div>
</footer>
<script src="/assets/app.js" defer></script>
</body>
</html>
