# Panduan membaca dokumen

PRD ini menjadi pedoman produk CIRCLE untuk Kelompok 8. Tujuannya menyatukan kebutuhan, alur, tampilan, aturan akses, dan kriteria selesai sebelum setiap PIC mengembangkan modulnya. Hasil yang dituju adalah prototipe web Laravel yang dapat didemonstrasikan dengan tiga level sistem yaitu admin, user, dan guest.

| Informasi | Isi |
|---|---|
| Produk | CIRCLE media sosial berbasis peta |
| Versi dan tanggal | 1.0 · 5 November 2026 |
| Pemilik produk | Kelompok 8 Web Programming |
| Prioritas perangkat | User dan guest mobile; admin desktop |
| Target teknologi | Laravel 12, Blade, Bootstrap 5.3, TypeScript, PostgreSQL, Leaflet |
| Makna P0 dan P1 | P0 wajib untuk demonstrasi inti; P1 setelah P0 stabil |

## Cara menggunakan PRD

Baca bagian 1 dan 2 untuk memahami produk dan batas hak akses. Bagian 3 menjelaskan kebutuhan dengan kode FR. Bagian 4 menjelaskan urutan tindakan dan keputusan. Bagian 5 menjadi acuan layar untuk Google Stitch. Bagian 6 menjadi kontrak implementasi. Bagian 7 menjadi daftar pekerjaan dan gerbang penerimaan; bagian 8 memuat sumber.

Rancangan ini mengembangkan proposal CIRCLE yang disediakan. Ketentuan baru seperti batas ukuran foto, durasi berbagi, dan ambang data lama merupakan keputusan rancangan untuk prototipe, sehingga dapat ditinjau kelompok. Target keberhasilan bukan hasil penelitian pengguna yang sudah diukur.

## Isi utama

1 Deskripsi aplikasi dan riset

2 Role dan audiens

3 Fitur dan PIC

4 Alur aplikasi

5 Rancangan UI dan UX

6 Rancangan teknis

7 Cakupan dan pengujian

8 Referensi

<!-- page -->
# 1 Deskripsi aplikasi

CIRCLE adalah media sosial berbasis peta untuk menghubungkan lokasi yang dibagikan secara sadar, momen foto, circle kecil, dan percakapan. Peta menjadi pintu masuk user; foto mempertahankan konteks tempat saat diposting. Guest dapat mengenal produk melalui momen publik tanpa membuka lokasi presisi orang lain.

## Masalah dan nilai produk

Koordinasi pertemuan sering memerlukan perpindahan antara chat, peta, dan media sosial. Informasi lokasi dapat kehilangan konteks waktunya, sedangkan pengguna belum tentu ingin membagikannya kepada semua orang. CIRCLE menyatukan tiga kebutuhan: mengetahui kabar, memahami konteks tempat, dan melanjutkan percakapan dengan batas audiens yang terlihat.

## Pengguna dan konteks utama

Sasaran awal adalah mahasiswa, teman dekat, pasangan, keluarga, dan komunitas kecil. Contoh skenario: Azizah memposting foto kedai; Fijar membuka pin momen, mengirim chat, lalu membagikan lokasi selama satu jam hanya kepada Circle dekat. Roby tetap dapat menggunakan chat meskipun menolak izin lokasi.

| Hasil yang dituju | Indikator penerimaan usulan |
|---|---|
| Mudah dipahami | Sedikitnya 4 dari 5 peserta uji dapat membuat circle dan momen tanpa arahan langkah demi langkah |
| Privasi jelas | Seluruh peserta dapat menyebut siapa penerima lokasi dan cara menjedanya |
| Akses benar | Tidak ada kebocoran konten privat pada matriks uji role dan audiens |
| Alur tuntas | Daftar, berteman, menerima circle, membuat momen, chat, dan moderasi dapat didemonstrasikan |

Angka di atas adalah sasaran uji, bukan hasil yang telah dicapai. Produk tidak diposisikan sebagai layanan darurat, pemantauan keselamatan, atau pelacak ketika browser ditutup.

<!-- page -->
# 1 Hasil riset dan keputusan produk

Riset meja memeriksa sumber resmi produk inspirasi dan dokumentasi teknologi. Belum ada wawancara, survei, atau uji kegunaan dengan pengguna nyata yang dilakukan dalam penyusunan PRD ini.

| Acuan | Pelajaran yang digunakan | Keputusan untuk CIRCLE |
|---|---|---|
| Life360 [S2] | Lokasi kelompok membantu koordinasi | Gunakan circle kecil dan status waktu pembaruan; jangan menjanjikan deteksi keselamatan |
| Google Maps [S3] | Tempat dan daftar mendukung rencana bertemu | Simpan tempat privat dan sediakan tautan menuju peta eksternal |
| Konsep Locket pada proposal [S1] | Momen foto menekankan hubungan dekat | Gunakan foto sederhana dan audiens jelas; widget native di luar P0 |
| Google Stitch [S4–S5] | Desain dapat dihasilkan, diperbaiki, dan dirangkai menjadi prototipe | Gunakan prompt bertahap per kelompok layar dengan sistem desain yang tetap |
| Geolocation W3C [S6] | Lokasi bergantung izin dan konteks browser | Minta izin setelah pengguna memilih penerima; sediakan keadaan ditolak dan tidak tersedia |
| WCAG 2.2 [S7] | Antarmuka memerlukan akses keyboard, kontras, label, dan fokus yang jelas | Terapkan target sentuh 44 px sebagai standar produk dan sediakan alternatif untuk peta |

## Keputusan yang menyelesaikan ambiguitas proposal

Gunakan tepat tiga level sistem. Pemilik circle tetap user dengan izin pengelolaan pada circle tertentu. Hubungan teman pada P0 adalah permintaan yang disetujui sehingga menjadi relasi dua arah. Audiens publik, teman, circle, dan hanya saya terpisah dari level sistem.

PostgreSQL mengikuti tabel teknologi dan bagian integrasi proposal. Penyebutan MySQL pada satu paragraf diselaraskan ke PostgreSQL. Polling dipakai pada P0; WebSocket menjadi peningkatan. Foto tidak wajib memiliki lokasi. Moderasi admin dinaikkan menjadi P0 agar ketiga level memiliki alur yang dapat diuji.

<!-- page -->
# 2 Role pengguna

Guest tidak mempunyai sesi akun. User mempunyai akun aktif. Admin mempunyai akun pengelola sistem. Keanggotaan dan kepemilikan circle bukan level keempat.

| Tindakan | Guest | User | Admin |
|---|---|---|---|
| Membaca momen publik dari profil publik | Ya | Ya | Ya |
| Mengakses momen teman atau circle | Tidak | Sesuai hubungan | Sesuai hubungan; tanpa bypass |
| Melihat lokasi perangkat presisi | Tidak | Jika ada sesi berbagi dan keanggotaan sah | Tanpa hak khusus |
| Membuat momen, tempat, chat, dan circle | Harus masuk | Ya sesuai aturan | Dapat memakai akun sendiri; tidak mewakili user |
| Mengelola anggota circle | Tidak | Pemilik circle miliknya | Tidak otomatis |
| Meninjau laporan dan membatasi akun | Tidak | Mengirim laporan | Ya, wajib alasan dan log |
| Membaca seluruh chat atau foto privat | Tidak | Hanya konten yang berhak diakses | Tidak |
| Mengubah role lewat formulir profil | Tidak | Tidak | Di luar panel P0 |

## Hak tambahan dalam circle

Pemilik mengubah informasi circle, mengundang, dan mengeluarkan anggota. Anggota menerima atau menolak undangan, membaca konten circle, serta keluar. Pemilik harus mengalihkan kepemilikan sebelum keluar atau menghapus circle melalui konfirmasi. P0 awal dapat menahan tindakan keluar pemilik sampai pengalihan selesai diimplementasikan.

Pemeriksaan hak harus terjadi pada server untuk halaman, API, file foto, dan pembaruan data. Mengetahui ID circle, ID pesan, atau URL foto tidak memberi izin. Akun dibatasi tidak dapat menggunakan sesi aktifnya; status diperiksa setiap permintaan.

<!-- page -->
# 2 Audiens dan aturan akses

Pengaturan profil menentukan apakah profil dapat ditemukan publik. Setiap momen menentukan penerimanya sendiri. Sesi lokasi menentukan circle penerima dan waktu berakhirnya. Ketiga keputusan ini tidak saling mengaktifkan secara otomatis.

