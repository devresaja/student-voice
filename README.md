# Student Voice

Platform aspirasi digital SMK MedikaCom. Siswa, guru, dan tenaga kependidikan menyampaikan aspirasi tanpa akun; OSIS mengelolanya lewat panel admin.

**Status: dalam pengerjaan.** Fondasi repo sudah ada, fitur dikerjakan per bagian.

## Stack

PHP 8.1+ tanpa framework, MySQL 8 / MariaDB 10.6+, tanpa Composer, tanpa build step.

## Struktur

```
landing/        docroot situs publik
admin/          docroot panel admin
api/            docroot JSON API
src/            kode bersama
  Core/         Router, Database, Auth, Csrf, RateLimit, View, Json
  Support/      Env, helpers
  Views/        template PHP
database/       schema.sql, seed.sql
docs/           probis, arsitektur, keputusan, prototype
storage/        log & export (di luar webroot)
```

Tiga docroot terpisah supaya nanti bisa dipisah per subdomain tanpa mengubah kode.

## Menjalankan lokal

Butuh PHP 8.1+ dan MySQL yang jalan.

```bash
cp .env.example .env
mysql -u root -p -e "CREATE DATABASE student_voice CHARACTER SET utf8mb4"
mysql -u root -p student_voice < database/schema.sql
mysql -u root -p student_voice < database/seed.sql
```

Tiga server, tiga port:

```bash
php -S localhost:8000 -t landing landing/index.php
php -S localhost:8001 -t admin   admin/index.php
php -S localhost:8002 -t api     api/index.php
```

Akun seed: `ketua.osis`, `wakil.osis`, `admin.osis` — password `admin123`. Ganti sebelum dipakai.

## API

Base: `http://localhost:8002/v1`. Semua respons memakai amplop:

```json
{ "ok": true, "data": {} }
{ "ok": false, "error": "pesan" }
```

Autentikasi admin memakai session cookie `sv_session` (bukan token). Frontend di port lain harus mengirim request dengan `credentials: "include"`; origin yang diizinkan diatur lewat `CORS_ALLOWED_ORIGINS`.

### Endpoint publik

| Endpoint | Keterangan |
|---|---|
| `POST /aspirations` | Buat aspirasi (`saran`/`harapan`). Rate limit 3 per IP per jam. Mengembalikan `{ kode }`. |
| `GET /aspirations/track/{kode}` | Snapshot publik berdasarkan kode. Tanpa identitas, catatan internal, atau nama pelaku log. |
| `GET /public/aspirations?kategori=&page=` | Hanya item `rilis`, `tampil_publik=1`, kategori selain `kritik`. 12 item per halaman. |
| `GET /public/stats` | Statistik dari item rilis yang tampil; `kritik` tidak dihitung. |

Kode pelacakan dibuat dari `random_bytes()` dengan alfabet base32, format `SV-XXXX-XXXX`. Kalau `nama` kosong, kolom `nama` disimpan `NULL` (anonim), bukan disimpan lalu disembunyikan.

### Endpoint autentikasi

| Endpoint | Keterangan |
|---|---|
| `POST /auth/login` | Body `username`, `password`. Rate limit 5 percobaan per IP per 5 menit. |
| `POST /auth/logout` | Hapus sesi. |
| `GET /auth/me` | `{ user: { id, nama, username, label_role }, permissions: [] }`. |

### Endpoint admin

Semua endpoint admin memerlukan sesi aktif dan izin yang sesuai; `Auth::require()` menolak dengan `401` (belum masuk) atau `403` (izin kurang).

