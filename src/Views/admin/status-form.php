<?php

declare(strict_types=1);

/**
 * @var bool $isCreate
 * @var array $target
 */
$name = admin_old('nama', (string) ($target['nama'] ?? ''));
$color = admin_old('warna', (string) ($target['warna'] ?? '#191814'));
$isSystem = !$isCreate && (int) ($target['sistem'] ?? 0) === 1;
$aktif = !isset($_SESSION['old']) ? (int) ($target['aktif'] ?? 1) === 1 : !empty($_SESSION['old']['aktif']);
$color = admin_color($color);
?>
<header class="page-head">
    <div>
        <a class="back" href="/master">&larr; KEMBALI KE MASTER STATUS</a>
        <span class="eyebrow" style="margin-top: 8px;">MASTER DATA</span>
        <h1 class="page-title"><?= $isCreate ? 'Tambah status' : 'Ubah status' ?></h1>
        <p class="page-sub">
            Status dipakai sejak aspirasi masuk. Nama tidak boleh duplikat.
        </p>
    </div>
</header>

<form class="form section" method="post" action="<?= $isCreate ? '/master/tambah' : '/master/' . e((int) ($target['id'] ?? 0)) ?>" data-confirm="Simpan status kerja ini? Perubahan langsung dipakai di semua item rilis." data-confirm-label="YA, SIMPAN">
    <?= csrf_field() ?>

    <div class="form-grid">
        <label class="field">
            <span class="field-label">NAMA STATUS <?= $isSystem ? '<span class="opt">TERKUNCI</span>' : '<span class="req">WAJIB</span>' ?></span>
            <input class="input" type="text" name="nama" value="<?= e($name) ?>" maxlength="50" required placeholder="Misalnya: Menunggu Anggaran" <?= $isSystem ? 'readonly' : '' ?>>
            <?php if ($isSystem): ?>
                <span class="field-help">Status sistem. Yang bisa diubah hanya warnanya.</span>
            <?php endif; ?>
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

        <?php if ($isSystem): ?>
            <div class="field field-full">
                <span class="field-label">STATUS</span>
                <div class="fixed-value">Selalu aktif</div>
                <span class="field-help">Status sistem dipakai di setiap alur, jadi tidak bisa dinonaktifkan.</span>
            </div>
        <?php else: ?>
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
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button class="btn btn-solid" type="submit">SIMPAN STATUS</button>
        <a class="btn btn-outline" href="/master">BATAL</a>
    </div>
</form>
