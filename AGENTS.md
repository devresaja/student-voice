# Konvensi Proyek

Aturan untuk siapa pun yang mengerjakan repo ini, termasuk agen.

## Gaya kode

- PHP 8.1+, `declare(strict_types=1)` di semua berkas.
- PSR-12: 4 spasi, brace di baris baru untuk class dan method.
- Namespace `App\` memetakan ke `src/`.
- Query selalu lewat prepared statement (`Database::select/first/execute/insert`).
- Escape output di view dengan `e()`.

## Komentar

Tulis komentar hanya kalau menjelaskan **kenapa**, bukan **apa**.

```php
// salah: mengambil semua aspirasi
$rows = Database::select(...);

// benar: kritik tidak boleh muncul di halaman publik
$rows = Database::select("... AND kategori <> 'kritik' ...");
```

Tanpa docblock yang mengulang nama fungsi. Tanpa komentar pembuka berkas yang menjelaskan isi berkas.

## Bahasa

- Kode, nama variabel, nama fungsi: Inggris.
- Teks antarmuka dan pesan galat: Indonesia.
- Pesan commit: Indonesia, kalimat perintah singkat.

## Commit

Satu commit satu perubahan bermakna.

```
tambah form aspirasi publik
perbaiki validasi kode pelacakan
```

Jangan gabung beberapa fitur dalam satu commit besar.

## Database

- Skema tinggal di `database/schema.sql`, data awal di `database/seed.sql`, data contoh di `database/demo.sql`.
- Perubahan skema wajib disertai berkas baru di `database/migrations/`.
- Ketiga berkas harus tetap sinkron: impor dari nol ke database kosong adalah syarat sebelum commit.
- `aspiration_logs` bersifat append-only. Tidak ada UPDATE atau DELETE ke tabel itu.

## Keamanan

- Password: `password_hash()` / `password_verify()`.
- Kode pelacakan: `random_bytes()`, bukan urutan id.
- Semua form POST lewat `Csrf::verify()`.
- Aksi destruktif dicek dengan `Auth::require('izin')` di sisi server.
- Menyembunyikan tombol di UI bukan pengamanan.

## Deploy

- Jangan pernah menaruh `.env` di dalam `htdocs`.
- Paket deploy dibuat oleh `php tools/build-deploy.php`; jangan menyunting isi `build/` secara manual.
- `API_MODE` wajib `local` di paket deploy. Mode `http` hanya untuk pengembangan.
- Setiap perubahan kode wajib diikuti build ulang, karena paket deploy menyalin berkas, bukan menautkannya.

## Dokumentasi

Dokumen yang ada harus menggambarkan kode yang ada. Kalau perilaku berubah, perbarui dokumennya di commit yang sama.

| Berkas | Isi |
|---|---|
| `README.md` | Gambaran proyek, cara jalan, peta dokumentasi |
| `docs/PROBIS.md` | Alur bisnis dan aturan izin |
| `docs/ARSITEKTUR.md` | Struktur kode, alur permintaan, skema data |
| `docs/API.md` | Kontrak endpoint |
| `docs/KEPUTUSAN.md` | Keputusan yang mengikat |
| `docs/SECURITY-AUDIT.md` | Hasil review keamanan |
| `docs/PROTOTYPE.md` | Acuan desain di Figma |
| `PANDUAN-DEPLOY.md` | Langkah deploy |

Jangan menambah dokumen baru kalau isinya bisa masuk ke salah satu di atas. Dokumen yang sudah tidak berlaku dihapus, bukan dibiarkan.
