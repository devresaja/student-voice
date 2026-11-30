# Prototype & Design — Figma

**Figma:** https://www.figma.com/design/PPJK5LCygpLYtOtSet7q6D/Student-Voice?node-id=3-2&t=KuB80RXnEVTIGCuS-1

File punya dua page:

## 1. `prototype`

Eksplorasi awal — 3 arah visual (Kertas, Sinyal, Grafit) plus 33 layar versi navy lama. Disimpan sebagai arsip keputusan, bukan acuan pengerjaan.

## 2. `Design`

**Acuan utama.** Semua layar memakai arah visual **Kertas**, 31 frame dalam 4 section:

| Section | Isi |
|---|---|
| `01 · User — Mobile` | 8 layar |
| `02 · User — Desktop` | 4 layar |
| `03 · Admin — Mobile` | 14 layar |
| `04 · Admin — Desktop` | 5 layar |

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

### Aturan yang sudah diterapkan

- **Landing user tidak menampilkan jumlah aspirasi masuk.** Hanya `terbit`, `selesai`, dan `% selesai`.
- Dashboard admin menampilkan semua angka, termasuk `masuk`.
- Delete all hanya ada di tab Masuk dan Draft.
- Item Rilis tidak punya tombol hapus — hanya sakelar tampil/sembunyi.
- Detail item menampilkan **log aktivitas**: siapa, kapan, apa yang berubah.
- Pengguna: hanya Ketua yang bisa mengubah, Wakil read-only.

### Belum ada di file

- Interaksi klik (prototype masih statis)
- State kosong / error / loading
- Versi tablet
