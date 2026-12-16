# Upgrade E-Office: Laravel 8 → Laravel 13

Struktur aplikasi tetap memakai gaya lama (`app/Http/Kernel.php`, `RouteServiceProvider`, dll).
Laravel 11–13 masih mendukung struktur ini, jadi tidak perlu migrasi ke struktur ramping (`bootstrap/app.php`).

## Syarat
- **PHP 8.3 atau lebih baru** (wajib untuk Laravel 13), dengan ekstensi: `mbstring`, `xml`, `gd`, `zip`, `fileinfo`, `pdo_mysql`, `intl` (disarankan).
- Composer 2.x terbaru.

## Langkah di komputer lokal / server
```bash
# 1. Pastikan PHP 8.3+
php -v

# 2. Hapus vendor & lock lama, lalu install ulang dependensi
rm -rf vendor composer.lock        # Windows (PowerShell): Remove-Item -Recurse -Force vendor, composer.lock
composer update -W

# 3. Bersihkan cache
php artisan optimize:clear

# 4. Jalankan migrasi baru (kolom expires_at Sanctum + kolom event/batch_uuid activity log)
php artisan migrate

# 5. (Opsional) hapus file server.php di root, sudah tidak dipakai sejak Laravel 9
```

## Ringkasan perubahan
| Area | Sebelum | Sesudah |
|---|---|---|
| laravel/framework | ^8.54 | ^13.0 |
| PHP | ^7.3\|^8.0 | ^8.3 |
| laravel/jetstream | ^2.3 | ^5.5 |
| laravel/sanctum | ^2.6 | ^4.0 |
| laravel/tinker | ^2.5 | ^3.0 |
| inertiajs/inertia-laravel | ^0.4.3 | ^2.0 |
| tightenco/ziggy | ^1.0 | ^2.6 |
| barryvdh/laravel-dompdf | ^0.9 | ^3.1 |
| cviebrock/eloquent-sluggable | ^8.0 | ^13.0 |
| spatie/laravel-activitylog | ^3.17 | ^4.12 |
| spatie/laravel-http-logger | ^1.7 | ^1.11 |
| tucker-eric/eloquentfilter | ^3.0 | ^3.6 |
| fruitcake/laravel-cors | ^2.0 | dihapus (CORS sudah bawaan Laravel) |
| facade/ignition | ^2.5 | dihapus (halaman error bawaan Laravel) |
| nunomaduro/collision | ^5.0 | ^8.6 |
| phpunit/phpunit | ^9.3 | ^12.0 |

### Kode yang diubah
- `app/Http/Kernel.php`: `Fruitcake\Cors\HandleCors` → `Illuminate\Http\Middleware\HandleCors`;
  `Laravel\Jetstream\...\AuthenticateSession` → `Illuminate\Session\Middleware\AuthenticateSession`;
  `$routeMiddleware` → `$middlewareAliases`.
- `app/Http/Middleware/VerifyCsrfToken.php`: sekarang extend `PreventRequestForgery` (nama baru di Laravel 13).
- `app/Http/Middleware/HandleInertiaRequests.php`: tipe return `version(): ?string` dan `share(): array` (wajib untuk inertia-laravel 2).
- `app/Http/Middleware/Authenticate.php`, `TrustHosts.php`: tipe return sesuai Laravel baru.
- `app/Models/Banner.php`, `Jabatan.php`, `Karyawan.php`: hapus `parent::boot()` di dalam `booted()` (salah tempat, membuat trait/observer ter-boot dua kali).
- `app/Actions/Fortify/PasswordValidationRules.php`: `Laravel\Fortify\Rules\Password` (sudah dihapus) → `Illuminate\Validation\Rules\Password::default()`.
- `app/Helpers/collections.php`: perbaikan signature `get_file_url()` (parameter opsional sebelum wajib → deprecated di PHP 8).
- `config/app.php`: memakai `ServiceProvider::defaultProviders()` dan `Facade::defaultAliases()`; alias `PDF` → `Barryvdh\DomPDF\Facade\Pdf`.
- `config/sanctum.php`, `config/jetstream.php`: key konfigurasi versi baru.
- `phpunit.xml`: format PHPUnit 12.
- Migrasi baru di `database/migrations/2026_12_11_*`.

## Yang perlu dicek manual setelah `composer update`
1. **Login, logout, lupa password, ubah profil & password** (Fortify + Jetstream naik 3 versi mayor).
2. **Log aktivitas**: tambah/ubah/hapus Jabatan, Karyawan, Banner lalu cek halaman Log Activity.
3. **Upload file** surat & e-KTP (Flysystem 3).
4. **Frontend tetap pakai Laravel Mix + `@inertiajs/inertia-vue3` lama.** Server Inertia 2 masih kompatibel dengan protokolnya,
   tapi untuk jangka panjang disarankan migrasi ke Vite + `@inertiajs/vue3` (terpisah dari upgrade ini).
5. `intervention/image` v2 sudah tidak dikembangkan dan tidak dipakai di kode aplikasi; bisa dihapus atau dipindah ke v3 (`intervention/image-laravel`).
6. Jika ada data cache berisi objek PHP, cek opsi `serializable_classes` di `config/cache.php` (perubahan Laravel 13).
