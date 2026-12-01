<?php

declare(strict_types=1);

/**
 * @var bool $isCreate
 * @var bool $readOnly
 * @var array $target
 * @var bool $isSelf
 */
$selectedPermissions = admin_old_array('permissions', admin_user_permissions($target));
$currentPermissions = admin_user_permissions($target);
$name = admin_old('nama', (string) ($target['nama'] ?? ''));
$username = admin_old('username', (string) ($target['username'] ?? ''));
$role = admin_old('label_role', (string) ($target['label_role'] ?? 'Admin'));
$aktif = !isset($_SESSION['old']) ? (int) ($target['aktif'] ?? 1) === 1 : !empty($_SESSION['old']['aktif']);
?>
<header class="page-head">
    <div>
        <a class="back" href="/pengguna">&larr; KEMBALI KE PENGGUNA</a>
        <span class="eyebrow" style="margin-top: 8px;">PENGGUNA</span>
        <h1 class="page-title"><?= $isCreate ? 'Tambah pengguna' : 'Ubah pengguna' ?></h1>
        <p class="page-sub">
            <?php if ($readOnly): ?>
                Wakil Ketua hanya bisa melihat data ini. Perubahan hanya boleh dilakukan Ketua.
            <?php else: ?>
                Isi nama orang, bukan jabatan — nama ini yang muncul di log aktivitas.
            <?php endif; ?>
        </p>
    </div>
    <div class="head-meta">
        <?php if (!$isCreate): ?>
            <span>DIBUAT <?= e(strtoupper(admin_date($target['created_at'] ?? null, false))) ?></span>
        <?php endif; ?>
    </div>
</header>

<?php if (!$isCreate): ?>
    <dl class="meta-grid">
        <div class="meta-item">
            <dt class="meta-label">NAMA</dt>
            <dd class="meta-value"><?= e($target['nama'] ?? '') ?></dd>
        </div>
        <div class="meta-item">
            <dt class="meta-label">USERNAME</dt>
            <dd class="meta-value">@<?= e($target['username'] ?? '') ?></dd>
        </div>
        <div class="meta-item">
            <dt class="meta-label">PERAN</dt>
            <dd class="meta-value"><?= e($target['label_role'] ?? 'Admin') ?></dd>
        </div>
        <div class="meta-item">
            <dt class="meta-label">STATUS AKUN</dt>
            <dd class="meta-value"><?= (int) ($target['aktif'] ?? 0) === 1 ? 'Aktif' : 'Nonaktif' ?></dd>
        </div>
        <div class="meta-item">
            <dt class="meta-label">TERAKHIR MASUK</dt>
            <dd class="meta-value"><?= e(admin_date($target['last_login_at'] ?? null)) ?></dd>
        </div>
        <div class="meta-item">
            <dt class="meta-label">JUMLAH IZIN</dt>
            <dd class="meta-value"><?= e(count($currentPermissions)) ?></dd>
        </div>
    </dl>
<?php endif; ?>

