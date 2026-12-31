# TazkiaMedika
Sistem informasi klinik (tugas Proyek SI, data fiktif). Laravel 13, PHP 8.3+, MySQL 8.4.

## Menjalankan
1. `git clone <url>` lalu `composer install`
2. Salin `.env.example` menjadi `.env`, isi:
   `DB_CONNECTION=mysql`, `DB_DATABASE=tazkia`, `DB_USERNAME=root`, `DB_PASSWORD=`,
   `SESSION_LIFETIME=15`, `SEED_PASSWORD=<sandi akun contoh>`
3. Buat database `tazkia`
4. `php artisan key:generate`
5. `php artisan migrate --seed`
6. `php artisan serve`, buka http://127.0.0.1:8000

Akun contoh: admin, perawat, dokter, apoteker, kasir, pimpinan.
Uji: `php artisan test`
