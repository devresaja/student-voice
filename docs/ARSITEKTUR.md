# Arsitektur

Stack: **PHP native + MySQL**. Tanpa framework, tanpa Composer, tanpa build step.

## Dua bentuk runtime

| | Pengembangan | Deploy |
|---|---|---|
| Docroot | tiga: `landing/`, `admin/`, `api/` | satu: `htdocs/` |
| Alamat | `:8000`, `:8001`, `:8002` | `/`, `/admin`, `/api` |
| Pemanggilan API | HTTP (curl) | in-process |
| Konfigurasi | `.env` | `config.php` |

Kode sumbernya sama. Bedanya hanya di `API_MODE` dan folder mana yang dijadikan docroot.

## Struktur folder

```
landing/            docroot situs publik
  index.php         front controller + definisi rute
  assets/
  .htaccess         jadi .htaccess htdocs saat deploy

admin/              docroot panel
  index.php         front controller + definisi rute
  lib/admin.php     guard, helper view, daftar izin
  pages/            satu berkas per layar
  actions/          satu berkas per aksi POST
  assets/
  .htaccess

api/                docroot JSON API
  index.php         entrypoint HTTP (header, CORS, OPTIONS)
  handler.php       pembangun router, dipakai dua jalur
  support.php       helper payload + pembungkus api_route()
  routes/           public.php, auth.php, admin.php
  .htaccess

src/                kode bersama
  bootstrap.php     config, session, header, konstanta BASE_URL
  Core/             Router, Database, Auth, Csrf, RateLimit, View, Json, Url, Request
  Models/           Aspiration, StatusMaster, User, ActivityLog
  Support/          Env, helpers, ApiClient, LocalApi
  Views/            landing/ dan admin/

database/           schema, seed, demo, migrations
tools/              build-deploy.php, serve-build.php
docs/               dokumen ini
storage/logs/       log PHP
```

## Alur permintaan

Landing dan admin:

```
Apache/.htaccess → index.php → Router → pages/*.php → View::render()
```

API (HTTP langsung):

```
.htaccess → api/index.php → header + CORS → handler.php → Router → routes/*.php → Json
```

API (dipanggil panel):

```
admin/pages/x.php → ApiClient::get() → LocalApi::call() → handler.php → Router → Json
                                      ↑ respons ditangkap, bukan dikirim
```

`LocalApi` menyetel `REQUEST_METHOD`, `REQUEST_URI`, `$_GET`, dan badan JSON sementara, menjalankan router yang sama, lalu mengembalikan hasilnya sebagai array. `Json::intercept()` yang membuat respons tidak langsung `exit`.

## Base path

`BASE_URL` diturunkan otomatis dari `dirname($_SERVER['SCRIPT_NAME'])`:

| Entrypoint | `BASE_URL` |
|---|---|
| `htdocs/index.php` | `''` |
| `htdocs/admin/index.php` | `/admin` |
| `htdocs/api/index.php` | `/api` |

Router membuang awalan itu sebelum mencocokkan rute, jadi semua rute tetap ditulis dari akar aplikasi (`/masuk`, `/v1/public/stats`).

Tautan di HTML tidak ditulis ulang satu per satu. `View::render()` merender halaman, lalu `Url::rewriteHtml()` menggeser `href`, `action`, `src`, dan `data-action` yang diawali `/`. `Request::redirect()` memakai `Url::to()` untuk header `Location`.

## Mode API

| `API_MODE` | Perilaku |
|---|---|
| `http` (default) | `ApiClient` memanggil `API_BASE_URL` dengan curl, mengoper cookie sesi |
| `local` | `ApiClient` menjalankan router API di proses yang sama |

Hosting gratis memblokir permintaan keluar dari server, jadi deploy memakai `local`. Di mode ini tidak ada soket, tidak ada CORS, dan tidak ada masalah session lock.

## Skema data

### `users`