<?php if ($readOnly): ?>
    <section class="section">
        <div class="section-head">
            <h2>Izin</h2>
            <span class="count"><?= e(count($currentPermissions)) ?> IZIN</span>
        </div>

        <?php if ($currentPermissions === []): ?>
            <p class="empty" style="border: 0;">Akun ini tidak punya izin apa pun.</p>
        <?php else: ?>
            <div class="permission-static" style="padding-top: 14px;">
                <?php foreach ($currentPermissions as $permission): ?>
                    <span><?= e(ADMIN_PERMISSIONS[$permission] ?? $permission) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <form class="form section" method="post" action="<?= $isCreate ? '/pengguna/tambah' : '/pengguna/' . e((int) ($target['id'] ?? 0)) ?>" data-confirm="Simpan perubahan pengguna ini? Izin yang dicentang langsung berlaku." data-confirm-label="YA, SIMPAN">
        <?= csrf_field() ?>

        <div class="form-grid">
            <label class="field">
                <span class="field-label">NAMA LENGKAP <span class="req">WAJIB</span></span>
                <input class="input" type="text" name="nama" value="<?= e($name) ?>" maxlength="100" required autocomplete="name">
                <span class="field-help">Muncul di log: “Ahmad Naufal memindahkan ke Draft”.</span>
            </label>

            <label class="field">
                <span class="field-label">USERNAME <span class="req">WAJIB</span></span>
                <input class="input" type="text" name="username" value="<?= e($username) ?>" maxlength="50" required autocomplete="username" spellcheck="false">
            </label>

            <label class="field">
                <span class="field-label">PASSWORD <?= $isCreate ? '<span class="req">WAJIB</span>' : '<span class="opt">OPSIONAL</span>' ?></span>
                <input class="input" type="password" name="password" <?= $isCreate ? 'required' : '' ?> autocomplete="new-password" minlength="8">
                <span class="field-help">
                    <?= $isCreate ? 'Minimal 8 karakter.' : 'Kosongkan kalau tidak ingin mengganti password.' ?>
                </span>
            </label>

            <label class="field">
                <span class="field-label">PERAN <span class="req">WAJIB</span></span>
                <select class="select" name="label_role" required>
                    <?php foreach (ADMIN_ROLES as $option): ?>
                        <option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="field-help">Peran hanya label tampilan. Akses tetap ditentukan izin di bawah.</span>
            </label>

            <div class="field field-full">
                <span class="field-label">STATUS AKUN <span class="req">WAJIB</span></span>
                <label class="switch" style="padding: 11px 0;">
                    <input
                        type="checkbox"
                        name="aktif"
                        value="1"
                        <?= $aktif ? 'checked' : '' ?>
                        <?= $isSelf ? 'disabled' : '' ?>
                        data-switch-on="AKTIF — BOLEH MASUK"
                        data-switch-off="NONAKTIF — TIDAK BOLEH MASUK"
                    >
                    <span class="switch-track"><span class="switch-knob"></span></span>
                    <span class="switch-text"><?= $aktif ? 'AKTIF — BOLEH MASUK' : 'NONAKTIF — TIDAK BOLEH MASUK' ?></span>
                </label>
                <span class="field-help">User nonaktif tidak bisa login, tapi riwayat auditnya tetap ada.</span>
            </div>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h2 class="panel-title">IZIN</h2>
                <span class="panel-note">
                    <?= $isSelf ? 'IZIN MILIK SENDIRI TIDAK BISA DIUBAH' : 'CENTANG YANG DIBERIKAN' ?>
                </span>
            </div>

            <?php if ($isSelf): ?>
                <p class="field-help" style="margin-bottom: 10px;">
                    Kamu sedang mengubah akun sendiri. Izin dikunci supaya tidak terjadi eskalasi.
                </p>
            <?php endif; ?>

            <?php foreach (ADMIN_PERMISSION_GROUPS as $group => $permissions): ?>
                <div class="section" style="margin-top: 18px;">
                    <div class="section-head" style="border-bottom-width: 1px;">
                        <h2 style="font-size: 9px;"><?= e($group) ?></h2>
                        <?php if ($group === 'PENGHAPUSAN'): ?>
                            <span class="count" style="color: var(--red);">TIDAK UNTUK KETUA / WAKIL</span>
                        <?php endif; ?>
                    </div>

                    <div class="check-grid">
                        <?php foreach ($permissions as $permission): ?>
                            <?php $checked = in_array($permission, $selectedPermissions, true); ?>
                            <label class="check <?= $group === 'PENGHAPUSAN' ? 'check-danger' : '' ?>">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="<?= e($permission) ?>"
                                    <?= $checked ? 'checked' : '' ?>
                                    <?= $isSelf ? 'disabled' : '' ?>
                                >
                                <span>
                                    <strong><?= e(ADMIN_PERMISSIONS[$permission] ?? $permission) ?></strong>
                                    <small><?= e($permission) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <div class="form-actions">
            <button class="btn btn-solid" type="submit">SIMPAN PENGGUNA</button>
            <a class="btn btn-outline" href="/pengguna">BATAL</a>
        </div>
    </form>
<?php endif; ?>
