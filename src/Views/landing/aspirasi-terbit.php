<?php
/** @var string $filter */
/** @var array $items */

$filters = ['semua' => 'Semua', 'saran' => 'Saran', 'harapan' => 'Harapan'];
?>
<div class="page list-page">
    <div class="page-head list-head">
        <div class="list-head-copy">
            <h1 class="page-title desktop-only">Aspirasi Terbit</h1>
            <p class="page-lead">Yang sudah dipilih OSIS untuk dikerjakan.</p>
        </div>

        <nav class="filters" aria-label="Filter kategori">
            <?php foreach ($filters as $key => $label): ?>
                <a href="/aspirasi-terbit<?= $key === 'semua' ? '' : '?kategori=' . $key ?>"
                   class="filter<?= $filter === $key ? ' is-active' : '' ?>"
                   <?= $filter === $key ? 'aria-current="page"' : '' ?>><?= e(strtoupper($label)) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="filters-rule"></div>

    <div class="pub-grid">
        <?php foreach ($items as $item): ?>
            <a class="pub-card" href="/aspirasi-terbit/<?= e(urlencode($item['kode'])) ?>">
                <div class="pub-top">
                    <span class="pub-no"><?= e($item['nomor']) ?></span>
                    <?php if ($item['kategori'] !== ''): ?>
                        <span class="tag tag-cat"><?= e(strtoupper($item['kategori'])) ?></span>
                    <?php endif; ?>
                </div>

                <h2 class="pub-title"><?= e($item['judul']) ?></h2>

                <span class="pub-date">Dikirim <?= e($item['tanggal']) ?></span>
                <span class="pub-kode"><?= e($item['kode']) ?></span>

                <div class="pub-bottom">
                    <?php if ($item['status'] !== ''): ?>
                        <span class="tag tag-status tag-<?= e($item['tone']) ?>"><?= e(strtoupper($item['status'])) ?></span>
                    <?php endif; ?>
                    <span class="pub-name"><?= e($item['nama']) ?></span>
                </div>

                <span class="pub-more">LIHAT DETAIL &rarr;</span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($items === []): ?>
        <p class="empty">Belum ada aspirasi pada kategori ini.</p>
    <?php endif; ?>
</div>
