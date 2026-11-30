<?php

declare(strict_types=1);

/**
 * @var array $statuses
 */
$categories = [
    'berjalan' => 'Berjalan — dihitung masih diproses',
    'selesai' => 'Selesai — pembilang persentase',
    'ditunda' => 'Ditunda',
    'dihentikan' => 'Dihentikan',
];
$canManage = can('kelola.master');
?>
<header class="page-head">
    <div>
        <span class="eyebrow">MASTER DATA</span>
        <h1 class="page-title">Status kerja</h1>
        <p class="page-sub">
            Status hanya berlaku setelah item dirilis. Kategori sistem dipakai menghitung
            transparansi, jadi jangan dihapus.
        </p>
    </div>
    <div class="head-actions">
        <span class="head-meta" style="align-self: center;"><?= e(count($statuses)) ?> STATUS</span>
        <?php if ($canManage): ?>
            <a class="btn btn-solid" href="/master/tambah">TAMBAH STATUS</a>
        <?php endif; ?>
    </div>
</header>

<?php if ($statuses === []): ?>
    <p class="empty">
        <strong>Belum ada status.</strong>
        Tambahkan setidaknya Dikerjakan, Selesai, Ditunda, dan Dihentikan sebelum merilis item.
    </p>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Status</th>
                <th>Kategori sistem</th>
                <th>Urutan</th>
                <th>Aktif</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($statuses as $row): ?>
                <?php
                $rowId = (int) ($row['id'] ?? 0);
                $isActive = (int) ($row['aktif'] ?? 0) === 1;
                $color = admin_color($row['warna'] ?? null);
                $category = (string) ($row['kategori_sistem'] ?? '');
                ?>
                <tr>
                    <td data-label="STATUS">
                        <span class="strong">
                            <span class="swatch" style="background: <?= e($color) ?>;"></span>
                            <?= e($row['nama'] ?? '') ?>
                        </span>
                        <span class="sub"><?= e($color) ?></span>
                    </td>
                    <td data-label="KATEGORI SISTEM">
                        <?= e($categories[$category] ?? $category) ?>
                    </td>
                    <td data-label="URUTAN"><?= e((int) ($row['urutan'] ?? 0)) ?></td>
                    <td data-label="AKTIF">
                        <span class="status-dot <?= $isActive ? '' : 'is-off' ?>"></span>
                        <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                    </td>
                    <td>
                        <?php if ($canManage): ?>
                            <a class="btn btn-outline btn-sm" href="/master/<?= e($rowId) ?>">UBAH</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<p class="field-help" style="margin-top: 16px;">
    Status yang sudah dipakai item tidak bisa dihapus — nonaktifkan saja. Item lama tetap
    menampilkan statusnya, tapi pilihan baru menyembunyikannya.
</p>
