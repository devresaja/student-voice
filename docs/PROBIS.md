# STUDENT VOICE — Proses Bisnis (Probis) v3

Revisi setelah klarifikasi alur. Fokus: **aspirasi**. UI & stack nanti.

## Perubahan dari v2

| v2 | v3 |
|---|---|
| 1 list admin + 2 flag | **3 list terpisah** (Masuk → Draft → Rilis) |
| Status 4 (Diterima/Diproses/Selesai/Belum Dapat) | Status kerja hanya berlaku **setelah rilis**: Dikerjakan / Selesai / Ditunda / Dihentikan |
| Tidak ada delete | Ada **delete per item** + **delete all** (pakai kode konfirmasi) |
| Semua aspirasi punya status | Belum rilis = **belum punya status**, cuma tahap |

---

## 1. Tiga List (dipisah, jangan digabung)

| Tab | Isi | Bisa dihapus? | Tampil publik? |
|---|---|---|---|
| **1. Masuk** | Semua aspirasi baru dari pengirim | ✅ per item & delete all | ❌ |
| **2. Draft** | Sudah dipilih rapat untuk dikerjakan | ✅ per item saja | ❌ |
| **3. Rilis** | Sudah dirilis ke publik | ❌ (hanya hide/show) | ✅ via switch |

List ini **tiga tahap kehidupan**, bukan tiga filter dari satu data. Item berpindah maju, tidak pernah mundur.

---

## 2. Lifecycle

```
PENGIRIM submit
   ↓ dapat kode
[MASUK]  ← semua aspirasi baru, belum dinilai
   │
   ├─ rapat internal tiap 2 minggu: pilih mana yang dikerjakan
   │
   ├─ TIDAK DIPILIH → tetap di tab Masuk
   │                    └ bisa dihapus (per item / delete all)
   │
   └─ DIPILIH → [DRAFT]  ← sudah pasti dikerjakan, belum dirilis
                  │
                  ├─ bisa dihapus per item (batal pilih)
                  │
                  └─ dirilis → [RILIS]  ← tampil publik (bisa di-hide)
                                 │ status kerja:
                                 ├─ Dikerjakan
                                 ├─ Selesai
                                 ├─ Ditunda
                                 └─ Dihentikan
```

**Aturan kunci:**
- Item di tab Rilis **tidak bisa dihapus sama sekali**, hanya di-hide dari publik.
- Hide ≠ delete. Item tetap ada, statusnya tetap jalan.
- Mundur dari Rilis ke Draft: tidak ada. Kalau batal, pakai `Dihentikan`.

---

## 3. Aturan Delete

### Delete per item (tab Masuk & Draft)
- Konfirmasi biasa, sebut judul itemnya
- Tercatat: siapa, kapan, alasan (opsional)

### Delete all (HANYA tab Masuk)
- Muncul dialog dengan **kode acak** yang harus diketik ulang → anti salah pencet
- Menghapus **semua item di tab Masuk saja**
- **Tidak pernah menyentuh Draft dan Rilis**

> **Keputusan yang perlu dikonfirmasi:** delete all menghapus *semua* item di tab Masuk, atau hanya item yang *tidak dipilih* di rapat terakhir? Dua-duanya masuk akal, tapi hasilnya beda jauh.

> **Saran:** data yang dihapus tetap disimpan (soft delete), hanya hilang dari list admin. Alasannya: kode tracking pengirim tidak mati mendadak, dan Ketua/Wakil masih bisa mengaudit apa yang dihapus. Kalau mau benar-benar hapus permanen, bilang.

---

## 4. Status

### Sebelum rilis — tidak ada "status", hanya tahap
Pengirim yang lacak pakai kode akan lihat: **"Diterima — sedang ditinjau"**.

### Setelah rilis — 4 status kerja

| Status | Arti | Catatan |
|---|---|---|
| **Dikerjakan** | Sedang berjalan | |
| **Selesai** | Tuntas | Sebaiknya wajib catatan publik |
| **Ditunda** | Ditunda, belum tentu lanjut | Sebaiknya wajib alasan |
| **Dihentikan** | Dibatalkan / tidak jadi | Wajib alasan |

