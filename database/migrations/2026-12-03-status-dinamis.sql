-- Status sistem: Dikirim dan Diterima.
-- Urutan & kategori sistem tidak lagi dipakai di UI; kategori diturunkan dari nama.
-- Catatan: kolom `sistem` ditambahkan sekali lewat ALTER di bawah.

ALTER TABLE status_master
    ADD COLUMN sistem TINYINT(1) NOT NULL DEFAULT 0 AFTER aktif;

-- Rapikan status "diterima" yang sudah ada supaya jadi status sistem.
UPDATE status_master
SET nama = 'Diterima', sistem = 1, warna = '#9A6100'
WHERE LOWER(nama) = 'diterima';

INSERT INTO status_master (nama, warna, kategori_sistem, urutan, aktif, sistem)
SELECT 'Dikirim', '#191814', 'berjalan', 0, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM status_master WHERE LOWER(nama) = 'dikirim');

UPDATE aspirations a
JOIN status_master s ON LOWER(s.nama) = 'dikirim'
SET a.status_id = s.id
WHERE a.tahap = 'masuk';

UPDATE aspirations a
JOIN status_master s ON LOWER(s.nama) = 'diterima'
SET a.status_id = s.id
WHERE a.tahap = 'draft';