| Objek dan audiens | Siapa yang dapat melihat | Pengecualian |
|---|---|---|
| Profil publik | Semua pengunjung | Email dan koordinat perangkat tidak ditampilkan |
| Momen publik | Semua jika profil pemilik publik | Akun privat tidak menerbitkan publik; blokir berlaku untuk sesi yang dikenali |
| Momen teman | Pemilik dan teman yang disetujui | Relasi berakhir atau blokir menghentikan akses |
| Momen circle | Pemilik dan anggota accepted pada circle tujuan | Anggota invited, declined, left, removed tidak mendapat akses |
| Momen hanya saya | Pemilik | Admin tidak mendapat akses umum |
| Lokasi presisi | Pemilik dan anggota circle penerima yang masih sah | Ditolak jika sesi dijeda, habis, diblokir, data lama, atau akurasi rendah |
| Tempat tersimpan | Pemilik | Penerima tautan hanya memperoleh titik yang sengaja dibagikan |
| Chat pribadi | Dua peserta yang berteman | Admin bukan peserta otomatis; blokir menutup akses |

## Urutan keputusan otorisasi

Periksa akun aktif, blokir dua arah, kepemilikan, audiens, keanggotaan atau pertemanan, lalu keadaan objek. Blokir mengalahkan kesamaan circle. Akses momen tetap bergantung status terbit; lokasi juga bergantung waktu server.

Berpindah ke profil privat menyembunyikan momen publik yang lama dari publik tanpa mengubahnya menjadi momen teman. Pemilik dapat mengganti audiens melalui fitur edit. Konten yang pernah dilihat atau disimpan pihak lain tidak dapat ditarik dari ingatan atau tangkapan layarnya. Blokir tidak dapat menjamin konten publik tak terlihat melalui sesi guest lain.

<!-- page -->
# 3 List fitur aplikasi dan PIC

PIC mengikuti pembagian pada proposal. PIC bertanggung jawab atas kode, validasi, penanganan gagal, dan pengujian modul; integrasi dikoordinasikan Fijar. Kode FR dipakai pada rancangan layar dan daftar uji.

| ID dan fitur | Prioritas | Hasil penerimaan utama | PIC |
|---|---|---|---|
| FR01 Akun | P0 | Daftar, masuk, keluar, validasi, dan sesi berjalan | Abdul |
| FR02 Profil | P0 | Nama, bio, foto profil dan visibilitas dapat dikelola; email tidak publik | Abdul |
| FR03 Teman | P0 | Cari, kirim, terima, tolak, putus relasi dan blokir; tanpa akses sepihak | Abdul |
| FR04 Circle | P0 | Buat, undang, terima, tolak, lihat anggota, keluar dan kelola anggota | Fijar |
| FR05 Peta sosial | P0 | Pin momen dan avatar berizin berbeda; filter, detail dan alternatif daftar | Fijar |
| FR06 Berbagi lokasi | P0 | Persetujuan, circle, durasi, jeda, kedaluwarsa dan waktu pembaruan | Fijar |
| FR07 Kontrol akses | P0 | Server menyaring halaman, API dan media; blokir serta pencabutan akses | Fijar |
| FR08 Foto momen | P0 | Unggah, caption, audiens, pratinjau, pemrosesan gambar dan hapus | Roby |

## Prinsip selesai per fitur

Fitur dinyatakan selesai ketika alur berhasil dan gagal sama-sama dapat dipakai, data tersimpan dengan benar, role yang tidak berhak ditolak server, dan tampilannya lolos pemeriksaan pada ukuran perangkat sasaran. Keberadaan layar atau tombol saja belum memenuhi kriteria selesai.

<!-- page -->
# 3 List fitur lanjutan dan batas cakupan

| ID dan fitur | Prioritas | Hasil penerimaan utama | PIC |
|---|---|---|---|
| FR09 Feed dan pin momen | P0 | Feed terbaru sesuai audiens; pin pada lokasi saat posting | Roby |
| FR10 Chat pribadi | P0 | Daftar percakapan, kirim, muat ulang dan tautan momen atau tempat | Roby |
| FR11 Web responsif | P0 | Mobile guest dan user; admin desktop; formulir, akses keyboard dan semua keadaan penting | Abdul |
| FR12 Tempat favorit | P0 | Simpan, lihat, hapus dan bagikan titik temu secara sadar | Azizah |
| FR13 Interaksi momen | P1 | Suka dan komentar mengikuti hak baca momen | Roby |
| FR14 Rencana perjalanan | P1 | Tujuan berurutan dan tautan arah perjalanan | Azizah |
| FR15 Status aktivitas | P1 | Diam atau bergerak sebagai estimasi; tidak diketahui untuk data buruk | Azizah |
| FR16 Laporan dan notifikasi | P0 moderasi; P1 notifikasi | Laporkan konten, tinjau, sembunyikan, batasi akun, alasan dan log | Azizah |

## Di luar P0

Widget layar utama, aplikasi native, lokasi ketika browser ditutup, pelacakan perjalanan historis, SOS atau deteksi kecelakaan, rute navigasi internal, pembayaran, iklan, grup chat, video, dan rekomendasi berbasis AI tidak masuk demonstrasi inti.

P0 dirancang sebagai aplikasi web foreground. Tidak ada jaminan pembaruan di latar belakang. Pemilihan layanan peta produksi, pengiriman email pemulihan akun, dan penyimpanan cloud harus dipastikan sebelum peluncuran di luar demo lokal.

<!-- page -->
# 3 Kebutuhan akun profil dan teman

## FR01 Akun

Guest dapat membaca momen publik, lalu memilih Daftar atau Masuk. Daftar meminta nama maksimal 60 karakter, email unik maksimal 255 karakter, kata sandi minimal 8 karakter, dan konfirmasi. Akun baru selalu user aktif dengan profil privat dan lokasi nonaktif. Role dari input klien diabaikan.

Masuk menggunakan email dan kata sandi. Kegagalan menampilkan pesan umum tanpa membocorkan keberadaan akun. Batasi percobaan; regenerasi sesi setelah berhasil. Keluar mengakhiri sesi dan mencabut semua sesi lokasi akun pada prototipe. Arahkan admin ke dasbor dan user ke peta. Tautan yang memerlukan masuk dapat dilanjutkan setelah autentikasi.

## FR02 Profil

User dapat mengubah nama, bio maksimal 160 karakter, foto profil, dan visibilitas profil. Tampilkan penjelasan dampak perubahan visibilitas sebelum disimpan. Email hanya muncul pada profil sendiri. Nama tidak harus unik; gunakan ID internal sebagai identitas relasi. Perubahan foto mengikuti aturan pemrosesan media pada FR08.

## FR03 Teman

Cari berdasarkan nama dan tampilkan informasi profil yang diizinkan. User mengirim satu permintaan aktif per pasangan akun. Penerima dapat menerima atau menolak. Status accepted membentuk hubungan dua arah; permintaan silang tidak menciptakan dua relasi. Diri sendiri, akun dibatasi, dan pengguna terblokir tidak dapat dimintai pertemanan.

User dapat memutus pertemanan dan memblokir. Setelah blokir, permintaan baru, chat, momen, serta lokasi antar kedua akun ditolak sesuai batas konten publik. Sediakan daftar blokir dan buka blokir pada penyelesaian FR03. Kriteria penerimaan: manipulasi ID dan request langsung tetap ditolak, bukan sekadar tombol hilang.

<!-- page -->
# 3 Kebutuhan circle

## FR04 Pembuatan dan undangan

User memberi nama circle maksimal 60 karakter dan deskripsi maksimal 160 karakter. Setelah tersimpan, pembuat menjadi pemilik sekaligus anggota accepted. Pembuatan circle tidak meminta izin perangkat atau mengaktifkan berbagi lokasi.

Pemilik mengundang akun melalui email yang diketahui atau pencarian pengguna. Jangan mengungkap daftar email pengguna. Undangan memiliki status invited, accepted, declined, atau revoked. Undangan ganda diperbarui secara aman; anggota accepted tidak dibuat ulang. Usulan kedaluwarsa undangan adalah tujuh hari untuk penyelesaian P0.

Penerima membuka detail berisi nama circle, pemilik, tujuan dan konsekuensi bergabung. Terima memberikan akses konten circle setelah transaksi berhasil. Tolak tidak mengubah pertemanan. Undangan tidak membagikan lokasi, dan tidak meminta izin geolocation. Jika undangan dicabut atau habis, tampilkan penjelasan dan tombol kembali.

## FR04 Pengelolaan anggota

