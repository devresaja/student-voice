# Prototype & Design — Figma

**Figma:** https://www.figma.com/design/PPJK5LCygpLYtOtSet7q6D/Student-Voice

File punya tiga page. Hanya **Design** yang jadi acuan; dua lainnya arsip.

## `Design` — acuan utama

31 frame dalam 4 section, semuanya memakai arah visual **Kertas**:

| Section | Isi |
|---|---|
| `01 — User · Mobile` | 8 layar |
| `02 — User · Desktop` | 4 layar |
| `03 — Admin · Mobile` | 14 layar |
| `04 — Admin · Desktop` | 5 layar |

### Arah visual — Kertas

| Elemen | Nilai |
|---|---|
| Latar | `#F4F1E8` krem hangat |
| Teks | `#191814` hitam arang |
| Aksen | `#B33A24` merah bata |
| Selesai / positif | `#2F5D50` hijau tua |
| Pemisah | garis hitam 2px (besar), 1px (dalam), `#D8D1BF` (hairline) |
| Sudut | 0 — semua kotak |
| Bayangan | tidak ada |
| Gradasi | tidak ada |

Angka adalah elemen utama: 52–84px untuk metrik yang jadi jangkar halaman, dengan label kapital kecil di bawahnya.

### Aturan yang sudah diterapkan di kode

- Landing tidak menampilkan jumlah aspirasi masuk — hanya `terbit`, `selesai`, dan `% selesai`.
- Dashboard admin menampilkan semua angka, termasuk `masuk`.
- Hapus semua hanya ada di tab Masuk dan Draft.
- Item Rilis tidak punya tombol hapus — hanya sakelar tampil/sembunyi.
- Detail item menampilkan log aktivitas.
- Pengguna: Ketua dan Wakil bisa mengubah, Admin tidak melihat menunya.
- Detail aspirasi di landing dan panel memakai dua kolom pada layar ≥900px.

## `Prototype` — arsip

Eksplorasi awal: tiga arah visual (Kertas, Sinyal, Grafit) dan 33 layar versi navy lama. Disimpan sebagai jejak keputusan, **bukan acuan pengerjaan**. Jangan menyalin dari halaman ini.

## `Logo`

Tiga konsep mark, semuanya turunan dari inisial SV:

| Konsep | Status |
|---|---|
| `01 Blok SV` | **dipakai** — dua huruf bertumpuk dalam blok padat |
| `02 Garis SV` | alternatif, tidak dipakai |
| `03 Lingkar SV` | alternatif, tidak dipakai |

Dari `01 Blok SV` diturunkan favicon set: `favicon.svg`, `favicon.ico`, dan `apple-touch-icon.png`. Ketiganya ada di `landing/assets/` dan `admin/assets/`.

## Yang belum ada di file

- Prototype klik (semua frame statis)
- State kosong, error, dan loading
- Versi tablet
