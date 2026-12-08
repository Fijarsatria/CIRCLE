<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SocialDemoSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            ['naya', 'Naya Putri', 'Pagi tenang sebelum kota ramai.', 'Teras Cikapundung', 'garden.svg', -6.8844, 107.6006],
            ['dimas', 'Dimas Arya', 'Dari sini, Bandung terasa dekat.', 'Taman Film', 'sunset.svg', -6.8983, 107.6048],
            ['salsa', 'Salsa Nur', 'Janji ngopi berubah jadi obrolan dua jam.', 'Braga', 'coffee.svg', -6.9172, 107.6085],
            ['bayu', 'Bayu Rama', 'Sore yang pas untuk keliling taman.', 'Taman Lansia', 'garden.svg', -6.9019, 107.6203],
            ['keira', 'Keira Aulia', 'Mampir sebentar setelah kelas.', 'Buah Batu', 'coffee.svg', -6.9622, 107.6371],
            ['rafi', 'Rafi Pratama', 'Cahaya sore di perjalanan pulang.', 'Gede Bage', 'sunset.svg', -6.9517, 107.6921],
            ['intan', 'Intan Maharani', 'Jalan santai sebelum sarapan.', 'Lapangan Tegalega', 'garden.svg', -6.9358, 107.6012],
            ['reza', 'Reza Mahesa', 'Es kopi dan daftar lagu baru.', 'Lengkong', 'coffee.svg', -6.9319, 107.6201],
        ];

        DB::transaction(function () use ($posts) {
            $users = [];
            foreach ($posts as $index => [$handle, $name, $caption, $place, $image, $latitude, $longitude]) {
                $user = User::firstOrCreate(['email' => $handle.'@demo.circle.test'], [
                    'name' => $name,
                    'bio' => 'Akun demo CIRCLE · Bandung',
                    'visibility' => 'public',
                    'password' => 'CircleDemo!2026',
                ]);
                $users[] = $user->id;
                $post = ['user_id' => $user->id, 'caption' => $caption, 'image_path' => 'demo/'.$image];
                if (! DB::table('moments')->where($post)->exists()) {
                    DB::table('moments')->insert([
                        ...$post,
                        'audience' => 'public',
                        'place_name' => $place,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'created_at' => now()->subMinutes(18 + $index * 7),
                        'updated_at' => now(),
                    ]);
                }
            }

            $this->network(array_slice($users, 0, 4), 'Jelajah Kota', 'teal');
            $this->network(array_slice($users, 4), 'Singgah Sore', 'rose');
        });
    }

    private function network(array $users, string $name, string $accent): void
    {
        $key = ['owner_id' => $users[0], 'name' => $name];
        $circle = DB::table('circles')->where($key)->value('id');
        $circle ??= DB::table('circles')->insertGetId([
            ...$key,
            'description' => 'Circle contoh untuk mencoba undangan, pertemanan, dan momen.',
            'accent' => $accent,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($users as $index => $user) {
            DB::table('circle_members')->insertOrIgnore([
                'circle_id' => $circle,
                'user_id' => $user,
                'state' => 'accepted',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach (array_slice($users, $index + 1) as $friend) {
                $exists = DB::table('friendships')->where(['sender_id' => $user, 'receiver_id' => $friend])
                    ->orWhere(fn ($reverse) => $reverse->where(['sender_id' => $friend, 'receiver_id' => $user]))->exists();
                if (! $exists) {
                    DB::table('friendships')->insert([
                        'sender_id' => $user,
                        'receiver_id' => $friend,
                        'state' => 'accepted',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}
