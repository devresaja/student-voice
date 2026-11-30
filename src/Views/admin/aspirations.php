<?php

declare(strict_types=1);

/**
 * @var string $tahap
 * @var array $items
 * @var int $total
 * @var string $q
 * @var string $kategori
 * @var string|null $trashCode
 * @var array $statuses
 */
$meta = [
    'masuk' => [
        'eyebrow' => 'TAHAP 01 / 03',
        'title' => 'Masuk',
        'sub' => 'Aspirasi baru dari pengirim. Pilih yang dikerjakan rapat; sisanya boleh dihapus.',
        'empty' => 'Belum ada aspirasi masuk.',
    ],
    'draft' => [
        'eyebrow' => 'TAHAP 02 / 03',
        'title' => 'Draft',
        'sub' => 'Sudah dipilih rapat, belum terbit. Rilis dengan status kerja saat sudah siap.',
        'empty' => 'Belum ada item di Draft.',
    ],
    'rilis' => [
        'eyebrow' => 'TAHAP 03 / 03',
        'title' => 'Rilis',
        'sub' => 'Sudah terbit ke publik. Item di sini tidak bisa dihapus — hanya disembunyikan.',
        'empty' => 'Belum ada aspirasi yang dirilis.',
    ],
][$tahap] ?? [
    'eyebrow' => '',
    'title' => 'Aspirasi',
    'sub' => '',
    'empty' => 'Belum ada data.',
];

$activeStatuses = array_values(array_filter(
    $statuses,
    static fn (array $status): bool => !isset($status['aktif']) || (int) $status['aktif'] === 1
));

$isFiltered = $q !== '' || $kategori !== '';
$canDelete = can('hapus.item') && in_array($tahap, ['masuk', 'draft'], true);
$canMoveDraft = $tahap === 'masuk' && can('pindah.draft');
$canRelease = $tahap === 'draft' && can('pindah.rilis');
$canToggle = $tahap === 'rilis' && can('toggle.publik');
?>
<header class="page-head">
    <div>
        <span class="eyebrow"><?= e($meta['eyebrow']) ?></span>
        <h1 class="page-title"><?= e($meta['title']) ?></h1>
        <p class="page-sub"><?= e($meta['sub']) ?></p>
    </div>
    <div class="head-meta">
        <span><?= e($total) ?> ITEM</span>
    </div>
</header>

