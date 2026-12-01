<?php

declare(strict_types=1);

/**
 * @var array $users
 */
$canManage = can('kelola.user');
$actorRole = (string) (current_user()['label_role'] ?? '');
?>
<header class="page-head page-head-split">
    <div>
        <span class="eyebrow">AKSES</span>
        <h1 class="page-title">Pengguna</h1>
        <p class="page-sub">
            Ketua dan Wakil bisa mengubah izin pengguna lain. Wakil tidak bisa mengubah akun Ketua,
            dan tidak ada yang bisa mengubah izinnya sendiri.
        </p>
    </div>

    <div class="head-actions">
        <span class="head-meta"><?= e(count($users)) ?> AKUN</span>
        <?php if ($canManage): ?>
            <a class="btn btn-solid" href="/pengguna/tambah">TAMBAH PENGGUNA</a>
        <?php endif; ?>
    </div>
</header>

<?php if ($users === []): ?>
    <p class="empty">
        <strong>Belum ada pengguna.</strong>
        Akun Ketua, Wakil, dan Admin akan muncul di sini setelah API terhubung.
    </p>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table user-table">
            <thead>
            <tr>
                <th>Pengguna</th>
                <th>Peran</th>
                <th>Izin</th>
                <th>Aktif</th>
                <th>Terakhir masuk</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $row): ?>
                <?php
                $rowId = (int) ($row['id'] ?? 0);
                $permissions = admin_user_permissions($row);
                $isActive = (int) ($row['aktif'] ?? 0) === 1;
                $isSelf = admin_is_self($row);
                $targetRole = (string) ($row['label_role'] ?? 'Admin');
                $locked = $isSelf || ($actorRole === 'Wakil' && $targetRole === 'Ketua');
                $canEdit = $canManage && !$locked;
                ?>
                <tr>
                    <td data-label="PENGGUNA">
                        <span class="strong"><?= e($row['nama'] ?? '') ?></span>
                        <span class="sub">@<?= e($row['username'] ?? '') ?></span>
                    </td>
                    <td data-label="PERAN"><?= e($targetRole) ?></td>
                    <td data-label="IZIN">
                        <?= e(count($permissions)) ?> izin
                        <?php if ($isSelf): ?>
                            <span class="sub">Akun kamu</span>
                        <?php elseif ($actorRole === 'Wakil' && $targetRole === 'Ketua'): ?>
                            <span class="sub">Terkunci</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="AKTIF">
                        <span class="status-dot <?= $isActive ? '' : 'is-off' ?>"></span><?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                    </td>
                    <td data-label="TERAKHIR MASUK"><?= e(admin_date($row['last_login_at'] ?? null)) ?></td>
                    <td data-label="">
                        <?php if ($canEdit): ?>
                            <a class="btn btn-outline btn-sm" href="/pengguna/<?= e($rowId) ?>">UBAH</a>
                        <?php else: ?>
                            <a class="btn btn-outline btn-sm" href="/pengguna/<?= e($rowId) ?>" aria-disabled="true">LIHAT</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<p class="field-help" style="margin-top: 16px;">
    Pengguna tidak dihapus permanen. Nonaktifkan akunnya supaya jejak audit lama tetap terbaca.
</p>
