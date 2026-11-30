<?php
/** @var string $kode */
/** @var array $aspirasi */
/** @var array $timeline */
/** @var string|null $error */

$kategori = strtolower((string) ($aspirasi['kategori'] ?? ''));
$kategoriLabel = isset(LABEL_KATEGORI[$kategori]) && $kategori !== 'kritik'
    ? LABEL_KATEGORI[$kategori]
    : 'Aspirasi';
$status = $aspirasi === [] ? ['nama' => '', 'kategori' => ''] : statusOf($aspirasi);
$catatan = trim((string) ($aspirasi['catatan_publik'] ?? ''));
?>
<div class="page status-page">
    <h1 class="page-title desktop-only">Status Aspirasi</h1>

    <?php if (is_string($error) && $error !== ''): ?>
        <div class="notice notice-error" role="alert"><?= e($error) ?></div>
        <div class="status-error-actions">
            <a class="btn btn-outline" href="/lacak">COBA KODE LAIN</a>
        </div>
    <?php else: ?>
        <div class="status-head">
            <div class="status-meta">
                <span class="tag tag-cat"><?= e(strtoupper($kategoriLabel)) ?></span>
                <span class="status-kode"><?= e((string) ($aspirasi['kode'] ?? $kode)) ?></span>
            </div>
            <h2 class="status-title"><?= e($aspirasi['judul'] ?? '') ?></h2>
            <span class="status-date">Dikirim <?= e(tanggalPanjang((string) ($aspirasi['created_at'] ?? ''))) ?></span>
        </div>

        <div class="rule"></div>

        <ol class="timeline">
            <?php foreach ($timeline as $langkah): ?>
                <li class="timeline-step<?= $langkah['selesai'] ? ' is-done' : '' ?>">
                    <span class="timeline-no"><?= e($langkah['nomor']) ?></span>
                    <span class="timeline-copy">
                        <strong><?= e($langkah['nama']) ?></strong>
                        <small><?= e($langkah['tanggal']) ?></small>
                    </span>
                    <?php if ($langkah['selesai']): ?>
                        <span class="timeline-check" aria-label="Selesai">&check;</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if ($status['nama'] !== ''): ?>
            <div class="status-current">
                <span class="eyebrow">STATUS SAAT INI</span>
                <span class="tag tag-status tag-<?= e(statusTone($status['kategori'])) ?>"><?= e(strtoupper($status['nama'])) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($catatan !== ''): ?>
            <div class="hairline"></div>
            <div class="note-block">
                <span class="note-label">CATATAN DARI OSIS</span>
                <p><?= nl2br(e($catatan)) ?></p>
            </div>
        <?php endif; ?>

        <p class="fineprint status-foot">Aspirasi yang masuk akan ditinjau pada rapat OSIS berikutnya, paling lama dua minggu sekali.</p>
    <?php endif; ?>
</div>
