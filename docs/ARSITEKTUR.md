# Arsitektur dan panduan presentasi CIRCLE

CIRCLE membantu teman atau keluarga melihat lokasi yang dibagikan dengan izin. Guest bisa melihat momen publik. User dapat membuat circle, berteman, mengirim pesan, dan memilih audiens momen. Admin menangani laporan dan status akun. Pemilik circle adalah user dengan hak mengelola undangan di circle miliknya.

## Alur Laravel

```mermaid
flowchart LR
    B["Browser dan Blade"] --> R["Route dan middleware"]
    R --> C["Controller fitur"]
    C --> D["Model atau Query Builder"]
    D --> S["Database"]
    C -->|"HTML, JSON, atau redirect"| B
```

1. `php artisan serve` menjalankan server pengembangan. `public/index.php` memulai aplikasi melalui `bootstrap/app.php`.
2. [routes/web.php](../routes/web.php) mencocokkan metode dan URL dengan controller. Route berada di grup web Laravel agar sesi dan CSRF tersedia. Middleware memeriksa sesi login, status akun, dan role admin sesuai rutenya.
3. [app/Http/Controllers](../app/Http/Controllers) memvalidasi input dan menjalankan proses fitur. [User.php](../app/Models/User.php) adalah model Eloquent untuk akun. Fitur lain membaca dan menulis tabel melalui Query Builder `DB::table(...)`.
4. [database/migrations](../database/migrations) mendefinisikan tabel dan relasi. [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php) mengisi akun dan konten demo.
5. Controller halaman mengirim data ke [Blade](../resources/views). Blade merender HTML. Rute login dan admin memakai redirect setelah pengiriman form. Form interaktif menggunakan [http.ts](../resources/ts/http.ts) untuk mengirim request dan membaca hasil JSON.

## Peta fitur

Nama controller di tabel merujuk ke `app/Http/Controllers/`. Blade halaman sosial ada di `resources/views/pages/`. File TypeScript per fitur ada di `resources/ts/features/`.

| Fitur | Rute dan controller | Blade dan TypeScript | Data |
|---|---|---|---|
| Daftar, masuk, keluar | `/register`, `/login`, `/logout` → `AuthController` | `auth.blade.php`. Menu akun dan tombol keluar di `partials/account-menu.blade.php` | `users`, `sessions`, `location_shares` saat keluar |
| Peta guest dan user | `/` dan `/discover` → `PageController::discover()`. `/map` → `PageController::map()` | `map.blade.php` menyediakan `#social-map`. `map.ts` membuat peta di elemen itu dengan Leaflet | `moments`, `circle_members`, `location_shares` |
| Buat circle, undang, terima, keluar | `/circles` → `PageController`. `/api/circles*` → `CircleController` | `circles.blade.php`, `partials/circle-list.blade.php`, `circles.ts` | `circles`, `circle_members` |
| Berbagi dan hentikan lokasi | `/api/location/*`, `/api/locations`, `/api/locations/stream` → `LocationController` | `map.blade.php`, dialog `share-location`, `location.ts` untuk GPS dan `map.ts` untuk pin | `location_shares`, `circle_members` |
| Momen dan media | `/moments` → `PageController`. `/api/moments`, `/media/{moment}` → `MomentController` | `moments.blade.php`, `moment-feed.ts`, dialog unggahan | `moments`, foto dan video di `storage/app/private/moments/` |
| Komentar momen | `/api/moments/{moment}/comments` → `MomentCommentController` | Dialog komentar dan `moment-feed.ts` | `moment_comments`, `user_notifications` |
| Foto circle | `/api/circles/{circle}/photo`, `/circles/{circle}/photo` → `CirclePhotoController` | `circles.blade.php`, `circles.ts` | `circles.photo_path`, gambar di `storage/app/private/circle-photos/` |
| Follow | `/api/follows/{user}` → `FollowController` | Feed Publik dan Mengikuti di `moment-feed.ts` | `follows` |
| Foto profil | `/api/profile/avatar`, `/avatar/{user}` → `ProfileController` | `profile.blade.php`, komponen Avatar | `users`, foto di `storage/app/private/avatars/` |
| Laporan dan notifikasi | `/api/reports` → `ReportController`. `/api/notifications*` → `NotificationController`. `/account-status` → `AuthController` | Dialog laporan, pusat notifikasi, dan halaman status akun | `reports`, `audit_logs`, `user_notifications` |
| Cari teman, terima permintaan, blokir | `/friends` → `PageController`. `/api/people`, `/api/friends*`, `/api/block/{user}` → `FriendController` | `friends.blade.php`, `friends.ts` | `users`, `friendships`, `blocks` |
| Chat | `/chat` → `PageController::chat()`. `GET/POST /api/messages/{user}` → `ChatController::messages()` dan `sendMessage()` | `chat.blade.php` membuat form dan daftar teman. `chat.ts` mengirim, membaca, dan menampilkan pesan | `messages`, `friendships` |
| Profil | `/profile` → `PageController`. `PATCH /api/profile` → `ProfileController` | `profile.blade.php`, `http.ts` | `users` |
| Tempat tersimpan | `/places` → `PageController`. `/api/places*` → `PlaceController` | `places.blade.php`, dialog simpan, `places.ts` | `places` |
| Dashboard, moderasi, akun, audit | `/admin`, `/admin/reports/{report}`, `/admin/users/{user}` → `AdminController` | `admin.blade.php` di `resources/views/`, `admin.ts` | `reports`, `moments`, `users`, `audit_logs` |

