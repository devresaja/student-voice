<?php

declare(strict_types=1);

/**
 * @var array $counts
 * @var array $perlu
 */
$stats = [
    ['MASUK', $counts['masuk'] ?? null, 'BELUM DITINJAU', true],
    ['DRAFT', $counts['draft'] ?? null, 'SIAP DIRILIS', false],
    ['RILIS', $counts['rilis'] ?? null, 'SUDAH TERBIT', false],
    ['SELESAI', $counts['selesai'] ?? null, 'STATUS TUNTAS', false],
];
?>
<header class="page-head">
    <div>
        <span class="eyebrow">RINGKASAN</span>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-sub">Semua angka dari tiga tahap, plus yang paling perlu ditinjau hari ini.</p>
    </div>
    <div class="head-meta">
        <span>RAPAT INTERNAL TIAP 2 MINGGU</span>
    </div>
</header>

<div class="stats">
    <?php foreach ($stats as [$label, $value, $note, $isAccent]): ?>
        <div class="stat">
            <span class="stat-label"><i style="<?= $isAccent ? '' : 'background: var(--ink);' ?>"></i><?= e($label) ?></span>
            <?php if ($value === null): ?>
                <strong class="stat-value is-empty">—</strong>
            <?php else: ?>
                <strong class="stat-value <?= $isAccent ? 'accent' : '' ?>" data-count="<?= (int) $value ?>"><?= e($value) ?></strong>
            <?php endif; ?>
            <span class="stat-note"><?= e($note) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<section class="section">
    <div class="section-head">
        <h2>Perlu ditinjau</h2>
        <?php if (can('lihat.masuk')): ?>
            <a class="section-link" href="/masuk">BUKA TAB MASUK &rarr;</a>
        <?php endif; ?>
    </div>

    <?php if ($perlu === []): ?>
        <p class="empty">
            <strong>Belum ada yang menunggu.</strong>
            Aspirasi baru akan muncul di sini begitu pengirim mengirimkannya.
        </p>
    <?php else: ?>
        <div class="list">
            <?php foreach ($perlu as $index => $item): ?>
                <article class="row">
                    <span class="row-no"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <div class="row-body">
                        <div class="row-meta">
                            <span class="tag tag-<?= e($item['kategori'] ?? 'saran') ?>"><?= e(strtoupper((string) ($item['kategori'] ?? 'saran'))) ?></span>
                            <span><?= e($item['kode'] ?? '') ?></span>
                            <span><?= e(admin_date($item['created_at'] ?? null, false)) ?></span>
                        </div>
                        <h3 class="row-title">
                            <a href="/masuk/<?= e($item['id'] ?? 0) ?>"><?= e($item['judul'] ?? '') ?></a>
                        </h3>
                        <?php if (!empty($item['isi'])): ?>
                            <p class="row-excerpt"><?= e(admin_excerpt($item['isi'], 140)) ?></p>
                        <?php endif; ?>
                        <div class="row-sub">
                            <span><?= e(($item['nama'] ?? '') !== '' ? $item['nama'] : 'ANONIM') ?></span>
                            <?php if (!empty($item['kelas'])): ?>
                                <span><?= e($item['kelas']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row-actions">
                        <a class="btn btn-outline btn-sm" href="/masuk/<?= e($item['id'] ?? 0) ?>">TINJAU</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
