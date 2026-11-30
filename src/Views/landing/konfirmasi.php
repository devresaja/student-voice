<?php
/** @var array $draft */
/** @var string|null $error */

$nama = trim((string) ($draft['nama'] ?? ''));
$kelas = trim((string) ($draft['kelas'] ?? ''));
$tampilNama = (bool) ($draft['tampil_nama'] ?? false);
$pengirim = $nama !== '' ? $nama : 'Anonim';

if ($nama !== '' && $kelas !== '') {
    $pengirim .= ' · ' . $kelas;
}
?>
<div class="page">
    <h1 class="page-title desktop-only">Periksa Sebelum Kirim</h1>
    <p class="page-lead">Setelah dikirim, aspirasi tidak bisa diubah atau dihapus.</p>

    <?php if (is_string($error) && $error !== ''): ?>
        <div class="notice notice-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="summary">
        <div class="summary-row">
            <div class="summary-head">
                <span class="summary-label">KATEGORI</span>
                <span class="tag tag-cat"><?= e(strtoupper(KATEGORI_PUBLIK[(string) $draft['kategori']] ?? (string) $draft['kategori'])) ?></span>
            </div>
            <strong class="summary-title"><?= e($draft['judul']) ?></strong>
        </div>

        <div class="hairline"></div>

        <div class="summary-block">
            <span class="summary-label">ISI ASPIRASI</span>
            <p class="summary-text"><?= nl2br(e($draft['isi'])) ?></p>
        </div>

        <div class="hairline"></div>

        <div class="summary-block">
            <span class="summary-label">PENGIRIM</span>
            <div class="summary-meta">
                <span><?= e($pengirim) ?></span>
                <?php if ($tampilNama && $nama !== ''): ?>
                    <span class="tag tag-status tag-green">TAMPIL PUBLIK</span>
                <?php else: ?>
                    <span class="tag tag-cat">TIDAK TAMPIL</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="notice">
        <span class="notice-mark">!</span>
        <span>Simpan kode pelacakan yang muncul setelah ini. Tanpa kode, kamu tidak bisa memantau aspirasi.</span>
    </div>

    <form class="form-actions" method="post" action="/konfirmasi">
        <?= csrf_field() ?>
        <a class="btn btn-outline btn-batal" href="/lapor">KEMBALI</a>
        <button class="btn btn-solid btn-next" type="submit">KIRIM &rarr;</button>
    </form>
</div>
