-- Sinkronkan izin: Ketua dan Wakil penuh, Ketua selalu semua.

DELETE FROM user_permissions
WHERE user_id IN (SELECT id FROM users WHERE username IN ('ketua.osis', 'wakil.osis'));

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
