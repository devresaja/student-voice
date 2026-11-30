<?php
/** @var array|null $item */
?>
<?php if ($item === null): ?>
    <div class="page detail-page">
        <div class="page-head">
            <div class="list-head-copy">
                <h1 class="page-title">Aspirasi tidak ditemukan</h1>
                <p class="page-lead">Item ini belum terbit atau sudah tidak tersedia.</p>
            </div>
        </div>
        <div class="filters-rule"></div>
        <p class="empty">
            <a class="link-accent" href="/aspirasi-terbit">Kembali ke daftar aspirasi terbit</a>
        </p>
    </div>
<?php else: ?>
    <div class="page detail-page">
        <div class="page-head">
            <div class="list-head-copy">
                <div class="detail-meta">
                    <span class="tag tag-cat"><?= e(strtoupper($item['kategori'])) ?></span>
                    <span class="detail-kode"><?= e($item['kode']) ?></span>
                </div>
                <h1 class="page-title"><?= e($item['judul']) ?></h1>
                <p class="page-lead">Dikirim <?= e($item['tanggal']) ?> &middot; <?= e($item['nama']) ?></p>
            </div>
            <?php if ($item['status'] !== ''): ?>
                <span class="tag tag-status" style="border-color: <?= e($item['warna']) ?>; color: <?= e($item['warna']) ?>">
                    <?= e(strtoupper($item['status'])) ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="filters-rule"></div>

        <section class="prose-section">
            <h2 class="section-label">ISI ASPIRASI</h2>
            <p class="detail-body"><?= nl2br(e($item['isi'])) ?></p>
        </section>

        <?php if ($item['catatan_publik'] !== ''): ?>
            <div class="hairline"></div>
            <section class="prose-section">
                <h2 class="section-label">CATATAN OSIS</h2>
                <p class="detail-body"><?= nl2br(e($item['catatan_publik'])) ?></p>
            </section>
        <?php endif; ?>

        <div class="hairline"></div>
        <p class="detail-foot">
            <a class="link-accent" href="/aspirasi-terbit">&larr; Semua aspirasi terbit</a>
            <span>Lacak kode ini di <a class="link-accent" href="/lacak">halaman lacak</a>.</span>
        </p>
    </div>
<?php endif; ?>
