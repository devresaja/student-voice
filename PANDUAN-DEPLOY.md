# Panduan Deploy — satu domain, tiga path

Aplikasi ini jalan sebagai **satu situs** di satu domain:

```
/         landing (publik)
/admin    panel pengelola
/api      API internal
```

API dan panel berada di origin yang sama, dan panel memanggil API **langsung di dalam proses** (`API_MODE=local`). Tidak ada permintaan HTTP keluar, jadi tidak kena blokir hosting gratis.

---

## 1. Siapkan hosting dan database

1. Buat akun di InfinityFree, tambahkan domain (atau pakai subdomain gratisnya).
2. Di panel, buat **MySQL Database**. Catat:
   - `DB_HOST` — bentuknya `sqlXXX.infinityfree.com`, bukan `localhost`
   - `DB_NAME` — bentuknya `if0_XXXXXXXX_student_voice`
   - `DB_USER` — biasanya sama dengan `DB_NAME`
   - `DB_PASS`
3. Buka **phpMyAdmin** untuk database itu, tab **Import**, pilih berkas
   `database/setup.sql`, lalu **Go**.

   Satu berkas itu sudah berisi tabel dan data awal. Aman ditekan dua kali —
   tabel tidak dibuat ulang dan data tidak jadi ganda.

> Jangan import `database/demo.sql` di produksi — itu data contoh.

---

## 2. Susun paket

Dari akar repo:

```bash
php tools/build-deploy.php
```

Hasilnya di `build/`, tiga bagian:

```
build/
  htdocs/              isi ini yang diunggah ke htdocs hosting
    index.php          landing
    .htaccess          front controller landing
    assets/
    admin/             panel + .htaccess sendiri
    api/               API + .htaccess sendiri
    src/               kode inti (ditolak .htaccess)
    config.php         konfigurasi produksi
    storage/logs/
  database/
    setup.sql          import sekali lewat phpMyAdmin
  PANDUAN-DEPLOY.md
```

Versi zip dari ketiga bagian itu: `dist/student-voice-deploy.zip`.

Setelah itu edit `build/htdocs/config.php`:

```php
'APP_URL'  => 'https://domain-kamu.infinityfreeapp.com',
'DB_HOST'  => 'sqlXXX.infinityfree.com',
'DB_NAME'  => 'if0_XXXXXXXX_student_voice',
'DB_USER'  => 'if0_XXXXXXXX_student_voice',
'DB_PASS'  => 'password-database',
'SESSION_SECURE' => 'true',
```

`SESSION_SECURE` harus `true` kalau situs sudah HTTPS. Kalau masih HTTP, login akan gagal karena cookie tidak terkirim — ubah ke `false` hanya untuk uji sementara.

---

## 3. Unggah

Yang diunggah hanya **isi** folder `build/htdocs/` — masuk ke folder `htdocs` akun.
Bukan folder `htdocs`-nya, bukan juga folder `build/`.

Lewat File Manager atau FTP:

1. Buka `htdocs` akun hosting.
2. Unggah semua isi `build/htdocs/` ke situ (termasuk berkas titik seperti
   `.htaccess` — File Manager kadang menyembunyikannya).
3. `build/database/setup.sql` tidak ikut diunggah. Itu hanya untuk phpMyAdmin.

Setelah selesai, pastikan yang bisa diakses:

- `https://domain-kamu/` → landing
- `https://domain-kamu/admin` → halaman masuk panel
- `https://domain-kamu/api/v1/health` → JSON

---

## 4. Aktifkan SSL

Di panel InfinityFree, aktifkan **Free SSL** untuk domain tersebut. Tanpa SSL, `SESSION_SECURE` tidak boleh `true`, dan tombol salin kode memakai jalur cadangan `execCommand`.

---

## 5. Verifikasi setelah unggah

| Cek | Hasil yang benar |
|---|---|
| `/api/v1/health` | `{"ok":true,"status":"ok","missing_extensions":[]}` |
| `/admin` | Berpindah ke `/admin/login` |
| Login `ketua.osis` | Masuk ke `/admin/` |
| `/admin/masuk` | Daftar aspirasi tampil |
| `/admin/master` | Daftar status tampil |
| `/transparansi` | Angka terbit / selesai masuk akal |
| Kirim aspirasi dari `/lapor` | Dapat kode, muncul di `/admin/masuk` |

`missing_extensions` kosong berarti `mbstring` dan `pdo_mysql` tersedia. Kalau ada isinya, hosting belum mengaktifkan ekstensi itu — hubungi dukungan sebelum lanjut.

---

## 6. Wajib sebelum dipakai sungguhan

1. **Ganti password ketiga akun bawaan** (`ketua.osis`, `wakil.osis`, `admin.osis` — semuanya `admin123`).
2. Hapus akun yang tidak dipakai.
3. Pastikan `APP_DEBUG` tetap `'false'` di `config.php`.
4. Jangan pernah menaruh `.env` di `htdocs`.

---

## Batasan hosting gratis

| Batasan | Dampak |
|---|---|
| 50.000 hits/hari | Setiap berkas dihitung. Satu halaman + CSS + JS ≈ 5 hits. Kalau lewat, situs dimatikan 24 jam. |
| Tanpa cron | Pembersihan `rate_limits` berjalan saat ada permintaan, bukan terjadwal. |
| Tanpa `mail()` | Tidak ada notifikasi email. Memang tidak dipakai. |
| Tanpa SSH / Composer | Tidak masalah, proyek ini tanpa dependensi. |
| Server-side request diblokir | Karena itu `API_MODE=local`. Jangan diubah ke `http`. |
| API publik untuk aplikasi lain dilarang ToS | `/api` hanya untuk halaman di domain yang sama. Jangan dipakai proyek lain. |

---

## Kalau ada masalah

**500 saat membuka halaman**
Cek `storage/logs/php-error.log`. Kalau kosong dan semua halaman 500, kemungkinan `.htaccess` memakai direktif yang tidak diizinkan. Coba ganti `Options -Indexes` menjadi komentar.

**`database_unreachable`**
`DB_HOST` masih `localhost` atau `127.0.0.1`. Harus host MySQL dari panel.

**Login berhasil tapi kembali ke halaman masuk**
`SESSION_SECURE` tidak cocok dengan protokol situs.

**Halaman dalam panel 404, tapi halaman depan normal**
`.htaccess` di folder `admin/` tidak ikut terunggah. File Manager terkadang menyembunyikan berkas titik — aktifkan opsi tampilkan berkas tersembunyi.

**CSS atau JS tidak termuat di panel**
Folder `admin/assets/` tidak terunggah lengkap.

---

## Alur pembaruan

Setiap ada perubahan kode:

```bash
php tools/build-deploy.php
tar -a -c -f dist/student-voice-deploy.zip -C build htdocs database PANDUAN-DEPLOY.md
```

lalu unggah ulang isi `build/htdocs/` (timpa). `config.php` ikut tertimpa, jadi simpan salinan kredensialmu atau edit ulang setelah unggah.
