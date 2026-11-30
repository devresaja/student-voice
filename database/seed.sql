-- Seed awal. Password semua akun: admin123
-- Ganti sebelum dipakai sungguhan.

INSERT INTO status_master (nama, warna, kategori_sistem, urutan, aktif) VALUES
    ('Dikerjakan',       '#B33A24', 'berjalan',   1, 1),
    ('Selesai',          '#2F5D50', 'selesai',    2, 1),
    ('Ditunda',          '#9A6100', 'ditunda',    3, 1),
    ('Dihentikan',       '#B3261E', 'dihentikan', 4, 1);

INSERT INTO users (nama, username, password_hash, label_role, aktif) VALUES
    ('Salsabila Rahma', 'ketua.osis',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ketua', 1),
    ('Dwi Ramadhan',    'wakil.osis',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Wakil', 1),
    ('Ahmad Naufal',    'admin.osis',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 1);

INSERT INTO user_permissions (user_id, permission)
SELECT u.id, p.permission FROM users u
JOIN (
    SELECT 'lihat.masuk' AS permission UNION ALL
    SELECT 'lihat.draft' UNION ALL
    SELECT 'lihat.rilis' UNION ALL
    SELECT 'lihat.user'  UNION ALL
    SELECT 'kelola.user'
) p
WHERE u.username = 'ketua.osis';

INSERT INTO user_permissions (user_id, permission)
SELECT u.id, p.permission FROM users u
JOIN (
    SELECT 'lihat.masuk' AS permission UNION ALL
    SELECT 'lihat.draft' UNION ALL
    SELECT 'lihat.rilis' UNION ALL
    SELECT 'lihat.user'
) p
WHERE u.username = 'wakil.osis';

INSERT INTO user_permissions (user_id, permission)
SELECT u.id, p.permission FROM users u
JOIN (
    SELECT 'lihat.masuk' AS permission UNION ALL
    SELECT 'lihat.draft' UNION ALL
    SELECT 'lihat.rilis' UNION ALL
    SELECT 'pindah.draft' UNION ALL
    SELECT 'pindah.rilis' UNION ALL
    SELECT 'hapus.item' UNION ALL
    SELECT 'hapus.semua' UNION ALL
    SELECT 'ubah.status' UNION ALL
    SELECT 'toggle.publik' UNION ALL
    SELECT 'catatan.internal' UNION ALL
    SELECT 'kelola.master'
) p
WHERE u.username = 'admin.osis';
