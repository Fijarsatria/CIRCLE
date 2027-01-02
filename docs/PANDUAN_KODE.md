# Panduan membaca kode CIRCLE

Mulai dari tindakan pengguna yang ingin ditelusuri. Semua tautan di sini mengarah ke kode sumber. [Arsitektur](ARSITEKTUR.md) memuat daftar fitur, tabel database, dan pembagian tugas tim.

## Mulai dari mana?

| Yang ingin diubah | Buka dulu | Lanjutkan ke |
| --- | --- | --- |
| URL, login, atau akses admin | [routes/web.php](../routes/web.php) | Grup middleware dan metode controller yang ditunjuk rute |
| Data awal setiap halaman | [PageController.php](../app/Http/Controllers/PageController.php) | `layoutData()` untuk data bersama, lalu [views/pages](../resources/views/pages/) |
| Sidebar dan animasi pembuka | [layouts/base.blade.php](../resources/views/layouts/base.blade.php) | [shell.ts](../resources/ts/shell.ts) dan [navigation.css](../resources/css/navigation.css) |
| Tombol dan dialog | [dialogs.blade.php](../resources/views/partials/dialogs.blade.php) | [ui.ts](../resources/ts/ui.ts) untuk buka dan tutup, [http.ts](../resources/ts/http.ts) untuk formulir `data-api` |
| Lapisan dan sudut peta | [map.ts](../resources/ts/features/map.ts) | [map-dimension.ts](../resources/ts/features/map-dimension.ts) untuk 2D, 3D, dan gerakan kamera |
| Chat teman dan grup | [chat.ts](../resources/ts/features/chat.ts) | [ChatController](../app/Http/Controllers/ChatController.php) untuk teman, [RoomController](../app/Http/Controllers/RoomController.php) untuk Circle dan komunitas |
| Keputusan laporan | [AdminController](../app/Http/Controllers/AdminController.php) | [Inbox](../app/Services/Inbox.php) untuk notifikasi dan [notifications.ts](../resources/ts/features/notifications.ts) untuk tampilannya |

**Cara mencari tombol di editor.** Salin nilai `data-action` dari Blade dan cari di `resources/ts`. Untuk tombol `data-open`, cari dialog dengan `id` yang sama. Jika formulir memiliki `data-api`, cari URL tersebut di `routes/web.php`. Atribut `data-method` menentukan metode permintaan. Jika kosong, `http.ts` menggunakan POST.

## Contoh 1 · Ikon Momen muncul di peta, tetapi tidak di deretan atas

1. [Visibility::moments](../app/Services/Visibility.php) memeriksa status, masa aktif, blokir, dan audiens. Aturan ini juga dipakai ketika URL media dibuka secara langsung.
2. [MomentFeed::forMap](../app/Services/MomentFeed.php) menggabungkan dua daftar. Orang terdekat mendapat kuota sendiri agar unggahan publik tidak memenuhi semua posisi. `recent()` menerapkan filter, mengambil data kartu, lalu menambahkan label. ID dari `?moment=` tetap melewati filter yang sama.
3. [map.blade.php](../resources/views/pages/map.blade.php) memilih unggahan berkoordinat untuk `$pinned`. Deretan atas menampung maksimal 12 orang, masing-masing satu ikon. Kontak tanpa pin dapat mengisi tempat yang tersisa. Pengguna publik di luar jaringan masih bisa muncul di peta.
4. [overview.blade.php](../resources/views/partials/map/overview.blade.php) menampilkan ikon. [map-moments.ts](../resources/ts/features/map-moments.ts) menghubungkan ID Momen dengan pin dan [template kartu](../resources/views/partials/map/moment-cards.blade.php). [stories.ts](../resources/ts/features/stories.ts) membuka penampil cerita.

**Label yang sering tertukar.** `is_mine` menentukan label “Anda”. `audience` menentukan siapa yang boleh membaca. `posted_at` dipakai [moment-time.ts](../resources/ts/features/moment-time.ts) untuk teks “menit lalu”. `expires_at` dipakai untuk menyembunyikan Momen yang habis masa aktifnya. Keduanya berupa milidetik. Batas masa aktif di server ada di [MomentLifetime](../app/Services/MomentLifetime.php).

## Contoh 2 · Menelusuri unggahan Momen

