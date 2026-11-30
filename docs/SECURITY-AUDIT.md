# Security Review — Student Voice

Tanggal: 1 Desember 2026
Cakupan: seluruh kode di repo (landing, admin, api, src, database)
Metode: review statis + uji lokal terbatas di localhost (dummy account, data uji)

Ini review terfokus, bukan audit formal menyeluruh dengan threat model lengkap. Bagian yang tidak bisa dibuktikan dari source ditandai.

## Ringkasan

| Kelas | Hasil |
|---|---|
| SQL Injection | Tidak ditemukan |
| XSS | Tidak ditemukan |
| CSRF | 1 temuan, sudah diperbaiki |
| Authorization | Tidak ditemukan celah |
| Session | 1 catatan (cookie secure) |
| Security headers | 1 temuan, sudah ditambal |
| Brute force | 1 catatan (tanpa lockout per akun) |
| Dangerous sink | Tidak ditemukan |

## Yang diuji dan lulus

### SQL Injection

Semua query memakai prepared statement lewat `Database::select/first/execute/insert`. Nama kolom dinamis di `StatusMaster::update()` dan `User::update()` diambil dari **allowlist array**, bukan dari input. Nilai selalu lewat placeholder `?`.

Bukti: `src/Models/StatusMaster.php:68-92`, `src/Models/User.php:123-144`.

Tidak ada `ORDER BY` atau `LIMIT` yang dibangun dari input pengguna.

### XSS

Uji nyata: submit aspirasi dengan judul `<script>alert(1)</script>` dan isi `<img src=x onerror=alert(2)>`.

Hasil di halaman admin `/masuk`:

```
<a href="/masuk/5">&lt;script&gt;alert(1)&lt;/script&gt;</a>
<p class="row-excerpt">uji xss &lt;img src=x onerror=alert(2)&gt;</p>
```

Seluruh payload ter-escape. Tidak ada `echo $variabel` mentah di view; semua lewat `e()`.

### CSRF

Semua route POST memanggil `Csrf::verify()` (landing) atau `admin_guard()` + `Csrf::verify()` (admin).

**Temuan (sudah diperbaiki):** `Csrf::verify()` sebelumnya lolos saat sesi belum punya token — `hash_equals('', '')` menghasilkan `true`, sehingga POST dengan `_token` kosong diterima. Sekarang token kosong ditolak.

### Authorization

- Tanpa sesi: `GET /v1/admin/aspirations` → **401**
- Sebagai `wakil.osis` (read-only): `GET .../aspirations?tahap=masuk` → **200**, `POST .../aspirations/5/delete` → **403**

Setiap file di `admin/actions/` memanggil `admin_guard('<izin>')`. Tidak ada yang terlewat.

### Password dan sesi

- `password_hash()` / `password_verify()` dengan bcrypt.
- `session_regenerate_id(true)` setelah login.
- Cookie: `httponly`, `samesite=Lax`, nama kustom `sv_session`.

### Rate limit

- Login: 5 percobaan / 5 menit per IP.
- Kirim aspirasi: 3 / jam per IP.

### Pola berbahaya

Tidak ada `eval`, `unserialize`, `system`, `exec`, `passthru`, atau `include` dengan path dari input pengguna. Nama template view selalu literal.

## Temuan yang sudah ditambal

### 1. CSRF bypass saat token kosong — *high*

`src/Core/Csrf.php`. `hash_equals('', '')` true bila sesi belum punya token. Dampak: penyerang bisa mengirim POST tanpa token pada sesi baru.

Perbaikan: tolak bila token sesi atau token kiriman kosong.

### 2. Tidak ada security header — *medium*

Semua respons tanpa `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`. Admin bisa di-embed ke iframe (clickjacking).

Perbaikan: ditambahkan di `src/bootstrap.php` untuk semua permintaan non-CLI.

## Catatan yang belum ditutup

### Cookie `secure` bergantung environment — *medium, deployment*

`SESSION_SECURE=false` di `.env.example`. Saat sudah HTTPS, nilai ini **wajib** `true`. Kalau tidak, cookie sesi bisa dikirim lewat HTTP.

Belum diperbaiki karena lokal masih HTTP.

### Tanpa lockout per akun — *low*

Rate limit hanya per IP. Penyerang dengan banyak IP bisa mencoba password tanpa batas per akun. Untuk skala sekolah risikonya kecil, tapi layak dicatat.

### CSP belum dipasang — *low*

Butuh audit inline style/script dulu supaya tidak merusak tampilan. Header lain sudah cukup untuk sekarang.

### Rate limit per IP bisa salah sasaran — *low*

Satu sekolah biasanya keluar lewat satu IP publik. Kalau banyak siswa mengirim bersamaan, batas 3/jam per IP bisa memblokir mereka. Perlu dipertimbangkan ulang saat uji coba nyata.

## Tidak bisa diverifikasi dari source

- Konfigurasi HTTPS, HSTS, dan reverse proxy di hosting sekolah.
- Apakah `APP_DEBUG=false` di server produksi.
- Backup database dan izin akses filenya.
