# Arsitektur & Rencana Teknis

Stack: **PHP native + MySQL**. Tanpa framework, tanpa Composer, tanpa build step.

## Prinsip

1. **Satu webroot.** Hanya `public/` yang bisa diakses lewat web. Kode, konfigurasi, dan data di luar itu.
2. **Tanpa dependency eksternal.** Kalau sekolah perlu migrasi hosting, cukup copy folder + import SQL.
3. **Izin ditegakkan di backend.** Menyembunyikan tombol bukan pengamanan.
4. **Log append-only.** Riwayat tidak pernah diubah atau dihapus.

## Struktur folder

```
public/                 # webroot
  index.php             # front controller, satu-satunya entry point
  .htaccess             # rewrite ke index.php
  assets/css|js|img/

app/
  Core/
    Router.php
    Database.php        # PDO wrapper, prepared statement only
    Auth.php            # login, session, password_hash
    Guard.php           # cek izin per aksi
    Request.php
    Response.php
    View.php
  Controllers/
    PublicController.php    # beranda, tentang, aspirasi terbit, transparansi
    AspirationController.php # form, konfirmasi, simpan, lacak
    AdminController.php      # dashboard
    InboxController.php      # list masuk, draft, rilis
    StatusController.php     # master data status
    UserController.php       # kelola pengguna
  Models/
    Aspiration.php
    AspirationLog.php
    StatusMaster.php
    User.php
    Permission.php
  Views/
    layouts/
    public/
    admin/

config/
  config.php            # base url, environment
  database.php          # kredensial (jangan di commit)

database/
  schema.sql
  seed.sql

storage/
  logs/
  exports/
  backup/
```

## Skema data (rencana)

### `users`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | INT PK | |
| nama | VARCHAR(100) | wajib — dipakai di log |
| username | VARCHAR(50) | unik |
| password_hash | VARCHAR(255) | `password_hash()` |
| label_role | VARCHAR(30) | label tampilan saja |
| aktif | TINYINT | nonaktif, bukan dihapus |
| created_at | DATETIME | |
| last_login_at | DATETIME NULL | |

### `user_permissions`
| Kolom | Tipe | Catatan |
|---|---|---|
| user_id | INT FK | |
| permission | VARCHAR(40) | mis. `hapus.semua` |

PK gabungan `(user_id, permission)`.

### `aspirations`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | BIGINT PK | internal, tidak pernah tampil di URL |
| kode | VARCHAR(20) | unik, acak, dipakai pengirim |
| kategori | ENUM | kritik / saran / harapan |
| judul | VARCHAR(150) | |
| isi | TEXT | |
| nama | VARCHAR(100) NULL | null = anonim |
| kelas | VARCHAR(50) NULL | |
| tampil_nama | TINYINT | pilihan pengirim |
| tahap | ENUM | masuk / draft / rilis |
| tampil_publik | TINYINT | default 0 |
| status_id | INT FK NULL | hanya terisi setelah rilis |
| created_at | DATETIME | |
| drafted_at | DATETIME NULL | |
| released_at | DATETIME NULL | |
| deleted_at | DATETIME NULL | hard delete → tetap catat di log |

### `aspiration_logs`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | BIGINT PK | |
| aspiration_id | BIGINT | tetap ada walau item dihapus |
| aksi | VARCHAR(40) | |
| nilai_lama | VARCHAR(100) NULL | |
| nilai_baru | VARCHAR(100) NULL | |
| user_id | INT NULL | sistem = null |
| user_nama | VARCHAR(100) | **salinan** saat aksi terjadi |
| created_at | DATETIME | |

Append only. Tidak ada UPDATE/DELETE pada tabel ini.

### `status_master`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | INT PK | |
| nama | VARCHAR(50) | unik |
| warna | CHAR(7) | hex badge |
| kategori_sistem | ENUM | berjalan / selesai / ditunda / dihentikan |
| urutan | INT | |
| aktif | TINYINT | |

`kategori_sistem` wajib — dipakai menghitung persentase penyelesaian di halaman transparansi.

### `notes`
Catatan publik dan internal dipisah kolom, bukan tabel terpisah, supaya tidak bisa tertukar saat query:

`aspirations.catatan_publik TEXT NULL` · `aspirations.catatan_internal TEXT NULL`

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

Cek di satu tempat (`Guard::can($izin)`), dipanggil di setiap controller sebelum aksi.

## Keamanan minimum

- `password_hash()` / `password_verify()`
- PDO prepared statement di semua query
- Kode pelacakan: `random_bytes()` → base32, bukan urutan ID
- Rate limit form & endpoint lacak (per IP)
- Session `httponly`, `secure`, `samesite=lax`
- CSRF token di semua form
- Escape output dengan `htmlspecialchars()`
- `.env`/config di luar webroot

## Yang harus diputuskan sebelum coding

Lihat [`KEPUTUSAN.md`](KEPUTUSAN.md).
