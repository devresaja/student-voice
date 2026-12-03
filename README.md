# Student Voice

Platform aspirasi digital SMK MedikaCom. Siswa, guru, dan tenaga kependidikan menyampaikan aspirasi tanpa akun; OSIS mengelolanya lewat panel admin.

**Status: selesai dan siap deploy.** Semua alur utama sudah berjalan di lokal; paket deploy sudah diuji sebagai satu docroot.

## Stack

PHP 8.1+ tanpa framework, MySQL 8 / MariaDB 10.6+, tanpa Composer, tanpa build step.

## Struktur

```
landing/        docroot situs publik
admin/          docroot panel
api/            docroot JSON API
src/            kode bersama
  Core/         Router, Database, Auth, Csrf, RateLimit, View, Json, Url, Request
  Models/       Aspiration, StatusMaster, User, ActivityLog
  Support/      Env, helpers, ApiClient, LocalApi
  Views/        template landing dan admin
database/       schema.sql, seed.sql, demo.sql, migrations/
tools/          build-deploy.php, serve-build.php
docs/           probis, arsitektur, kontrak API, keputusan, keamanan, prototype
storage/logs/   log PHP
```

Tiga docroot terpisah saat pengembangan. Saat deploy ketiganya digabung jadi **satu docroot** dengan pemisahan path:

```
/         landing
/admin    panel
/api      API
```

## Menjalankan lokal

Butuh PHP 8.1+ dan MySQL yang berjalan.

Cara cepat di Windows: jalankan `start.bat`. Skrip itu menyalakan MySQL dan tiga server sekaligus.

Manual:

```bash
cp .env.example .env
mysql -u root -p -e "CREATE DATABASE student_voice CHARACTER SET utf8mb4"
mysql -u root -p student_voice < database/schema.sql
mysql -u root -p student_voice < database/seed.sql
```

```bash
php -S localhost:8000 -t landing landing/index.php
php -S localhost:8001 -t admin   admin/index.php
php -S localhost:8002 -t api     api/index.php
```

Akun seed: `ketua.osis`, `wakil.osis`, `admin.osis` — password `admin123`. Ganti sebelum dipakai.

## Deploy

Panduan lengkap: [`PANDUAN-DEPLOY.md`](PANDUAN-DEPLOY.md).

Ringkasnya:

```bash
php tools/build-deploy.php
```

Menghasilkan `build/htdocs/` (isi yang diunggah ke `htdocs` hosting), `build/database/setup.sql` (impor sekali lewat phpMyAdmin), dan salinan panduan. Versi zip: `dist/student-voice-deploy.zip`.

Di hosting, panel memanggil API **di dalam proses** (`API_MODE=local`) karena hosting gratis memblokir permintaan keluar dari server.

## API

Base lokal: `http://localhost:8002/v1`. Di deploy: `https://domain/api/v1`.

Semua respons memakai amplop:

```json
{ "ok": true, "data": {} }
{ "ok": false, "error": "pesan" }
```

Autentikasi panel memakai session cookie `sv_session` (bukan token). Rate limit:

| Aksi | Batas |
|---|---|
| Login | 20 percobaan / 5 menit per IP, plus kunci 60 menit per akun setelah 5 salah password |
| Kirim aspirasi | 60 / jam per IP |

Kontrak lengkap: [`docs/API.md`](docs/API.md).

## Aturan produk

- Aspirasi masuk lewat form publik, dapat kode pelacakan `SV-XXXX-XXXX`, lalu masuk tab **Masuk**.
- Tiga tahap: **Masuk → Draft → Rilis**. Hanya maju.
- Status bawaan: **Dikirim** dan **Diterima** terjadi otomatis; **Dikerjakan**, **Selesai**, **Ditunda**, **Dihentikan** dipilih admin.
- **Selesai** adalah status sistem yang tetap bisa dipilih dan selalu tampil paling akhir.
- Item rilis tidak bisa dihapus, hanya disembunyikan.
- Kategori **Kritik** hanya untuk internal OSIS; tidak pernah tampil di halaman publik.
- Hak akses per user. Ketua dan Wakil mengelola pengguna; Wakil tidak bisa mengubah akun Ketua.
- Setiap perubahan tercatat di `aspiration_logs` beserta nama pelaku.

Detail: [`docs/PROBIS.md`](docs/PROBIS.md).

## Dokumentasi

| Berkas | Isi |
|---|---|
| [`docs/PROBIS.md`](docs/PROBIS.md) | Alur bisnis, status, izin, aturan tiap layar |
| [`docs/ARSITEKTUR.md`](docs/ARSITEKTUR.md) | Struktur kode, alur permintaan, skema data |
| [`docs/API.md`](docs/API.md) | Kontrak endpoint dan aturan yang ditegakkan server |
| [`docs/KEPUTUSAN.md`](docs/KEPUTUSAN.md) | Keputusan yang mengikat + yang masih terbuka |
| [`docs/SECURITY-AUDIT.md`](docs/SECURITY-AUDIT.md) | Hasil review keamanan dan sisa catatan |
| [`docs/PROTOTYPE.md`](docs/PROTOTYPE.md) | Page Figma, arah visual, dan logo |
| [`PANDUAN-DEPLOY.md`](PANDUAN-DEPLOY.md) | Langkah deploy ke hosting gratis |
| [`AGENTS.md`](AGENTS.md) | Konvensi kode dan aturan kerja di repo ini |

## Prototype

https://www.figma.com/design/PPJK5LCygpLYtOtSet7q6D/Student-Voice — page **Design**.

Arah visual: latar krem `#F4F1E8`, tinta `#191814`, aksen merah bata `#B33A24`, hijau selesai `#2F5D50`. Tanpa gradasi, tanpa bayangan, sudut 0.

## Lisensi

Internal SMK MedikaCom.
