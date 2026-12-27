<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Laravel memuat command berbentuk class dari app/Console/Commands secara otomatis.
// Command impor data lama ada di ImportCircleSqlite.php.

// Akses dibatasi langsung oleh API. Bersihkan juga data kedaluwarsa dari penyimpanan.
Schedule::call(function () {
    DB::table('safety_signals')->where('created_at', '<=', now()->subMinutes(30))->delete();
    DB::table('friend_shares')->where('expires_at', '<=', now())->whereNotNull('observed_at')
        ->update(['trip' => null, 'latitude' => null, 'longitude' => null, 'accuracy' => null, 'observed_at' => null]);
    DB::table('location_shares')->where('expires_at', '<=', now())->whereNotNull('observed_at')
        ->update(['trip' => null, 'latitude' => null, 'longitude' => null, 'accuracy' => null, 'observed_at' => null]);
})->name('circle:prune-location')->everyMinute();
