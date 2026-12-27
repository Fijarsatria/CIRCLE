<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LocationSharing
{
    public function __construct(private Visibility $visibility) {}

    /** Ganti penerima secara atomik. Pin baru hanya terbit setelah sampel GPS pertama. */
    public function start(int $user, array $data): ?string
    {
        $ids = $data['circle_ids'] ?? (isset($data['circle_id']) ? [$data['circle_id']] : []);
        $friends = $data['friend_ids'] ?? [];
        abort_if($friends && ($data['mode'] ?? null) !== 'live', 422, 'Pilih mode live untuk berbagi ke teman.');
        // Token UUID menghubungkan pembaruan berikutnya dengan sesi live yang baru dibuat.
        $token = ($data['mode'] ?? null) === 'live' ? (string) Str::uuid() : null;
        DB::transaction(function () use ($ids, $user, $token, $data, $friends) {
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            $memberships = DB::table('circle_members')->where(['user_id' => $user, 'state' => 'accepted'])
                ->whereIn('circle_id', $ids)->lockForUpdate()->pluck('circle_id');
            abort_unless($memberships->count() === count($ids), 403, 'Circle tidak tersedia.');
            $allowed = $this->visibility->activeFriendIds($user)->whereIn('id', $friends)->pluck('id');
            abort_unless($allowed->count() === count($friends), 403, 'Teman tidak tersedia.');

            // Form terbaru mengirim daftar lengkap. Klien lama dengan satu circle_id
            // masih boleh memiliki beberapa sesi independen.
            if ((isset($data['circle_ids']) || $friends) && $token) {
                DB::table('friend_shares')->where('user_id', $user)->delete();
                if ($friends) {
                    DB::table('friend_shares')->insert(array_map(fn ($friend) => [
                        'user_id' => $user, 'friend_id' => $friend, 'live_token' => $token,
                        'notify_stop' => $data['notify_stop'] ?? false,
                        'expires_at' => now()->addSeconds(LivePositions::FRESHNESS_SECONDS),
                        'created_at' => now(), 'updated_at' => now(),
                    ], $friends));
                }
                DB::table('location_shares')->where('user_id', $user)->whereNotNull('live_token')->whereNotIn('circle_id', $ids)->delete();
            }
            DB::table('location_shares')->upsert(
                array_map(fn ($id) => [
                    'user_id' => $user,
                    'circle_id' => $id, 'trip' => null, 'notify_stop' => $data['notify_stop'] ?? false,
                    'state' => 'active',
                    'live_token' => $token,
                    // Hapus koordinat sesi sebelumnya. Pin baru muncul setelah endpoint update menerima posisi.
                    'latitude' => null,
                    'longitude' => null,
                    'accuracy' => null,
                    'observed_at' => null,
                    'expires_at' => $token
                        ? now()->addSeconds(LivePositions::FRESHNESS_SECONDS)
                        : now()->addMinutes((int) $data['minutes']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $ids),
                ['user_id', 'circle_id'],
                ['trip', 'notify_stop', 'state', 'live_token', 'latitude', 'longitude', 'accuracy', 'observed_at', 'expires_at', 'updated_at'],
            );

        });

        return $token;
    }

    public function stop(int $user, ?string $token = null): void
    {
        DB::transaction(function () use ($user, $token) {
            // Gunakan kunci yang sama dengan start dan update supaya stop tidak tersalip sampel baru.
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            $owned = fn ($table) => DB::table($table)->where('user_id', $user)
                ->when($token, fn ($query) => $query->where('live_token', $token));
            $owned('friend_shares')->delete();
            $owned('location_shares')->update([
                'trip' => null, 'state' => 'paused', 'live_token' => null, 'latitude' => null, 'longitude' => null,
                'accuracy' => null, 'observed_at' => null, 'updated_at' => now(),
            ]);
        }, 3);
    }
}