[layouts/app.blade.php](../resources/views/layouts/app.blade.php) menampung navigasi dan kerangka halaman sosial. [partials/dialogs.blade.php](../resources/views/partials/dialogs.blade.php) menampung form popup yang dipakai lintas halaman. [Visibility.php](../app/Services/Visibility.php) menyimpan aturan anggota, pertemanan, blokir, dan audiens.

## Demo yang bisa dijelaskan dalam 5 menit

1. **Guest dan login.** Buka halaman awal sebagai guest. Tunjukkan momen publik, lalu masuk sebagai akun user dari seeder. Tunjukkan `AuthController::login()` dan arah ke `/map`.
2. **Buat circle.** Buka halaman Circle, buat **Demo Kelompok 8**, lalu tunjukkan `POST /api/circles`. Di `CircleController::createCircle()`, tunjukkan validasi nama lalu transaksi yang menyimpan circle dan pemilik sebagai anggota `accepted`.
3. **Undangan dan lokasi.** Undang akun kedua, lalu terima melalui jendela privat browser. Pilih circle penerima dan izinkan perangkat mengirim posisi. Untuk demo, gunakan lokasi simulasi di localhost. Pada akun kedua, pilih anggota dari peta dan tekan **Ikuti pergerakan**. Hentikan berbagi dari akun pertama.
4. **Momen dan privasi.** Buat momen dengan audiens circle. Buka di akun anggota dan bandingkan dengan guest. Jelaskan bahwa `MomentController::media()` memakai aturan audiens yang sama seperti feed.
5. **Moderasi.** Laporkan momen dari akun user. Buka `/admin` dengan akun admin, tinjau laporan dan tunjukkan baris riwayat tindakan yang baru.

### Telusuri satu alur di source code

| Urutan | Apa yang ditunjukkan |
|---|---|
| 1. UI | `pages/circles.blade.php` membuka dialog. Form `create-circle` di `partials/dialogs.blade.php` punya atribut `data-api="/api/circles"`. |
| 2. Request | `http.ts` menangani submit dan mengirim `POST` dengan form, sesi, dan CSRF. |
| 3. Rute | `routes/web.php` memakai middleware `active` dan `auth` sebelum memanggil `CircleController::createCircle()`. |
| 4. Simpan | Controller memvalidasi nama dan deskripsi. Transaksi menyimpan `circles` dan `circle_members` bersama-sama. |
| 5. Respons | Controller mengembalikan JSON. `circles.ts` mengambil potongan Blade dari `GET /circles?fragment=1` dan memperbarui daftar serta pilihan circle di formulir. |

Gunakan `php artisan route:list --path=api/circles` untuk menampilkan rute dan controller saat presentasi.

## Cakupan demo

Versi ini memakai sesi Laravel, MySQL XAMPP, penyimpanan foto lokal, dan polling chat. Akun demo dapat dilihat dari layar masuk. Detail rancangan awal ada di [PRD](PRD_CIRCLE.md).

`location.ts` mengikuti perubahan perangkat dengan `watchPosition` dan meminta bacaan baru ketika perangkat diam. Izin mulai otomatis disimpan per akun di perangkat dan terkait satu circle. Server memeriksa sesi, status akun, keanggotaan circle, blokir, akurasi, dan batas kesegaran. `live-map.ts` menerima posisi dan menyimpan jejak hingga satu menit di memori tab. Jejak dihapus saat akses hilang atau tab ditutup. `map.ts` menampilkan pin momen, kontrol peta, dan pilihan Publik. Pada server pengembangan satu proses, penerima memakai permintaan berkala.

Feed membaca satu momen aktif dari daftar yang disaring oleh `Visibility`. Rute foto, video, dan komentar memakai aturan audiens yang sama. Video dikirim dengan dukungan byte range agar pengguna bisa melompat ke bagian tertentu. Foto profil disimpan privat dan dibuka berdasarkan visibilitas akun, pertemanan, atau circle bersama. Foto circle hanya dapat dibuka anggota dengan status `accepted`. Feed Mengikuti menyaring momen yang sudah lolos pemeriksaan audiens menggunakan relasi `follows`. Blokir menghapus relasi follow dua arah.

Tindakan moderasi, alasan, dan notifikasi terkait disimpan dalam transaksi yang sama. Pelapor melihat hasil laporan. Pemilik akun atau momen melihat alasan tindakan yang berdampak padanya. Akun dibatasi hanya dapat mengakses status akun, notifikasi miliknya, dan logout.