Pemilik dapat mengubah identitas circle dan mengeluarkan anggota dengan konfirmasi. Anggota dapat keluar. Keluar atau dikeluarkan menghentikan akses momen circle dan lokasi anggota lain, serta mencabut sesi lokasinya ke circle itu. Sesi untuk circle lain tidak ikut dihentikan.

Pemilik wajib mengalihkan kepemilikan ke anggota accepted sebelum keluar, atau memilih hapus circle dengan konfirmasi terpisah. Penghapusan menutup undangan dan sesi lokasi serta menyembunyikan momen circle dari anggota; jangan mengubah audiens privat menjadi publik.

## Kriteria penerimaan

Pengguna luar tidak dapat membaca daftar anggota atau menerima undangan milik orang lain. Ketuk ganda tidak membuat keanggotaan duplikat. Setelah pencabutan, server langsung menolak permintaan baru; tampilan penerima menghapus data paling lambat pada polling berikutnya. Nama dan foto circle tidak menjadi alasan membuka konten privat.

<!-- page -->
# 3 Kebutuhan peta dan lokasi

## FR05 Peta sosial

Peta awal user menampilkan wilayah contoh atau viewport terakhir tanpa mengirim lokasi perangkat. Pin foto berbentuk thumbnail persegi; lokasi orang menggunakan avatar bulat. Filter Peta Momen dan Lokasi circle mengubah lapisan dengan label terpilih. Ketuk marker membuka detail, waktu pembaruan, audiens dan tindakan yang diizinkan. Tumpukan marker perlu pengelompokan ketika data bertambah.

Guest hanya melihat pin momen publik berupa check-in yang sengaja diposting. Jangan tampilkan avatar lokasi langsung atau jarak presisi ke guest. Sediakan daftar hasil yang setara untuk pengguna keyboard dan ketika tile peta gagal. Atribusi penyedia selalu terlihat [S10–S11].

## FR06 Sesi berbagi lokasi

User menekan Bagikan lokasi, memilih satu circle accepted dan durasi 15 menit, 1 jam, atau 8 jam. Ringkasan menyebut penerima, tingkat presisi, durasi dan tombol Jeda. Baru setelah konfirmasi, browser meminta izin. Izin ditolak, timeout, atau perangkat tidak tersedia tidak menonaktifkan momen, circle, dan chat.

Pembaruan hanya berjalan saat halaman aktif dan terlihat. Kirim koordinat dan akurasi melalui HTTPS; server memasang waktu terima serta waktu habis, dan memeriksa keanggotaan pada setiap update maupun pembacaan. Jangan memperpanjang durasi lewat polling.

Usulan ambang prototipe: data lebih lama dari 2 menit atau akurasi lebih buruk dari 100 meter tidak diberi pin presisi; tampilkan Tidak tersedia dan waktu terakhir yang aman. Data di bawah ambang bukan jaminan lokasi tepat. Jeda, logout, blokir, keluar circle, atau pembatasan akun menghentikan akses terkait.

<!-- page -->
# 3 Kebutuhan momen dan media

## FR08 Membuat momen

User memilih foto, melihat pratinjau, menulis caption 1 sampai 500 karakter, memilih audiens, lalu memeriksa ringkasan sebelum membagikan. Lokasi posting opsional dan dimasukkan terpisah. Pilihan default adalah Teman; pilihan Hanya saya selalu tersedia. Audiens Circle memerlukan satu circle accepted. Profil privat tidak menawarkan Publik.

Terima JPEG, PNG atau WebP maksimal 5 MB sebagai input. Validasi MIME dan isi gambar di server; tolak SVG unggahan, file rusak, atau gambar terlalu besar untuk diproses. Target penyelesaian P0 adalah decode dan encode ulang untuk membuang metadata EXIF termasuk GPS, normalisasi orientasi, gambar sisi panjang maksimal 1600 px dan thumbnail 480 px. Jika pemrosesan gagal, jangan menerbitkan entri setengah jadi.

Media disimpan privat dengan nama acak. Endpoint foto memeriksa otorisasi yang sama dengan momen; URL permanen ke folder publik tidak dipakai. Hapus file yatim setelah kegagalan transaksi. Pemilik dapat menghapus momen dan mengubah caption atau audiens dengan pemeriksaan ulang. Perubahan audiens tidak mengubah letak pin menjadi lokasi perangkat terkini.

## FR09 Feed dan pin

Urutkan terbaru terlebih dahulu menggunakan waktu server dan ID sebagai pemecah seri. Muat bertahap maksimal 20 item per halaman pada versi P0 lengkap. Filter audiens berlaku sebelum pagination. Momen tanpa koordinat tetap masuk feed dan tidak menghasilkan pin. Foto yang disembunyikan admin atau dihapus pemilik hilang dari feed, pin, dan endpoint media.

Tampilkan author, foto, caption, waktu, audiens, lokasi opsional, dan menu Laporkan. Tombol suka dan komentar hanya hadir setelah FR13 berfungsi. Kegagalan unggah mempertahankan caption dan pilihan audiens; user dapat mencoba lagi tanpa entri ganda.

<!-- page -->
# 3 Kebutuhan chat dan tempat

## FR10 Chat pribadi

Hanya dua akun aktif dengan pertemanan accepted dan tanpa blokir yang dapat membuka percakapan. Mobile menggunakan daftar percakapan lalu layar detail dengan tombol kembali; desktop menggunakan dua kolom. Membuka profil dari peta atau momen tidak otomatis mengirim pesan.

Pesan teks 1 sampai 2000 karakter diberi waktu server. Tampilkan Mengirim, Terkirim setelah server menerima, dan Gagal dengan Coba lagi. Status Dibaca hanya ditampilkan jika receipt dibangun; jangan membuatnya dari asumsi. P0 menggunakan polling 5 detik ketika tab terlihat, dengan indikator sambungan dan backoff saat gagal. Simpan urutan berdasarkan ID server dan cegah pesan duplikat ketika retry.

Tautan tempat dapat dikirim sebagai teks. Tautan momen tidak memperluas audiens; penerima yang tidak berhak melihat pesan Konten tidak tersedia. P0 tidak mendukung file chat, voice note, video, grup, atau enkripsi ujung ke ujung. Admin tidak memiliki penampil percakapan umum.

## FR12 Tempat favorit

User memberi nama maksimal 80 karakter, catatan maksimal 160 karakter, dan titik peta. Simpan ke daftar privat, buka detail, hapus dengan konfirmasi, atau bagikan titik tertentu melalui chat, salin tautan, atau fitur berbagi perangkat. Membagikan tempat tidak membagikan sesi lokasi perangkat.

Periksa latitude antara -90 dan 90 serta longitude antara -180 dan 180. Tautan Google Maps dibangun dari koordinat tervalidasi dan dibuka sebagai layanan eksternal [S3]. Jika peta tidak tersedia, nama, catatan dan tautan tempat tetap dapat dipakai. FR14 kelak dapat menyusun tempat menjadi rencana perjalanan tanpa mengubah privasi daftar dasarnya.

<!-- page -->
# 3 Kebutuhan admin dan laporan

## FR16 Alur laporan

User yang dapat melihat momen memilih Laporkan, menyebut alasan 5 sampai 200 karakter, lalu mendapat tanda laporan diterima. Server memastikan momen memang dapat diakses pelapor. Tindakan melapor tidak menghapus konten secara otomatis.

Admin membuka antrean berdasarkan waktu dan status. Detail menampilkan identitas minimum pelapor, konteks momen yang dilaporkan, alasan, riwayat tindakan, dan pilihan keputusan. Akses konten privat untuk moderasi harus dibatasi pada objek yang dilaporkan; tidak ada menu menelusuri semua foto atau chat privat. P0 awal cukup menampilkan teks momen yang dilaporkan, tanpa foto privat.

Keputusan meliputi menutup laporan tanpa tindakan, menyembunyikan momen, atau membatasi akun melalui alur terpisah. Admin wajib menulis alasan 5 sampai 500 karakter dan mengonfirmasi tindakan berdampak. Server menyimpan keputusan dan audit dalam satu transaksi. Laporan yang sudah ditangani tidak dapat diselesaikan ulang oleh tab lain.

## Panel desktop

Ringkasan menampilkan jumlah akun, circle, momen terbit, dan laporan terbuka. Daftar pengguna menampilkan identitas minimum, role dan status, pencarian serta tindakan pembatasan. Akun admin tidak dapat dinonaktifkan melalui tombol umum pada P0 untuk mencegah kehilangan seluruh pengelola.