- [Dialog Momen](../resources/views/partials/dialogs/moment.blade.php) mengirim media dan audiens. Atribut `data-geo` membuat `attachPosition()` di [http.ts](../resources/ts/http.ts) meminta posisi sebelum mengirim formulir.
- [MomentController::postMoment](../app/Http/Controllers/MomentController.php) memvalidasi berkas dan audiens. `resolveLocation()` membedakan tempat direktori, hasil pencarian peta, dan koordinat perangkat. Perhatikan urutan parameter saat memanggil [MomentTag](../app/Services/MomentTag.php), yaitu bujur lalu lintang.
- Jika penyimpanan baris Momen gagal, controller ikut menghapus berkas yang terlanjur ditulis. Jika berhasil, browser membersihkan draf dan membuka `/moments?moment=ID`.

## Contoh 3 · Posisi teman belum diperbarui

| Tahap | Berkas dan hal yang perlu diperiksa |
| --- | --- |
| Izin | [geolocation.ts](../resources/ts/features/location/geolocation.ts) membaca GPS sekali. Sesi berbagi memakai [location.ts](../resources/ts/features/location.ts), [penerima](../resources/ts/features/location/recipients.ts), dan [persetujuan perangkat](../resources/ts/features/location/session.ts). |
| Mulai dan berhenti | [LocationController](../app/Http/Controllers/LocationController.php) memvalidasi permintaan. [LocationSharing](../app/Services/LocationSharing.php) membuka atau mencabut sesi. Perubahan penerima dapat mengganti token. |
| Kirim | `watchPosition()` mengikuti GPS selama tab terlihat. `queued` menyimpan posisi berikutnya yang akan dikirim. `generation` membedakan hasil permintaan baru dari hasil yang tiba setelah pemantauan dijeda. |
| Simpan | [LocationUpdate](../app/Services/LocationUpdate.php) mengunci baris pengirim, memeriksa ulang penerima, lalu menyimpan posisi. `captured_at` berasal dari perangkat dalam milidetik. `observed_at` adalah waktu server menerima posisi. |
| Hitung perjalanan | [Journey](../app/Services/Journey.php) menghitung jarak dalam meter dan mengonversi kecepatan GPS dari m/s ke km/jam. `check_in` meminta konfirmasi pengguna. Pengiriman SOS memiliki alur tersendiri di [safety.ts](../resources/ts/features/safety.ts). |
| Tampilkan | [LivePositions](../app/Services/LivePositions.php) menyaring posisi untuk pembaca. [live-map.ts](../resources/ts/features/live-map.ts) menerima pembaruan lewat aliran server atau permintaan berkala, lalu menampilkan satu pin per orang. |

**Navigasi ke tujuan** memakai [route-options.ts](../resources/ts/features/route-options.ts) untuk membandingkan rute, [directions.ts](../resources/ts/features/directions.ts) untuk petunjuk, dan [route-session.ts](../resources/ts/features/route-session.ts) untuk melanjutkan rute di tab yang sama. Saat memeriksa masalah navigasi pribadi, mulailah dari tiga berkas ini.

## Mengubah tampilan dan memeriksa hasilnya

[app.ts](../resources/ts/app.ts) memuat interaksi bersama. Kode peta dimuat hanya saat elemen `#social-map` tersedia. [app.css](../resources/css/app.css) menentukan urutan gaya. Mulai dari [base.css](../resources/css/base.css) untuk warna dan tipografi, [base/](../resources/css/base/) untuk komponen dasar, lalu lihat aturan khusus fitur yang dimuat setelahnya. Edit sumber di `resources`. Isi `public/build` dihasilkan ulang oleh Vite.

Jalankan dari folder `circle` yang berisi `artisan`. [phpunit.xml](../phpunit.xml) menetapkan SQLite dalam memori untuk tes. Pastikan konfigurasi lokal tidak menimpa koneksi tes sebelum menggunakan `RefreshDatabase`.

```sh
php artisan route:list --path=api/location
php artisan test --filter=CircleAccessTest
php artisan test --filter=JourneyTest
php artisan test
npm run build
git diff --check
```

[CircleAccessTest](../tests/Feature/CircleAccessTest.php) menguji izin Momen dan tautan langsung. [JourneyTest](../tests/Feature/JourneyTest.php) menguji urutan sampel GPS dan notifikasi perjalanan. Untuk perubahan antarmuka, cek juga tampilan ponsel dan desktop. Buka ikon Momen, cocokkan penulis dengan kartu pin, lalu tutup dan buka dialog berbagi lokasi tanpa memulai sesi.
