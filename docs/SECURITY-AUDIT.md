# Security Review

Tanggal review awal: 1 Desember 2026
Pembaruan: 3 Desember 2026 (status sistem, deploy satu docroot)
Cakupan: `landing/`, `admin/`, `api/`, `src/`, `database/`, paket deploy

Review terfokus pada kode aplikasi, bukan audit formal dengan threat model lengkap. Yang tidak bisa dibuktikan dari source ditandai di bagian akhir.

## Ringkasan

| Kelas | Hasil |
|---|---|
| SQL Injection | Tidak ditemukan |
| XSS | Tidak ditemukan |
| CSRF | 1 temuan, sudah diperbaiki |
| Authorization | 1 celah kecil, sudah ditutup |
| Session | 2 temuan, keduanya sudah diperbaiki |
| Security headers | 1 temuan, sudah ditambal |
| Brute force | Tertangani: rate limit per IP + kunci per akun |
| Berkas sensitif | Ditutup lewat `.htaccess` di paket deploy |
| Dangerous sink | Tidak ditemukan |

## Yang diuji dan lulus

### SQL Injection

Semua query memakai prepared statement lewat `Database::select/first/execute/insert`. Nama kolom dinamis di `StatusMaster::update()` dan `User::update()` diambil dari **allowlist array**, bukan dari input. Nilai selalu lewat placeholder `?`.

Tidak ada `ORDER BY` atau `LIMIT` yang dibangun dari input pengguna.

### XSS

Uji nyata: kirim aspirasi dengan judul `<script>alert(1)</script>` dan isi `<img src=x onerror=alert(2)>`.

Hasil di halaman admin `/masuk`:

```
<a href="/masuk/5">&lt;script&gt;alert(1)&lt;/script&gt;</a>
<p class="row-excerpt">uji xss &lt;img src=x onerror=alert(2)&gt;</p>
```

Seluruh payload ter-escape. Tidak ada `echo $variabel` mentah di view; semua lewat `e()`.

### Authorization

- Tanpa sesi: `GET /v1/admin/aspirations` → **401**
- Sebagai `wakil.osis` (read-only di tab tertentu): `GET .../aspirations?tahap=masuk` → **200**, `POST .../aspirations/5/delete` → **403**

Setiap berkas di `admin/actions/` memanggil `admin_guard('<izin>')`. Pengelolaan pengguna memakai `admin_guard_role()`. Tidak ada yang terlewat.

### Password dan sesi

- `password_hash()` / `password_verify()` bcrypt.
- `session_regenerate_id(true)` setelah login berhasil.
- Cookie: `HttpOnly`, `SameSite=Lax`, nama kustom `sv_session`, `Secure` mengikuti `SESSION_SECURE`.

### Brute force

- Login: **20 percobaan / 5 menit per IP** (tabel `rate_limits`).
- Kunci per akun: **5 salah password → terkunci 60 menit**. Dihitung di `users.failed_attempts` dan `users.locked_until`, reset saat login berhasil.
- Kirim aspirasi: **60 / jam per IP**.

### Pola berbahaya

Tidak ada `eval`, `unserialize`, `system`, `exec`, `passthru`, atau `include` dengan path dari input pengguna. Nama template view selalu literal.

## Temuan yang sudah ditambal

### 1. CSRF bypass saat token kosong — *high*

`src/Core/Csrf.php`. `hash_equals('', '')` bernilai `true` bila sesi belum punya token, sehingga POST dengan `_token` kosong diterima.

Perbaikan: token sesi dan token kiriman yang kosong ditolak.

### 2. Tidak ada security header — *medium*

Admin bisa di-embed ke iframe (clickjacking), tipe konten tidak dibatasi.

Perbaikan: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, dan `Permissions-Policy` dipasang di `src/bootstrap.php` untuk semua permintaan non-CLI.

### 3. Status sistem bisa dipilih lewat API — *medium*

Dropdown sudah menyaring Dikirim dan Diterima, tapi `POST /admin/aspirations/{id}/release` hanya memeriksa status aktif. Mengirim `status_id` Diterima langsung ke API akan berhasil, sehingga item rilis bisa kembali ke status yang seharusnya hanya terjadi di alur internal.

Perbaikan: `api_assert_selectable_status()` menolak status sistem selain `Selesai`. Diuji: rilis dengan `status_id` Diterima → `422`, dengan Dikerjakan → `200`.

### 4. Deadlock session saat panel memanggil API — *medium*

API memakai berkas session yang sama. Karena panel memegang lock PHP saat memanggil API lewat HTTP, keduanya saling menunggu sampai timeout.

Perbaikan: `ApiClient` menutup session (`session_write_close()`) sebelum request dan membukanya lagi setelah selesai. Setelah deploy memakai mode `local`, masalah ini hilang sepenuhnya.

### 5. Berkas sensitif bisa diunduh — *tinggi bila deploy*

`.env` di dalam docroot dapat diunduh sebagai teks biasa, termasuk kredensial database.

Perbaikan: deploy memakai `config.php` (dijalankan PHP, tidak menghasilkan output) dan `.htaccess` menolak `config.php`, `src/`, `database/`, serta semua `.sql` dan `.env`.

## Catatan yang belum ditutup

### Cookie `secure` bergantung konfigurasi — *medium, operasional*

Paket deploy sudah menyetel `SESSION_SECURE=true`. Kalau SSL belum aktif dan nilainya tetap `true`, login gagal — jadi godaan untuk mematikannya nyata. Selama situs belum HTTPS, cookie bisa dikirim lewat HTTP.

Mitigasi: aktifkan Free SSL sebelum dipakai, dan jangan turunkan nilai ini permanen.

### CSP belum dipasang — *low*

Butuh audit inline style/script lebih dulu supaya tampilan tidak rusak. Header lain sudah memadai untuk tahap ini.

### Rate limit per IP bisa salah sasaran — *low*

Satu sekolah umumnya keluar lewat satu IP publik. Batas 60 kiriman/jam cukup longgar untuk sekarang, tapi perlu ditinjau setelah dipakai nyata.

### Kode pelacakan mati setelah item dihapus — *low, produk*

Hapus bersifat permanen, jadi kode yang dipegang pengirim berhenti dikenali tanpa penjelasan. Ini keputusan produk, bukan bug, tapi berdampak pada kepercayaan pengirim.

### `storage/logs` harus bisa ditulis — *low, operasional*

Kalau folder tidak writable, PHP tetap jalan tapi galat tidak tercatat. Pastikan permission benar setelah unggah.

## Tidak bisa diverifikasi dari source

- Konfigurasi HTTPS, HSTS, dan reverse proxy di hosting.
- Apakah `APP_DEBUG` benar-benar `false` di server produksi (di paket deploy sudah `false`).
- Efektivitas `.htaccess` pada hosting yang membatasi `AllowOverride`.
- Kebijakan backup database dan siapa yang memegang aksesnya.
- Perilaku bot protection hosting terhadap POST form dari browser baru.
