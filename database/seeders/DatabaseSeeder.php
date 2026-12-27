<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    // php artisan db:seed. Siapkan akun dan contoh relasi untuk database demo yang baru.
    public function run(): void
    {
        $this->call(BandungSeeder::class);
        // Akun dan percakapan berikut khusus demonstrasi lokal, bukan aktivitas pengguna asli.
        $names = ['Fijar', 'Azizah', 'Roby', 'Abdul'];
        $ids = [];
        foreach ($names as $name) {
            $u = User::firstOrCreate(['email' => strtolower($name).'@circle.test'], ['name' => $name, 'password' => 'CircleDemo!2026', 'bio' => 'Mahasiswa · Bandung', 'visibility' => 'public']);
            $ids[] = $u->id;
        }
        $admin = User::firstOrCreate(['email' => 'admin@circle.test'], ['name' => 'Admin CIRCLE', 'password' => 'CircleDemo!2026']);
        $admin->role = 'admin';
        $admin->save();
        if (DB::table('circles')->exists()) {
            return;
        }
        $c = DB::table('circles')->insertGetId(['owner_id' => $ids[0], 'name' => 'Circle dekat', 'description' => 'Tempat pulang untuk cerita kecil kita.', 'created_at' => now(), 'updated_at' => now()]);
        foreach ($ids as $i) {
            DB::table('circle_members')->insert(['circle_id' => $c, 'user_id' => $i, 'state' => 'accepted', 'created_at' => now(), 'updated_at' => now()]);
            if ($i !== $ids[0]) {
                DB::table('friendships')->insert(['sender_id' => $ids[0], 'receiver_id' => $i, 'state' => 'accepted', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach ([['Ngopi sebentar, cerita lebih lama.', 'Kedai Senja', 'coffee.svg', -6.9734, 107.6327], ['Jeda kecil di antara kelas.', 'Taman kampus', 'garden.svg', -6.9748, 107.6308], ['Langit sore selalu punya cerita.', 'Bandung', 'sunset.svg', -6.9704, 107.6351]] as $i => $m) {
            DB::table('moments')->insert(['user_id' => $ids[$i + 1], 'caption' => $m[0], 'place_name' => $m[1], 'image_path' => 'demo/'.$m[2], 'audience' => 'public', 'latitude' => $m[3], 'longitude' => $m[4], 'created_at' => now()->subMinutes(8 + $i * 12), 'updated_at' => now()]);
        }
        DB::table('messages')->insert(['sender_id' => $ids[1], 'receiver_id' => $ids[0], 'body' => 'Sudah di kedai. Mau titip minum?', 'created_at' => now()->subMinutes(5), 'updated_at' => now()]);
        DB::table('places')->insert(['user_id' => $ids[0], 'name' => 'Kedai Senja', 'note' => 'Ide titik temu setelah kelas.', 'latitude' => -6.9734, 'longitude' => 107.6327, 'created_at' => now(), 'updated_at' => now()]);
    }
}