Pembatasan akun mencabut sesi dan semua berbagi lokasi serta menyembunyikan konten dari publik. Aktivasi kembali tidak menghidupkan lokasi lama. Audit mencatat actor, tindakan, target, alasan, dan waktu; log tidak menyimpan koordinat atau isi chat. FR16 lengkap menambahkan pemberitahuan keputusan dan mekanisme peninjauan ulang; statusnya harus dibedakan dari alur moderasi awal.

<!-- page -->
# 3 Kebutuhan fitur pendukung

Fitur berikut berprioritas P1. Kebutuhannya ditetapkan agar pengembangan berikutnya tetap mengikuti aturan produk; tombol dan indikatornya tidak ditampilkan sebagai fitur aktif sebelum implementasi selesai.

## FR13 Suka dan komentar

User dapat menyukai satu momen satu kali dan membatalkan suka. Komentar berisi 1 sampai 500 karakter dengan waktu server; pemilik komentar dapat menghapusnya. Hanya pengguna yang masih berhak membaca momen dapat membuat atau membaca interaksi. Ketika audiens berubah, akun diblokir, atau momen disembunyikan, daftar komentar tidak boleh menjadi jalur kebocoran. Hitungan diperoleh dari data tersimpan dan tidak digandakan oleh ketuk cepat.

## FR14 Rencana perjalanan

User memilih hingga 10 tempat yang dapat diurutkan, memberi nama rencana, lalu membuka arah melalui layanan eksternal. Daftar privat secara default; membagikan rencana hanya membagikan titik yang dipilih. Sediakan tombol Naik dan Turun sebagai alternatif drag. Jangan menjanjikan optimasi rute, estimasi lalu lintas, atau pelacakan perjalanan yang belum dibangun.

## FR15 Estimasi aktivitas

Usulan prototipe membandingkan perpindahan posisi yang cukup baru dan akurat. Label hanya Perkiraan diam, Perkiraan bergerak, atau Tidak diketahui; bukan berjalan kaki, berkendara pasti, kesehatan, atau keselamatan. Data di atas 2 menit, akurasi di atas 100 meter, izin berhenti, atau sampel belum cukup selalu menghasilkan Tidak diketahui. Ambang perpindahan harus diuji dengan data simulasi sebelum diaktifkan agar noise GPS tidak dianggap pergerakan.

## FR16 Notifikasi dalam aplikasi

Notifikasi mencakup permintaan teman, undangan circle, pesan baru dan keputusan laporan untuk penerima yang sah. User melihat miliknya sendiri dan dapat menandai dibaca. Tautan memeriksa ulang izin saat dibuka. Jika objek sudah dihapus atau izin berakhir, tampilkan Konten tidak tersedia tanpa cuplikan privat. Pemberitahuan push membutuhkan keputusan serta izin terpisah dan tidak termasuk P0.

<!-- page -->
# 4 Alur navigasi utama

Navigasi mengikuti tujuan pengguna. Guest memulai dari Jelajahi; user setelah login memulai dari Peta; admin memulai dari Ringkasan. Semua alur memiliki jalur kembali yang dapat dipahami tanpa mengandalkan tombol browser saja.

![ia](visuals/ia.png)

Gambar 1 Peta navigasi untuk guest user dan admin

## Aturan perpindahan layar

Peta, Momen, Circle, Chat dan Profil adalah lima tujuan utama user pada mobile. Tempat tersimpan, Temukan teman, Privasi dan Notifikasi merupakan tujuan tambahan dari menu terkait; jangan menambahkan semua ke navigasi bawah.

Tindakan yang memerlukan akun pada guest membuka penjelasan singkat dan pilihan Masuk atau Daftar. Setelah masuk, tujuan semula dapat dilanjutkan jika izin masih berlaku. Tautan ke konten yang dihapus, dibatasi atau tidak berhak diakses menampilkan Konten tidak tersedia dan tombol kembali; jangan tampilkan cuplikan privat dalam pesan gagal.

Admin memiliki navigasi Ringkasan, Laporan, Pengguna dan Log tindakan, dengan tautan kembali ke aplikasi. Area admin pada mobile tetap dapat dibaca, tetapi tata kerja utamanya di desktop.

<!-- page -->
# 4 Alur guest daftar dan masuk

![auth](visuals/auth.png)

Gambar 2 Alur akses publik hingga sesi akun

1. Guest membuka CIRCLE dan melihat peta serta momen publik. Tidak ada permintaan izin lokasi saat halaman dibuka.
2. Ketika memilih fitur sosial, sistem menjelaskan manfaat akun dan menyediakan Masuk, Daftar, serta kembali menjelajah.
3. Daftar memvalidasi input dan memastikan email unik. Jika gagal, nama dan email dipertahankan; kata sandi tidak dipantulkan kembali.
4. Setelah berhasil, sesi diregenerasi. User masuk ke Peta, admin ke Ringkasan. Tidak ada langkah yang langsung membagikan lokasi.
5. Masuk gagal menampilkan kesalahan yang mudah dipahami. Setelah batas percobaan, tampilkan waktu tunggu yang diberikan server.
6. Logout menghentikan sesi dan berbagi lokasi akun dalam prototipe, lalu kembali ke akses guest. Tombol kembali browser tidak boleh memuat ulang data privat dari cache.

FR01 dan FR07 diterima jika halaman, API, dan file privat menolak akses setelah logout. Pemulihan kata sandi memerlukan konfigurasi email dan tidak boleh memiliki tombol yang seolah telah mengirim jika layanan belum tersedia.

<!-- page -->
# 4 Alur circle dan pencabutan akses

![circle](visuals/circle-flow.png)

Gambar 3 Undangan persetujuan dan akhir keanggotaan circle

Status invited berarti penerima belum menjadi anggota. Status accepted baru ditetapkan setelah tindakan penerima dan validasi server. Declined, revoked, expired, left dan removed tidak berhak membaca konten circle.

Pengiriman undangan tidak boleh menjadi sarana memaksa lokasi aktif. Setelah bergabung, tampilkan tombol Bagikan lokasi sebagai pilihan terpisah. Pemilik tidak dapat mengaktifkan lokasi anggota, memperpanjang durasinya, atau menjadikan konten anggota publik.

Keluar, dikeluarkan, dan penghapusan circle harus ditangani sebagai transaksi yang mencabut hubungan serta sesi terkait. Jika penerima sedang membuka peta, polling berikutnya menghapus pin dan media yang tidak lagi berhak diakses. Server tetap menjadi pembatas utama meskipun klien belum menerima pembaruan.

<!-- page -->
# 4 Alur berbagi lokasi

![location](visuals/location-flow.png)

Gambar 4 Persetujuan lokasi pembaruan dan penghentian akses

## Keadaan yang harus terlihat

Nonaktif berarti tidak ada persetujuan berbagi. Menunggu izin berarti browser sedang meminta akses. Aktif berarti sesi disetujui dan belum habis, dengan status data terpisah yaitu tersedia, menunggu lokasi, akurasi rendah, atau data lama. Dijeda dan Kedaluwarsa menghentikan penerimaan koordinat baru sampai user mengaktifkan sesi baru.

Izin browser dan izin berbagi adalah dua hal terpisah. Izin perangkat yang masih tersimpan tidak boleh mengaktifkan sesi baru tanpa pilihan penerima dan durasi. Ketika aplikasi tersembunyi, hentikan watch; waktu sesi tetap berjalan. Kembali ke tab hanya melanjutkan pembaruan jika sesi dan persetujuan yang sama masih berlaku.

Kegagalan jaringan menampilkan pembaruan terakhir, bukan status live palsu. Mematikan perangkat atau kehilangan sinyal tidak disimpulkan sebagai keadaan darurat. Jika Jeda belum mendapat konfirmasi server, UI menyatakan sedang menghentikan dan terus mencoba; hentikan pembacaan perangkat segera.

<!-- page -->
# 4 Alur momen dan percakapan

![moment](visuals/moment-flow.png)

Gambar 5 Publikasi momen dan perpindahan ke chat

## Contoh ujung ke ujung

Azizah memilih foto kedai, mengisi caption, memilih Teman, dan menambahkan lokasi posting. Pratinjau menunjukkan foto, teks, label Teman dan nama tempat. Setelah pemrosesan berhasil, momen muncul pada feed teman dan sebagai thumbnail tetap pada koordinat posting.