Status hanya bisa diubah admin. Divisi/PJ lapor ke admin secara langsung.

---

## 5. Form Aspirasi — 5 input saja

| # | Field | Wajib | Catatan |
|---|---|---|---|
| 1 | Kategori | ✅ | Kritik / Saran / Harapan |
| 2 | Judul | ✅ | singkat |
| 3 | Isi aspirasi | ✅ | bebas |
| 4 | Nama | ❌ | kosongkan = anonim |
| 5 | Kelas / unit | ❌ | kosongkan = tidak diisi |

**Yang dihapus dari versi brief** (biar simpel):
- Toggle anonim terpisah → cukup kosongkan nama
- Field "solusi/harapan" → digabung ke isi
- Penanda sensitif → dihapus (konsepnya sudah tidak jalan dengan 1 admin)
- Upload file → memang tidak ada

**Aturan:** kalau nama dikosongkan, sistem **tidak menyimpan identitas sama sekali** (bukan disimpan lalu disembunyikan).

---

## 6. Data per Item

**Dari pengirim**
`kode` · `kategori` · `judul` · `isi` · `nama` · `kelas` · `tanggal_masuk`

**Alur kerja**
`tahap` (masuk/draft/rilis/dihapus) · `tanggal_dipilih` · `tanggal_rilis` · `tampil_publik` (on/off) · `status_kerja` · `alasan`

**Catatan**
`catatan_publik` (tampil di halaman lacak) · `catatan_internal` (admin & ketua/wakil saja)

**Jejak**
`riwayat_perubahan` (siapa, kapan, apa) · `dihapus_oleh` · `dihapus_pada`

---

## 7. Hak Akses — per user, bukan per role

Model berubah dari 3 role tetap menjadi **izin per user**. Role (Ketua / Wakil / Admin / Sekretaris) hanya label tampilan, tidak lagi menentukan akses.

### Daftar izin (dari user)

| Izin | Arti |
|---|---|
| `lihat.masuk` | Melihat list Masuk |
| `lihat.draft` | Melihat list Draft / Internal |
| `pindah.draft` | Memindahkan item Masuk → Draft |
| `pindah.rilis` | Merilis item Draft → Rilis |
| `hapus.item` | Menghapus satu item |
| `hapus.semua` | Menghapus semua item di tab aktif |

### Izin yang dibutuhkan tapi belum disebut

Tanpa ini, layar tidak bisa berfungsi. Perlu dikonfirmasi:

| Izin | Kenapa perlu |
|---|---|
| `lihat.rilis` | Tab Rilis ada, harus bisa dibuka |
| `ubah.status` | Mengubah status kerja item rilis |
| `toggle.publik` | Sakelar tampil/sembunyi |
| `catatan.internal` | Menulis catatan internal |
| `kelola.user` | Menambah & mengubah user |
| `kelola.master` | Mengubah master data status |

### Matriks usulan

| Izin | Ketua | Wakil | Admin | Sekretaris |
|---|---|---|---|---|
| lihat.masuk | ✅ | ✅ | ✅ | ✅ |
| lihat.draft | ✅ | ✅ | ✅ | ✅ |
| lihat.rilis | ✅ | ✅ | ✅ | ✅ |
| pindah.draft | ❌ | ❌ | ✅ | ❌ |
| pindah.rilis | ❌ | ❌ | ✅ | ❌ |
| hapus.item | ❌ | ❌ | ✅ | ❌ |
| hapus.semua | ❌ | ❌ | ✅ | ❌ |
| ubah.status | ❌ | ❌ | ✅ | ❌ |
| toggle.publik | ❌ | ❌ | ✅ | ❌ |
| catatan.internal | ❌ | ❌ | ✅ | ❌ |
| kelola.user | ✅ | ❌ | ❌ | ❌ |
| lihat.user | ✅ | ✅ | ❌ | ❌ |
| kelola.master | ❌ | ❌ | ✅ | ❌ |

