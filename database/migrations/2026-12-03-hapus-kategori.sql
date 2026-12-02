-- Hapus kategori sistem. Penyelesaian ditandai oleh status "Selesai".
-- Dikirim, Diterima, dan Selesai adalah status sistem: nama terkunci, hanya warna bisa diubah.

INSERT INTO status_master (nama, warna, urutan, aktif, sistem)
SELECT 'Selesai', '#2F5D50', 2, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM status_master WHERE LOWER(nama) = 'selesai');

UPDATE status_master
SET sistem = 1
WHERE LOWER(nama) IN ('dikirim', 'diterima', 'selesai');

ALTER TABLE status_master DROP COLUMN kategori_sistem;
