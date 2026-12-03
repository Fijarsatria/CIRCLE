<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CircleController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MomentController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Halaman masuk dan daftar hanya untuk pengunjung yang belum login.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::get('/register', [AuthController::class, 'form']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware('active')->group(function () {
    // Guest dapat membuka peta dan momen. Controller tetap memeriksa audiens.
    Route::get('/', PageController::class);
    Route::get('/discover', PageController::class);
    Route::get('/moments', PageController::class);
    Route::get('/api/moments', [MomentController::class, 'feed']);
    Route::get('/media/{moment}', [MomentController::class, 'media'])->whereNumber('moment');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/map', PageController::class);
        Route::get('/circles', PageController::class);
        Route::get('/chat', PageController::class);
        Route::get('/profile', PageController::class);
        Route::get('/places', PageController::class);
        Route::get('/friends', PageController::class);

        // Endpoint JSON dipanggil oleh Blade/TypeScript dengan sesi dan CSRF Laravel.
        Route::post('/api/moments', [MomentController::class, 'postMoment'])->middleware('throttle:20,1');
        Route::delete('/api/moments/{moment}', [MomentController::class, 'deleteMoment']);
        Route::post('/api/reports', [MomentController::class, 'report'])->middleware('throttle:10,1');

        Route::get('/api/circles/{circle}', [CircleController::class, 'members']);
        Route::post('/api/circles', [CircleController::class, 'createCircle']);
        Route::post('/api/circles/{circle}/invite', [CircleController::class, 'invite']);
        Route::post('/api/circles/{circle}/respond', [CircleController::class, 'respond']);
        Route::post('/api/circles/{circle}/leave', [CircleController::class, 'leave']);

        Route::get('/api/locations', [LocationController::class, 'locations']);
        Route::post('/api/location/start', [LocationController::class, 'startShare']);
        Route::post('/api/location/update', [LocationController::class, 'updateLocation'])->middleware('throttle:20,1');
        Route::post('/api/location/stop', [LocationController::class, 'stopShare']);

        Route::get('/api/messages/{user}', [ChatController::class, 'messages']);
        Route::post('/api/messages/{user}', [ChatController::class, 'sendMessage'])->middleware('throttle:40,1');

        Route::get('/api/people', [FriendController::class, 'people']);
        Route::post('/api/friends', [FriendController::class, 'friendRequest']);
        Route::post('/api/friends/{friendship}/respond', [FriendController::class, 'friendRespond']);
        Route::post('/api/block/{user}', [FriendController::class, 'block']);

        Route::get('/api/places', [PlaceController::class, 'places']);
        Route::post('/api/places', [PlaceController::class, 'savePlace']);
        Route::delete('/api/places/{place}', [PlaceController::class, 'deletePlace']);
        Route::patch('/api/profile', [ProfileController::class, 'profile']);

        // Status akun dan keputusan laporan hanya bisa diubah oleh admin.
        Route::middleware('admin')->group(function () {
            Route::get('/admin', [AdminController::class, 'index']);
            Route::post('/admin/reports/{report}', [AdminController::class, 'resolve']);
            Route::post('/admin/users/{user}', [AdminController::class, 'status']);
        });
    });
});
