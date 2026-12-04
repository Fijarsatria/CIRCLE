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

CIRCLE memungkinkan pengguna membuat grup privat, mengundang teman, dan berbagi posisi ke circle pilihan selama durasi yang ditentukan. Peta membedakan **pin tempat suatu momen diposting** dan **posisi anggota yang sedang berbagi**. Pengunjung dapat melihat momen publik, sedangkan admin meninjau laporan dan mencatat tindakan moderasi.

## Pratinjau

<p align="center">
  <img src="docs/visuals/mobile-map.png" width="720" alt="Tampilan seluler CIRCLE dengan peta momen di kiri dan dialog persetujuan berbagi lokasi di kanan">
</p>

*Peta dan dialog berbagi lokasi pada demo dengan data ilustrasi.*

<details>
<summary>Lihat dashboard admin</summary>

<img src="docs/visuals/admin-desktop.png" width="860" alt="Dashboard admin CIRCLE dengan ringkasan akun, circle dan momen, serta antrean laporan">

</details>

## Jalankan dari folder circle

Siapkan **PHP 8.4.1+** sesuai `composer.lock`, ekstensi `pdo_sqlite`, **Composer 2**, dan **Node.js 22.12+** pada seri 22. Jalankan perintah dari folder yang berisi file `artisan`.

### Instalasi baru di Windows

```powershell
git clone --branch laravel https://github.com/Fijarsatria/CIRCLE.git
cd CIRCLE
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate
php artisan db:seed
npm ci
npm run build
```

`db:seed` mengisi akun dan data demo. Untuk proyek yang sudah disiapkan, lanjut langsung ke perintah server berikut.

### Buka aplikasi

```powershell
php artisan serve --host=127.0.0.1 --port=8787
```

Buka [CIRCLE di localhost](http://127.0.0.1:8787). Jika `php -v` mengarah ke PHP lama dan XAMPP sudah punya versi yang sesuai, gunakan `& "C:\xampp\php\php.exe" artisan serve --port=8787` di PowerShell. Tile OpenStreetMap memerlukan internet. Izin lokasi browser dapat digunakan di localhost atau melalui HTTPS.

<details>
<summary>Skenario demo dengan dua akun</summary>

1. Masuk sebagai pengguna demo dan buat circle baru.
2. Undang akun kedua, lalu masuk dengan akun itu dari jendela privat untuk menerima undangan.
3. Di halaman **Peta**, pilih circle dan durasi berbagi, lalu beri izin lokasi. Untuk presentasi, gunakan posisi simulasi di browser.
4. Dari akun kedua, lihat posisi di peta dan tunjukkan perubahan setelah sesi berbagi dijeda.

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
| Tempat favorit dan titik temu | `/places` | [PlaceController](app/Http/Controllers/PlaceController.php) | `places` |
| Laporan, moderasi, dan audit | `/admin` | [AdminController](app/Http/Controllers/AdminController.php) | `reports`, `audit_logs` |

## Alur sistem

Saat pengguna menekan **Buat circle**, form Blade dikirim oleh TypeScript ke Laravel. Circle baru dan keanggotaan pemilik disimpan dalam satu transaksi.

```mermaid
sequenceDiagram
    participant B as Blade dan TypeScript
    participant R as Rute dan middleware
    participant C as CircleController
    participant D as SQLite
    B->>R: POST /api/circles
    R->>R: Periksa sesi dan CSRF
    R->>C: createCircle
    C->>C: Validasi nama circle
    C->>D: Simpan circle dan anggota pemilik
    D-->>C: Transaksi berhasil
    C-->>B: Respons JSON
    B->>B: Muat ulang daftar circle
```

| Lokasi | Isi |
| --- | --- |
| [routes/web.php](routes/web.php) | URL, metode HTTP, dan pembatasan akses |
| [app/Http/Controllers/](app/Http/Controllers/) | Validasi dan logika tiap fitur |
| [resources/views/](resources/views/) | Halaman Blade, layout, dialog, dan kartu momen |
| [resources/ts/features/](resources/ts/features/) | Interaksi browser untuk peta, chat, circle, dan fitur lain |
| [database/migrations/](database/migrations/) | Skema dan relasi tabel |
| [tests/Feature/](tests/Feature/) | Pengujian alur pengguna dan hak akses |

**Stack** · Laravel 12 dan Blade · Bootstrap, TypeScript, dan Vite · Leaflet dan OpenStreetMap · SQLite untuk demo lokal

## Status pengembangan

| Tahap | Cakupan |
| --- | --- |
| **Tersedia untuk demo** | Akun, circle dan undangan, peta, berbagi lokasi dengan izin, momen, teman, chat, tempat favorit, dan moderasi |
| **Penyelesaian fitur inti** | Pengelolaan anggota circle, kontrol durasi lokasi, pengolahan foto dan metadata, serta pengujian PostgreSQL dan GPS di ponsel |
| **Fitur lanjutan** | Suka dan komentar, rencana perjalanan, estimasi aktivitas, dan notifikasi dalam aplikasi |

Gunakan perintah berikut untuk melihat rute, menjalankan tes, dan memeriksa build frontend.

```powershell
php artisan route:list --except-vendor
php artisan test
npm run build
```

[PRD dan pembagian PIC](docs/PRD_CIRCLE.md) · [Arsitektur dan skenario presentasi](docs/ARSITEKTUR.md) · [Status implementasi dan hasil pengujian](docs/STATUS_IMPLEMENTASI.md)
