<?php
/** @var array $stats */
/** @var string $rekap */
/** @var string $diperbarui */
?>
<div class="page transparansi-page">
    <header class="trans-head">
        <h1 class="page-title desktop-only">Transparansi</h1>
        <p class="trans-rekap">Rekap <?= e($rekap) ?> &middot; diperbarui <?= e($diperbarui) ?></p>
    </header>

    <div class="big-metrics">
        <div class="big-metric">
            <strong><?= e($stats['terbit']) ?></strong>
            <span>TERBIT</span>
        </div>
        <div class="big-metric">
            <strong class="green"><?= e($stats['selesai']) ?></strong>
            <span>SELESAI</span>
        </div>
        <div class="big-metric">
            <strong class="accent"><?= e($stats['persen_selesai']) ?></strong>
            <span>% SELESAI</span>
        </div>
        <div class="big-metric desktop-only">
            <strong><?= e($stats['rata_hari']) ?></strong>
            <span>HARI RATA-RATA</span>
        </div>
        <div class="big-metric desktop-only">
            <strong><?= e($stats['masih_diproses']) ?></strong>
            <span>MASIH DIPROSES</span>
        </div>
    </div>

    <div class="trans-columns">
        <section class="trans-section">
            <h2 class="section-label">PER KATEGORI</h2>

            <?php foreach ($stats['per_kategori'] as $row): ?>
                <div class="bar-row">
                    <div class="bar-head">
                        <span><?= e($row['nama']) ?></span>
                        <strong><?= e($row['persen']) ?>%</strong>
                    </div>
                    <div class="bar-track">
                        <span class="bar-fill" style="width: <?= e($row['persen']) ?>%"></span>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($stats['per_kategori'] === []): ?>
                <p class="empty">Belum ada data kategori.</p>
            <?php endif; ?>
        </section>

        <section class="trans-section trans-status">
            <h2 class="section-label">STATUS</h2>

            <?php foreach ($stats['per_status'] as $row): ?>
                <div class="status-row">
                    <span class="tag tag-status tag-<?= e(statusTone($row['kategori_sistem'])) ?>"><?= e(strtoupper($row['nama'])) ?></span>
                    <span><?= e($row['jumlah']) ?> aspirasi</span>
                </div>
            <?php endforeach; ?>

            <?php if ($stats['per_status'] === []): ?>
                <p class="empty">Belum ada aspirasi berstatus.</p>
            <?php endif; ?>
        </section>

        <div class="note-dark trans-note">
            <span class="note-dark-label">CATATAN PERIODE</span>
            <p>Angka dihitung dari aspirasi yang sudah terbit. Aspirasi yang disembunyikan atau ditandai internal tidak ikut dihitung.</p>
        </div>
    </div>

    <div class="trans-bottom">
        <div class="trans-half">
            <span class="section-label">RATA-RATA PENANGANAN</span>
            <div class="inline-metric">
                <strong><?= e($stats['rata_hari']) ?></strong>
                <span>hari</span>
            </div>
        </div>
        <div class="trans-half">
            <span class="section-label">MASIH DIPROSES</span>
            <div class="inline-metric">
                <strong><?= e($stats['masih_diproses']) ?></strong>
                <span>aspirasi</span>
            </div>
        </div>
    </div>
</div>
