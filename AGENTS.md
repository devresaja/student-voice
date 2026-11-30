# Konvensi Proyek

Aturan untuk siapa pun yang mengerjakan repo ini, termasuk agen.

## Kepemilikan area

Tiga bagian dikerjakan paralel. Jangan menyentuh area milik bagian lain tanpa diminta.

| Bagian | Folder |
|---|---|
| API | `api/`, `src/Core/`, `src/Models/`, `database/` |
| Landing | `landing/`, `src/Views/landing/` |
| Admin | `admin/`, `src/Views/admin/` |

File di akar (`README.md`, `AGENTS.md`, `src/bootstrap.php`, `src/Support/`) diubah hanya kalau memang perlu, dan sebutkan alasannya di commit.

## Gaya kode

- PHP 8.1+, `declare(strict_types=1)` di semua file.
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

Tanpa docblock yang mengulang nama fungsi. Tanpa komentar pembuka file yang menjelaskan isi file.

## Bahasa

- Kode, nama variabel, nama fungsi: Inggris.
- Teks antarmuka: Indonesia.
- Pesan commit: Indonesia, kalimat perintah singkat.

## Commit

Satu commit satu perubahan bermakna. Format:

```
tambah form aspirasi publik
perbaiki validasi kode pelacakan
```

Jangan gabung beberapa fitur dalam satu commit besar.

## Database

- Semua perubahan skema lewat `database/schema.sql` dan file migrasi baru di `database/migrations/`.
- Jangan hapus kolom yang masih dipakai. Nonaktifkan lewat kode dulu.
- `aspiration_logs` bersifat append-only. Tidak ada UPDATE atau DELETE ke tabel itu.

## Keamanan

- Password: `password_hash()` / `password_verify()`.
- Kode pelacakan: `random_bytes()`, bukan urutan ID.
- Semua form POST lewat `Csrf::verify()`.
- Aksi destruktif dicek dengan `Auth::require('izin')` di sisi server.
- Menyembunyikan tombol di UI bukan pengamanan.

## Integrasi

Landing, admin, dan API dikerjakan terpisah dan **tidak** diintegrasikan sampai ketiganya selesai. Kontrak API dibekukan di `docs/API.md` sebelum implementasi.
