<?php

declare(strict_types=1);

/**
 * @var string $mode
 * @var array $item
 * @var array $statuses
 */
$mode = $mode ?? 'masuk';
$id = (int) ($item['id'] ?? 0);
$status = is_array($item['status'] ?? null) ? $item['status'] : null;
$statusColor = admin_color($status['warna'] ?? null);
$isPublic = (int) ($item['tampil_publik'] ?? 0) === 1;
$canEditNotes = can('catatan.internal');

$stageMeta = [
    'masuk' => [
        'label' => 'MASUK',
        'back' => '/masuk',
        'backLabel' => 'KEMBALI KE MASUK',
    ],
    'draft' => [
        'label' => 'DRAFT',
        'back' => '/draft',
        'backLabel' => 'KEMBALI KE DRAFT',
    ],
    'rilis' => [
        'label' => 'RILIS',
        'back' => '/rilis',
        'backLabel' => 'KEMBALI KE RILIS',
    ],
][$mode];

$activeStatuses = array_values(array_filter(
    $statuses,
    static function (array $row): bool {
        if ((int) ($row['aktif'] ?? 1) !== 1) {
            return false;
        }

        if ((int) ($row['sistem'] ?? 0) !== 1) {
            return true;
        }

        return mb_strtolower((string) ($row['nama'] ?? '')) === 'selesai';
    }
));

$currentStatusId = (int) ($status['id'] ?? 0);

// Dikirim dan Diterima tidak boleh dipilih dari dropdown mana pun.
$currentStatusName = mb_strtolower((string) ($status['nama'] ?? ''));
$isSystemStatus = in_array($currentStatusName, ['dikirim', 'diterima'], true);

// Selesai selalu tampil paling bawah.
usort($activeStatuses, static function (array $a, array $b): int {
    $aSelesai = mb_strtolower((string) ($a['nama'] ?? '')) === 'selesai';
    $bSelesai = mb_strtolower((string) ($b['nama'] ?? '')) === 'selesai';

    if ($aSelesai !== $bSelesai) {
        return $aSelesai ? 1 : -1;
    }

    return ((int) ($a['urutan'] ?? 0)) <=> ((int) ($b['urutan'] ?? 0));
});

$statusOptions = $activeStatuses;

if ($currentStatusId > 0) {
    $found = false;

    foreach ($statusOptions as $option) {
        if ((int) ($option['id'] ?? 0) === $currentStatusId) {
            $found = true;
            break;
        }
    }

    if (!$found && $status !== null && !($isSystemStatus)) {
        $statusOptions[] = $status;
    }
}
?>
<header class="page-head">
    <div>
        <a class="back" href="<?= e($stageMeta['back']) ?>">&larr; <?= e($stageMeta['backLabel']) ?></a>
        <span class="eyebrow" style="margin-top: 8px;"><?= e($item['kode'] ?? '') ?> · <?= e($stageMeta['label']) ?></span>
        <h1 class="page-title" style="max-width: 24em;"><?= e($item['judul'] ?? '') ?></h1>
        <div class="head-meta">
            <span class="tag tag-<?= e($item['kategori'] ?? 'saran') ?>"><?= e(strtoupper((string) ($item['kategori'] ?? 'saran'))) ?></span>
            <span><?= e(admin_date($item['created_at'] ?? null)) ?></span>
            <?php if ($status !== null): ?>
                <span class="badge" style="color: <?= e($statusColor) ?>; border-color: <?= e($statusColor) ?>;">
                    <i></i><?= e($status['nama'] ?? '') ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="head-actions">
        <?php if ($mode === 'masuk' && can('pindah.draft')): ?>
            <form method="post" action="/masuk/<?= e($id) ?>/draft" data-confirm="Pindahkan aspirasi ini ke daftar Draft? Setelah dipindah, tombol ini hilang dan item masuk antrean kerja internal." data-confirm-label="YA, PINDAHKAN">
                <?= csrf_field() ?>
                <button class="btn btn-solid" type="submit">PINDAHKAN KE DRAFT</button>
            </form>
        <?php endif; ?>

        <?php if ($mode !== 'rilis' && can('hapus.item')): ?>
            <button
                class="btn btn-danger"
                type="button"
                data-delete-open
                data-action="/<?= e($mode) ?>/<?= e($id) ?>/hapus"
                data-title="<?= e($item['judul'] ?? '') ?>"
            >HAPUS</button>
        <?php endif; ?>
    </div>
