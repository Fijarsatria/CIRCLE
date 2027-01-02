<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CircleController;
use App\Http\Controllers\CirclePhotoController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DirectionsController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MapSearchController;
use App\Http\Controllers\MomentCommentController;
use App\Http\Controllers\MomentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushDeviceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SafetyController;
use App\Http\Controllers\SavedMomentController;
use App\Http\Controllers\VenueController;
use Illuminate\Support\Facades\Route;

// PIC integrasi Fijar. Mulai dari file ini untuk mengetahui URL dan fungsi yang dipanggil.
// Bentuk [Controller::class, 'fungsi'] berarti Laravel menjalankan fungsi itu.
// Grup web menyediakan cookie sesi login dan pemeriksaan CSRF untuk form.

// Akun (Abdul). GET menampilkan form dan POST memproses data isian.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::get('/register', [AuthController::class, 'form']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});
Route::get('/auth/form-session', [AuthController::class, 'formSession']);

// Akun yang dibatasi masih bisa membaca keputusan moderasi miliknya dan keluar.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/account-status', [AuthController::class, 'accountStatus']);
    Route::get('/api/notifications', [NotificationController::class, 'index']);
    Route::post('/api/notifications/read', [NotificationController::class, 'read']);
});

Route::middleware('active')->group(function () {
    // Peta publik dan feed. Visibility.php memutuskan momen yang dapat dibuka guest.
    Route::get('/', [PageController::class, 'discover']);
    Route::get('/discover', [PageController::class, 'discover']);
    Route::get('/search', [PageController::class, 'search']);
    Route::get('/api/venues/{venue}/photo', [VenueController::class, 'photo'])->whereNumber('venue');
    Route::post('/api/map/search', MapSearchController::class)->middleware('throttle:24,1,map-search.');
    Route::post('/api/directions', DirectionsController::class)->middleware('throttle:12,1,directions.');
    Route::get('/api/venues/{venue}/reviews', [VenueController::class, 'reviews'])->whereNumber('venue');
    Route::get('/api/venues/{venue}/reviews/{author}/photo', [VenueController::class, 'reviewPhoto'])->whereNumber(['venue', 'author']);
    Route::get('/moments', [PageController::class, 'moments']);
    Route::get('/api/moments', [MomentController::class, 'feed']);
    Route::get('/media/{moment}', [MomentController::class, 'media'])->whereNumber('moment');
    Route::get('/avatar/{user}', [ProfileController::class, 'avatar'])->whereNumber('user');
    Route::get('/api/moments/{moment}/comments', [MomentCommentController::class, 'index'])->whereNumber('moment');

    Route::middleware('auth')->group(function () {
        Route::post('/api/push-device', [PushDeviceController::class, 'store'])->middleware('throttle:10,1,push.');
        Route::delete('/api/push-device', [PushDeviceController::class, 'destroy']);

        // Rute halaman. PageController mengirim HTML dari resources/views/pages.
        Route::get('/map', [PageController::class, 'map']);
        Route::get('/circles', [PageController::class, 'circles']);
        Route::get('/chat', [PageController::class, 'chat']);
        Route::get('/profile', [PageController::class, 'profile']);
        Route::get('/places', [PageController::class, 'places']);
        Route::get('/friends', [PageController::class, 'friends']);

        // Tempat publik dan ulasan. Tempat pribadi memiliki rute sendiri di bawah.
        Route::post('/api/venues', [VenueController::class, 'store'])->middleware('throttle:5,1,venues.');
        Route::put('/api/venues/{venue}/rating', [VenueController::class, 'rate'])->whereNumber('venue')->middleware('throttle:30,1,rating.');

        // Momen (Roby) dan laporan (Azizah). moments.ts menyiapkan dialog yang mengirim form ini.
        Route::put('/api/moments/{moment}/save', [SavedMomentController::class, 'store'])->whereNumber('moment');
        Route::delete('/api/moments/{moment}/save', [SavedMomentController::class, 'destroy'])->whereNumber('moment');
        Route::post('/api/moments', [MomentController::class, 'postMoment'])->middleware('throttle:20,1');
        Route::delete('/api/moments/{moment}', [MomentController::class, 'deleteMoment']);
        Route::post('/api/moments/{moment}/comments', [MomentCommentController::class, 'store'])->whereNumber('moment')->middleware('throttle:20,1,comments.');
        Route::delete('/api/moments/{moment}/comments/{comment}', [MomentCommentController::class, 'destroy'])->whereNumber(['moment', 'comment']);
        Route::post('/api/reports', [ReportController::class, 'store'])->middleware('throttle:10,1,report.');

        // Circle (FR04, Fijar). {circle} adalah ID dari kartu yang dipilih.
        // Rute memerlukan login. Controller memeriksa apakah akun berhak melakukan aksi pada ID itu.
        Route::get('/api/circles/{circle}', [CircleController::class, 'members']);
        Route::post('/api/circles', [CircleController::class, 'createCircle']);
        Route::patch('/api/circles/{circle}/badge', [CircleController::class, 'updateBadge'])->whereNumber('circle');
        Route::get('/circles/{circle}/photo', [CirclePhotoController::class, 'show'])->whereNumber('circle');
        Route::post('/api/circles/{circle}/photo', [CirclePhotoController::class, 'store'])->whereNumber('circle')->middleware('throttle:12,1,circle-photo.');
        Route::delete('/api/circles/{circle}/photo', [CirclePhotoController::class, 'destroy'])->whereNumber('circle');
        Route::get('/api/circles/{circle}/invitees', [CircleController::class, 'invitees']);
        Route::post('/api/circles/{circle}/invite', [CircleController::class, 'invite']);
        Route::post('/api/circles/{circle}/respond', [CircleController::class, 'respond']);
        Route::post('/api/circles/{circle}/leave', [CircleController::class, 'leave']);

        // Komunitas memiliki keanggotaan sendiri, terpisah dari penerima lokasi Circle.
        Route::post('/api/communities', [CommunityController::class, 'create'])->middleware('throttle:5,1,communities.');
        Route::match(['post', 'delete'], '/api/communities/{community}/membership', [CommunityController::class, 'membership'])->whereNumber('community');

        // Peta live (FR05–FR07, Fijar). map.ts meminta posisi yang boleh dilihat oleh akun.
        // location.ts memakai start, update, dan stop untuk mengirim posisi atas persetujuan pemilik.
        Route::get('/api/locations', [LocationController::class, 'locations']);
        Route::get('/api/locations/stream', [LocationController::class, 'stream']);
        Route::post('/api/location/start', [LocationController::class, 'startShare']);
        Route::post('/api/location/update', [LocationController::class, 'updateLocation'])->middleware('throttle:40,1,location.');
        Route::post('/api/location/stop', [LocationController::class, 'stopShare']);

        // SOS memeriksa daftar penerima setiap kali sinyal dibuka.
        Route::post('/api/sos', [SafetyController::class, 'send'])->middleware('throttle:5,1,sos.');
        Route::get('/api/sos/{signal}', [SafetyController::class, 'show'])->whereNumber('signal');

        // Chat (Roby). {user} adalah lawan bicara. GET membaca pesan, POST mengirim pesan.
        Route::post('/api/chat/receipts', [ChatController::class, 'acknowledge'])->middleware('throttle:120,1');
        Route::get('/api/messages/{user}', [ChatController::class, 'messages']);
        Route::post('/api/messages/{user}', [ChatController::class, 'sendMessage'])->middleware('throttle:40,1');
        Route::delete('/api/messages/{user}/{message}', [ChatController::class, 'withdraw'])->whereNumber(['user', 'message']);
        Route::get('/api/messages/{user}/photo/{message}', [ChatController::class, 'photo'])->whereNumber(['user', 'message']);

        // c diikuti ID Circle, g diikuti ID komunitas. Lampiran mengikuti izin ruang.
        Route::prefix('/api/rooms/{room}')->where(['room' => '[cg][1-9][0-9]*'])->group(function () {
            Route::get('/', [RoomController::class, 'read']);
            Route::post('/', [RoomController::class, 'send'])->middleware('throttle:40,1,rooms.');
            Route::delete('/{message}', [RoomController::class, 'withdraw'])->whereNumber('message');
            Route::get('/photo/{message}', [RoomController::class, 'photo'])->whereNumber('message');
        });

        // Teman dan blokir (Abdul). friends.ts mengambil hasil pencarian dan undangan masuk.
        Route::put('/api/follows/{user}', [FollowController::class, 'store'])->whereNumber('user')->middleware('throttle:60,1,follow.');
        Route::delete('/api/follows/{user}', [FollowController::class, 'destroy'])->whereNumber('user');
        Route::get('/api/people', [FriendController::class, 'people']);
        Route::post('/api/friends', [FriendController::class, 'friendRequest']);
        Route::post('/api/friends/{friendship}/respond', [FriendController::class, 'friendRespond']);
        Route::post('/api/block/{user}', [FriendController::class, 'block']);
        Route::delete('/api/block/{user}', [FriendController::class, 'unblock']);

        // Tempat tersimpan (Azizah). Controller membatasi data berdasarkan pemilik tempat.
        Route::put('/api/places/{place}/media', [PlaceController::class, 'replaceMedia'])->whereNumber('place');
        Route::get('/api/places/{place}/media', [PlaceController::class, 'media'])->whereNumber('place');
        Route::patch('/api/places/{place}/alerts', [PlaceController::class, 'alerts'])->whereNumber('place');
        Route::get('/api/places', [PlaceController::class, 'places']);
        Route::post('/api/places', [PlaceController::class, 'savePlace']);
        Route::delete('/api/places/{place}', [PlaceController::class, 'deletePlace']);
        // Profil (Abdul). PATCH menyimpan perubahan akun yang sedang login.
        Route::patch('/api/profile', [ProfileController::class, 'profile']);
        Route::post('/api/profile/avatar', [ProfileController::class, 'updateAvatar'])->middleware('throttle:12,1,avatar.');
        Route::delete('/api/profile/avatar', [ProfileController::class, 'deleteAvatar']);

        // Status akun dan keputusan laporan hanya bisa diubah oleh admin.
        Route::middleware('admin')->group(function () {
            Route::post('/admin/venues/{venue}', [AdminController::class, 'reviewVenue'])->whereNumber('venue');
            Route::get('/admin', [AdminController::class, 'index']);
            Route::post('/admin/reports/{report}', [AdminController::class, 'resolve']);
            Route::post('/admin/moments/{moment}/hide', [AdminController::class, 'hideMoment']);
            Route::patch('/admin/users/{user}', [AdminController::class, 'updateUser']);
            Route::post('/admin/users/{user}', [AdminController::class, 'status']);
        });
    });
});
