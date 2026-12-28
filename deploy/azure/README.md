# CIRCLE di Azure App Service

[Beranda](https://circleid.azurewebsites.net/) · [Masuk](https://circleid.azurewebsites.net/login) · [Daftar](https://circleid.azurewebsites.net/register)

## Lingkungan uji bersama

Aplikasi `circleid` ada di grup `circle-webpro-rg`, Indonesia Central. Hosting memakai Linux PHP 8.4, HTTPS dan plan F1 `circle-webpro-free` terpisah dari Loconomics. [Kuota F1](https://azure.microsoft.com/en-gb/pricing/details/app-service/linux/) membatasi waktu CPU dan kapasitas penyimpanan. Situs dapat memerlukan waktu saat dibuka setelah lama tidak dipakai. Gunakan akun uji dan posisi simulasi ketika mencoba fitur bersama.

Database SQLite ada di `/home/data/circle.sqlite`. Unggahan dan sesi tidak disertakan dalam arsip rilis. Direktori permanen Laravel ada di `/home/data/storage`. Rilis pertama mengimpor direktori tempat Bandung dan tidak membuat akun admin atau akun demo. Pendaftaran akun baru terbuka. Isi direktori perlu ditinjau sebelum penggunaan komersial.

Host ini ditujukan untuk uji kelompok kecil dengan satu instans. Saat tab aktif, lokasi diperbarui melalui permintaan berkala tiga detik agar koneksi tidak memenuhi worker PHP. Pembersihan data terjadwal berjalan selama aplikasi aktif. API menyaring posisi kedaluwarsa meskipun aplikasi sempat tidur. Sebelum penggunaan produksi, siapkan database terkelola, penyimpanan objek privat, cadangan teruji, dan penjadwal yang selalu berjalan.

## Rilis otomatis

Setiap push ke main menjalankan .github/workflows/deploy.yml. GitHub Actions membangun aset, menguji aplikasi, lalu mengirim ZIP lewat identitas Azure OIDC yang hanya berlaku untuk branch main dan aplikasi circleid. Periksa hasil di tab Actions serta /build/revision.txt untuk mengetahui commit yang aktif. Bila pengujian gagal, job deploy dilewati. Bila pemeriksaan setelah rilis gagal, periksa Azure sebelum menjalankan ulang atau memulihkan versi sebelumnya.

## Rilis manual jika diperlukan

Jalankan di PowerShell 7 dari folder yang berisi `artisan`. Periksa akun Azure yang aktif dan buat cadangan data sebelum migrasi yang mengubah atau menghapus kolom.

```powershell
$ErrorActionPreference = 'Stop'
$php = 'C:/xampp/php/php.exe'
$composer = "$HOME/.config/herd-lite/bin/composer.phar"
$stage = Join-Path ([IO.Path]::GetTempPath()) ("circle-build-" + [guid]::NewGuid())
New-Item -ItemType Directory -Path $stage | Out-Null
Copy-Item -LiteralPath composer.json,composer.lock -Destination $stage
& $php artisan test --compact
if ($LASTEXITCODE) { throw 'Tes gagal' }
npm.cmd run build
if ($LASTEXITCODE) { throw 'Build gagal' }
& $php $composer install "--working-dir=$stage" --no-dev --no-scripts --no-interaction --prefer-dist
if ($LASTEXITCODE) { throw 'Instalasi Composer gagal' }
& ./deploy/azure/package.ps1 -Vendor "$stage/vendor" -OutputZip "$stage/release.zip"
az.cmd webapp deploy -g circle-webpro-rg -n circleid --src-path "$stage/release.zip" --type zip --timeout 300000
if ($LASTEXITCODE) { throw 'Deployment gagal' }
```

Skrip paket menggunakan folder dependensi bernama `vendor`, mengabaikan dependensi pengembangan dan menyertakan kode aplikasi, tampilan, migrasi, seeder tempat serta aset publik. Periksa isi `public/` sebelum rilis. Simpan unggahan di penyimpanan privat. Jangan sertakan `.env`, database komputer, kredensial atau folder storage lokal.

## Pengaturan server

- Perintah startup adalah `bash /home/site/wwwroot/boot.sh`. Skrip mengekstrak rilis ke `/tmp/circle`, menjalankan migrasi, mengaktifkan cache dan mengatur [NGINX untuk Laravel](https://learn.microsoft.com/en-us/azure/app-service/configure-language-php). Hanya `public/` yang disajikan.
- Pertahankan `WEBSITE_RUN_FROM_PACKAGE=1`, `SCM_DO_BUILD_DURING_DEPLOYMENT=false`, `WEBSITES_ENABLE_APP_SERVICE_STORAGE=true`, `WEBSITE_WARMUP_PATH=/up` dan `WEBSITE_WARMUP_STATUSES=200`.
- Gunakan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain HTTPS, `SESSION_SECURE_COOKIE=true`, `DB_CONNECTION=sqlite`, `DB_DATABASE=/home/data/circle.sqlite`, `LARAVEL_STORAGE_PATH=/home/data/storage`, `SESSION_DRIVER=database`, `CACHE_STORE=database` dan `QUEUE_CONNECTION=sync`.
- Kelola `APP_KEY` dan `ORS_API_KEY` di pengaturan Azure. Pertahankan kunci aplikasi saat merilis pembaruan. `MAPID_BASEMAP_KEY_PERAMBAN` digunakan oleh peramban, sehingga pembatasan domain dan kuotanya perlu dikelola di layanan penyedia.
- Sesudah rilis, periksa `/up`, `/`, `/register` dan `/login`. Cocokkan nama aset di HTML dengan `public/build/manifest.json`. Gunakan dua sesi terpisah untuk uji pertemanan, grup dan pencabutan lokasi.

## Notifikasi dan masa simpan

Saat boot, `circle:push-setup` membuat kunci Web Push sekali di volume privat App Service. Jangan memasukkan berkas itu dalam ZIP rilis. Proses `schedule:work` menghapus momen yang kedaluwarsa setiap menit selama aplikasi aktif. Jika paket gratis mengistirahatkan aplikasi, akses tetap berakhir setelah 24 jam, dan pembersihan berkas dilanjutkan setelah aplikasi aktif lagi.