</header>

<dl class="meta-grid">
    <div class="meta-item">
        <dt class="meta-label">KODE PELACAKAN</dt>
        <dd class="meta-value meta-copy">
            <span id="kode-aspirasi"><?= e($item['kode'] ?? '—') ?></span>
            <button class="btn btn-outline btn-sm" type="button" data-copy-target="kode-aspirasi">SALIN</button>
        </dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">KATEGORI</dt>
        <dd class="meta-value"><?= e(ucfirst((string) ($item['kategori'] ?? '—'))) ?></dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">TANGGAL MASUK</dt>
        <dd class="meta-value"><?= e(admin_date($item['created_at'] ?? null)) ?></dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">DIPILIH KE DRAFT</dt>
        <dd class="meta-value"><?= e(admin_date($item['drafted_at'] ?? null)) ?></dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">DIRILIS</dt>
        <dd class="meta-value"><?= e(admin_date($item['released_at'] ?? null)) ?></dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">STATUS KERJA</dt>
        <dd class="meta-value"><?= $status !== null ? e($status['nama'] ?? '') : 'Belum ada — hanya tahap' ?></dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">NAMA PENGIRIM</dt>
        <dd class="meta-value"><?= e(($item['nama'] ?? '') !== '' ? $item['nama'] : 'Anonim — tidak disimpan') ?></dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">KELAS / UNIT</dt>
        <dd class="meta-value"><?= e(($item['kelas'] ?? '') !== '' ? $item['kelas'] : '—') ?></dd>
    </div>
    <div class="meta-item">
        <dt class="meta-label">TAMPIL NAMA</dt>
        <dd class="meta-value"><?= (int) ($item['tampil_nama'] ?? 0) === 1 ? 'Ya — pilihan pengirim' : 'Tidak — sembunyikan' ?></dd>
    </div>
</dl>

