<?php

declare(strict_types=1);

/**
 * @var bool $isCreate
 * @var array $target
 */
$name = admin_old('nama', (string) ($target['nama'] ?? ''));
$color = admin_old('warna', (string) ($target['warna'] ?? '#191814'));
$category = admin_old('kategori_sistem', (string) ($target['kategori_sistem'] ?? 'berjalan'));
$order = admin_old('urutan', (string) (int) ($target['urutan'] ?? 0));
$aktif = !isset($_SESSION['old']) ? (int) ($target['aktif'] ?? 1) === 1 : !empty($_SESSION['old']['aktif']);
$color = admin_color($color);
?>
<header class="page-head">
    <div>
        <a class="back" href="/master">&larr; KEMBALI KE MASTER STATUS</a>
        <span class="eyebrow" style="margin-top: 8px;">MASTER DATA</span>
        <h1 class="page-title"><?= $isCreate ? 'Tambah status' : 'Ubah status' ?></h1>
        <p class="page-sub">
            Status kerja dipakai setelah item dirilis. Nama tidak boleh duplikat.
        </p>
    </div>
</header>

<form class="form section" method="post" action="<?= $isCreate ? '/master/tambah' : '/master/' . e((int) ($target['id'] ?? 0)) ?>" data-confirm="Simpan status kerja ini? Perubahan langsung dipakai di semua item rilis." data-confirm-label="YA, SIMPAN">
    <?= csrf_field() ?>

    <div class="form-grid">
        <label class="field">
            <span class="field-label">NAMA STATUS <span class="req">WAJIB</span></span>
            <input class="input" type="text" name="nama" value="<?= e($name) ?>" maxlength="50" required placeholder="Misalnya: Menunggu Anggaran">
        </label>

        <label class="field">
            <span class="field-label">KATEGORI SISTEM <span class="req">WAJIB</span></span>
            <select class="select" name="kategori_sistem" required>
                <?php foreach ([
                    'berjalan' => 'Berjalan — masih diproses',
                    'selesai' => 'Selesai — dihitung tuntas',
                    'ditunda' => 'Ditunda',
                    'dihentikan' => 'Dihentikan',
                ] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $category === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="field-help">Menentukan hitungan di halaman transparansi.</span>
        </label>

        <div class="field">
            <span class="field-label">WARNA BADGE <span class="req">WAJIB</span></span>
            <div class="color-row">
                <input
                    class="color-picker"
                    type="color"
                    value="<?= e($color) ?>"
                    aria-label="Pilih warna badge"
                    data-color-sync="status-warna"
                >
                <input
                    class="input"
                    id="status-warna"
                    type="text"
                    name="warna"
                    value="<?= e($color) ?>"
                    maxlength="7"
                    pattern="#[0-9A-Fa-f]{6}"
                    required
                    spellcheck="false"
                >
            </div>
            <span class="field-help">Format hex 6 digit, misalnya #B33A24.</span>
        </div>

        <label class="field">
            <span class="field-label">URUTAN <span class="req">WAJIB</span></span>
            <input class="input" type="number" name="urutan" value="<?= e($order) ?>" min="0" max="999" required>
            <span class="field-help">Angka kecil tampil lebih dulu di pilihan.</span>
        </label>

        <div class="field field-full">
            <span class="field-label">STATUS <span class="req">WAJIB</span></span>
            <label class="switch" style="padding: 11px 0;">
                <input
                    type="checkbox"
                    name="aktif"
                    value="1"
                    <?= $aktif ? 'checked' : '' ?>
                    data-switch-on="AKTIF — MUNCUL DI PILIHAN"
                    data-switch-off="NONAKTIF — HANYA DI ITEM LAMA"
                >
                <span class="switch-track"><span class="switch-knob"></span></span>
                <span class="switch-text"><?= $aktif ? 'AKTIF — MUNCUL DI PILIHAN' : 'NONAKTIF — HANYA DI ITEM LAMA' ?></span>
            </label>
            <span class="field-help">Status nonaktif tidak muncul di pilihan baru, tapi item lama tetap menampilkannya.</span>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-solid" type="submit">SIMPAN STATUS</button>
        <a class="btn btn-outline" href="/master">BATAL</a>
    </div>
</form>
