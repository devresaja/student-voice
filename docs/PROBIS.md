# Proses Bisnis

Fokus: alur aspirasi dari dikirim sampai selesai, dan siapa boleh apa.

## 1. Tiga tahap

| Tahap | Isi | Bisa dihapus? | Tampil publik? |
|---|---|---|---|
| **Masuk** | Semua aspirasi baru | Ya, per item dan hapus semua | Tidak |
| **Draft** | Sudah dipilih rapat untuk dikerjakan | Ya, per item dan hapus semua | Tidak |
| **Rilis** | Sudah diumumkan | Tidak — hanya sembunyikan | Ya, lewat sakelar |

Tiga tahap ini bukan filter dari satu daftar, tapi posisi item. Item hanya bergerak maju.

```
Pengirim kirim form
   → dapat kode pelacakan
[MASUK]  status: Dikirim
   → rapat internal tiap 2 minggu
   → tidak dipilih: tetap di Masuk, bisa dihapus
   → dipilih: pindah ke [DRAFT]  status: Diterima
        → dirilis: pindah ke [RILIS]  status: Dikerjakan / Selesai / Ditunda / Dihentikan
```

Mundur dari Rilis ke Draft tidak ada. Kalau batal, pakai status **Dihentikan**.

## 2. Status

Status berlaku sejak item masuk, bukan hanya setelah rilis. Dua status dipakai otomatis oleh sistem:

| Status | Kapan terisi | Bisa dipilih manual? |
|---|---|---|
| **Dikirim** | Otomatis saat aspirasi dikirim | Tidak |
| **Diterima** | Otomatis saat item dipindah ke Draft | Tidak |
| **Dikerjakan** | Saat merilis atau mengubah status | Ya |
| **Selesai** | Saat merilis atau mengubah status | Ya |
| **Ditunda** | Saat mengubah status | Ya |
| **Dihentikan** | Saat mengubah status | Ya |

Aturan:

- **Dikirim, Diterima, Selesai** adalah status sistem. Namanya terkunci, tidak bisa dinonaktifkan, warnanya tetap bisa diubah.
- **Dikirim** dan **Diterima** tidak pernah muncul di dropdown mana pun. Server juga menolak kalau id-nya dikirim langsung.
- **Selesai** boleh dipilih dan selalu tampil paling bawah, karena itu aksi penutup.
- Status kerja boleh ditambah admin. Status baru otomatis status biasa.
- Status yang sudah dipakai item tidak bisa dihapus, hanya dinonaktifkan. Item lama tetap menampilkan statusnya.

Penyelesaian dihitung dari **nama status `Selesai`**. Tidak ada kolom kategori terpisah.

## 3. Hapus

### Per item

Ada di tab Masuk dan Draft. Konfirmasi menyebut judul dan kode item. Aktornya tercatat di log.

### Hapus semua

Ada di tab Masuk dan Draft, hanya menghapus item di tab yang sedang dibuka. Alurnya:

1. Admin menekan "Hapus semua".
2. Muncul dialog berisi kode acak.
3. Kode harus diketik ulang, berlaku 10 menit.
4. Item di tab itu dihapus permanen.

Item di tab Rilis tidak pernah tersentuh.

### Konsekuensi

Hapus bersifat **permanen**. Kode pelacakan pengirim langsung mati dan tidak ada penjelasan otomatis. Ini diterima supaya tidak ada keranjang sampah yang jadi beban.

## 4. Form aspirasi

| # | Field | Wajib | Catatan |
|---|---|---|---|
| 1 | Kategori | Ya | Saran, Harapan, Kritik |
| 2 | Judul | Ya | Singkat |
| 3 | Isi | Ya | Bebas |
| 4 | Nama | Tidak | Kosong = anonim |
| 5 | Kelas / unit | Tidak | Kosong = tidak diisi |

Kalau nama dikosongkan, sistem **tidak menyimpan identitas sama sekali** — bukan disimpan lalu disembunyikan.

Setelah kirim, pengirim mendapat kode `SV-XXXX-XXXX` dan bisa memantau lewat halaman Lacak. Kode dibuat dari `random_bytes()`, bukan urutan id.

## 5. Data per item

**Dari pengirim:** `kode`, `kategori`, `judul`, `isi`, `nama`, `kelas`, `tampil_nama`, `created_at`.

**Alur:** `tahap`, `drafted_at`, `released_at`, `tampil_publik`, `status_id`.

**Catatan:** `catatan_publik` (tampil di halaman Lacak) dan `catatan_internal` (hanya panel).

**Jejak:** baris di `aspiration_logs` — siapa, kapan, apa yang berubah.

## 6. Izin dan peran

Akses ditentukan **izin per user**, bukan per peran. Peran hanya label dan dipakai untuk dua hal khusus: mengelola pengguna dan melihat daftar pengguna.

