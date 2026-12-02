-- Seed awal. Password semua akun: admin123
-- Ganti sebelum dipakai sungguhan.

INSERT INTO status_master (nama, warna, urutan, aktif, sistem) VALUES
    ('Dikirim',           '#191814', 0, 1, 1),
    ('Diterima',          '#9A6100', 1, 1, 1),
    ('Dikerjakan',        '#B33A24', 2, 1, 0),
    ('Selesai',           '#2F5D50', 3, 1, 1),
    ('Ditunda',           '#9A6100', 4, 1, 0),
    ('Dihentikan',        '#B3261E', 5, 1, 0);

INSERT INTO users (nama, username, password_hash, label_role, aktif) VALUES
    ('Salsabila Rahma', 'ketua.osis',  '$2y$10$4uXHYT./1wdd8J4Q8S4q6O5fZ6GKEg6rLc8CqwJla45bq9YqCO1S.', 'Ketua', 1),
    ('Dwi Ramadhan',    'wakil.osis',  '$2y$10$4uXHYT./1wdd8J4Q8S4q6O5fZ6GKEg6rLc8CqwJla45bq9YqCO1S.', 'Wakil', 1),
    ('Ahmad Naufal',    'admin.osis',  '$2y$10$4uXHYT./1wdd8J4Q8S4q6O5fZ6GKEg6rLc8CqwJla45bq9YqCO1S.', 'Admin', 1);

-- Ketua dan Wakil mendapat seluruh izin.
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
    SELECT 'kelola.user' UNION ALL
    SELECT 'lihat.user' UNION ALL
    SELECT 'kelola.master'
) p
WHERE u.username IN ('ketua.osis', 'wakil.osis');

-- Admin mengurus aspirasi, tanpa akses pengguna.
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