Fijar mengetuk pin, membuka detail, lalu memilih Kirim pesan. Sistem memeriksa bahwa keduanya masih berteman dan tidak diblokir. Pesan baru dianggap terkirim setelah tersimpan di server. Jika Fijar mengirim tautan momen kepada pengguna di luar audiens, tautan tidak dapat digunakan untuk melewati izin.

Gagal unggah kembali ke formulir dengan nilai yang masih ada; foto perlu dipilih ulang jika sesi browser tidak mempertahankannya. Gagal kirim pesan menawarkan retry. Tombol kirim dinonaktifkan selama request berlangsung. P0 lengkap memakai kunci idempotensi untuk membedakan retry dari pesan atau momen baru.

<!-- page -->
# 4 Alur moderasi admin

![admin](visuals/admin-flow.png)

Gambar 6 Alur laporan keputusan dan pencatatan admin

Laporan bukan bukti otomatis pelanggaran. Admin membaca konteks yang tersedia dan memberi alasan keputusan. Antrean menampilkan Terbuka, Sedang ditinjau untuk tahap lengkap, dan Selesai. Jika admin lain sudah menyelesaikan laporan, tampilkan pemberitahuan keadaan terbaru dan cegah penyimpanan keputusan ganda.

Menyembunyikan momen mengubah status konten sehingga seluruh jalur baca menolak pengambilan. Membatasi akun merupakan tindakan terpisah dengan sasaran dan alasan yang jelas; tindakan ini menghentikan sesi serta berbagi lokasi akun. Aktivasi kembali mengizinkan login, tetapi tidak mengaktifkan sesi lokasi lama.

Audit tetap tersedia setelah keputusan dan tidak dapat diedit dari panel umum. Ringkasan hanya memakai agregat; tidak ada peta lokasi langsung seluruh pengguna. Bila data pelapor atau isi laporan tidak cukup, admin dapat menutup laporan dengan alasan, bukan mengarang hasil pemeriksaan.

<!-- page -->
# 5 Sistem desain dan prinsip UI UX

Identitas mempertahankan logo lingkaran dan warna ungu pada dokumen awal. Arah visual adalah hangat, tenang dan sosial: kanvas putih gading, kartu bersih, ilustrasi momen, avatar bulat, serta aksen lavender. Hindari tampilan dasbor perusahaan untuk pengalaman mobile user.

| Token | Nilai dan penggunaan |
|---|---|
| Warna utama | #6552D9 untuk tindakan utama dan navigasi aktif |
| Teks utama | #252437; teks pendukung #6C6C7E pada permukaan terang |
| Latar dan permukaan | #FAF9F7 dan #FFFFFF; border #E9E7EE |
| Keadaan | Hijau #2C7058, bahaya #AF3044; selalu disertai label atau ikon |
| Tipografi | Segoe UI atau Inter sans serif; teks formulir dan isi utama 16 px sebagai sasaran mobile |
| Jarak | Skala 4, 8, 12, 16, 24, 32; gutter mobile 16–20 px |
| Komponen | Radius 12–22 px; target sentuh sedikitnya 44 × 44 px |
| Gerak | Transisi opacity dan transform 150–250 ms; hormati reduced motion |

## Mobile first dan desktop admin

CSS dasar berlaku untuk layar kecil. Breakpoint memperluas grid dan menambah sidebar; jangan mengecilkan dasbor desktop ke ponsel. Uji lebar 360, 375, 390, 768, 1024 dan 1440 px serta landscape. Hindari gulir horizontal halaman. Tabel admin dapat memiliki area gulir tersendiri dengan header yang jelas.

Navigasi bawah memiliki lima item dengan label. Tambahkan ruang aman di bawah konten. Aksi utama mudah dijangkau satu tangan; sheet tidak menutupi tombolnya sendiri ketika keyboard muncul. Desktop admin menggunakan sidebar, ringkasan, pencarian dan tabel dengan hierarki lebih padat.

<!-- page -->
# 5 Rancangan peta mobile

![mobilemap](visuals/mobile-map.png)

Gambar 7 Tampilan program awal pada mobile dan anotasi alur lokasi

## Susunan layar M01

Header memuat merek, tindakan buat momen dan akses profil. Judul menyatakan tujuan halaman; peta menampilkan wilayah dan filter. Marker foto menandai momen pada tempat posting; avatar orang hanya tampil pada lapisan lokasi circle yang lolos izin. Detail dibuka dalam bottom sheet dengan tombol kembali atau tutup.

Kontrol Bagikan lokasi selalu terlihat dengan keadaan aktif atau nonaktif. Sheet persetujuan menyebut circle, durasi, batas pembaruan dan cara menjeda. Tampilkan kedaluwarsa menggunakan waktu nyata, bukan status dekoratif. Guest mendapat ajakan membuat akun; ia tidak diminta mengizinkan lokasi untuk menjelajah.

Gambar adalah tampilan program awal dengan data ilustrasi Bandung, bukan data lokasi anggota asli. Penyempurnaan M01 P0 meliputi cluster marker, daftar alternatif yang setara dengan peta, dan countdown sesi yang lebih rinci.

<!-- page -->
# 5 Rancangan momen dan circle

![mobilesocial](visuals/mobile-social.png)

Gambar 8 Contoh layar Momen dan Circle dari program awal

## M02 Momen dan M03 Buat momen

Feed menampilkan foto, author, waktu dan audiens. Membuat momen menggunakan foto, pratinjau, caption, pemilih audiens, lokasi opsional dan tindakan Bagikan. Ringkasan privasi tidak disembunyikan di menu lanjutan. Setelah berhasil, momen baru terlihat tanpa duplikasi; jika gagal, tampilkan pesan dekat formulir dan pertahankan input.

## M04 Circle dan M05 Detail circle

Kartu membedakan circle aktif dan undangan. Detail menampilkan anggota beserta status undangan, tombol Undang untuk pemilik, Keluar untuk anggota, dan aturan lokasi terpisah. Pengguna baru mendapat penjelasan dan tombol Buat circle pertama. Pemilik tidak diberi tombol untuk mengaktifkan lokasi anggota lain.

Navigasi Momen dan Circle tetap di posisi yang sama. Label tindakan menggunakan kata kerja seperti Terima undangan, Jeda berbagi, dan Simpan perubahan sehingga konsekuensinya langsung dipahami.

<!-- page -->
# 5 Rancangan chat profil dan tempat

![mobilepersonal](visuals/mobile-personal.png)

Gambar 9 Contoh Chat dan Profil dari program awal

## M06 Chat dan M07 Percakapan

Mobile menampilkan daftar percakapan dan detail secara bergantian. Detail menyediakan tombol kembali, nama penerima, pesan berurutan, waktu, kolom tulis dan tombol Kirim. Jangan tampilkan indikator Dibaca atau Sedang mengetik jika belum ada data pendukung. Daftar kosong mengarah ke Temukan teman. Koneksi gagal mempertahankan draf.

## M08 Profil dan M09 Tempat tersimpan

Profil menjelaskan visibilitas akun dan menyediakan akses teman, blokir, privasi serta logout. Lokasi dijeda melalui tindakan yang jelas. Daftar tempat menampilkan nama, catatan, Buka peta, Bagikan dan Hapus; hapus membutuhkan konfirmasi. Koordinat manual dapat dipakai pada program awal, kemudian dilengkapi pemilih titik peta pada penyelesaian P0.

Tampilan program awal menunjukkan fondasi visual dan interaksi. Penyempurnaan yang belum tersedia harus mengikuti daftar pekerjaan pada bagian 7, sehingga screenshot tidak dianggap bukti semua kebutuhan selesai.

<!-- page -->
# 5 Rancangan desktop admin

![adminscreen](visuals/admin-desktop.png)

Gambar 10 Panel admin desktop dari program awal

## A01 Ringkasan dan A02 Laporan

Sidebar memisahkan Ringkasan, Laporan konten, Pengguna dan Log tindakan. Empat angka utama memberi konteks tanpa grafik yang tidak perlu. Antrean laporan memuat status, alasan dan tombol Tinjau. Panel keputusan membutuhkan alasan dan konfirmasi sasaran; status terbaru ditampilkan setelah simpan.

## A03 Pengguna dan A04 Audit

Pencarian nama, status akun dan tindakan yang jelas membantu admin bekerja di desktop. Hindari tombol menghapus permanen pada tabel. Log menyajikan waktu, actor, target, alasan dan tindakan. Akun admin mendapat perlindungan dari pembatasan melalui tindakan umum. Admin tidak mendapat akses otomatis ke lokasi presisi, semua foto privat atau isi chat.

