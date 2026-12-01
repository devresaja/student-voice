<?php
/** @var array $stats */
/** @var array $terbaru */
?>
<section class="hero">
    <div class="hero-copy">
        <h1>
            <span>DENGAR SUARA.</span>
            <span class="accent">WUJUDKAN</span>
            <span>PERUBAHAN.</span>
        </h1>
        <p>Sampaikan kritik, saran, dan harapanmu. OSIS membahas setiap aspirasi dan kamu bisa melacaknya dengan satu kode.</p>
        <div class="hero-actions">
            <a class="btn btn-solid" href="/lapor">SAMPAIKAN ASPIRASI &rarr;</a>
            <a class="btn btn-outline" href="/lacak">LACAK ASPIRASI</a>
        </div>
    </div>

    <div class="hero-stats">
        <div class="metric-primary">
            <span class="eyebrow"><i></i> ASPIRASI TERBIT</span>
            <strong data-count="<?= (int) $stats['terbit'] ?>"><?= e($stats['terbit']) ?></strong>
            <span class="metric-label">TERBIT</span>
            <span class="metric-note">dari aspirasi yang sudah dipilih OSIS</span>
        </div>

        <div class="rule"></div>

        <div class="stat-row">
            <div class="stat">
                <strong class="green" data-count="<?= (int) $stats['selesai'] ?>"><?= e($stats['selesai']) ?></strong>
                <span>SELESAI</span>
            </div>
            <div class="stat">
                <strong class="accent" data-count="<?= (int) $stats['persen_selesai'] ?>"><?= e($stats['persen_selesai']) ?></strong>
                <span>% SELESAI</span>
            </div>
        </div>
    </div>
</section>

<section class="section-head">
    <h2>TERBIT TERBARU</h2>
    <a href="/aspirasi-terbit">LIHAT SEMUA &rarr;</a>
</section>

<div class="latest">
    <?php foreach ($terbaru as $item): ?>
        <a class="latest-item" href="/aspirasi-terbit/<?= e(urlencode($item['kode'])) ?>">
            <div class="latest-top">
                <span class="item-no"><?= e($item['nomor']) ?></span>
                <?php if ($item['kategori'] !== ''): ?>
                    <span class="tag tag-cat"><?= e(strtoupper($item['kategori'])) ?></span>
                <?php endif; ?>
            </div>
            <h3 class="latest-title"><?= e($item['judul']) ?></h3>
            <?php if ($item['status'] !== ''): ?>
                <span class="tag tag-status tag-<?= e($item['tone']) ?>"><?= e(strtoupper($item['status'])) ?></span>
            <?php endif; ?>
            <span class="latest-more">LIHAT DETAIL &rarr;</span>
        </a>
    <?php endforeach; ?>

    <?php if ($terbaru === []): ?>
        <p class="empty">Belum ada aspirasi yang diterbitkan.</p>
    <?php endif; ?>
</div>
