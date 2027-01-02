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
  Terhubung lebih dekat, berkoordinasi lebih mudah, dan tetap menjaga privasi.<br>
  <a href="docs/PANDUAN_KODE.md">Panduan membaca kode</a> ·
  <a href="#peta-fitur">Peta fitur</a> ·
  <a href="#alur-sistem">Alur sistem</a> ·
  <a href="#status-pengembangan">Status</a>
</p>

CIRCLE memungkinkan pengguna membuat grup privat, mengundang teman, dan berbagi posisi ke circle pilihan selama tab aplikasi terlihat. Peta layar penuh menampilkan momen aktif, tempat publik permanen, serta posisi anggota yang memilih berbagi. Feed bergulir vertikal dan mendukung balasan komentar serta pesan pribadi antarteman.

**Versi tugas besar ini menggunakan Laravel 12 dan MySQL XAMPP.**

## Pratinjau

<p align="center">
  <img src="docs/visuals/circle-map.jpg" width="940" alt="Beranda CIRCLE dengan navigasi kiri dan momen mengambang di atas peta">
</p>

<p align="center">
  <img src="docs/visuals/circle-feed-mobile.jpg" width="285" alt="Feed Momen di ponsel">
  <img src="docs/visuals/circle-popup-mobile.jpg" width="285" alt="Detail pin momen dalam mode gelap">
</p>

Tangkapan layar versi sebelumnya menggunakan akun dan [foto contoh](docs/foto-demo.md). Lihat juga [feed desktop](docs/visuals/circle-feed.jpg).

<details>
<summary>Lihat dashboard admin</summary>

<img src="docs/visuals/circle-admin.jpg" width="860" alt="Dashboard admin CIRCLE dengan ringkasan akun, circle dan momen, serta antrean laporan">

</details>

## Jalankan dari folder circle

Siapkan **PHP 8.4.1+** sesuai `composer.lock`, ekstensi `pdo_mysql`, **Composer 2**, **Node.js 22.12+** pada seri 22, dan **XAMPP**. Gunakan `php -v` untuk memeriksa versi PHP yang dibaca PowerShell. Jalankan perintah dari folder `circle` yang berisi file `artisan`.

### Instalasi baru di Windows