P0 lengkap menambahkan pagination, filter status dan detail laporan yang dapat ditautkan. Pada layar kecil, tabel memiliki gulir tersendiri; navigasi dan label tindakan tetap dapat dijangkau keyboard.

<!-- page -->
# 5 Keadaan layar dan aksesibilitas

| Keadaan | Umpan balik dan tindakan |
|---|---|
| Sedang memuat | Skeleton seperlunya, aria busy, ruang media tetap, tombol kirim dinonaktifkan |
| Kosong | Jelaskan alasan dan satu tindakan yang relevan, misalnya Buat circle pertama |
| Berhasil | Konfirmasi tersimpan; daftar diperbarui dan fokus kembali ke posisi yang masuk akal |
| Input salah | Pesan per field serta ringkasan kesalahan yang dapat difokuskan; nilai valid tetap ada |
| Tidak berhak | Pesan singkat tanpa cuplikan data; kembali atau login sesuai konteks |
| Sesi berakhir | Minta masuk ulang; jangan menyatakan perubahan sudah tersimpan |
| Jaringan atau tile gagal | Tombol Coba lagi, waktu data terakhir, dan daftar konten yang masih tersedia |
| Lokasi ditolak atau lama | Tidak tersedia, alasan, dan cara membuka pengaturan; aplikasi sosial tetap bekerja |

## Persyaratan interaksi

Semua input memiliki label terlihat. Fokus keyboard terlihat dan tidak tertutup header atau navigasi tetap. Dialog menahan fokus di dalamnya, dapat ditutup Escape, dan mengembalikan fokus ke pemicu. Galeri dan peta mempunyai tindakan yang setara melalui daftar atau tombol; fungsi utama tidak bergantung hover, drag, atau warna saja.

Target kontras mengikuti WCAG 2.2 AA untuk teks dan komponen yang relevan [S7]. Teks dapat diperbesar 200 persen. Foto bermakna memiliki teks alternatif; ikon dekoratif tidak dibacakan berulang. Target sentuh produk minimal 44 px. Gerak dikurangi saat prefers reduced motion aktif. Uji keyboard, pembaca layar dasar, zoom, mobile portrait, landscape, dan perangkat dengan koneksi lambat.

Gunakan microcopy faktual. Terkirim berarti diterima server; Aktif berarti sesi berbagi sah; Lokasi terkini harus menyertakan waktu. Jangan memakai animasi untuk memberi kesan data masih live ketika pembaruan terhenti.

<!-- page -->
# 5 Inventaris layar dan keterlacakan

Kode layar menyamakan PRD dengan prompt Google Stitch. Satu kode adalah tujuan utama; kondisi kosong, gagal, memuat atau kedaluwarsa merupakan variasi keadaan pada layar yang sama. Paket inti mencakup 24 layar utama.

| ID layar | Tujuan dan pengguna | Kebutuhan terkait |
|---|---|---|
| G01 dan G02 | Jelajahi publik dan detail momen untuk guest | FR05 FR07 FR09 FR11 |
| G03 dan G04 | Masuk dan daftar | FR01 FR07 FR11 |
| M01 dan M11 | Peta user serta persetujuan berbagi lokasi | FR05 FR06 FR07 FR11 |
| M02 dan M03 | Feed dan pembuatan momen | FR08 FR09 FR11 |
| M04 dan M05 | Daftar, undangan dan detail circle | FR04 FR07 FR11 |
| M06 dan M07 | Daftar chat dan detail percakapan | FR03 FR07 FR10 FR11 |
| M08 dan M12 | Profil sendiri serta kontrol privasi | FR02 FR06 FR07 FR11 |
| M09 dan M14 | Daftar serta detail tempat tersimpan | FR12 FR07 FR11 |
| M10 | Pencarian, permintaan dan pengelolaan teman | FR03 FR07 FR11 |
| M13 | Form pelaporan momen yang dapat dilihat | FR16 FR07 FR11 |
| A01 | Ringkasan sistem untuk admin | FR16 FR07 FR11 |
| A02 dan A05 | Antrean serta detail keputusan laporan | FR16 FR07 FR11 |
| A03 dan A06 | Pengguna serta konfirmasi perubahan status | FR16 FR07 FR11 |
| A04 | Audit tindakan admin | FR16 FR07 FR11 |

Alur dapat melintasi beberapa kode, misalnya G04 ke M01, M04 ke M05, M01 ke M11, atau A02 ke A05 lalu A04. Hak akses diperiksa setiap perpindahan dan pengambilan data. Layar pengelolaan lanjutan pada desain tetap harus ditandai sebagai target ketika tombolnya belum tersedia pada program awal.

<!-- page -->
# 6 Techstack dan arsitektur

Laravel wajib mengikuti proposal. Blade membentuk halaman, Bootstrap membantu tata letak, CSS khusus menerapkan identitas, TypeScript mengatur interaksi, dan Vite membuat aset. PostgreSQL menjadi target penyimpanan utama. Leaflet menampilkan peta; Geolocation API membaca lokasi setelah izin [S8–S10].

![architecture](visuals/architecture.png)

Gambar 11 Pembagian tanggung jawab browser server dan penyimpanan

## Batas tanggung jawab

Browser tidak menjadi sumber keputusan hak akses. Laravel mengautentikasi sesi, memvalidasi input, menyaring setiap query, dan mencabut izin. File foto dipisahkan dari folder publik. Penyedia tile menerima permintaan peta, bukan hak membaca database CIRCLE.

P0 memakai polling lokasi 10 detik dan chat 5 detik hanya ketika halaman terlihat. Gunakan backoff setelah gagal dan hindari request tumpang tindih. Reverb dan Echo dapat ditambahkan setelah alur polling benar. Berpindah ke WebSocket tidak boleh melewati pemeriksaan audiens dan keanggotaan.

Program awal menggunakan SQLite untuk demonstrasi lokal karena driver tersedia. Migrations dirancang portabel, tetapi PostgreSQL wajib diuji terpisah sebelum dinyatakan memenuhi target stack. Jangan mengganti target PostgreSQL menjadi SQLite pada laporan akhir tanpa keputusan kelompok.

<!-- page -->
# 6 Model data dan hubungan

![erd](visuals/erd.png)

Gambar 12 Hubungan entitas utama CIRCLE

## Aturan integritas

ID internal memakai bigint. Waktu domain disimpan dengan zona waktu pada PostgreSQL dan diperlakukan sebagai UTC; antarmuka menampilkan waktu lokal. Foreign key dan indeks menjaga relasi serta query utama. Satu pasangan circle dan user hanya mempunyai satu keanggotaan, dan satu pasangan user dan circle hanya mempunyai satu sesi lokasi aktif yang diperbarui [S12].

Momen menyimpan titik posting tersendiri. Lokasi perangkat terakhir disimpan pada location shares, sehingga mengubah posisi user tidak menggeser foto lama. Tidak ada tabel jejak perjalanan pada P0. Chat hanya mempunyai dua peserta; tautan momen tetap mengacu ke objek yang memeriksa izin.

Rancangan P0 lengkap menambahkan expires at pada undangan, kunci pasangan teman kanonis, kunci idempotensi pesan dan momen, serta catatan keputusan moderasi. Elemen tersebut merupakan target penyelesaian, bukan klaim seluruhnya sudah ada pada program awal.

<!-- page -->
# 6 Kamus data dan validasi

| Entitas | Data utama | Batas dan relasi penting |
|---|---|---|
| users | id, name, email, password, role, status, bio, visibility | Email unik; role user atau admin; guest tanpa baris akun |
| circles dan members | owner id, name, description; circle id, user id, state | Anggota unik per circle; pemilik wajib accepted |
| friendships dan blocks | sender id, receiver id, state; blocker dan blocked | Larang relasi diri sendiri; pasangan teman kanonis unik |
| moments | user id, circle id, caption, image path, audience, titik posting, status | Circle wajib untuk audience circle; koordinat berpasangan; foto privat |
| location shares | user id, circle id, titik, accuracy, state, observed at, expires at | Lat -90 sampai 90; lon -180 sampai 180; kedaluwarsa menggunakan server |
| messages | sender id, receiver id, body, created at, client key | Maksimal 2000 karakter; penerima sah; idempotensi saat retry |
| places | user id, name, note, titik | Hanya pemilik; titik eksplisit ketika dibagikan |
| reports dan audit logs | pelapor, target, reason, state, resolution; actor, action, waktu | Alasan wajib; transisi atomik; jangan menyalin chat atau koordinat |

