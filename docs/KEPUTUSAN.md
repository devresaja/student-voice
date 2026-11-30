# Keputusan Proyek

Daftar apa yang sudah pasti dan apa yang masih menunggu jawaban. Diperbarui setiap ada keputusan baru.

## Sudah diputuskan

| # | Hal | Keputusan |
|---|---|---|
| 1 | Stack | PHP native + MySQL, tanpa framework |
| 2 | Hosting | Disediakan pihak sekolah |
| 3 | Struktur admin | **3 list terpisah**: Masuk, Draft, Rilis |
| 4 | Status | Hanya berlaku **setelah rilis** |
| 5 | Status kerja | **Master data** — bisa ditambah admin |
| 6 | Delete | **Permanen**, tanpa keranjang sampah |
| 7 | Delete all | Ada di tab **Masuk dan Draft**, pakai kode konfirmasi |
| 8 | Item Rilis | Tidak bisa dihapus — hanya sakelar tampil/sembunyi |
| 9 | Nama pengirim | **Pilihan pengirim** di form, dengan info text |
| 10 | Kategori | Kritik, Saran, Harapan |
| 11 | Form | 5 kolom, tanpa upload file |
| 12 | Hak akses | **Per user**, bukan per role |
| 13 | Kelola pengguna | **Hanya Ketua** |
| 14 | Lihat pengguna | **Ketua dan Wakil** |
| 15 | Konfirmasi balik | Tidak ada — hold |
| 16 | Log per item | Wajib: siapa, kapan, apa yang berubah |
| 17 | Ritme tinjauan | Rapat internal tiap 2 minggu |
| 18 | Kategori **Kritik** | **Internal OSIS saja** — tidak muncul di halaman publik (landing, aspirasi terbit, transparansi) |
| 19 | Urutan kategori di form | Saran · Harapan · Kritik |
| 20 | Peran pengguna | Ketua, Wakil, Admin — **tanpa Sekretaris** |

## Masih terbuka

| # | Pertanyaan | Kenapa penting |
|---|---|---|
| 1 | Cakupan **delete all** — semua item di tab, atau hanya yang tidak dipilih rapat terakhir? | Bedanya besar: bisa menghapus aspirasi baru yang belum sempat dinilai |
| 2 | **Program kerja OSIS** masih masuk scope? | Sudah dijawab: **tidak** — di-drop |
| 3 | **Pembina OSIS** jadi role sistem, atau approval di luar sistem? | Menentukan apakah perlu role keempat |
| 4 | Kode pelacakan item terhapus — mati total, atau tampil "tidak dilanjutkan"? | Menentukan apakah pengirim mendapat penjelasan |
| 5 | Izin tambahan yang belum disebut (`ubah.status`, `toggle.publik`, `kelola.master`) — setuju? | Tanpa ini layar admin tidak bisa berfungsi |
| 6 | Status baru boleh ditambah, atau hanya ubah warna & urutan? | Menentukan seberapa longgar master data |
| 7 | Admin cadangan kalau Ketua tidak aktif | Saat ini sistem bisa terkunci total |

## Catatan risiko

1. **Escalation izin.** Pemegang `kelola.user` bisa memberi dirinya izin hapus. Batasi ke Ketua, dan tolak perubahan izin milik sendiri.
2. **Pengawasan hapus.** Kalau Ketua juga diberi `hapus.item`, tidak ada pihak yang mengawasi penghapusan permanen.
3. **Tanpa konfirmasi balik**, tingkat penolakan akan tinggi di awal dan pengirim tidak tahu alasannya.
4. **Hard delete** membuat kode pelacakan mati mendadak. Kalau pengirim komplain, tidak ada yang bisa ditunjukkan.