| Kolom | Tipe | Catatan |
|---|---|---|
| id | INT PK | |
| nama | VARCHAR(100) | wajib, dipakai di log |
| username | VARCHAR(50) | unik |
| password_hash | VARCHAR(255) | `password_hash()` |
| label_role | VARCHAR(30) | `Ketua` / `Wakil` / `Admin` |
| aktif | TINYINT | nonaktif, bukan dihapus |
| failed_attempts | INT | penghitung salah password |
| locked_until | DATETIME NULL | kunci sementara per akun |
| last_login_at | DATETIME NULL | |
| created_at / updated_at | DATETIME | |

### `user_permissions`

PK gabungan `(user_id, permission)`, cascade saat user dihapus. Daftar izin ada di bawah.

### `status_master`

| Kolom | Tipe | Catatan |
|---|---|---|
| id | INT PK | |
| nama | VARCHAR(50) | unik |
| warna | CHAR(7) | hex badge |
| urutan | INT | urutan tampil; tidak diisi dari panel |
| aktif | TINYINT | |
| sistem | TINYINT | 1 = status bawaan alur |

Status sistem: **Dikirim**, **Diterima**, **Selesai**. Nama terkunci, warna bebas, tidak bisa dinonaktifkan.

### `aspirations`

| Kolom | Tipe | Catatan |
|---|---|---|
| id | BIGINT PK | internal, tidak pernah tampil di URL |
| kode | VARCHAR(20) | unik, acak, dipakai pengirim |
| kategori | ENUM | kritik / saran / harapan |
| judul | VARCHAR(150) | |
| isi | TEXT | |
| nama | VARCHAR(100) NULL | NULL = anonim, bukan disembunyikan |
| kelas | VARCHAR(50) NULL | |
| tampil_nama | TINYINT | pilihan pengirim |
| tahap | ENUM | masuk / draft / rilis |
| tampil_publik | TINYINT | default 0 |
| status_id | INT FK NULL | terisi sejak item masuk |
| catatan_publik / catatan_internal | TEXT NULL | dipisah kolom, bukan tabel |
| created_at / drafted_at / released_at | DATETIME | |
| deleted_at / deleted_by | NULL | disiapkan untuk soft delete, belum dipakai |

`deleted_at` dan `deleted_by` sengaja dibiarkan: query sudah menyaring `deleted_at IS NULL`, jadi kalau nanti hapus diubah jadi soft delete, tidak perlu mengubah query. Untuk sekarang hapus tetap permanen.

### `aspiration_logs`

`aspiration_id`, `aksi`, `nilai_lama`, `nilai_baru`, `user_id`, `user_nama`, `created_at`.

Append only. **Tidak ada foreign key** ke `aspirations` — log harus tetap hidup walau itemnya sudah dihapus. `user_nama` adalah salinan saat aksi terjadi.

### `rate_limits`

`bucket` (PK), `hits`, `window_start`. Dipakai bersama oleh landing, panel, dan API.

## Daftar izin

```
lihat.masuk
lihat.draft
lihat.rilis
pindah.draft
pindah.rilis
hapus.item
hapus.semua
ubah.status
toggle.publik
catatan.internal
kelola.user
lihat.user
kelola.master
```

Ditegakkan di server lewat `Auth::require()` (API) dan `admin_guard()` / `admin_guard_any()` (panel). Menyembunyikan tombol bukan pengamanan.

## Keamanan dasar

- `password_hash()` / `password_verify()` bcrypt.
- PDO prepared statement di semua query; nama kolom dinamis diambil dari allowlist.
- Kode pelacakan dari `random_bytes()`, alfabet base32, format `SV-XXXX-XXXX`.
- CSRF token di semua form POST (`Csrf::verify()`); token kosong ditolak.
- Cookie `HttpOnly`, `SameSite=Lax`, `Secure` mengikuti `SESSION_SECURE`.
- Rate limit per IP disimpan di tabel `rate_limits`.
- Header `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Konfigurasi tidak pernah berada di luar kendali: `.env` diabaikan git, `.htaccess` menolak `config.php`, `src/`, dan berkas SQL.
