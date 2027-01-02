<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AreaMonitor
{
    private const CONFIRM_SECONDS = 12;

    public function __construct(private Recipients $people, private Inbox $inbox) {}

    // Simpan posisi stabil terakhir. Bacaan meragukan memutus urutan konfirmasi, bukan menandai kedatangan.
    public function observe(User $user, array $point, ?float $accuracy, string $token): void
    {
        $places = DB::table('places')->where('user_id', $user->id)->whereNotNull('alerts')->lockForUpdate()->get();
        foreach ($places as $place) {
            $settings = json_decode($place->alerts, true);
            $distance = GeoDistance::meters($point, [$place->longitude, $place->latitude]);
            $state = json_decode($place->boundary ?? 'null', true);
            $now = $point[2];
            if (! $state || $state['token'] !== $token || $now - $state['time'] > Journey::MAX_GAP_SECONDS) {
                $state = ['token' => $token, 'inside' => null];
            }
            if ($accuracy === null) {
                if (isset($state['candidate'])) {
                    unset($state['candidate'], $state['since']);
                    DB::table('places')->where('id', $place->id)->update(['boundary' => json_encode($state)]);
                }

                continue;
            }
            $state['time'] = $now;
            $radius = $settings['radius'];
            // Jika rentang akurasi menyentuh batas, sisi pengguna belum bisa dipastikan.
            $inside = match (true) {
                $distance + $accuracy < $radius => true,
                $distance - $accuracy > $radius => false,
                default => null,
            };
            $update = [];
            if ($inside === null || $inside === $state['inside']) {
                unset($state['candidate'], $state['since']);
            } elseif (($state['candidate'] ?? null) !== $inside) {
                $state['candidate'] = $inside;
                $state['since'] = $now;
            } elseif ($now - $state['since'] >= self::CONFIRM_SECONDS) {
                if ($inside) {
                    $update['last_visit'] = now();
                }
                if ($state['inside'] !== null) {
                    foreach ($this->people->resolve($user->id, $settings) as $peer) {
                        $this->inbox->send($peer, 'journey', $inside ? 'Tiba di area' : 'Keluar area', $user->name.($inside ? ' sudah tiba di ' : ' meninggalkan ').$place->name.'.', url: '/map?person='.$user->id);
                    }
                }
                $state['inside'] = $inside;
                unset($state['candidate'], $state['since']);
            }
            DB::table('places')->where('id', $place->id)->update([...$update, 'boundary' => json_encode($state)]);
        }
    }
}