**Aturan akses pengguna (final):**
- Hanya **Ketua** yang bisa menambah dan mengubah user.
- Hanya **Ketua dan Wakil** yang bisa melihat daftar user.
- Admin dan Sekretaris tidak melihat menu Pengguna sama sekali.

### Dua masalah yang harus ditutup

**a. Escalation.** Kalau pemegang `kelola.user` bisa memberikan izin apa pun, dia bisa memberi dirinya `hapus.semua`. Minimal: hanya Ketua yang boleh mengelola user, dan tidak boleh mengubah izinnya sendiri.

**b. Tidak ada yang bisa mengawasi hapus.** Dengan model baru, Ketua bisa diberi `hapus.item` juga. Kalau itu terjadi, tidak ada pihak yang tersisa untuk mengawasi. Sebaiknya izin hapus **tidak** diberikan ke Ketua/Wakil secara default.

---

## 7b. Manajemen Pengguna

Fungsi: tambah user, ubah user, atur izin, nonaktifkan.

**Siapa boleh apa**
| Aksi | Boleh |
|---|---|
| Tambah user | Ketua |
| Ubah user / izin | Ketua |
| Nonaktifkan user | Ketua |
| Lihat daftar user | Ketua, Wakil |
| Lihat detail user | Ketua, Wakil (read-only untuk Wakil) |

**Data per user**
`nama` (wajib, nama orang — tampil di log) · `username` · `password` (hash) · `label_role` · `daftar_izin` · `aktif` · `dibuat_pada` · `terakhir_masuk`

Karena sekarang ada lebih dari satu admin, **nama wajib diisi** — tanpa itu log aktivitas tidak bisa dibaca ("admin mengubah status" tidak berarti apa-apa kalau ada 3 admin).

**Aturan**
- User tidak bisa menghapus dirinya sendiri.
- User nonaktif tidak bisa login, tapi riwayat auditnya tetap ada.
- User **tidak dihapus permanen** — dinonaktifkan, supaya jejak audit tetap valid.
- Mengubah izin tercatat di audit log.
- Minimal satu user harus tetap punya `kelola.user`, kalau tidak sistem terkunci.

---

## 7c. Master Data Status

Status kerja tidak lagi di-hardcode. Admin mengelola daftar status sendiri.

**Data per status**
`nama` · `warna` (hex badge) · `kategori_sistem` · `urutan` · `aktif`

**`kategori_sistem` wajib ada.** Ini pemetaan ke makna yang dipakai perhitungan:

| kategori_sistem | Dipakai untuk |
|---|---|
| `berjalan` | dihitung "masih diproses" |
| `selesai` | pembilang persentase penyelesaian |
| `ditunda` | dihitung terpisah |
| `dihentikan` | dihitung terpisah |

Tanpa kategori ini, halaman Transparansi tidak bisa menghitung persentase penyelesaian ketika admin menambah status baru seperti "Menunggu Anggaran".

**Aturan**
- Status default: Dikerjakan, Selesai, Ditunda, Dihentikan.
- Status yang **sudah dipakai** item tidak bisa dihapus — hanya dinonaktifkan.
- Status nonaktif tidak muncul di pilihan, tapi item lama tetap menampilkannya.
- Nama status tidak boleh duplikat.
- Mengubah status tercatat di audit log.

---

## 7d. Akibat ke Layar Admin

Setiap tombol sekarang bergantung pada izin:

| Layar | Tanpa izin |
|---|---|
| Tombol "Hapus" di list | tidak tampil |
| Tombol "Hapus semua" | tidak tampil |
| Tombol "Ke Draft" | tidak tampil |
| Tab Draft / Rilis | tetap tampil (lihat) tapi aksi hilang |
| Menu Pengguna | tidak tampil di sidebar |
| Menu Master Data | tidak tampil di sidebar |

Penting: menyembunyikan tombol **bukan** pengamanan. Backend tetap harus menolak permintaan tanpa izin, karena URL bisa diakses langsung.

---

## 7e. Log Aktivitas per Item

Setiap aspirasi punya jejak sendiri. Bukan cuma log sistem global — log ini menempel di item dan bisa dibuka dari detailnya.