### Daftar izin

| Izin | Arti |
|---|---|
| `lihat.masuk` | Membuka tab Masuk |
| `lihat.draft` | Membuka tab Draft |
| `lihat.rilis` | Membuka tab Rilis |
| `pindah.draft` | Memindahkan item Masuk → Draft |
| `pindah.rilis` | Merilis item Draft → Rilis |
| `hapus.item` | Menghapus satu item |
| `hapus.semua` | Menghapus semua item di tab aktif |
| `ubah.status` | Mengubah status kerja |
| `toggle.publik` | Menyembunyikan / menampilkan item rilis |
| `catatan.internal` | Menulis catatan publik dan internal |
| `lihat.user` | Melihat daftar pengguna |
| `kelola.user` | Menambah dan mengubah pengguna |
| `kelola.master` | Mengelola master status |

### Bawaan per peran

| Izin | Ketua | Wakil | Admin |
|---|---|---|---|
| lihat.masuk / draft / rilis | Ya | Ya | Ya |
| pindah.draft / pindah.rilis | Ya | Ya | Ya |
| hapus.item / hapus.semua | Ya | Ya | Ya |
| ubah.status / toggle.publik / catatan.internal | Ya | Ya | Ya |
| kelola.master | Ya | Ya | Ya |
| lihat.user | Ya | Ya | Tidak |
| kelola.user | Ya | Ya | Tidak |

Bawaan ini titik awal, bukan aturan mati — izin tiap user bisa diatur sendiri.

### Yang tidak bisa dilakukan siapa pun

- Mengubah izinnya sendiri.
- Menonaktifkan akunnya sendiri.
- Membuat sistem tanpa satu pun user aktif pemegang `kelola.user`.

## 7. Manajemen pengguna

| Aksi | Boleh |
|---|---|
| Tambah user | Ketua, Wakil |
| Ubah user dan izin | Ketua, Wakil |
| Nonaktifkan user | Ketua, Wakil |
| Lihat daftar user | Ketua, Wakil |
| Ubah akun Ketua | Ketua saja — Wakil ditolak |

Aturan tambahan:

- User baru selalu berperan **Admin**; peran tidak bisa diubah dari panel.
- Password minimal 8 karakter, disimpan dengan `password_hash()`.
- Nama wajib, karena dipakai di log aktivitas.
- User tidak dihapus permanen, hanya dinonaktifkan, supaya riwayat audit tetap sah.
- Menu Pengguna hanya muncul untuk Ketua dan Wakil.

## 8. Master status

Admin dengan `kelola.master` mengelola daftar status.

- Nama status tidak boleh duplikat.
- Status baru selalu status biasa, tidak bisa ditandai sistem.
- Status sistem hanya bisa diubah warnanya.
- Urutan tampil tidak diisi dari panel. Status sistem tampil lebih dulu, `Selesai` dipaksa paling akhir, sisanya mengikuti id.

## 9. Log aktivitas

Setiap item punya jejak sendiri, bisa dibuka dari detailnya.

| Aksi | Contoh entri |
|---|---|
| Masuk | "Pengirim mengirim aspirasi" |
| Pindah ke Draft | "Ahmad Naufal memindahkan ke Draft" |
| Rilis | "Ahmad Naufal merilis ke publik" |
| Visibilitas | "Dwi Ramadhan menyembunyikan dari publik" |
| Status | "Dikerjakan → Selesai" |
| Catatan | "Ahmad Naufal menambah catatan publik" |
| Hapus | "Ahmad Naufal menghapus item" |

Log **append only** — tidak pernah diubah atau dihapus. `user_nama` disimpan sebagai salinan saat aksi terjadi, jadi log lama tetap benar walau user dinonaktifkan atau namanya berubah.

## 10. Halaman publik

| Halaman | Isi |
|---|---|
| Beranda | Ringkasan, angka terbit / selesai / persen selesai |
| Lapor | Form aspirasi |
| Lacak | Status dan catatan publik berdasarkan kode |
| Aspirasi terbit | Daftar item rilis yang tampil |
| Transparansi | Statistik dari item rilis |
| Tentang | Penjelasan program |

Aturan tampilan:

- **Kritik tidak pernah muncul** di halaman publik mana pun: beranda, aspirasi terbit, transparansi.
- Item yang disembunyikan tidak masuk hitungan publik, tapi tetap tersimpan.
- Landing tidak menampilkan jumlah aspirasi masuk — hanya terbit, selesai, dan persen selesai.
- Rata-rata hari dihitung dari `released_at - created_at`.

## 11. Di luar scope

- Program kerja OSIS.
- Peran Pembina OSIS.
- Upload lampiran.
- Konfirmasi balik ke pengirim.
- Notifikasi email.
- Keranjang sampah / pemulihan item.
