# Kontrak API v1

Base lokal: `http://localhost:8002/v1`

Semua respons JSON:

```json
{ "ok": true, "data": {} }
{ "ok": false, "error": "pesan" }
```

Mutasi memakai `POST`. Autentikasi admin memakai session cookie (`sv_session`), bukan token.

## Publik

### `POST /aspirations`
Body JSON: `kategori` (saran|harapan), `judul`, `isi`, `nama?`, `kelas?`, `tampil_nama` (bool).

Semua kategori diterima, termasuk `kritik`. Rate limit 3 kiriman per IP per jam.

Respons: `{ "kode": "SV-7K2M-9QX4" }`

### `GET /aspirations/track/{kode}`
Respons:
```json
{
  "kode": "...", "kategori": "...", "judul": "...", "tahap": "masuk|draft|rilis",
  "status": { "nama": "...", "warna": "#..." } | null,
  "catatan_publik": "...|null",
  "created_at": "...", "riwayat": [{ "aksi": "...", "created_at": "..." }]
}
```
Berlaku untuk semua kategori, termasuk kritik. Tidak pernah memuat `catatan_internal`, `nama`, `kelas`, atau `aspiration_logs.user_nama`.

### `GET /public/aspirations?kategori=&page=`
Hanya `tahap=rilis` dan `tampil_publik=1`. Kategori `kritik` selalu dikecualikan.

### `GET /public/stats`
`{ terbit, selesai, persen_selesai, rata_hari, masih_diproses, per_kategori[], per_status[] }`

Angka dihitung dari item rilis. Kategori `kritik` tidak masuk `per_kategori`.

## Autentikasi

### `POST /auth/login`
Body: `username`, `password`. Rate limit 5 percobaan / 5 menit.

### `POST /auth/logout`

### `GET /auth/me`
`{ user: { id, nama, username, label_role }, permissions: [] }`

## Admin

Semua endpoint di bawah wajib sesi aktif dan izin yang sesuai.

| Endpoint | Izin |
|---|---|
| `GET /admin/aspirations?tahap=&q=&kategori=` | `lihat.masuk` / `lihat.draft` / `lihat.rilis` |
| `GET /admin/aspirations/{id}` | sama |
| `POST /admin/aspirations/{id}/to-draft` | `pindah.draft` |
| `POST /admin/aspirations/{id}/release` | `pindah.rilis` |
| `POST /admin/aspirations/{id}/status` body `status_id` | `ubah.status` |
| `POST /admin/aspirations/{id}/visibility` body `tampil_publik` | `toggle.publik` |
| `POST /admin/aspirations/{id}/notes` body `catatan_publik`, `catatan_internal` | `catatan.internal` |
| `POST /admin/aspirations/{id}/delete` | `hapus.item` |
| `POST /admin/aspirations/trash-all` body `tahap`, `kode_konfirmasi` | `hapus.semua` |
| `GET /admin/users` | `lihat.user` |
| `POST /admin/users` | `kelola.user` |
| `POST /admin/users/{id}` | `kelola.user` |
| `GET /admin/statuses` | `ubah.status` |
| `POST /admin/statuses` | `kelola.master` |
| `POST /admin/statuses/{id}` | `kelola.master` |

### Aturan yang ditegakkan server

- `hapus.semua` hanya untuk `tahap` = `masuk` atau `draft`. `rilis` ditolak.
- Item `rilis` tidak bisa dihapus lewat endpoint mana pun.
- `release` hanya dari `draft`, dan wajib mengisi `status_id`.
- Setiap mutasi menulis baris baru ke `aspiration_logs` dengan `user_id` dan salinan `user_nama`.
- Pengguna tidak bisa mengubah izin miliknya sendiri, dan tidak bisa menghapus dirinya sendiri.
- Hanya satu user wajib tetap memegang `kelola.user`.

### Bentuk data aspirasi (admin)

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
