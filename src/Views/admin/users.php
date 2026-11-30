<?php

declare(strict_types=1);

/**
 * @var array $users
 */
$canManage = can('kelola.user');
?>
<header class="page-head">
    <div>
        <span class="eyebrow">AKSES</span>
        <h1 class="page-title">Pengguna</h1>
        <p class="page-sub">
            Hanya Ketua yang bisa menambah dan mengubah pengguna. Wakil Ketua melihat daftar ini
            tanpa bisa mengubah apa pun.
        </p>
    </div>
    <div class="head-actions">
        <span class="head-meta" style="align-self: center;"><?= e(count($users)) ?> AKUN</span>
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
        <table class="data-table">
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
                ?>
                <tr>
                    <td data-label="PENGGUNA">
                        <span class="strong"><?= e($row['nama'] ?? '') ?></span>
                        <span class="sub">@<?= e($row['username'] ?? '') ?></span>
                    </td>
                    <td data-label="PERAN"><?= e($row['label_role'] ?? 'Admin') ?></td>
                    <td data-label="IZIN">
                        <?= e(count($permissions)) ?> izin
                        <?php if (admin_is_self($row)): ?>
                            <span class="sub">Akun kamu</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="AKTIF">
                        <span class="status-dot <?= $isActive ? '' : 'is-off' ?>"></span><?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                    </td>
                    <td data-label="TERAKHIR MASUK"><?= e(admin_date($row['last_login_at'] ?? null)) ?></td>
                    <td>
                        <a class="btn btn-outline btn-sm" href="/pengguna/<?= e($rowId) ?>">
                            <?= $canManage ? 'UBAH' : 'LIHAT' ?>
                        </a>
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
