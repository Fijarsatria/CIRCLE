<p align="center">
  <img src="public/media/logo.svg" width="76" height="76" alt="Logo CIRCLE">
</p>

<h1 align="center">CIRCLE</h1>

<p align="center">
  <strong>Berbagi lokasi dengan izin, menyimpan momen, dan menentukan titik temu.</strong><br>
  Proyek Web Programming · Kelompok 8 · Telkom University
</p>

<p align="center">
  <a href="#pratinjau">Pratinjau</a> ·
  <a href="#jalankan-dari-folder-circle">Instalasi</a> ·
  <a href="#peta-fitur">Peta fitur</a> ·
  <a href="#alur-sistem">Alur sistem</a> ·
  <a href="#status-pengembangan">Status</a>
</p>

CIRCLE memungkinkan pengguna membuat grup privat, mengundang teman, dan berbagi posisi ke circle pilihan selama tab aplikasi aktif. Peta membedakan **pin tempat suatu momen diposting** dan **posisi anggota yang sedang berbagi**. Pengunjung dapat melihat momen publik, sedangkan admin meninjau laporan dan mencatat tindakan moderasi.

**Versi tugas besar ini menggunakan Laravel 12 dan MySQL XAMPP.** Kode terbaru berada di branch [`laravel`](https://github.com/Fijarsatria/CIRCLE/tree/laravel).

## Pratinjau

<p align="center">
  <img src="docs/visuals/mobile-map.png" width="720" alt="Tampilan seluler CIRCLE dengan peta momen di kiri dan dialog persetujuan berbagi lokasi di kanan">
</p>

*Cuplikan demo sebelumnya. Tampilan peta sekarang memenuhi area kerja desktop dan mendukung mode gelap.*

<details>
<summary>Lihat dashboard admin</summary>

<img src="docs/visuals/admin-desktop.png" width="860" alt="Dashboard admin CIRCLE dengan ringkasan akun, circle dan momen, serta antrean laporan">

</details>

## Jalankan dari folder circle

Siapkan **PHP 8.4.1+** sesuai `composer.lock`, ekstensi `pdo_mysql`, **Composer 2**, **Node.js 22.12+** pada seri 22, dan **XAMPP**. Gunakan `php -v` untuk memeriksa versi PHP yang dibaca PowerShell. Jalankan perintah dari folder `circle` yang berisi file `artisan`.

### Instalasi baru di Windows

1. Buka **XAMPP Control Panel** dan klik **Start** pada MySQL. Untuk membuat database lewat phpMyAdmin, nyalakan juga Apache, lalu buka [phpMyAdmin](http://localhost/phpmyadmin/) dan buat database `circle` dengan collation `utf8mb4_unicode_ci`.
2. Siapkan proyek. Kalau folder `circle` sudah tersedia, langsung masuk ke folder itu dan gunakan `.env` yang sudah ada.

```powershell
git clone --branch laravel https://github.com/Fijarsatria/CIRCLE.git circle
cd circle
composer install
Copy-Item .env.example .env
php artisan key:generate
```

3. Buka `.env` dan atur koneksi lokal. Isi `DB_PASSWORD` sesuai akun MySQL XAMPP yang digunakan. Simpan `.env` hanya di komputer masing-masing.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=circle
DB_USERNAME=root
DB_PASSWORD=
```

4. Buat tabel dengan migration Laravel dan build aset frontend.

```powershell
php artisan config:clear
php artisan migrate
npm ci
npm run build
```

5. Pilih cara mengisi database kosong.

   - **Instalasi baru dengan akun demo** `php artisan db:seed`.
   - **Memindahkan proyek SQLite lama** `php artisan circle:import-sqlite` dengan `database/database.sqlite` tersedia dan ekstensi `pdo_sqlite` aktif. Impor membawa akun, circle, momen, pertemanan, chat, dan tempat. Foto tetap memakai folder `storage` proyek yang sama. Jalankan impor satu kali sebelum membuat akun baru atau menjalankan seeder.

### Buka aplikasi

```powershell
php artisan serve
```

Buka [CIRCLE di localhost](http://127.0.0.1:8000). XAMPP MySQL tetap menyala saat aplikasi digunakan. `php artisan serve` menjalankan server web Laravel. Aplikasi memakai internet untuk memuat peta OpenStreetMap. Izin lokasi browser dapat digunakan di localhost atau melalui HTTPS.

<details>
<summary>Skenario demo dengan dua akun</summary>

1. Masuk sebagai pengguna demo dan buat circle baru.
2. Undang akun kedua, lalu masuk dengan akun itu dari jendela privat untuk menerima undangan.
3. Di halaman **Peta**, pilih **Bagikan lokasi**, pilih circle, lalu beri izin lokasi. Untuk presentasi, gunakan posisi simulasi di browser.
4. Dari akun kedua, buka filter **Lokasi**. Posisi diperbarui selama tab pengirim aktif. Titik hilang setelah berbagi dihentikan atau setelah 60 detik tanpa pembaruan.
5. Buka **Chat** dari kedua sesi dan kirim pesan. Penerima dapat membacanya saat masuk ke akun yang sama di server CIRCLE yang sama.

Email dan kata sandi demo tersedia di [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php).

</details>

## Peta fitur

| Fitur | Halaman | Logika server | Tabel utama |
| --- | --- | --- | --- |
| Daftar, masuk, dan keluar | `/register`, `/login` | [AuthController](app/Http/Controllers/AuthController.php) | `users`, `sessions` |
| Profil dan visibilitas akun | `/profile` | [ProfileController](app/Http/Controllers/ProfileController.php) | `users` |
| Buat circle, undang, dan terima undangan | `/circles` | [CircleController](app/Http/Controllers/CircleController.php) | `circles`, `circle_members` |
| Peta dan berbagi lokasi | `/`, `/map` | [PageController](app/Http/Controllers/PageController.php), [LocationController](app/Http/Controllers/LocationController.php) | `location_shares`, `circle_members` |
| Momen, feed, dan foto | `/moments` | [MomentController](app/Http/Controllers/MomentController.php) | `moments` |
| Pertemanan dan blokir | `/friends` | [FriendController](app/Http/Controllers/FriendController.php) | `friendships`, `blocks` |
| Chat pribadi | `/chat` | [ChatController](app/Http/Controllers/ChatController.php) | `messages` |
| Tempat favorit dan titik temu di peta | `/places`, `/map?place=ID` | [PlaceController](app/Http/Controllers/PlaceController.php), [PageController](app/Http/Controllers/PageController.php) | `places` |
| Kelola pengguna, moderasi momen, dan audit | `/admin` | [AdminController](app/Http/Controllers/AdminController.php) | `users`, `moments`, `reports`, `audit_logs` |

## Alur sistem

Saat pengguna menekan **Buat circle**, form Blade dikirim oleh TypeScript ke Laravel. Circle baru dan keanggotaan pemilik disimpan dalam satu transaksi.

```mermaid
sequenceDiagram
    participant B as Blade dan TypeScript
    participant R as Rute dan middleware
    participant C as CircleController
    participant D as MySQL
    B->>R: POST /api/circles
    R->>R: Periksa sesi dan CSRF
    R->>C: createCircle
    C->>C: Validasi nama circle
    C->>D: Simpan circle dan anggota pemilik
    D-->>C: Transaksi berhasil
    C-->>B: Respons JSON
    B->>R: GET /circles?fragment=1
    R-->>B: Daftar Circle dari Blade
    B->>B: Ganti kartu pada layar yang sama
```

| Lokasi | Isi |
| --- | --- |
| [routes/web.php](routes/web.php) | URL, metode HTTP, dan pembatasan akses |
| [app/Http/Controllers/](app/Http/Controllers/) | Validasi dan logika tiap fitur |
| [resources/views/](resources/views/) | Halaman Blade, layout, dialog, dan kartu momen |
| [resources/ts/features/](resources/ts/features/) | Interaksi browser untuk peta, chat, circle, dan fitur lain |
| [database/migrations/](database/migrations/) | Skema dan relasi tabel |
| [tests/Feature/](tests/Feature/) | Pengujian alur pengguna dan hak akses |

**Stack** · Laravel 12 dan Blade · Bootstrap, TypeScript, dan Vite · Leaflet dan OpenStreetMap · MySQL XAMPP untuk aplikasi lokal

## Status pengembangan

| Tahap | Cakupan |
| --- | --- |
| **Tersedia untuk demo** | Akun, circle dan undangan, peta, berbagi lokasi dengan izin, momen, teman, chat, tempat favorit, dan moderasi |
| **Penyelesaian fitur inti** | Pengelolaan anggota circle, pengolahan foto dan metadata, serta pengujian GPS di ponsel |
| **Fitur lanjutan** | Suka dan komentar, rencana perjalanan, estimasi aktivitas, dan notifikasi dalam aplikasi |

Gunakan perintah berikut untuk melihat rute, menjalankan tes, dan memeriksa build frontend.

```powershell
php artisan route:list --except-vendor
php artisan test
npm run build
```

Tes otomatis memakai SQLite dalam memori agar data MySQL lokal tetap terpisah dari data tes.

[PRD dan pembagian PIC](docs/PRD_CIRCLE.md) · [Arsitektur dan skenario presentasi](docs/ARSITEKTUR.md)
