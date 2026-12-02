-- Data contoh untuk demo lokal. Bukan untuk produksi.
-- Jalankan setelah schema.sql dan seed.sql.

SET NAMES utf8mb4;

DELETE FROM aspiration_logs;
DELETE FROM aspirations;
ALTER TABLE aspirations AUTO_INCREMENT = 1;
ALTER TABLE aspiration_logs AUTO_INCREMENT = 1;

INSERT INTO aspirations
    (kode, kategori, judul, isi, nama, kelas, tampil_nama, tahap, tampil_publik, status_id,
     catatan_publik, catatan_internal, created_at, drafted_at, released_at)
VALUES
    -- Masuk
    ('SV-7K2M-9QX4', 'saran', 'Jam istirahat terlalu singkat', 'Istirahat cuma 15 menit, belum sempat ke kantin dan sholat. Kalau bisa ditambah jadi 20 menit.', 'Nadia Putri', 'XI RPL 2', 1, 'masuk', 0, NULL, NULL, NULL, '2026-11-24 08:14:00', NULL, NULL),
    ('SV-3P8T-6HWD', 'harapan', 'Tempat sampah terpisah di kantin', 'Supaya sampah plastik nggak campur dengan sisa makanan. Bisa ditambah satu tempat sampah lagi di dekat meja panjang.', 'Rizky', 'XII TKJ 1', 1, 'masuk', 0, NULL, NULL, NULL, '2026-11-25 10:02:00', NULL, NULL),
    ('SV-9WQ1-2LKJ', 'kritik', 'Kursi ruang 12 banyak yang rusak', 'Sudah tiga bulan tidak diperbaiki, beberapa siswa harus berdiri saat pelajaran.', NULL, NULL, 0, 'masuk', 0, NULL, NULL, NULL, '2026-11-26 13:40:00', NULL, NULL),

    -- Draft
    ('SV-5RT2-8NMX', 'saran', 'Wifi aula sering putus', 'Waktu acara sekolah, koneksi di aula hilang timbul. Mungkin perlu satu titik akses tambahan.', 'Dinda', 'XI AKL 1', 1, 'draft', 0, NULL, NULL, NULL, '2026-11-20 09:11:00', '2026-11-26 14:03:00', NULL),
    ('SV-2MN8-4VBC', 'harapan', 'Lampu taman belakang diperbaiki', 'Area taman belakang gelap kalau sore. Banyak yang lewat situ pulang sekolah.', NULL, NULL, 0, 'draft', 0, NULL, NULL, NULL, '2026-11-21 15:20:00', '2026-11-26 14:05:00', NULL),

    -- Rilis
    ('SV-8JD3-5TYU', 'saran', 'Usulan jam istirahat ditambah', 'Istirahat 15 menit terasa kurang, terutama kalau harus ke kantin dan sholat.', 'Nadia Putri', 'XI RPL 2', 1, 'rilis', 1, 2,
     'Sudah diajukan ke waka kesiswaan. Perubahan jadwal menunggu persetujuan dan akan mulai semester depan.',
     'Belum ada anggaran perubahan jadwal. Jangan janji tanggal ke pengirim.',
     '2026-11-12 08:30:00', '2026-11-19 14:00:00', '2026-11-20 09:15:00'),
    ('SV-6QW9-1ERT', 'harapan', 'Tempat sampah terpisah di lorong', 'Supaya siswa terbiasa memilah sampah sejak di sekolah.', NULL, NULL, 0, 'rilis', 1, 2,
     'Sudah dipasang dua tempat sampah terpisah di lorong lantai 1 dan 2.',
     NULL,
     '2026-11-10 11:05:00', '2026-11-19 14:10:00', '2026-11-21 10:40:00'),
    ('SV-4ZX7-0PLK', 'saran', 'Lampu koridor lantai 2 mati', 'Lampu di koridor dekat ruang guru sudah mati sejak minggu lalu.', NULL, NULL, 0, 'rilis', 1, 1,
     'Sudah dilaporkan ke bagian sarana. Penggantian dijadwalkan bulan ini.',
     'Menunggu jadwal teknisi dari pihak sekolah.',
     '2026-11-15 07:45:00', '2026-11-19 14:12:00', '2026-11-22 08:00:00'),
    ('SV-1CVB-7NMA', 'harapan', 'Kantin buka lebih awal', 'Supaya siswa yang datang pagi bisa sarapan sebelum masuk kelas.', 'Fajar', 'X AKL 2', 1, 'rilis', 1, 3,
     'Masih dibahas bersama pengelola kantin, belum ada keputusan.',
     NULL,
     '2026-11-18 06:50:00', '2026-11-19 14:15:00', '2026-11-23 09:30:00');

INSERT INTO aspiration_logs (aspiration_id, aksi, user_id, user_nama, created_at)
SELECT id, 'created', NULL, 'Pengirim', created_at FROM aspirations;

INSERT INTO aspiration_logs (aspiration_id, aksi, user_id, user_nama, created_at)
SELECT id, 'to_draft', 3, 'Ahmad Naufal', drafted_at FROM aspirations WHERE drafted_at IS NOT NULL;

INSERT INTO aspiration_logs (aspiration_id, aksi, user_id, user_nama, created_at, nilai_lama, nilai_baru)
SELECT a.id, 'release', 3, 'Ahmad Naufal', a.released_at, 'draft', 'Dikerjakan'
FROM aspirations a WHERE a.released_at IS NOT NULL;

INSERT INTO aspiration_logs (aspiration_id, aksi, user_id, user_nama, created_at, nilai_lama, nilai_baru)
SELECT a.id, 'status', 3, 'Ahmad Naufal', DATE_ADD(a.released_at, INTERVAL 2 DAY), 'Dikerjakan', s.nama
FROM aspirations a
JOIN status_master s ON s.id = a.status_id
WHERE a.tahap = 'rilis' AND s.nama <> 'Dikerjakan';
