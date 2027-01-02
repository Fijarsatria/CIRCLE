<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Mencatat satu sampel GPS untuk semua penerima yang masih berhak. */
final class LocationUpdate
{
    public function __construct(
        private Visibility $visibility,
        private Journey $journey,
    ) {}

    /**
     * Data sudah divalidasi oleh LocationController. Sampel yang datang terlambat
     * bukan kegagalan sesi, sehingga klien boleh terus mengirim posisi berikutnya.
     *
     * @return array{accepted: bool, check_in: bool}
     */
    public function record(User $user, array $data): array
    {
        $circleShares = $this->activeCircleShares($user->id);
        // observed_at memakai waktu penerimaan server. Kolom ini dipakai saat memeriksa umur posisi.
        $now = now();
        $position = [
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy' => (int) round($data['accuracy']),
            'observed_at' => $now,
            'updated_at' => $now,
        ];

        if (isset($data['live_token'])) {
            // Token harus cocok dengan sesi yang aktif. Setiap kiriman live memperbarui batas
            // kesegaran, sehingga tab yang kembali aktif dapat melanjutkan selama sesinya masih sah.
            $circleShares->where('live_token', $data['live_token']);
            $position['expires_at'] = $now->copy()->addSeconds(LivePositions::FRESHNESS_SECONDS);
        } else {
            // Sesi berbatas durasi hanya menerima kiriman sebelum waktu akhirnya.
            $circleShares->whereNull('live_token')->where('expires_at', '>', $now);
        }

        return DB::transaction(function () use ($circleShares, $data, $position, $user) {
            // Kunci pengirim lebih dahulu, seperti saat memulai atau menghentikan sesi.
            // Dua permintaan bersamaan tidak boleh menghitung segmen perjalanan yang sama.
            $sender = $user->id;
            DB::table('users')->where('id', $sender)->lockForUpdate()->first();

            // Pertemanan bisa berakhir saat sesi berjalan. Batasi juga UPDATE ke
            // ID yang baru diperiksa, termasuk untuk sesi tanpa Circle.
            $friendShares = DB::table('friend_shares')
                ->where('user_id', $sender)
                ->where('live_token', $data['live_token'] ?? null);
            $friends = (clone $friendShares)
                ->whereIn('friend_id', $this->visibility->activeFriendIds($sender))
                ->lockForUpdate()->get();
            $friendShares->whereIn('friend_id', $friends->pluck('friend_id'));
            $circles = (clone $circleShares)->lockForUpdate()->get();

            // Semua penerima mendapat salinan perjalanan yang sama. Baca satu
            // salinan saja agar Journey tidak memicu notifikasi berulang.
            $session = $circles->first() ?? $friends->first();
            abort_if(! $session, 409, 'Tidak ada sesi berbagi aktif.');
            $prompt = false;
            if (isset($data['live_token'])) {
                // captured_at adalah waktu GPS perangkat dalam milidetik.
                // Respons jaringan bisa tiba dalam urutan berbeda dari pengukuran.
                $previous = json_decode($session->trip ?? 'null', true);
                if (isset($data['captured_at']) && $data['captured_at'] <= ($previous['sample'] ?? 0)) {
                    return ['accepted' => false, 'check_in' => false];
                }
                [$trip, $prompt] = $this->journey->record(
                    $user,
                    $session,
                    $data,
                    $circles->pluck('circle_id')->all(),
                    $friends->pluck('friend_id')->all(),
                );
                $position['trip'] = json_encode($trip);
            }
            if ($friends->isNotEmpty()) {
                $friendShares->update($position);
            }
            $circleShares->update($position);

            return ['accepted' => true, 'check_in' => $prompt];
        }, 3);
    }

    private function activeCircleShares(int $sender): Builder
    {
        // Hitung ulang keanggotaan setiap kali posisi dikirim. Query lokasi dibatasi pada
        // akun yang login, sesi aktif, dan Circle yang masih menerima akun tersebut.
        $memberCircles = DB::table('circle_members')
            ->where(['user_id' => $sender, 'state' => 'accepted'])
            ->select('circle_id');

        return DB::table('location_shares')
            ->where(['user_id' => $sender, 'state' => 'active'])
            ->whereIn('circle_id', $memberCircles);
    }
}
