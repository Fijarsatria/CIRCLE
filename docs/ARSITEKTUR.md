# Arsitektur dan panduan presentasi CIRCLE

CIRCLE membantu teman atau keluarga melihat lokasi yang dibagikan dengan izin. Guest bisa melihat momen publik. User dapat membuat circle, berteman, mengirim pesan, dan memilih audiens momen. Admin menangani laporan dan status akun. Pemilik circle adalah user dengan hak mengelola undangan di circle miliknya.

Untuk menelusuri satu fitur dari tombol sampai ke database, buka [Panduan membaca kode](PANDUAN_KODE.md).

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
| Peta guest dan user | `/` dan `/discover` → `PageController::discover()`. `/map` → `PageController::map()` | `map.blade.php` menyediakan `#social-map`. `map.ts` membuat peta di elemen itu dengan MapLibre GL JS dan gaya MAPID | `moments`, `circle_members`, `location_shares` |
| Buat circle, undang, terima, keluar | `/circles` → `PageController`. `/api/circles*` → `CircleController` | `circles.blade.php`, `partials/circle-list.blade.php`, `circles.ts` | `circles`, `circle_members` |
| Berbagi dan hentikan lokasi | `/api/location/*`, `/api/locations`, `/api/locations/stream` → `LocationController` | `map.blade.php`, dialog `share-location`, `location.ts` untuk GPS dan `live-map.ts` untuk pin | `location_shares`, `friend_shares`, `circle_members` |
| Komunitas dan chat grup | `/api/communities` → `CommunityController`. `/api/rooms/{room}` → `RoomController` | `communities.ts` mengatur keanggotaan, `chat.ts` membuka ruang | `communities`, `community_members`, `room_messages` |
| Tempat publik dan ulasan | `/api/venues/{venue}/reviews` dan `/api/venues/{venue}/rating` → `VenueController` | `venues.ts` menangani bintang, teks dan foto | `venues`, `venue_ratings` |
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

[layouts/app.blade.php](../resources/views/layouts/app.blade.php) menampung navigasi dan kerangka halaman sosial. [partials/dialogs.blade.php](../resources/views/partials/dialogs.blade.php) memuat [kumpulan dialog](../resources/views/partials/dialogs/) yang dipakai lintas halaman. [Visibility.php](../app/Services/Visibility.php) menyimpan aturan anggota, pertemanan, blokir, dan audiens.

## Demo yang bisa dijelaskan dalam 5 menit

1. **Guest dan login.** Buka halaman awal sebagai guest. Tunjukkan momen publik, lalu masuk sebagai akun user dari seeder. Tunjukkan `AuthController::login()` dan arah ke `/map`.
2. **Buat circle.** Buka halaman Circle, buat **Demo Kelompok 8**, lalu tunjukkan `POST /api/circles`. Di `CircleController::createCircle()`, tunjukkan validasi nama lalu transaksi yang menyimpan circle dan pemilik sebagai anggota `accepted`.
3. **Undangan dan lokasi.** Undang akun kedua, lalu terima melalui jendela privat browser. Pilih circle penerima dan izinkan perangkat mengirim posisi. Untuk demo, gunakan lokasi simulasi di localhost. Pada akun kedua, buka daftar live dan pilih anggota untuk melihat perpindahan pin. Hentikan berbagi dari akun pertama.
4. **Momen dan privasi.** Buat momen dengan audiens circle. Buka di akun anggota dan bandingkan dengan guest. Jelaskan bahwa `MomentController::media()` memakai aturan audiens yang sama seperti feed.
5. **Moderasi.** Laporkan momen dari akun user. Buka `/admin` dengan akun admin, tinjau laporan dan tunjukkan baris riwayat tindakan yang baru.

### Telusuri satu alur di source code

| Urutan | Apa yang ditunjukkan |
|---|---|
| 1. UI | `pages/circles.blade.php` membuka dialog. Form `create-circle` di [partials/dialogs/circle.blade.php](../resources/views/partials/dialogs/circle.blade.php) punya atribut `data-api="/api/circles"`. |
| 2. Request | `http.ts` menangani submit dan mengirim `POST` dengan form, sesi, dan CSRF. |
| 3. Rute | `routes/web.php` memakai middleware `active` dan `auth` sebelum memanggil `CircleController::createCircle()`. |
| 4. Simpan | Controller memvalidasi nama dan deskripsi. Transaksi menyimpan `circles` dan `circle_members` bersama-sama. |
| 5. Respons | Controller mengembalikan JSON. `circles.ts` mengambil potongan Blade dari `GET /circles?fragment=1` dan memperbarui daftar serta pilihan circle di formulir. |

Gunakan `php artisan route:list --path=api/circles` untuk menampilkan rute dan controller saat presentasi.

## Menelusuri bug

Mulai dari [rute](../routes/web.php) untuk melihat controller dan izin yang digunakan setiap permintaan. Berikut contoh penelusuran ketika seseorang masih melihat pin setelah penerimanya diubah.