1. Buka **XAMPP Control Panel** dan klik **Start** pada MySQL. Untuk membuat database lewat phpMyAdmin, nyalakan juga Apache, lalu buka [phpMyAdmin](http://localhost/phpmyadmin/) dan buat database `circle` dengan collation `utf8mb4_unicode_ci`.
2. Siapkan proyek. Kalau folder `circle` sudah tersedia, langsung masuk ke folder itu dan gunakan `.env` yang sudah ada.

```powershell
git clone https://github.com/Fijarsatria/CIRCLE.git circle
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

   - **Memperbarui database yang sudah ada** Setelah migrasi, jalankan `php artisan db:seed --class=BandungSeeder` untuk mengisi direktori Bandung. Perintah ini mempertahankan rating dan keputusan moderasi.
   - **Instalasi baru dengan akun demo** `php artisan db:seed`. Tambah delapan profil dan momen publik contoh dengan `php artisan db:seed --class=SocialDemoSeeder`.
   - **Memindahkan proyek SQLite lama** `php artisan circle:import-sqlite` dengan `database/database.sqlite` tersedia dan ekstensi `pdo_sqlite` aktif. Impor membawa akun, circle, momen, pertemanan, chat, dan tempat. Foto tetap memakai folder `storage` proyek yang sama. Jalankan impor satu kali sebelum membuat akun baru atau menjalankan seeder.

### Buka aplikasi

```powershell
php artisan serve
```

Buka [CIRCLE di localhost](http://127.0.0.1:8000). XAMPP MySQL tetap menyala saat aplikasi digunakan. `php artisan serve` menjalankan server web Laravel. Peta MAPID memerlukan internet dan WebGL 2. Isi `MAPID_BASEMAP_KEY_PERAMBAN` dengan kunci peramban yang dibatasi untuk domain aplikasi. Simpan `ORS_API_KEY` di `.env` server untuk rute dan pencarian tempat. Izin lokasi browser dapat digunakan di localhost atau melalui HTTPS.

Jika proyek sudah terpasang, jalankan `php artisan migrate` untuk memperbarui database. Jalankan `npm run build` untuk membangun ulang tampilan. Unggahan video dibatasi 30 MB. Atur `upload_max_filesize` dan `post_max_size` PHP pada 40 MB agar batas tersebut tersedia untuk berkas dan data formulir.

### Jika Artisan gagal di PowerShell

Gunakan `Get-Command php -All` dan `php -v` untuk mengetahui PHP yang aktif. Jika PowerShell memakai PHP 8.4.0 dari Herd sementara XAMPP sudah memiliki PHP 8.4.1 atau lebih baru, prioritaskan XAMPP untuk terminal saat ini. Jalankan perintah ini sebelum `composer install` atau `php artisan`.

```powershell
$env:Path = "C:\xampp\php;$env:Path"
php -v
```

Jika muncul `SQLSTATE[HY000] [2002]`, cocokkan `DB_PORT` dengan port MySQL yang sedang berjalan. Port standar XAMPP adalah 3306. Untuk sesi yang menjalankan MySQL di 13306 dan CIRCLE di 8000, gunakan contoh berikut di terminal proyek.

```powershell
$env:DB_PORT = "13306"
$env:APP_URL = "http://127.0.0.1:8000"
php artisan migrate:status
```

Perubahan ini berakhir saat terminal ditutup. Jika port proyek selalu sama, simpan `DB_PORT` dan `APP_URL` di `.env` lokal. Periksa nama database sebelum menjalankan `php artisan migrate` untuk migrasi yang berstatus `Pending`.

### Notifikasi perangkat dan pembersihan momen

Jalankan perintah berikut setelah migrasi. Di Windows, sesuaikan lokasi OpenSSL dengan instalasi PHP yang dipakai. Variabel `OPENSSL_CONF` harus diatur **sebelum** memulai PHP, termasuk untuk server dan pengujian.

```powershell
$env:OPENSSL_CONF = "C:\xampp\php\extras\ssl\openssl.cnf"
php artisan circle:push-setup
php artisan schedule:work
```

Gunakan terminal terpisah untuk server lokal. Jangan unggah kunci di `storage/app/private/circle-vapid.json` atau isi `.env`. Pasangan `CIRCLE_PUSH_PUBLIC` dan `CIRCLE_PUSH_PRIVATE` dapat dipakai oleh instalasi yang mengelola kunci melalui variabel lingkungan. Jaga pasangan kunci yang sama di setiap rilis. Konfigurasi yang di-cache perlu diperbarui dengan `php artisan config:cache` setelah perubahan.

Buka **Profil → Pengaturan → Notifikasi perangkat** di HTTPS atau localhost. Izinkan notifikasi untuk setiap browser. Di iPhone, buka dari Layar Utama. Jika pendaftaran push gagal setelah izin diberikan, notifikasi sistem hanya aktif saat tab CIRCLE terlihat. Aplikasi menampilkan mode yang aktif.

### Uji bersama

Gunakan [CIRCLE di Azure](https://circleid.azurewebsites.net/) dan [daftarkan akun baru](https://circleid.azurewebsites.net/register). Database, sesi dan unggahan terpisah dari lingkungan lokal. Lihat [catatan deployment](deploy/azure/README.md) untuk konfigurasi dan pembaruan.

### Peta dan navigasi

Pilih Terang, Jalan, Gelap atau Satelit melalui ikon lapisan. Tekan **3D** untuk memiringkan kamera dan menampilkan bangunan saat diperbesar. Dari detail tempat, tekan **Rute**, lalu pilih jalan kaki, sepeda atau mobil. Posisi awal dan tujuan dikirim melalui server ke openrouteservice. Saat rute siap, tekan **Mulai** di kartu bawah untuk memusatkan tampilan ke GPS. Geser peta untuk menjelajah dan tekan **Pusatkan kembali** untuk mengikuti posisi lagi. Saat keluar dari rute, tombol **Rute baru** membuka pemilihan moda lagi.

### Chat dan komunitas

- Setiap Circle privat menampung 1–10 orang termasuk pemilik. Chat muncul otomatis untuk anggota yang sudah bergabung.
- Buka **Circle → Komunitas** untuk mencari grup terbuka atau membuat komunitas. Di ponsel, masuk lewat **Profil → Circle**. Komunitas dimulai dari pemilik dan dapat berkembang melebihi 10 anggota.
- Anggota bisa mengirim teks, foto dan balasan. Sebanyak 75 pesan terakhir ditampilkan di ruang grup. Anggota baru dapat membaca riwayat tersebut. Keluar dari komunitas mencabut akses ruang dan fotonya.
- Bergabung ke ruang diskusi tidak mengaktifkan lokasi live.

### Lokasi live dan moderasi

- **Lokasi live** bisa dibagikan kepada teman yang dipilih, satu atau beberapa Circle, atau keduanya. Pilih penerima dan izinkan lokasi. Opsi otomatis hanya berlaku pada perangkat tersebut. Tekan **Live** lalu **Berhenti berbagi** untuk berhenti. Pengiriman dijeda ketika tab tersembunyi. Pin kedaluwarsa satu menit setelah pembaruan terakhir.
- **Kontak** menampilkan anggota yang berbagi denganmu. Pilih nama atau pin untuk melihat kecepatan, durasi diam, jarak dan jejak hingga 30 menit. Sesi yang kehilangan sinyal bisa terputus. Pilih **Filter** untuk mengatur audiens momen dan kategori tempat.
- **SOS** mengirim permintaan bantuan lewat notifikasi di CIRCLE kepada teman atau Circle pilihan. Pengirim bisa menyimpan daftar penerima di perangkatnya. Posisi opsional dapat dibuka oleh penerima yang masih berhak selama 30 menit. Jika GPS terlambat, pesan bisa dikirim tanpa posisi. Fitur ini tidak menelepon layanan darurat atau menjamin pesan langsung dibaca.
- **Pengingat area** di Tersimpan memberi tahu penerima pilihan saat pemilik tempat masuk atau keluar selama live. Nama tempat ikut dikirim. Gunakan **Posisi saya → Simpan titik** untuk membuat area. Kosongkan penerima untuk menonaktifkan. Riwayat kunjungan terkonfirmasi terpisah dari daftar tempat yang dibuka di perangkat.
- **Jeda perjalanan** bersifat opsional. Penerima pilihan menerima satu pemberitahuan setelah jarak sekitar 1 km dan diam 3 menit. Penurunan kecepatan mendadak hanya memunculkan pertanyaan kondisi di perangkat pengirim. SOS selalu memerlukan konfirmasi.
- **Server** Apache XAMPP dengan sesi database bisa mengalirkan perubahan lewat Server-Sent Events. Arahkan root situs Apache ke folder `circle/public`. Pada `php artisan serve` atau ketika koneksi streaming terputus, browser meminta posisi terbaru sekitar setiap 3 detik selama peta terlihat. Jalankan penjadwal Laravel setiap menit untuk membersihkan koordinat kedaluwarsa, misalnya dengan `php artisan schedule:work` saat pengembangan.
- **Pelapor** bisa memilih ikon bendera di Momen dan Chat, atau membuka menu tiga titik di Teman lalu memilih **Laporkan**. Notifikasi mengonfirmasi penerimaan laporan dan menjelaskan hasil peninjauan.
- **Admin** menuliskan alasan ketika menangani laporan, menyembunyikan momen, membatasi akun, atau memulihkan akses. Akun yang dibatasi dapat masuk untuk membaca keputusan di **Status akun** dan **Notifikasi**.
- **Blokir antar pengguna** membatasi interaksi dua arah. Alasan opsional disimpan untuk pemilik blokir dan bisa dilihat di halaman Teman. Setelah blokir dibuka, pertemanan perlu diajukan kembali untuk membuka chat.

### Navigasi dan pencarian

- **Beranda** membuka peta. Pilih ikon panel di dekat logo untuk memperkecil atau memperluas navigasi. Di ponsel, tekan **Menu** untuk membuka daftar lengkap. Lapisan Terang dan Jalan memakai tema terang. Gelap dan Satelit mengubah seluruh aplikasi ke tema gelap. Ukuran penanda dan kepadatan nama tempat bisa diatur di panel Lapisan.
- **Cari di peta** menelusuri nama tempat CIRCLE dan label vektor yang sudah dimuat, termasuk jalan dan tempat umum. Ketuk nama di peta atau pilih hasil untuk melihat titik, rute dan opsi simpan. Saat mengetik minimal tiga karakter atau menekan Cari, kata kunci diteruskan ke [HeiGIT Photon](https://ask.openrouteservice.org/t/deprecating-geocoding-service-pelias-in-favour-of-photon/8276) melalui server. Pencarian awal dibatasi di Indonesia dengan acuan Bandung tetap. Pilih **Cari di seluruh dunia** untuk melepas batas ini. GPS pengguna tidak dikirim untuk pencarian. Data bisa berbeda antarpenyedia. Hasil lokal tetap tersedia saat layanan pencarian luar gagal.
- **Momen di Beranda** membuka foto atau video di atas peta. Geser atau tekan panah untuk berpindah. Tekan jeda untuk berhenti, atau ketuk nama tempat untuk kembali ke titiknya di peta. Avatar tanpa momen aktif membuka kartu orang tersebut.
- **Cari** menampilkan orang, tempat, dan momen. Pilih nama untuk melihat momen dari akun itu atau pilih tempat untuk membuka pin di peta. Hasil mengikuti hak akses pengguna yang sedang masuk.
- **Tersimpan** memisahkan tempat pribadi dan momen. Tekan ikon penanda di kartu peta atau feed untuk menyimpan momen. Momen yang tidak lagi boleh dibaca juga tidak akan muncul di koleksi.

### Tempat permanen dan usaha lokal

- Tekan pin toko, gedung, atau tiket untuk melihat foto, alamat, sumber, rating, dan rute. Pin tersembunyi saat peta diperkecil. Perbesar untuk menampilkan nama. Buka **Tulis atau ubah ulasan** untuk memilih bintang, menulis komentar dan mengunggah foto sebelum menyimpan.
- Tekan ikon pin bertanda tambah di peta untuk mengajukan tempat. Kirim dari lokasi tempat dan tandai bila kamu mengelola usaha tersebut. Admin meninjau foto dan lokasi sebelum pin diterbitkan. Pengaju menerima keputusan dan alasan di Notifikasi.
- Pengguna yang masuk dapat memberi atau mengubah satu nilai 1–5 per tempat. Pengaju tidak bisa menilai tempatnya sendiri.
- [Data Bandung](database/seeders/bandung.json) mencakup 14 usaha kuliner dan empat tempat wisata atau hiburan. Setiap entri memiliki sumber lokasi dan kredit foto. Gambar eksternal menampilkan lokasi atau produk. Status UMKM formal, keakuratan di lapangan dan hak penggunaan gambar untuk publikasi perlu dikonfirmasi sebelum peluncuran.

### Momen dan profil

- Di **Momen**, gulir ke bawah untuk melihat unggahan selanjutnya. Tombol tambah membuka kamera dengan opsi balik kamera, kisi dan timer. Mikrofon mati sampai diaktifkan di mode Video. Rekaman dibatasi 30 detik. Kamera memerlukan HTTPS atau localhost serta izin browser. Galeri mendukung foto hingga 5 MB atau video MP4/WebM hingga 30 MB. Tinjau hasil, pilih audiens dan izinkan lokasi sebelum mengirim.
- Izin lokasi wajib saat mengirim. Gunakan titik perangkat atau tandai tempat dalam radius 150 m. Momen berakhir setelah 24 jam, termasuk di Tersimpan. Pengambilan posisi ini tidak mengaktifkan lokasi live.
- **Balas pribadi** membuka chat dengan teman. Percakapan tetap ada saat momen berakhir. Kutipan pesan hanya dapat diakses dalam percakapan yang sama.
- Buka **Komentar** untuk membaca atau mengirim komentar sesuai audiens momen. Pemilik momen menerima notifikasi saat ada komentar baru.
- Buka **Publik** untuk menemukan momen dari akun publik, lalu pilih **Ikuti**. Tab **Mengikuti** menampilkan momen dari akun yang diikuti sesuai izin audiens masing-masing.
- Unggah atau ganti foto dari **Profil**. Dari kartu **Circle**, pemilik dapat mengubah warna badge dan mengganti foto grup yang terlihat bagi anggota.

<details>
<summary>Skenario demo dengan dua akun</summary>

1. Masuk sebagai pengguna demo dan buat circle baru.
2. Undang akun kedua, lalu masuk dengan akun itu dari jendela privat untuk menerima undangan.
3. Di halaman **Peta**, pilih **Bagikan lokasi**, pilih circle, lalu beri izin lokasi. Untuk presentasi, gunakan posisi simulasi di browser.
4. Dari akun kedua, pilih anggota di daftar **Live**, lalu buka detail perjalanan. Ubah lokasi simulasi pada perangkat akun pertama dan lihat pin bergerak. Hentikan berbagi untuk melihat pin hilang.
5. Buka **Chat** dari kedua sesi dan kirim pesan. Penerima dapat membacanya saat masuk ke akun yang sama di server CIRCLE yang sama.

Email dan kata sandi demo tersedia di [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php).

</details>

## Peta fitur

Untuk memperbaiki fitur, lihat [panduan menelusuri bug dari antarmuka sampai database](docs/ARSITEKTUR.md#menelusuri-bug) beserta tes yang relevan.

| Fitur | Halaman | Logika server | Tabel utama |
| --- | --- | --- | --- |
| Daftar, masuk, dan keluar | `/register`, `/login` | [AuthController](app/Http/Controllers/AuthController.php) | `users`, `sessions` |
| Profil, foto profil, dan visibilitas akun | `/profile` | [ProfileController](app/Http/Controllers/ProfileController.php) | `users` |
| Buat circle, undang, dan terima undangan | `/circles` | [CircleController](app/Http/Controllers/CircleController.php) | `circles`, `circle_members` |
| Peta dan berbagi lokasi | `/`, `/map` | [PageController](app/Http/Controllers/PageController.php), [LocationController](app/Http/Controllers/LocationController.php), [LocationUpdate](app/Services/LocationUpdate.php) | `location_shares`, `friend_shares`, `circle_members` |
| Tempat publik dan rating | `/api/venues`, `/api/venues/{venue}/rating` | [VenueController](app/Http/Controllers/VenueController.php), [Venues](app/Services/Venues.php) | `venues`, `venue_ratings` |
| Feed, foto, video, dan komentar | `/moments` | [MomentFeed](app/Services/MomentFeed.php), [MomentController](app/Http/Controllers/MomentController.php), [MomentCommentController](app/Http/Controllers/MomentCommentController.php) | `moments`, `moment_comments` |
| Cari akun, tempat, dan momen | `/search` | [Discovery](app/Services/Discovery.php), [Visibility](app/Services/Visibility.php) | `users`, `places`, `moments` |
| Simpan momen pribadi | `/moments?feed=saved` | [SavedMomentController](app/Http/Controllers/SavedMomentController.php) | `saved_moments` |
| Pertemanan dan blokir | `/friends` | [FriendController](app/Http/Controllers/FriendController.php) | `friendships`, `blocks` |
| Pelaporan dan notifikasi | Ikon bendera, ikon lonceng, dan `/account-status` | [ReportController](app/Http/Controllers/ReportController.php), [NotificationController](app/Http/Controllers/NotificationController.php) | `reports`, `user_notifications` |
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

**Stack** · Laravel 12 dan Blade · Bootstrap, TypeScript, dan Vite · MapLibre GL JS, MAPID dan openrouteservice · MySQL XAMPP untuk aplikasi lokal

## Status pengembangan

| Tahap | Cakupan |
| --- | --- |
| **Tersedia untuk demo** | Akun, circle dan undangan, peta, berbagi lokasi dengan izin, momen, teman, chat, tempat favorit, dan moderasi |
| **Penyelesaian fitur inti** | Pengelolaan anggota circle, pengolahan foto dan metadata, serta pengujian GPS di ponsel |
| **Fitur lanjutan** | Suka, rencana perjalanan, serta estimasi kedatangan |

Gunakan perintah berikut untuk melihat rute, menjalankan tes, dan memeriksa build frontend.

```powershell
php artisan route:list --except-vendor
php artisan test
npm run build
```

Tes otomatis memakai SQLite dalam memori agar data MySQL lokal tetap terpisah dari data tes.

[PRD dan pembagian PIC](docs/PRD_CIRCLE.md) · [Arsitektur dan skenario presentasi](docs/ARSITEKTUR.md)
