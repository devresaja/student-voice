<?php
/**
 * @var int $terbit
 * @var int $selesai
 * @var float $persenSelesai
 * @var array $terbaru
 */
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
        <div class="stat-primary">
            <span class="stat-label"><i></i> ASPIRASI TERBIT</span>
            <strong><?= e($terbit) ?></strong>
            <span class="stat-note">dari semua aspirasi yang masuk</span>
        </div>
        <div class="rule"></div>
        <div class="stat-row">
            <div class="stat"><strong class="green"><?= e($selesai) ?></strong><span>SELESAI</span></div>
            <div class="stat"><strong class="accent"><?= e($persenSelesai) ?></strong><span>% SELESAI</span></div>
        </div>
    </div>
</section>

<section class="section-head">
    <h2>TERBIT TERBARU</h2>
    <a href="/aspirasi-terbit">LIHAT SEMUA &rarr;</a>
</section>

<div class="list">
    <?php foreach ($terbaru as $index => $item): ?>
        <article class="item">
            <div class="item-top">
                <span class="item-no"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                <span class="tag"><?= e(strtoupper($item['kategori'])) ?></span>
            </div>
            <h3><?= e($item['judul']) ?></h3>
            <span class="tag tag-<?= $item['kategori_sistem'] ?>"><?= e(strtoupper($item['status_nama'])) ?></span>
        </article>
    <?php endforeach; ?>

    <?php if ($terbaru === []): ?>
        <p class="empty">Belum ada aspirasi yang diterbitkan.</p>
    <?php endif; ?>
</div>
