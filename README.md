# CIRCLE

CIRCLE adalah proyek Web Programming Kelompok 8 untuk berbagi lokasi secara sukarela, melihat momen, dan berkomunikasi dengan orang terdekat. Aplikasi memakai Laravel 12, Blade, Bootstrap, TypeScript, dan Leaflet. Demo lokal memakai SQLite.

## Jalankan dari folder `circle`

Butuh PHP **8.4.1 atau lebih baru** sesuai `composer.lock`, ekstensi PDO SQLite, Composer 2, dan Node.js 22.12+ pada seri 22.

Di laptop Fijar, jalankan baris berikut di PowerShell agar perintah `php` memakai PHP 8.5 dari XAMPP.

```powershell
$env:Path = "C:\xampp\php;$env:Path"
php -v
```

Pada instalasi baru, jalankan sekali dari folder yang berisi `artisan`:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate
php artisan db:seed
npm ci
npm run build
```

`db:seed` mengisi akun dan data contoh untuk demo. Pada salinan dengan `.env` dan database yang sudah ada, gunakan konfigurasi dan database yang tersedia. Jalankan `php artisan migrate` bila ada migrasi baru.

Untuk membuka aplikasi setelah persiapan, jalankan perintah berikut. [Buka CIRCLE](http://127.0.0.1:8787)

```powershell
php artisan serve --host=127.0.0.1 --port=8787
```

Di Windows, `MULAI_CIRCLE.cmd` adalah pintasan untuk perintah `artisan serve` yang sama. Tekan Ctrl+C untuk menghentikan server. Jalankan `npm run build` setelah mengubah CSS atau TypeScript, atau gunakan `npm run dev` di terminal kedua selama mengedit.

## Demo dan letak fitur

- Akun user dan admin demo beserta kata sandinya tersedia di [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php). Gunakan akun ini pada demo lokal.
- Mulai sebagai guest, masuk sebagai user, buat circle, lalu terima undangan dari akun kedua. Setelah itu, tunjukkan kontrol berbagi lokasi dan dashboard admin.
- [Peta fitur dan panduan presentasi](docs/ARSITEKTUR.md) menunjukkan rute, controller, Blade, TypeScript, dan tabel untuk setiap fitur.

## Pemeriksaan

```powershell
php artisan route:list --except-vendor
php artisan test
php artisan view:cache
npm run build
```

Peta dasar memerlukan internet untuk memuat tile OpenStreetMap. Izin GPS membutuhkan localhost atau HTTPS. Demo SQLite dapat langsung digunakan. PostgreSQL adalah target yang tercatat di PRD dan Supabase adalah opsi integrasi pada dokumen kelompok. Lihat [status implementasi](docs/STATUS_IMPLEMENTASI.md) dan [PRD](docs/PRD_CIRCLE.md) untuk cakupannya.
