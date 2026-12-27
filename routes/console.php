<?php

use App\Services\DevicePush;
use App\Services\MomentLifetime;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Minishlink\WebPush\VAPID;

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

Schedule::call(fn () => app(MomentLifetime::class)->prune())
    ->name('circle:expire-moments')->everyMinute()->withoutOverlapping(10);

// Perintah ini aman dipanggil setiap boot. Mengganti pasangan yang aktif memutus langganan browser.
Artisan::command('circle:push-setup', function () {
    if (app(DevicePush::class)->configured()) {
        $this->info('Konfigurasi Web Push sudah tersedia.');

        return;
    }
    $path = config('circle.push_file');
    if (is_file($path) || config('circle.push.publicKey') || config('circle.push.privateKey')) {
        throw new RuntimeException('Konfigurasi Web Push belum lengkap.');
    }
    File::ensureDirectoryExists(dirname($path), 0700);
    $data = json_encode(VAPID::createVapidKeys(), JSON_THROW_ON_ERROR);
    $previous = umask(0077);
    try {
        $file = fopen($path, 'xb');
        if (! $file || fwrite($file, $data) !== strlen($data)) {
            throw new RuntimeException('Penyimpanan Web Push gagal.');
        }
        fclose($file);
    } finally {
        umask($previous);
    }
    $this->info('Konfigurasi Web Push dibuat di penyimpanan privat.');
})->purpose('Siapkan Web Push tanpa menampilkan kunci di terminal');
