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