## Penyimpanan dan penghapusan

Gunakan indeks pada foreign key dan query feed, penerima pesan serta status laporan. Terapkan constraint enum, koordinat, dan self relation di PostgreSQL pada penyelesaian skema. Validasi aplikasi tetap dibutuhkan agar kesalahan dapat dijelaskan di formulir.

Usulan retensi: simpan hanya koordinat terbaru per sesi; kosongkan saat jeda dan bersihkan sesi kedaluwarsa paling lambat 24 jam melalui penjadwal. Audit admin disimpan 90 hari untuk demo yang diperluas dan ditinjau sebelum produksi. Hapus media terhapus setelah masa pemulihan yang ditetapkan kelompok. Backup dan purge harus diuji; jangan mengklaim hapus permanen sebelum semua salinan diproses.

<!-- page -->
# 6 Kontrak endpoint dan otorisasi

Rute web menggunakan sesi dan CSRF. Endpoint berikut merangkum kontrak program awal; penyelesaian CRUD dan pagination mengikuti FR terkait. Respons data privat memakai kebijakan private no store.

| Endpoint | Pengguna sah | Pemeriksaan wajib |
|---|---|---|
| GET /api/moments dan /media/{id} | Guest atau akun | Audiens, profil, blokir, status konten dan akun |
| POST /api/moments | Akun aktif | Foto, caption, audiens dan keanggotaan circle |
| DELETE /api/moments/{id} | Pemilik | Pemilik dan status; cabut semua jalur baca |
| POST /api/circles | Akun aktif | Nama; pembuat menjadi pemilik accepted |
| POST /api/circles/{id}/invite | Pemilik circle | Penerima sah dan tidak terblokir |
| POST /api/circles/{id}/respond atau leave | Penerima atau anggota terkait | Jangan percaya user id dari payload |
| POST /api/location/start; POST /api/location/update; POST /api/location/stop | Pemilik sesi | Circle accepted, durasi, batas koordinat dan waktu server |
| GET /api/locations | Anggota circle | Filter per penerima, blokir, freshness dan accuracy |
| GET atau POST /api/messages/{user} | Dua peserta | Teman accepted, akun aktif dan tanpa blokir |
| GET POST /api/places; DELETE /api/places/{id} | Pemilik | Batasi query pada user sesi |
| POST /api/reports | Pelapor | Pelapor memiliki akses ke momen |
| POST /admin/reports/{id}; POST /admin/users/{id} | Admin | Role, alasan, transisi valid dan audit |

Gunakan 401 untuk perlu login, 403 untuk tindakan terlarang, 404 untuk objek privat yang tidak tersedia, 409 untuk keadaan berubah, 422 untuk input salah, dan 429 untuk pembatasan frekuensi. UI menerjemahkan respons menjadi tindakan yang dapat dipahami. Ketentuan rute yang belum ada tidak ditampilkan sebagai tombol siap pakai.

<!-- page -->
# 6 Keamanan privasi dan keandalan

## Kontrol dasar

Hash kata sandi melalui fasilitas Laravel. Regenerasi sesi ketika login; invalidasi pada logout. Terapkan CSRF untuk perubahan, validasi allowlist pada role dan audiens, pembatasan frekuensi, query terparameter, serta escaping teks dalam Blade dan DOM. Jangan menerima role atau status akun melalui form profil [S8–S9].

Otorisasi harus konsisten pada feed, marker, detail, file, pesan dan polling. Jangan membuat Gate before yang membuka semua data bagi admin. Query daftar harus difilter di server sebelum pagination. API tidak boleh mengirim email, koordinat atau media yang tidak diperlukan lalu menyembunyikannya dengan CSS.

## Media dan data lokasi

Unggahan diproses ulang untuk menghapus metadata dan dibatasi ukuran serta dimensinya. File tidak executable dan tidak memakai nama input sebagai path. Lokasi perangkat dan titik momen dipisahkan. Header cache privat serta pembersihan tampilan ketika tab tersembunyi membantu mengurangi data tertinggal; server tetap mencabut akses secara langsung.

## Keandalan tindakan

Gunakan transaksi pada undangan, keanggotaan, moderasi dan pencatatan audit. Tambahkan kunci idempotensi untuk retry unggah dan pesan pada penyelesaian P0. Respons gagal tidak boleh terlihat berhasil. Jika Jeda tidak mencapai server, perangkat berhenti membaca lokasi, UI menginformasikan kondisi, dan akses penerima berakhir melalui batas freshness dan expiry.

Sebelum publikasi, aktifkan HTTPS dan secure cookie, matikan debug, ganti akun demo, konfigurasi backup, serta uji pemulihan. Ini adalah pekerjaan teknis rilis; jangan menampilkan istilah implementasi kepada user di alur sehari-hari.

<!-- page -->
# 6 Target kualitas dan operasional

| Area | Target terukur dan cara pemeriksaan |
|---|---|
| Performa halaman | Sasaran LCP ≤ 2,5 detik dan CLS ≤ 0,1 pada perangkat uji yang dicatat; ukur, bukan diasumsikan |
| Respons tindakan | Umpan balik visual ≤ 150 ms; keberhasilan mengikuti respons server; timeout memberi pilihan retry |
| Pembaruan | Chat interval 5 detik dan lokasi 10 detik ketika terlihat; data lokasi stale setelah 2 menit |
| Ukuran media | Input foto ≤ 5 MB; target hasil terproses sisi panjang 1600 px dan thumbnail 480 px |
| Responsif | Tidak ada overflow halaman pada 360–1440 px; admin diuji khusus 1280 dan 1440 px |
| Aksesibilitas | Sasaran WCAG 2.2 AA; label, fokus, keyboard, kontras, zoom 200 persen dan reduced motion |
| Integritas | Tidak ada keanggotaan duplikat, moderasi ganda, atau media yang dapat dibaca tanpa izin |
| Keandalan | Gagal jaringan tidak membuat status berhasil palsu; semua perubahan penting diuji persistensinya |

## Peta dan layanan luar

Leaflet adalah pustaka tampilan, bukan pemasok data peta. Untuk demo kecil, tile OpenStreetMap dipakai dengan atribusi terlihat dan mengikuti kebijakan layanan; jangan mengunduh massal atau menjanjikan SLA. Layanan produksi perlu penyedia yang sesuai kebutuhan [S10–S11].

## Observabilitas dan demonstrasi

Catat kegagalan request dan pemrosesan tanpa menyimpan password, isi pesan atau koordinat dalam log umum. Gunakan data contoh yang diberi label. Catat browser, ukuran layar, database dan skenario uji. Keberhasilan di SQLite tidak membuktikan migrasi PostgreSQL atau perilaku lokasi pada ponsel nyata.

<!-- page -->
# 7 Rencana pengerjaan dan integrasi

| Tahap | Hasil kerja | Syarat pindah tahap |
|---|---|---|
| 1 Fondasi | Struktur Laravel, token desain, auth, tiga level, migrasi dan seed | Guest user admin terpisah; aturan server diuji |
| 2 Hubungan sosial | Profil, teman, circle dan undangan | Hak anggota, penolakan, keluar dan blokir bekerja |
| 3 Peta dan lokasi | Peta, pin momen, sesi, izin, jeda dan kedaluwarsa | Tidak ada akses koordinat di luar audiens; data lama tidak live |
| 4 Momen dan chat | Pemrosesan foto, feed, media privat dan pesan | Persistensi, penolakan akses, retry dan penghapusan teruji |
| 5 Admin dan tempat | Laporan, pembatasan akun, audit dan titik temu | Keputusan tercatat; admin tidak membuka data privat umum |
| 6 Penyelesaian P0 | PostgreSQL, CRUD tersisa, pagination, QA mobile dan desktop | Matriks uji lulus dan laporan sesuai bukti |
| 7 P1 | Interaksi, notifikasi, perjalanan dan estimasi aktivitas | Dikerjakan setelah gerbang P0 terpenuhi |

## Cara integrasi kelompok

Sepakati nama tabel, endpoint, tipe TypeScript dan kode FR sebelum membagi layar. Setiap PIC mengerjakan perubahan dalam modulnya dan menguji akses positif serta negatif. Fijar memeriksa alur lintas modul, terutama hubungan circle, lokasi dan momen. Perubahan kontrak diberi catatan agar PIC lain memperbarui pemanggilnya.

Pisahkan controller, layanan aturan akses, tampilan, aset dan pengujian. Komentar menjelaskan tujuan atau alasan, terutama aturan privasi dan transisi status. Hindari komentar yang sekadar mengulang nama variabel. Gunakan data seed yang aman; jangan memasukkan kredensial produksi ke repositori.