1. **Periksa pilihan di perangkat pengirim.** [recipients.ts](../resources/ts/features/location/recipients.ts) memisahkan ID teman dan Circle sebelum dikirim. [session.ts](../resources/ts/features/location/session.ts) membedakan sesi manual di tab saat ini dari izin otomatis pada perangkat.
2. **Periksa sesi di server.** [LocationController](../app/Http/Controllers/LocationController.php) memvalidasi permintaan. [LocationSharing](../app/Services/LocationSharing.php) mengganti penerima dan token dalam satu transaksi. [LocationUpdate](../app/Services/LocationUpdate.php) memastikan token masih berlaku dan mengabaikan sampel yang datang terlambat.
3. **Cek semua jalur akses.** [LivePositions](../app/Services/LivePositions.php) dipakai oleh pembacaan biasa dan aliran SSE. Teman yang dikeluarkan dari daftar langsung bisa saja masih termasuk dalam Circle yang dipilih. Periksa keanggotaan dan blokir di [Visibility](../app/Services/Visibility.php).
4. **Bandingkan respons dengan peta.** [live-map.ts](../resources/ts/features/live-map.ts) menggambar satu pin per orang. Jika ID tidak muncul lagi dalam respons, pin harus hilang. [location.ts](../resources/ts/features/location.ts) menangani sambungan yang pulih dan penghentian sesi.
5. **Ulangi kasus dengan tes.** [SharedSpacesTest](../tests/Feature/SharedSpacesTest.php) menguji penerima langsung yang juga anggota Circle. Jalankan `php artisan test --filter=SharedSpacesTest` untuk memeriksa perubahan tanpa memakai data pengguna.

| Gejala | Mulai dari sini | Pengujian |
|---|---|---|
| Anggota yang keluar masih tampil atau jumlah undangan salah | [GroupDirectory](../app/Services/GroupDirectory.php) memilih daftar. [Inbox](../app/Services/Inbox.php) mencocokkan notifikasi dengan undangan. | [CircleLifecycleTest](../tests/Feature/CircleLifecycleTest.php) |
| Notifikasi tiba atau keluar terlalu cepat | [Journey](../app/Services/Journey.php) menyaring sampel. [AreaMonitor](../app/Services/AreaMonitor.php) memeriksa batas area. [Recipients](../app/Services/Recipients.php) memilih penerima. | [JourneyTest](../tests/Feature/JourneyTest.php) |
| Kutipan atau foto masih terlihat setelah keluar dari grup | [RoomController](../app/Http/Controllers/RoomController.php) memeriksa keanggotaan untuk pesan dan lampiran. [chat.ts](../resources/ts/features/chat.ts) membedakan ruang Circle `c12`, komunitas `g12` dan percakapan pribadi `12`. | [SharedSpacesTest](../tests/Feature/SharedSpacesTest.php) |
| Jumlah suara berbeda dari ulasan yang dapat dilihat | [Venues](../app/Services/Venues.php) menyaring penulis sebelum menghitung nilai. | [JourneyTest](../tests/Feature/JourneyTest.php) |

## Cakupan demo

Lingkungan lokal menggunakan MySQL XAMPP. Deployment Azure menggunakan SQLite dengan penyimpanan persisten. Untuk mencoba akun contoh, gunakan seeder hanya pada database pengembangan. Detail rancangan awal ada di [PRD](PRD_CIRCLE.md).

`location.ts` memakai `watchPosition` selama tab terlihat. Pilihan otomatis terikat akun, perangkat dan daftar penerima. Satu token menghubungkan penerima Circle di `location_shares` dan teman langsung di `friend_shares`. Mengubah penerima mengawali jejak baru. `live-map.ts` menyatukan pin per orang dan menginterpolasi posisi. Penerima memakai SSE atau polling 3 detik. Server memeriksa status akun, keanggotaan, blokir dan usia posisi. Setelah 60 detik tanpa pembaruan, posisi tidak tersedia lagi.

`Journey` membatasi jejak ke 240 titik dan maksimal 30 menit. Akurasi lebih buruk dari 40 m atau jeda di atas 35 detik memulai segmen baru. Kecepatan dihitung dalam km/jam dari GPS atau perpindahan terukur. Pemeriksaan kondisi memakai dua bacaan GPS minimal 35 km/jam disusul dua bacaan maksimal 3 km/jam dalam 9 detik, akurasi maksimal 20 m dan sela sampel 1–6 detik. Ambang ini eksperimental. Perangkat hanya menanyakan kondisi, SOS memerlukan tindakan pengguna.

`Recipients` memeriksa teman dan Circle lalu menyatukan penerima aktif yang tidak diblokir. `SafetyController` menyimpan penerima asli dan memeriksa ulang hak akses ketika posisi SOS dibuka. Penjadwal di `routes/console.php` menghapus sinyal kedaluwarsa dan mengosongkan titik live lama setiap menit bila penjadwal berjalan. Notifikasi di kotak masuk tetap ada tanpa koordinat.