**Yang dicatat**

| Aksi | Contoh entri |
|---|---|
| Dipindah ke Draft | "Ahmad Naufal memindahkan ke Draft · 26 Nov 2026 14:03" |
| Dirilis | "Ahmad Naufal merilis ke publik · 28 Nov 2026 09:12" |
| Visibility diubah | "Dwi Ramadhan menyembunyikan dari publik · 29 Nov 2026 10:40" |
| Status kerja diubah | "Ahmad Naufal mengubah status: Dikerjakan → Selesai · 30 Nov 2026 16:20" |
| Catatan publik ditambah | "Ahmad Naufal menambah catatan publik" |
| Catatan internal diubah | "Ahmad Naufal mengubah catatan internal" |
| Dihapus | "Ahmad Naufal menghapus item · alasan: duplikat" |

**Struktur data**
`item_id` · `aksi` · `nilai_lama` · `nilai_baru` · `user_id` · `user_nama` · `waktu`

**Aturan**
- Log **tidak bisa diedit atau dihapus** — append only.
- `user_nama` disimpan **salinan** saat aksi terjadi. Kalau user dinonaktifkan atau namanya diubah, log lama tetap menampilkan nama saat itu.
- Wajib tampil di halaman detail admin, bukan hanya di database.
- Log untuk aksi hapus tetap tersimpan walau itemnya sudah hilang — disimpan terpisah dan bisa dilihat Ketua/Wakil.

**Kenapa penting:** dengan banyak admin, "siapa yang mengubah" jadi pertanyaan utama saat ada masalah. Tanpa nama di log, jejaknya cuma "admin" dan tidak bisa dipertanggungjawabkan.


---

## 8. Dampak ke Halaman Publik

- **Transparansi dihitung dari item Rilis**, bukan dari semua yang masuk. Jadi angka tidak ikut goyang saat admin menghapus sampah.
- Kategori transparansi: Kritik / Saran / Harapan.
- Aspirasi yang di-hide tidak masuk hitungan publik tapi tetap tersimpan.

> **Perubahan janji publik:** brief menulis *pemeriksaan awal maks 7 hari sekolah*. Sekarang ritmenya **rapat tiap 2 minggu**. Teks di website harus ikut menyesuaikan, kalau tidak pengirim akan mengeluh karena ekspektasinya beda.

---

## 10. Update Keputusan (final)

| Poin | Keputusan |
|---|---|
| Delete all | Ada di **tab Masuk dan Draft**. Hanya bisa menghapus item di tab yang sedang aktif. |
| Delete | **Permanen**. Tidak ada keranjang sampah. |
| Item Rilis | Tidak bisa dihapus sama sekali — hanya sakelar tampil/sembunyi. |
| Nama tampilan publik | **Pilihan pengirim** di form, dengan info text. Bukan diputuskan admin. |
| Konfirmasi balik ke pengirim | Tidak ada. Hold. |

Konsekuensi yang perlu diterima:
- Delete permanen berarti kode pelacakan pengirim mati tanpa penjelasan.
- Risiko salah hapus harus ditutup dengan kode konfirmasi, bukan dengan kemampuan memulihkan.
- Tidak ada penyeimbang eksternal selain catatan Ketua/Wakil — yang juga read-only.

---

## 9. Masih Terbuka

1. **Delete all** → semua item di tab Masuk, atau hanya yang tidak dipilih?
2. **Program kerja OSIS** → masih masuk scope? Kalau iya, siapa yang approve?
3. **Pembina OSIS** → masih jadi role, atau di-drop?
4. Kalau aspirasi dihapus, kode tracking pengirim → mati atau tampil "tidak dilanjutkan"?
5. **Izin `lihat.rilis`, `ubah.status`, `toggle.publik`, `kelola.user`, `kelola.master`** → setuju ditambahkan?
6. **Siapa boleh kelola user** → hanya Ketua, atau ada super admin terpisah?
7. **Status dinamis** → boleh tambah status baru, atau hanya ubah warna & urutan?
8. **Kategori sistem** di status → setuju dipakai, atau hitungan transparansi manual?
