<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BandungSeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(__DIR__.'/bandung.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($items as $item) {
            // Menjalankan ulang seeder tidak membatalkan keputusan moderasi.
            DB::table('venues')->upsert([
                ...$item, 'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
            ], ['slug'], ['name', 'address', 'latitude', 'longitude', 'category', 'is_business', 'photo_url', 'credit_url', 'source_url']);
        }
    }
}