Pengingat pribadi memakai radius 100, 150, 250 atau 500 m. Dua pembacaan berjarak minimal 12 detik harus berada sepenuhnya di sisi yang sama setelah memperhitungkan akurasi. Pembacaan pertama menetapkan kondisi awal. Hanya perubahan setelah konfirmasi yang mengirim notifikasi. Riwayat privat menggunakan `places.last_visit`. Daftar tempat yang sekadar dibuka disimpan pada perangkat dan dapat dihapus.

`DirectionsController` meneruskan titik awal dan akhir ke openrouteservice di api.heigit.org. Kunci rute tetap di server. Kunci peramban MAPID dipakai untuk permintaan ke basemap.mapid.io. Gaya vektor lokal ada di `public/basemap`. Gaya satelit dimuat dari MAPID. Klik mulai untuk memproses posisi berikutnya langsung di peramban. Navigasi tidak otomatis mengaktifkan berbagi lokasi.

[MomentFeed](../app/Services/MomentFeed.php) mengambil 30 momen teratas dan dapat menyertakan satu momen tambahan dari tautan langsung. Semuanya disaring oleh `Visibility`. [MomentLifetime](../app/Services/MomentLifetime.php) menetapkan batas 24 jam. Akses feed, media, komentar dan penanda peta berakhir pada batas ini. Penjadwal kemudian menghapus berkas dan baris unggahan. Profil menampilkan 30 catatan terakhir milik akun sendiri, berupa waktu, audiens dan jenis media. Draf disimpan di IndexedDB pada perangkat dan menggunakan GPS baru saat dibagikan. Unggahan pengguna yang sudah berakhir sebelum perpindahan dari aturan satu jam tetap privat dan dikecualikan dari pembersihan baru. Rute foto, video, dan komentar memakai aturan audiens yang sama. Video dikirim dengan dukungan byte range agar pengguna bisa melompat ke bagian tertentu. Foto profil disimpan privat dan dibuka berdasarkan visibilitas akun, pertemanan, atau circle bersama. Foto circle hanya dapat dibuka anggota dengan status `accepted`. Feed Mengikuti menyaring momen yang sudah lolos pemeriksaan audiens menggunakan relasi `follows`. Blokir menghapus relasi follow dua arah.

Pin publik permanen memakai `venues`, terpisah dari tempat privat di `places`. Pengajuan baru berstatus `pending`. Pemilik dapat melihat keputusan di Notifikasi. Hanya tempat terbit dari akun aktif atau direktori yang dapat ditandai. Penghitungan jarak menggunakan koordinat perangkat dan rumus Haversine. Server memeriksa akurasi hingga 100 m, umur sampel maksimal dua menit, toleransi waktu perangkat 15 detik ke depan, dan radius 150 m untuk tag tempat. Koordinat dari browser dapat dimanipulasi. Saat pengguna menandai tempat, hanya koordinat tempat yang ditulis ke momen.

Chat menerima foto JPEG, PNG atau WebP hingga 5 MB. Lampiran hanya dapat dibuka melalui percakapan yang masih diizinkan. Tempat pribadi menerima foto atau video hingga 30 MB dan hanya dapat diakses pemilik. Teks dan foto ulasan tempat terbit dapat dilihat publik. Rating dihitung dari satu baris untuk tiap pasangan pengguna dan tempat. Rata-rata hanya mencakup akun aktif yang ulasannya boleh dilihat oleh pengguna saat ini. Kartu di peta memuat foto eksternal yang dikreditkan atau foto lokal yang aksesnya mengikuti status pengajuan. Tautan sumber tersedia di `database/seeders/bandung.json`.

Tindakan moderasi, alasan, dan notifikasi terkait disimpan dalam transaksi yang sama. Pelapor melihat hasil laporan. Pemilik akun atau momen melihat alasan tindakan yang berdampak padanya. Akun dibatasi hanya dapat mengakses status akun, notifikasi miliknya, dan logout.

## Navigasi dan notifikasi

- [route-options.ts](../resources/ts/features/route-options.ts) menghitung tiga moda perjalanan. [guidance.ts](../resources/ts/features/guidance.ts) mencari ruas jalan terdekat dan menghitung jarak sepanjang rute sampai belokan berikutnya. [directions.ts](../resources/ts/features/directions.ts) menampilkan garis, panah dan perkiraan tiba. [route-session.ts](../resources/ts/features/route-session.ts) memulihkan rute pada tab dan akun yang sama sampai enam jam sejak pembaruan terakhir. GPS navigasi dijeda saat meninggalkan peta.
- [circle-activity.ts](../resources/ts/features/circle-activity.ts) memakai data yang diizinkan dari `/api/locations` setiap lima detik di halaman Circle. Patokan dicari di perangkat dalam radius 300 meter. Angka jarak berasal dari sesi live, bukan total aktivitas harian.
- [Inbox](../app/Services/Inbox.php) menjadwalkan pengiriman setelah transaksi berhasil. [DevicePush](../app/Services/DevicePush.php) mengirim pemberitahuan singkat melalui langganan perangkat. [circle-worker.js](../public/circle-worker.js) membuka kotak masuk. Token perangkat disimpan terenkripsi, dilepas saat keluar, dan dibersihkan bila penyedia melaporkan langganan kedaluwarsa.