<form class="toolbar" method="get" action="/<?= e($tahap) ?>">
    <label class="field field-search">
        <span class="field-label">CARI <span class="opt">OPSIONAL</span></span>
        <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Judul atau kode pelacakan">
    </label>

    <label class="field">
        <span class="field-label">KATEGORI <span class="opt">OPSIONAL</span></span>
        <select class="select" name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach (['saran' => 'Saran', 'harapan' => 'Harapan', 'kritik' => 'Kritik'] as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $kategori === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <button class="btn btn-outline" type="submit">SARING</button>

    <?php if ($isFiltered): ?>
        <a class="filter-reset" href="/<?= e($tahap) ?>">RESET</a>
    <?php endif; ?>

    <?php if ($trashCode !== null): ?>
        <button class="btn btn-danger-outline" type="button" data-dialog-open="dialog-hapus-semua">
            HAPUS SEMUA
        </button>
    <?php endif; ?>
</form>

<?php if ($items === []): ?>
    <p class="empty">
        <strong><?= e($meta['empty']) ?></strong>
        <?= $isFiltered ? 'Coba ubah kata kunci atau kategori.' : 'Data akan muncul di sini begitu API terhubung.' ?>
    </p>
<?php else: ?>
    <div class="list">
        <?php foreach ($items as $index => $item): ?>
            <?php
            $id = (int) ($item['id'] ?? 0);
            $status = is_array($item['status'] ?? null) ? $item['status'] : null;
            $statusColor = admin_color($status['warna'] ?? null);
            $isPublic = (int) ($item['tampil_publik'] ?? 0) === 1;
            $detailUrl = '/' . $tahap . '/' . $id;
            ?>
            <article class="row">
                <span class="row-no"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>

                <div class="row-body">
                    <div class="row-meta">
                        <span class="tag tag-<?= e($item['kategori'] ?? 'saran') ?>"><?= e(strtoupper((string) ($item['kategori'] ?? 'saran'))) ?></span>
                        <span><?= e($item['kode'] ?? '') ?></span>
                        <span><?= e(admin_date($item['created_at'] ?? null, false)) ?></span>
                        <?php if ($tahap === 'rilis'): ?>
                            <?php if ($status !== null): ?>
                                <span class="badge" style="color: <?= e($statusColor) ?>; border-color: <?= e($statusColor) ?>;">
                                    <i></i><?= e($status['nama'] ?? '') ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge-neutral">BELUM ADA STATUS</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <h3 class="row-title"><a href="<?= e($detailUrl) ?>"><?= e($item['judul'] ?? '') ?></a></h3>

                    <?php if (!empty($item['isi'])): ?>
                        <p class="row-excerpt"><?= e(admin_excerpt($item['isi'], 170)) ?></p>
                    <?php endif; ?>

                    <div class="row-sub">
                        <span><?= e(($item['nama'] ?? '') !== '' ? $item['nama'] : 'ANONIM') ?></span>
                        <?php if (!empty($item['kelas'])): ?>
                            <span><?= e($item['kelas']) ?></span>
                        <?php endif; ?>
                        <?php if ($tahap === 'rilis'): ?>
                            <span><?= $isPublic ? 'TAMPIL DI PUBLIK' : 'TERSEMBUNYI DARI PUBLIK' ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row-actions">
                    <?php if ($tahap === 'masuk'): ?>
                        <a class="btn btn-outline btn-sm" href="<?= e($detailUrl) ?>">DETAIL</a>

                        <?php if ($canMoveDraft): ?>
                            <form method="post" action="<?= e($detailUrl) ?>/draft">
                                <?= csrf_field() ?>
                                <button class="btn btn-solid btn-sm" type="submit">KE DRAFT</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($canDelete): ?>
                            <button
                                class="btn btn-danger btn-sm"
                                type="button"
                                data-delete-open
                                data-action="<?= e($detailUrl) ?>/hapus"
                                data-title="<?= e($item['judul'] ?? '') ?>"
                            >HAPUS</button>
                        <?php endif; ?>
                    <?php elseif ($tahap === 'draft'): ?>
                        <a class="btn btn-outline btn-sm" href="<?= e($detailUrl) ?>">DETAIL</a>

                        <?php if ($canRelease): ?>
                            <?php if ($activeStatuses !== []): ?>
                                <button
                                    class="btn btn-solid btn-sm"
                                    type="button"
                                    data-release-open
                                    data-action="<?= e($detailUrl) ?>/rilis"
                                    data-title="<?= e($item['judul'] ?? '') ?>"
                                >RILIS</button>
                            <?php else: ?>
                                <span class="btn btn-outline btn-sm is-disabled" title="Atur master status terlebih dahulu.">RILIS</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($canDelete): ?>
                            <button
                                class="btn btn-danger btn-sm"
                                type="button"
                                data-delete-open
                                data-action="<?= e($detailUrl) ?>/hapus"
                                data-title="<?= e($item['judul'] ?? '') ?>"
                            >HAPUS</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($canToggle): ?>
                            <form method="post" action="<?= e($detailUrl) ?>/tampil">
                                <?= csrf_field() ?>
                                <input type="hidden" name="redirect" value="/rilis">
                                <label class="switch">
                                    <input
                                        type="checkbox"
                                        name="tampil_publik"
                                        value="1"
                                        <?= $isPublic ? 'checked' : '' ?>
                                        data-autosubmit
                                    >
                                    <span class="switch-track"><span class="switch-knob"></span></span>
                                    <span class="switch-text"><?= $isPublic ? 'TAMPIL' : 'TERSEMBUNYI' ?></span>
                                </label>
                                <noscript><button class="btn btn-outline btn-sm" type="submit">SIMPAN</button></noscript>
                            </form>
                        <?php else: ?>
                            <span class="badge badge-neutral"><?= $isPublic ? 'TAMPIL' : 'TERSEMBUNYI' ?></span>
                        <?php endif; ?>

                        <a class="btn btn-outline btn-sm" href="<?= e($detailUrl) ?>">KELOLA</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($canDelete): ?>
    <dialog id="dialog-hapus" class="dialog dialog-danger" aria-labelledby="hapus-judul">
        <form method="post" action="" class="dialog-form">
            <?= csrf_field() ?>

            <span class="dialog-kicker">HAPUS PERMANEN</span>
            <h2 id="hapus-judul">Hapus aspirasi ini?</h2>
            <p class="dialog-copy">
                <strong data-delete-title></strong> akan hilang dari semua list dan tidak bisa
                dipulihkan. Kode pelacakan pengirim ikut mati.
            </p>

            <label class="field">
                <span class="field-label">ALASAN <span class="opt">OPSIONAL</span></span>
                <textarea class="textarea" name="alasan" rows="3" placeholder="Misalnya: duplikat, spam, atau sudah ditangani di luar sistem."></textarea>
            </label>

            <div class="dialog-actions">
                <button class="btn btn-outline" type="button" data-dialog-close>BATAL</button>
                <button class="btn btn-danger" type="submit">HAPUS</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>

<?php if ($canRelease && $activeStatuses !== []): ?>
    <dialog id="dialog-rilis" class="dialog" aria-labelledby="rilis-judul">
        <form method="post" action="" class="dialog-form">
            <?= csrf_field() ?>

            <span class="dialog-kicker">RILIS KE PUBLIK</span>
            <h2 id="rilis-judul">Rilis item ini?</h2>
            <p class="dialog-copy">
                <strong data-release-title></strong> akan tampil di halaman publik dan tidak bisa
                dihapus lagi. Pilih status kerja awalnya.
            </p>

            <label class="field">
                <span class="field-label">STATUS KERJA <span class="req">WAJIB</span></span>
                <select class="select" name="status_id" required>
                    <option value="">Pilih status</option>
                    <?php foreach ($activeStatuses as $status): ?>
                        <option value="<?= e($status['id'] ?? 0) ?>"><?= e($status['nama'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="field-help">Status bisa diubah lagi dari halaman kelola rilis.</span>
            </label>

            <div class="dialog-actions">
                <button class="btn btn-outline" type="button" data-dialog-close>BATAL</button>
                <button class="btn btn-solid" type="submit">RILIS</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>

<?php if ($trashCode !== null): ?>
    <dialog id="dialog-hapus-semua" class="dialog dialog-danger" aria-labelledby="hapus-semua-judul">
        <form method="post" action="/<?= e($tahap) ?>/hapus-semua" class="dialog-form">
            <?= csrf_field() ?>

            <span class="dialog-kicker">HAPUS SEMUA · TIDAK BISA DIBATALKAN</span>
            <h2 id="hapus-semua-judul">Kosongkan tab <?= e($meta['title']) ?>?</h2>
            <p class="dialog-copy">
                Seluruh item di tab <?= e($meta['title']) ?> akan dihapus permanen. Tab lain tidak
                tersentuh. Ketik kode di bawah untuk mengaktifkan tombol hapus.
            </p>

            <span class="code-display"><?= e($trashCode) ?></span>

            <label class="field">
                <span class="field-label">KODE KONFIRMASI <span class="req">WAJIB</span></span>
                <input
                    class="input code-input"
                    type="text"
                    name="kode_konfirmasi"
                    inputmode="latin"
                    maxlength="9"
                    autocomplete="off"
                    spellcheck="false"
                    placeholder="XXXX-XXXX"
                    data-uppercase
                    required
                >
                <span class="field-help">Kode hanya berlaku 10 menit.</span>
            </label>

            <div class="dialog-actions">
                <button class="btn btn-outline" type="button" data-dialog-close>BATAL</button>
                <button class="btn btn-danger" type="submit">HAPUS SEMUA</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>
