# SeminarKu - Manajemen Event & Tiket Seminar

## Identitas Project
- **Nama:** Faturohman
- **NIM:** 251011700893 (Digit terakhir: **3**)
- **Tema UAS:** SeminarKu – Manajemen Event & Tiket Seminar
- **Kelas:** 03SIFE007
- **Program Studi:** Sistem Informasi S-1, Universitas Pamulang
- **Dosen Pengampu:** Samso Supriyatna, S.Kom., M.Kom.
- **Lingkungan Uji:** Windows 11, Laragon (Apache 2.4.68, PHP 8.3.33, MySQL 8.4.3), Laravel 13, Sanctum 4, Bootstrap 5, PHPUnit 12

## Fitur Utama
- **Katalog Publik Event:** Pencarian, filter kategori, status (`dibuka`, `penuh`, `ditutup`, `selesai`), dan biaya (gratis/berbayar) dengan tema Midnight Emerald & Glassmorphism.
- **Autentikasi & Otorisasi Multi-Role:** Registrasi, login, logout (Web session & Sanctum Bearer Token) untuk `admin` dan `peserta` dengan `RoleMiddleware` dan Policy (`PendaftaranPolicy`, `PembayaranPolicy`).
- **CRUD & Validasi:** Pengelolaan Kategori Event dan Event Seminar (pagination, pencarian, 7 preset banner 16:9 + upload banner kustom) menggunakan Form Request.
- **Aturan Bisnis Transaksional (`app/Services/PendaftaranService.php`):**
  1. Event yang jadwalnya sudah lewat otomatis ditutup (`selesai`) dan pendaftaran ditolak.
  2. Validasi kuota menggunakan `DB::transaction()` dan `lockForUpdate()`; otomatis berubah menjadi `penuh` saat kursi terakhir terisi.
  3. Pencegahan pendaftaran ganda pada level aplikasi dan constraint database `unique_event_peserta`.
  4. Pembuatan kode tiket unik otomatis berformat `SMK-YYYY-XXXX`.
- **Upload Bukti Pembayaran Privat:** File JPG/PNG/PDF (maks. 2 MB) disimpan di disk `private` (`storage/app/private`) dengan nama UUID, file lama otomatis terhapus saat unggah ulang, dan hanya dapat diakses pemilik/Admin lewat `PembayaranFileController`.
- **RESTful API v1 & Integrasi Dashboard:** Endpoint `/api/v1` (API Resource, Sanctum, kode status HTTP tepat), widget Dashboard Admin yang memanggil `GET /api/v1/events` via `fetch()` dengan indikator loading & penanganan error, serta `SeminarKu_Postman_Collection.json` (14 request).
- **Cetak E-Ticket:** Tampilan tiket siap cetak (`@media print`) untuk pendaftaran berstatus `terkonfirmasi`.

## Analisis Keamanan Aplikasi
| Ancaman / Kontrol | Implementasi | Lokasi Kode |
| :--- | :--- | :--- |
| CSRF | Token `@csrf` pada seluruh form POST/PUT/PATCH/DELETE | Seluruh file form di `resources/views/` |
| Password Hashing | Hash bcrypt menggunakan `Hash::make()` | `AuthWebController.php`, `AuthApiController.php`, `DatabaseSeeder.php` |
| Mass Assignment | Properti `$fillable` eksplisit; `role` dikunci `peserta` saat registrasi | `app/Models/*.php`, `AuthWebController.php`, `AuthApiController.php` |
| XSS | Escaping otomatis Blade `{{ }}` dan penggunaan `textContent` pada render `fetch()` | Seluruh `.blade.php`, `resources/views/admin/dashboard.blade.php` |
| SQL Injection | Query berparameter melalui Eloquent ORM dan Query Builder (tanpa string SQL mentah) | Seluruh Controller & `PendaftaranService.php` |
| Brute Force Login | `RateLimiter::for('login')` maksimal 5 percobaan/menit per email + IP (HTTP `429`) | `app/Providers/AppServiceProvider.php`, `routes/web.php`, `routes/api.php` |
| Keamanan Upload & Path | Disk `private`, nama file UUID, `basename()`, header `X-Content-Type-Options: nosniff`, validasi `sanitizeBannerPath()` | `PendaftaranService.php`, `PembayaranFileController.php`, `app/Models/Event.php` |

## Cara Instalasi Lokal (Laragon)
1. Masuk ke folder `C:\laragon\www\uas_rekayasaweb_251011700893`.
2. Jalankan:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