<!-- page -->
# 7 Matriks pengujian penerimaan

| Uji | FR dan peran | Kondisi serta hasil yang harus terjadi |
|---|---|---|
| AT01 | FR01 guest | Daftar valid membuat user privat; payload role admin diabaikan |
| AT02 | FR01 user | Login salah ditolak; logout mencabut sesi dan berbagi lokasi |
| AT03 | FR07 semua | Guest dan admin tanpa hubungan tidak membaca momen atau media privat |
| AT04 | FR03 user | Permintaan diterima membentuk teman; blokir menolak chat dan lokasi |
| AT05 | FR04 user | Terima undangan memberi keanggotaan tanpa mengaktifkan lokasi |
| AT06 | FR04 user | Keluar atau dikeluarkan menutup media circle dan sesi terkait |
| AT07 | FR06 user | Izin ditolak tetap memungkinkan fitur sosial; tidak ada koordinat dikirim |
| AT08 | FR06 user | Lokasi hanya untuk circle sah; jeda, expiry, stale dan akurasi buruk menghilangkan pin |
| AT09 | FR08 user | Foto valid tersimpan; metadata dibuang; file palsu atau besar ditolak |
| AT10 | FR09 user | Momen tanpa lokasi tidak punya pin; avatar berpindah tidak menggeser momen |
| AT11 | FR10 user | Chat hanya antar peserta sah; retry tidak menggandakan pesan |
| AT12 | FR12 user | Tempat privat tetap privat; berbagi tautan tidak memulai lokasi perangkat |
| AT13 | FR16 admin | Keputusan menyembunyikan momen dan mencatat alasan; keputusan ganda ditolak |
| AT14 | FR16 admin | Akun dibatasi kehilangan sesi; aktifkan kembali tidak menghidupkan lokasi |
| AT15 | FR11 semua | Mobile, landscape, desktop, keyboard, zoom, reduced motion dan tile gagal tetap dapat dipakai |
| AT16 | FR07 teknis | Migrasi dan alur inti lulus pada PostgreSQL sasaran, bukan hanya SQLite |

Uji otomatis, uji browser, dan uji perangkat nyata dicatat terpisah. Jangan menyimpulkan AT09 lengkap hanya dari file berhasil diunggah; penghapusan EXIF perlu diverifikasi. Jangan menyimpulkan AT15 lengkap hanya dari ukuran viewport.

<!-- page -->
# 7 Status program awal dan pekerjaan berikutnya

Program awal menyertakan Laravel, Blade, Bootstrap dan TypeScript dengan layar mobile user serta guest, panel admin desktop, database SQLite lokal, data demo, dan pengujian akses. Status di bawah membedakan fondasi yang tersedia dari target P0 yang masih perlu diselesaikan.

| Area | Tersedia pada fondasi | Penyelesaian berikutnya |
|---|---|---|
| Akun dan profil | Daftar masuk keluar, nama bio visibilitas | Foto profil, pemulihan email dan pengelolaan blokir lengkap |
| Teman dan circle | Permintaan, persetujuan, blokir, buat, undang, terima, tolak dan keluar anggota | Putus teman, buka blokir, expiry undangan, edit dan hapus circle, keluarkan anggota, alih pemilik |
| Peta dan lokasi | Leaflet, pin momen, consent per circle, durasi, jeda, filter waktu serta akurasi | Cluster, alternatif daftar, countdown rinci dan uji izin di ponsel nyata |
| Momen | Unggah, audiens, media privat, feed, pin dan endpoint hapus | Encode ulang EXIF, kompresi, edit, pagination dan idempotensi |
| Chat dan tempat | Pesan tersimpan, polling, daftar tempat, hapus serta tautan berbagi | Retry dengan idempotensi, pagination dan pemilih titik peta |
| Admin | Ringkasan, laporan, sembunyikan, status akun dan audit | Filter pagination, detail lengkap, pemberitahuan keputusan dan peninjauan ulang |
| Database dan rilis | Migrasi portabel serta demonstrasi SQLite | Driver, layanan dan pengujian PostgreSQL; HTTPS produksi dan backup |

## Keputusan terbuka sebelum finalisasi

Kelompok perlu mengesahkan ambang akurasi dan freshness, retensi, kebijakan moderasi, layanan email serta penyedia tile produksi. Riset pengguna kecil perlu menguji apakah istilah audiens dan kontrol lokasi dipahami. Semua P0 harus diselesaikan sebelum produk diklaim memenuhi PRD; fondasi ini adalah awal pengerjaan yang dapat dilanjutkan.

<!-- page -->
# 8 Referensi

Sumber diakses 5 November 2026. Nomor sumber menghubungkan keputusan PRD dengan proposal dan dokumentasi resmi. Rincian fitur CIRCLE di luar fakta sumber merupakan keputusan rancangan kelompok.

**S1 Proposal CIRCLE Kelompok 8.** KELOMPOK 8 TOPIK TUGAS BESAR CIRCLE dalam format Word dan PDF yang disediakan. Acuan konsep, identitas, PIC dan kewajiban Laravel. Kutipan materi kuliah di proposal belum diverifikasi terhadap berkas materi terpisah.

**S2 Life360.** International Location Sharing App. https://intl.life360.com/ — pembanding konsep lokasi kelompok; fitur keselamatan Life360 tidak diadopsi sebagai janji CIRCLE.

**S3 Google.** Google Maps Your guide to anywhere. https://www.google.com/maps/about/ — pembanding penemuan dan penyimpanan tempat.

**S4 Google Developers Blog.** From idea to app Introducing Stitch a new way to design UIs. 20 Mei 2025. https://developers.googleblog.com/stitch-a-new-way-to-design-uis/ — prompt, referensi visual dan iterasi desain.

**S5 Google Labs.** We are introducing new ways to design in real time with Stitch. 19 Mei 2026. https://blog.google/innovation-and-ai/models-and-research/google-labs/stitch-updates/ — perkembangan alur desain dan integrasi; hasil Stitch tetap memerlukan implementasi backend.

**S6 W3C.** Geolocation. https://www.w3.org/TR/geolocation/ — dasar perilaku izin dan pembaruan posisi web.

**S7 W3C WAI.** How to Meet WCAG 2.2 Quick Reference. https://www.w3.org/WAI/WCAG22/quickref/ — acuan aksesibilitas, bukan sertifikasi bahwa program awal telah memenuhi seluruh kriteria.

<!-- page -->
# 8 Referensi teknis dan glosarium

**S8 Laravel.** Installation dan Release Notes Laravel 12. https://laravel.com/docs/12.x/installation dan https://laravel.com/docs/12.x/releases — instalasi, pilihan stack dan versi fondasi.

**S9 Laravel.** Authorization. https://laravel.com/docs/12.x/authorization — pemeriksaan tindakan dan objek pada server.

**S10 Leaflet.** API Reference stable 1.9.4. https://leafletjs.com/reference-1.9.4.html — peta, marker, layer dan popup. Program awal memakai 1.9.4 stabil.

**S11 OpenStreetMap Foundation.** Tile Usage Policy. https://operations.osmfoundation.org/policies/tiles/ — atribusi dan batas penggunaan tile publik.

**S12 PostgreSQL.** Constraints dan Data Types. https://www.postgresql.org/docs/current/ddl-constraints.html dan https://www.postgresql.org/docs/current/datatype.html — integritas relasi dan tipe data target.

| Istilah | Arti pada CIRCLE |
|---|---|
| Role | Level sistem admin atau user; guest belum masuk |
| Audiens | Kelompok yang diberi izin melihat satu konten |
| Circle | Kelompok undangan dengan pemilik dan anggota accepted |
| Lokasi perangkat | Posisi terbaru yang dikirim hanya selama sesi berbagi sah |
| Titik momen | Koordinat tetap saat posting; terpisah dari lokasi perangkat |
| Polling | Pembacaan berkala saat halaman aktif untuk memperoleh data terbaru |
| Stale | Data lebih lama dari ambang yang ditetapkan; tidak boleh dilabeli live |
| Kriteria penerimaan | Bukti perilaku yang harus terpenuhi sebelum fitur dinyatakan selesai |

Prompt Google Stitch disediakan sebagai berkas pendamping. Gunakan sistem desain dan ID layar yang sama; hasil visual Stitch tidak otomatis memenuhi autentikasi, penyimpanan, otorisasi atau pengujian pada PRD ini.
