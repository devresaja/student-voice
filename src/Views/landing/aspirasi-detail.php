<?php
/**
 * @var array|null $item
 * @var string $kode
 * @var string|null $error
 */
$item = $item ?? null;
$error = $error ?? null;
$kode = $kode ?? '';
?>
<div class="page detail-page">
    <?php if ($item === null): ?>
        <div class="status-head">
            <h2 class="status-title">Aspirasi tidak ditemukan</h2>
            <span class="status-date"><?= e($error ?? 'Periksa kembali kode pelacakanmu.') ?></span>
        </div>
        <div class="rule"></div>
        <p class="detail-foot">
            <a class="link-accent" href="/lacak">&larr; Coba kode lain</a>
            <a class="link-accent" href="/aspirasi-terbit">Lihat aspirasi terbit</a>
        </p>
    <?php else: ?>
        <div class="status-head">
            <div class="status-meta">
                <span class="tag tag-cat"><?= e(strtoupper($item['kategori'])) ?></span>
                <span class="status-kode" id="kode-detail"><?= e($item['kode']) ?></span>
                <button class="code-copy code-copy-sm" type="button" data-copy-target="kode-detail">SALIN KODE</button>
            </div>
            <h2 class="status-title"><?= e($item['judul']) ?></h2>
            <span class="status-date">
                Dikirim <?= e($item['tanggal']) ?><?php if ($item['nama'] !== ''): ?> &middot; <?= e($item['nama']) ?><?php endif; ?>
            </span>
            <?php if ($item['status'] !== ''): ?>
                <span class="tag tag-status" style="border-color: <?= e($item['warna']) ?>; color: <?= e($item['warna']) ?>">
                    <?= e(strtoupper($item['status'])) ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="rule"></div>

        <div class="detail-grid">
            <section class="detail-main">
                <h2 class="section-label">PERJALANAN</h2>
                <?php if ($item['timeline'] === []): ?>
                    <p class="detail-body detail-muted">Belum ada perjalanan yang tercatat.</p>
                <?php else: ?>
                    <ol class="timeline">
                        <?php foreach ($item['timeline'] as $langkah): ?>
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
                <?php endif; ?>
            </section>

            <aside class="detail-side">
                <section>
                    <h2 class="section-label">ISI ASPIRASI</h2>
                    <?php if ($item['isi'] !== ''): ?>
                        <p class="detail-body"><?= nl2br(e($item['isi'])) ?></p>
                    <?php else: ?>
                        <p class="detail-body detail-muted">
                            Isi aspirasi masih diolah OSIS. Begitu diterbitkan, isinya tampil di sini.
                        </p>
                    <?php endif; ?>
                </section>

                <?php if ($item['catatan_publik'] !== ''): ?>
                    <section>
                        <h2 class="section-label">CATATAN OSIS</h2>
                        <p class="detail-body"><?= nl2br(e($item['catatan_publik'])) ?></p>
                    </section>
                <?php endif; ?>
            </aside>
        </div>

        <div class="hairline"></div>
        <p class="detail-foot">
            <a class="link-accent" href="/lacak">&larr; Lacak kode lain</a>
            <a class="link-accent" href="/aspirasi-terbit">Semua aspirasi terbit</a>
        </p>
    <?php endif; ?>
</div>
