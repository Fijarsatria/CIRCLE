<?php

namespace App\Services;

class MomentMedia
{
    // Hanya ilustrasi bawaan seeder memakai foto stok yang dapat di-cache.
    // Unggahan pengguna selalu melewati pemeriksaan audiens /media/{id}.
    private const DEMO_PHOTOS = [
        'Kedai Senja' => 30359498,
        'Taman kampus' => 35888439,
        'Bandung' => 904269,
        'Teras Cikapundung' => 32973007,
        'Taman Film' => 13316355,
        'Braga' => 18858735,
        'Taman Lansia' => 35302651,
        'Buah Batu' => 2318005,
        'Gede Bage' => 1126382,
        'Lapangan Tegalega' => 16949670,
        'Lengkong' => 30218688,
    ];

    public static function url(object $moment): string
    {
        $photo = self::DEMO_PHOTOS[$moment->place_name] ?? null;
        if ($photo && str_starts_with($moment->image_path, 'demo/')) {
            return '/media/demo/'.$photo.'.jpg';
        }

        return '/media/'.$moment->id;
    }
}
