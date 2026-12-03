# Keputusan Proyek

Catatan apa yang sudah diputuskan dan sedang berlaku di kode. Kalau ada yang berubah, barisnya diperbarui — bukan ditambah baris baru yang bertentangan.

## Produk

| # | Hal | Keputusan |
|---|---|---|
| 1 | Stack | PHP native + MySQL, tanpa framework, tanpa Composer |
| 2 | Tahap item | **Masuk → Draft → Rilis**. Hanya maju, tidak mundur |
| 3 | Admin | **3 list terpisah**, bukan filter dari satu daftar |
| 4 | Status | Berlaku sejak item masuk; Dikirim dipakai otomatis saat kirim, Diterima saat masuk Draft |
| 5 | Status kerja | **Master data**, bisa ditambah admin |
| 6 | Delete | **Permanen**, tanpa keranjang sampah |
| 7 | Delete all | Ada di tab **Masuk dan Draft**, pakai kode konfirmasi 10 menit |
| 8 | Item Rilis | Tidak bisa dihapus — hanya sakelar tampil/sembunyi |
| 9 | Nama pengirim | Pilihan pengirim di form; kosong berarti benar-benar tidak disimpan |
| 10 | Kategori | Kritik, Saran, Harapan |
| 11 | Form | 5 kolom, tanpa upload file |
| 12 | Hak akses | **Per user**, bukan per role |
| 13 | Kelola pengguna | **Ketua dan Wakil** |
| 14 | Lihat pengguna | Ketua dan Wakil |
| 15 | Konfirmasi balik ke pengirim | Tidak ada |
| 16 | Log per item | Wajib: siapa, kapan, apa yang berubah |
| 17 | Ritme tinjauan | Rapat internal tiap 2 minggu |
| 18 | Kategori **Kritik** | **Internal OSIS** — tidak muncul di landing, aspirasi terbit, transparansi |
| 19 | Urutan kategori di form | Saran → Harapan → Kritik |
| 20 | Peran pengguna | Ketua, Wakil, Admin. Tanpa Sekretaris, tanpa Pembina |
| 21 | Program kerja OSIS | Di luar scope |
| 22 | Transparansi | Dihitung dari item rilis yang tampil, tanpa kritik |

## Status

| # | Hal | Keputusan |
|---|---|---|
| 1 | Status bawaan | Dikirim, Diterima, Dikerjakan, Selesai, Ditunda, Dihentikan |
| 2 | Status sistem | **Dikirim, Diterima, Selesai** — nama terkunci, tidak bisa dinonaktifkan, warna tetap bisa diubah |
| 3 | Dikirim & Diterima | Tidak pernah muncul di dropdown; terjadi otomatis lewat alur |
| 4 | Selesai | Terkunci namanya, **boleh dipilih**, dan selalu di urutan paling bawah |
| 5 | Penyelesaian | Ditentukan oleh nama status `Selesai`, bukan kolom kategori terpisah |
| 6 | Kolom `kategori_sistem` | **Dihapus** dari database |
| 7 | Urutan | Tidak diisi dari panel; status sistem tampil lebih dulu, Selesai dipaksa terakhir |

## Pengguna

| # | Hal | Keputusan |
|---|---|---|
| 1 | Siapa yang mengelola | Ketua dan Wakil |
| 2 | Wakil vs Ketua | Wakil **tidak bisa** mengubah akun Ketua |
| 3 | Izin sendiri | Siapa pun tidak bisa mengubah izinnya sendiri atau menonaktifkan akunnya sendiri |
| 4 | Peran user baru | Selalu **Admin**; peran tidak bisa diubah dari panel |
| 5 | Hapus user | Tidak ada; user dinonaktifkan supaya jejak audit tetap sah |
| 6 | Pengaman terakhir | Perubahan ditolak kalau membuat tidak ada user aktif pemegang `kelola.user` |
| 7 | Menu Pengguna | Hanya tampil untuk Ketua dan Wakil |

## Teknis

| # | Hal | Keputusan |
|---|---|---|
| 1 | Struktur repo | Tiga docroot (`landing`, `admin`, `api`) + `src` bersama |
| 2 | Deploy | **Satu docroot**: `/`, `/admin`, `/api` |
| 3 | Pemanggilan API | `http` saat dev, `local` saat deploy (hosting memblokir request keluar) |
| 4 | Konfigurasi | `.env` saat dev, `config.php` saat deploy — tidak pernah `.env` di `htdocs` |
| 5 | Base path | Diturunkan dari `SCRIPT_NAME`, bukan diatur manual |
| 6 | Migrasi | Perubahan skema lewat `database/schema.sql` + berkas di `database/migrations/` |
| 7 | Tes | Tes fungsional dan browser dijalankan manual sebelum commit |

## Masih terbuka

| # | Pertanyaan | Dampak |
|---|---|---|
| 1 | Kode pelacakan untuk item yang dihapus — dibiarkan mati, atau tampil "tidak dilanjutkan"? | Pengirim tidak mendapat penjelasan apa pun saat itemnya dihapus |
| 2 | Rate limit 60 kiriman/jam per IP cukup longgar; sekolah biasanya keluar lewat satu IP publik | Perlu ditinjau setelah dipakai nyata |
| 3 | CSP belum dipasang | Butuh audit inline style/script lebih dulu |