<div class="detail-grid">
    <div class="detail-main">
        <section class="panel">
            <div class="panel-head">
                <h2 class="panel-title">ISI ASPIRASI</h2>
                <span class="panel-note"><?= e(admin_date($item['created_at'] ?? null, false)) ?></span>
            </div>
            <div class="prose prose-block"><?= e($item['isi'] ?? '') ?></div>
        </section>

        <?php if ($mode === 'draft' || $mode === 'rilis'): ?>
            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">CATATAN PUBLIK</h2>
                    <span class="panel-note">TAMPIL DI HALAMAN LACAK</span>
                </div>

                <?php if ($canEditNotes): ?>
                    <form class="form" method="post" action="/<?= e($mode) ?>/<?= e($id) ?>/catatan">
                        <?= csrf_field() ?>
                        <input type="hidden" name="catatan_internal" value="<?= e((string) ($item['catatan_internal'] ?? '')) ?>">

                        <label class="field">
                            <span class="field-label">CATATAN <span class="opt">OPSIONAL</span></span>
                            <textarea class="textarea" name="catatan_publik" rows="4" placeholder="Ringkasan yang boleh dibaca pengirim dan publik."><?= e((string) ($item['catatan_publik'] ?? '')) ?></textarea>
                            <span class="field-help">Jangan menulis nama pengirim anonim, alamat, atau detail pribadi lain di sini.</span>
                        </label>

                        <div class="form-actions">
                            <button class="btn btn-solid" type="submit">SIMPAN CATATAN</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="prose prose-block">
                        <?= ($item['catatan_publik'] ?? '') !== '' ? e($item['catatan_publik']) : 'Belum ada catatan publik.' ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($mode === 'masuk' || $mode === 'rilis'): ?>
            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">CATATAN INTERNAL</h2>
                    <span class="panel-note">TIDAK TAMPIL KE PENGIRIM</span>
                </div>

                <?php if ($canEditNotes): ?>
                    <form class="form" method="post" action="/<?= e($mode) ?>/<?= e($id) ?>/catatan">
                        <?= csrf_field() ?>
                        <input type="hidden" name="catatan_publik" value="<?= e((string) ($item['catatan_publik'] ?? '')) ?>">

                        <label class="field">
                            <span class="field-label">CATATAN <span class="opt">OPSIONAL</span></span>
                            <textarea class="textarea" name="catatan_internal" rows="4" placeholder="Konteks rapat, alasan keputusan, atau hal yang perlu diingat pengurus."><?= e((string) ($item['catatan_internal'] ?? '')) ?></textarea>
                        </label>

                        <div class="form-actions">
                            <button class="btn btn-solid" type="submit">SIMPAN CATATAN</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="prose prose-block">
                        <?= ($item['catatan_internal'] ?? '') !== '' ? e($item['catatan_internal']) : 'Belum ada catatan internal.' ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($mode === 'draft' && ($item['catatan_internal'] ?? '') !== ''): ?>
            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">CATATAN INTERNAL</h2>
                    <span class="panel-note">HANYA BACA DI TAHAP INI</span>
                </div>
                <div class="prose prose-block"><?= e($item['catatan_internal']) ?></div>
            </section>
        <?php endif; ?>

        <section class="panel">
            <div class="panel-head">
                <h2 class="panel-title">LOG AKTIVITAS</h2>
                <span class="panel-note">APPEND ONLY · TIDAK BISA DIUBAH</span>
            </div>

            <?php $log = is_array($item['log'] ?? null) ? $item['log'] : []; ?>

            <?php if ($log === []): ?>
                <p class="empty" style="border: 0; padding: 12px 0;">Belum ada aktivitas tercatat.</p>
            <?php else: ?>
                <ol class="log">
                    <?php foreach ($log as $entry): ?>
                        <li>
                            <span class="log-dot"></span>
                            <div class="log-main">
                                <span><strong><?= e($entry['user_nama'] ?? 'Sistem') ?></strong> <?= e(admin_action_label($entry['aksi'] ?? '')) ?></span>
                                <span class="log-time"><?= e(admin_date($entry['created_at'] ?? null)) ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <aside class="detail-side">
        <?php if ($mode === 'masuk'): ?>
            <section class="side-panel">
                <h2>TAHAP BERIKUTNYA</h2>
                <p class="panel-note" style="margin-bottom: 12px;">
                    Pindahkan ke Draft kalau rapat memutuskan aspirasi ini dikerjakan. Item tidak
                    bisa kembali ke Masuk.
                </p>

                <?php if (can('pindah.draft')): ?>
                    <form method="post" action="/masuk/<?= e($id) ?>/draft" data-confirm="Pindahkan aspirasi ini ke daftar Draft? Setelah dipindah, tombol ini hilang dan item masuk antrean kerja internal." data-confirm-label="YA, PINDAHKAN">
                        <?= csrf_field() ?>
                        <button class="btn btn-solid btn-block" type="submit">PINDAHKAN KE DRAFT</button>
                    </form>
                <?php else: ?>
                    <p class="panel-note">Kamu tidak punya izin memindahkan item ke Draft.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($mode === 'draft'): ?>
            <section class="side-panel">
                <h2>RILIS KE PUBLIK</h2>

                <?php if (!can('pindah.rilis')): ?>
                    <p class="panel-note">Kamu tidak punya izin merilis item.</p>
                <?php elseif ($statusOptions === []): ?>
                    <p class="panel-note">
                        Master status belum tersedia. Atur dulu di
                        <?php if (can('kelola.master')): ?>
                            <a href="/master" style="text-decoration: underline;">Master Status</a>.
                        <?php else: ?>
                            Master Status.
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <form class="form" method="post" action="/draft/<?= e($id) ?>/rilis" data-confirm="Rilis aspirasi ini ke halaman publik? Isi dan judulnya akan bisa dibaca siapa saja, dan item tidak bisa dihapus lagi." data-confirm-label="YA, RILIS">
                        <?= csrf_field() ?>

                        <label class="field">
                            <span class="field-label">STATUS AWAL <span class="req">WAJIB</span></span>
                            <select class="select" name="status_id" required>
                                <option value="">Pilih status kerja</option>
                                <?php foreach ($statusOptions as $option): ?>
                                    <option value="<?= e($option['id'] ?? 0) ?>"><?= e($option['nama'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <button class="btn btn-solid btn-block" type="submit">RILIS SEKARANG</button>
                        <p class="field-help">
                            Setelah rilis, item hanya bisa disembunyikan. Tidak ada tombol hapus.
                        </p>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($mode === 'rilis'): ?>
            <section class="side-panel">
                <h2>VISIBILITAS</h2>
                <p class="panel-note" style="margin-bottom: 12px;">
                    Sembunyikan dari halaman publik tanpa menghentikan status kerja.
                </p>

                <?php if (can('toggle.publik')): ?>
                    <form method="post" action="/rilis/<?= e($id) ?>/tampil"
                      data-confirm="Ubah visibilitas item ini? Perubahan langsung terlihat di halaman publik."
                      data-confirm-label="YA, UBAH">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect" value="/rilis/<?= e($id) ?>">
                        <label class="switch">
                            <input type="checkbox" name="tampil_publik" value="1" <?= $isPublic ? 'checked' : '' ?> data-autosubmit>
                            <span class="switch-track"><span class="switch-knob"></span></span>
                            <span class="switch-text"><?= $isPublic ? 'TAMPIL DI PUBLIK' : 'TERSEMBUNYI' ?></span>
                        </label>
                        <noscript>
                            <button class="btn btn-outline btn-block" type="submit" style="margin-top: 10px;">SIMPAN VISIBILITAS</button>
                        </noscript>
                    </form>
                <?php else: ?>
                    <span class="badge badge-neutral"><?= $isPublic ? 'TAMPIL DI PUBLIK' : 'TERSEMBUNYI' ?></span>
                <?php endif; ?>
            </section>

            <section class="side-panel">
                <h2>STATUS KERJA</h2>

                <?php if (!can('ubah.status')): ?>
                    <p class="panel-note">Kamu hanya bisa melihat status.</p>
                <?php elseif ($statusOptions === []): ?>
                    <p class="panel-note">Belum ada status aktif di master data.</p>
                <?php else: ?>
                    <form class="form" method="post" action="/rilis/<?= e($id) ?>/status">
                        <?= csrf_field() ?>

                        <label class="field">
                            <span class="field-label">STATUS <span class="req">WAJIB</span></span>
                            <select class="select" name="status_id" required>
                                <option value="">Pilih status kerja</option>
                                <?php foreach ($statusOptions as $option): ?>
                                    <option value="<?= e($option['id'] ?? 0) ?>" <?= (int) ($option['id'] ?? 0) === $currentStatusId ? 'selected' : '' ?>>
                                        <?= e($option['nama'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <button class="btn btn-solid btn-block" type="submit">SIMPAN STATUS</button>
                    </form>
                <?php endif; ?>
            </section>

        <?php endif; ?>
    </aside>
</div>

<?php if ($mode !== 'rilis' && can('hapus.item')): ?>
    <dialog id="dialog-hapus" class="dialog dialog-danger" aria-labelledby="hapus-judul">
        <form method="post" action="/<?= e($mode) ?>/<?= e($id) ?>/hapus" class="dialog-form">
            <?= csrf_field() ?>

            <span class="dialog-kicker">HAPUS PERMANEN</span>
            <h2 id="hapus-judul">Hapus aspirasi ini?</h2>
            <p class="dialog-copy">
                <strong><?= e($item['judul'] ?? '') ?></strong> akan hilang dari semua list dan tidak bisa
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
