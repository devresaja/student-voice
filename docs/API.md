# Kontrak API v1

Base URL:

| Lingkungan | Base |
|---|---|
| Lokal (HTTP) | `http://localhost:8002/v1` |
| Lokal (paket deploy) | `http://localhost:8010/api/v1` |
| Produksi | `https://domain-sekolah/api/v1` |

Semua respons memakai amplop:

```json
{ "ok": true, "data": {} }
{ "ok": false, "error": "pesan" }
```

Mutasi memakai `POST` dengan body JSON. Autentikasi panel memakai session cookie `sv_session`, bukan token.

## Publik

### `POST /aspirations`

Body: `kategori`, `judul`, `isi`, `nama?`, `kelas?`, `tampil_nama` (bool).

Semua kategori diterima, termasuk `kritik` — penyaringannya terjadi di tampilan, bukan di penerimaan. Rate limit **60 kiriman per IP per jam**.

Respons: `{ "kode": "SV-7K2M-9QX4" }`

### `GET /aspirations/track/{kode}`

```json
{
  "kode": "...", "kategori": "...", "judul": "...", "tahap": "masuk|draft|rilis",
  "status": { "nama": "...", "warna": "#..." } | null,
  "catatan_publik": "...|null",
  "created_at": "...", "riwayat": [{ "aksi": "...", "created_at": "..." }]
}
```

Berlaku untuk semua kategori, termasuk kritik. Tidak pernah memuat `catatan_internal`, `nama`, `kelas`, atau `user_nama` pelaku.

### `GET /public/aspirations?kategori=&page=`

Hanya `tahap=rilis`, `tampil_publik=1`, dan `deleted_at IS NULL`. Kategori `kritik` selalu dikecualikan. 12 item per halaman.

### `GET /public/stats`

`{ terbit, selesai, persen_selesai, rata_hari, masih_diproses, per_kategori[], per_status[] }`

Dihitung dari item rilis yang tampil, tanpa kritik. Item dianggap **selesai** kalau statusnya bernama `Selesai` — bukan dari kolom kategori.

## Autentikasi

| Endpoint | Keterangan |
|---|---|
| `POST /auth/login` | Body `username`, `password`. Rate limit 20 percobaan per IP per 5 menit, plus kunci 60 menit per akun setelah salah berulang. |
| `POST /auth/logout` | Hapus sesi. |
| `GET /auth/me` | `{ user: { id, nama, username, label_role }, permissions: [] }` |

## Admin

Semua endpoint di bawah wajib sesi aktif dan izin yang sesuai. `Auth::require()` menolak dengan `401` (belum masuk) atau `403` (izin kurang).

| Endpoint | Izin |
|---|---|
| `GET /admin/summary` | salah satu `lihat.*` |
| `GET /admin/aspirations?tahap=&q=&kategori=` | `lihat.masuk` / `lihat.draft` / `lihat.rilis` |
| `GET /admin/aspirations/{id}` | sesuai tahap item |
| `POST /admin/aspirations/{id}/to-draft` | `pindah.draft` |
| `POST /admin/aspirations/{id}/release` body `status_id` | `pindah.rilis` |
| `POST /admin/aspirations/{id}/status` body `status_id` | `ubah.status` |
| `POST /admin/aspirations/{id}/visibility` body `tampil_publik` | `toggle.publik` |
| `POST /admin/aspirations/{id}/notes` body `catatan_publik`, `catatan_internal` | `catatan.internal` |
| `POST /admin/aspirations/{id}/delete` | `hapus.item` |
| `GET /admin/aspirations/trash-code?tahap=masuk\|draft` | `hapus.semua` |
| `POST /admin/aspirations/trash-all` body `tahap`, `kode_konfirmasi` | `hapus.semua` |
| `GET /admin/users` | peran `Ketua` atau `Wakil` |
| `POST /admin/users` | peran `Ketua` atau `Wakil` |
| `POST /admin/users/{id}` | peran `Ketua` atau `Wakil` |
| `GET /admin/statuses` | `ubah.status` atau `kelola.master` |
| `POST /admin/statuses` | `kelola.master` |
| `POST /admin/statuses/{id}` | `kelola.master` |

`trash-code` adalah endpoint pendukung: ia membuat kode acak berlaku **10 menit** yang harus dikirim balik ke `trash-all`.

## Aturan yang ditegakkan server

**Alur item**

- `to-draft` hanya dari `masuk`.
- `release` hanya dari `draft`, wajib `status_id` aktif.
- `status` dan `visibility` hanya untuk item `rilis`.
- Item `rilis` tidak bisa dihapus lewat endpoint mana pun.
- `trash-all` hanya untuk tahap `masuk` atau `draft`, dan kode konfirmasi harus cocok dan belum kedaluwarsa.

**Status**

- Status yang bisa dipilih hanya status aktif yang bukan status sistem.
- Pengecualian: **Selesai** adalah status sistem yang tetap bisa dipilih.
- **Dikirim** dan **Diterima** tidak pernah bisa dipilih manual, walau `status_id`-nya dikirim langsung. Server menolak dengan `422`.
- Nama status sistem tidak bisa diubah, hanya warnanya. Status sistem tidak bisa dinonaktifkan.

**Pengguna**

- `POST /admin/users` selalu membuat peran `Admin`; peran tidak bisa diubah dari panel.
- Wakil tidak bisa mengubah akun Ketua.
- Pengguna tidak bisa menonaktifkan akunnya sendiri atau mengubah izinnya sendiri.
- Perubahan ditolak bila membuat tidak ada user aktif yang memegang `kelola.user`.
- Username dan nama wajib; password minimal 8 karakter.

**Log**

Setiap mutasi menulis baris baru ke `aspiration_logs` dengan `user_id` dan salinan `user_nama`. Aksi yang dipakai: `created`, `to_draft`, `release`, `status`, `visibility`, `notes`, `delete`.

## Bentuk data aspirasi (admin)

```json
{
  "id": 12, "kode": "SV-7K2M-9QX4", "kategori": "saran", "judul": "...", "isi": "...",
  "nama": "...|null", "kelas": "...|null", "tampil_nama": true,
  "tahap": "masuk|draft|rilis", "tampil_publik": false,
  "status": { "id": 1, "nama": "Dikerjakan", "warna": "#B33A24" } | null,
  "catatan_publik": "...|null", "catatan_internal": "...|null",
  "created_at": "...", "drafted_at": "...|null", "released_at": "...|null",
  "log": [{ "aksi": "...", "user_nama": "...", "created_at": "..." }]
}
```

## Bentuk data status (admin)

```json
{
  "id": 2, "nama": "Selesai", "warna": "#2F5D50",
  "aktif": true, "sistem": true, "dipilih": true, "created_at": "..."
}
```

`dipilih` menandai status yang boleh muncul di dropdown. Nilainya `true` untuk semua status non-sistem, plus `Selesai`.