| Endpoint | Izin |
|---|---|
| `GET /admin/summary` | salah satu `lihat.*` |
| `GET /admin/aspirations?tahap=&q=&kategori=` | `lihat.masuk` / `lihat.draft` / `lihat.rilis` |
| `GET /admin/aspirations/{id}` | izin lihat sesuai tahap item |
| `POST /admin/aspirations/{id}/to-draft` | `pindah.draft` |
| `POST /admin/aspirations/{id}/release` (body `status_id`) | `pindah.rilis` |
| `POST /admin/aspirations/{id}/status` (body `status_id`) | `ubah.status` |
| `POST /admin/aspirations/{id}/visibility` (body `tampil_publik`) | `toggle.publik` |
| `POST /admin/aspirations/{id}/notes` (body `catatan_publik`, `catatan_internal`) | `catatan.internal` |
| `POST /admin/aspirations/{id}/delete` | `hapus.item` |
| `GET /admin/aspirations/trash-code?tahap=masuk\|draft` | `hapus.semua` |
| `POST /admin/aspirations/trash-all` (body `tahap`, `kode_konfirmasi`) | `hapus.semua` |
| `GET /admin/users` | `lihat.user` |
| `POST /admin/users` | `kelola.user` |
| `POST /admin/users/{id}` | `kelola.user` |
| `GET /admin/statuses` | `ubah.status` |
| `POST /admin/statuses` | `kelola.master` |
| `POST /admin/statuses/{id}` | `kelola.master` |

`GET /admin/aspirations/trash-code` adalah endpoint pendukung di luar kontrak: ia membuat kode konfirmasi acak (berlaku 10 menit) yang harus dikirim ulang ke `trash-all`. Tanpa endpoint ini UI tidak punya kode untuk ditampilkan.

Aturan yang ditegakkan server:

- `trash-all` hanya untuk tahap `masuk` dan `draft`, dan kode konfirmasi harus cocok dengan sesi.
- Item `rilis` tidak bisa dihapus lewat endpoint mana pun.
- `release` hanya dari `draft`, wajib `status_id` aktif yang valid.
- Perubahan status dan visibilitas hanya untuk item `rilis`.
- Setiap mutasi aspirasi menulis baris baru ke `aspiration_logs`; `user_nama` adalah salinan saat aksi terjadi. Aksi yang dipakai: `created`, `to_draft`, `release`, `status`, `visibility`, `notes`, `delete`.
- Pengguna tidak bisa mengubah izinnya sendiri atau menonaktifkan akunnya sendiri.
- Perubahan izin ditolak kalau membuat tidak ada user aktif yang memegang `kelola.user`.

### Catatan implementasi

- `rata_hari` pada `/public/stats` adalah rata-rata `DATEDIFF(released_at, created_at)` item rilis yang tampil, dibulatkan satu desimal.
- Daftar admin mengembalikan `{ items, total }`; daftar pengguna dan status juga memakai bentuk yang sama.
- Endpoint API memakai JSON dan session cookie. CSRF token form tidak dipakai di API karena kontrak membekukan body JSON; cookie memakai `HttpOnly` dan `SameSite=Lax`.

Detail kontrak lengkap: [`docs/API.md`](docs/API.md).

## Aturan produk

- Aspirasi masuk lewat form publik, dapat kode pelacakan, lalu masuk daftar admin.
- Tiga tahap: **Masuk** → **Draft** → **Rilis**. Item hanya berjalan maju.
- Item rilis tidak bisa dihapus, hanya disembunyikan.
- Kategori **Kritik** hanya untuk internal OSIS; tidak pernah tampil di halaman publik.
- Hak akses per user, bukan per role. Hanya Ketua yang bisa mengelola pengguna.
- Setiap perubahan status tercatat di `aspiration_logs` beserta nama pelaku.

Detail lengkap: [`docs/PROBIS.md`](docs/PROBIS.md).

## Prototype

https://www.figma.com/design/PPJK5LCygpLYtOtSet7q6D/Student-Voice — page **Design**.

Arah visual: latar krem `#F4F1E8`, tinta `#191814`, aksen merah bata `#B33A24`, hijau selesai `#2F5D50`. Tanpa gradasi, tanpa bayangan, sudut 0.

## Lisensi

Internal SMK MedikaCom.
