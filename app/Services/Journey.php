<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class Journey
{
    public function __construct(private Recipients $people, private Inbox $inbox) {}

    private function meters(array $a, array $b): float
    {
        $h = sin(deg2rad($a[1] - $b[1]) / 2) ** 2 + cos(deg2rad($a[1])) * cos(deg2rad($b[1])) * sin(deg2rad($a[0] - $b[0]) / 2) ** 2;

        return 12742000 * asin(sqrt(min(1, $h)));
    }

    // Jejak dibatasi per sesi. Jeda sinyal tidak dihitung sebagai waktu diam.
    public function record(User $user, object $share, array $sample, array $circles, array $friends = []): array
    {
        $time = now()->timestamp;
        $point = [(float) $sample['longitude'], (float) $sample['latitude'], $time];
        $trip = json_decode($share->trip ?? 'null', true);
        $speed = isset($sample['speed']) ? round($sample['speed'] * 3.6, 1) : null;
        $accurate = $sample['accuracy'] <= 40;
        $gap = $time - ($trip['last'] ?? 0);
        if (! $trip || $gap > 35 || ! $accurate || ! $trip['reliable']) {
            $trip = ['trail' => [$point], 'distance' => 0, 'stationary' => null, 'alerted' => false, 'fast' => 0, 'last' => $time];
        }
        $previous = end($trip['trail']);
        $distance = $this->meters($previous, $point);
        $dt = max(1, $time - $previous[2]);
        $moved = $distance >= max(12, $sample['accuracy'] * 1.2);
        if ($moved && $distance / $dt > 75) {
            $trip = ['trail' => [$point], 'distance' => 0, 'stationary' => null, 'alerted' => false, 'fast' => 0];
            $accurate = false;
        } elseif ($accurate && $moved) {
            if ($trip['alerted']) {
                $trip['distance'] = 0;
            }
            $trip['distance'] += (int) round($distance);
            $trip['stationary'] = null;
            $trip['alerted'] = false;
            $trip['trail'][] = $point;
            $speed ??= round($distance / $dt * 3.6, 1);
        } elseif ($accurate && ($speed === null || $speed <= 3)) {
            $trip['stationary'] ??= $time;
            if ($time - $trip['stationary'] >= 30) {
                $speed ??= 0;
            }
        } else {
            $trip['stationary'] = null;
        }
        $trip['trail'] = array_slice(array_values(array_filter($trip['trail'], fn ($p) => $time - $p[2] <= 1800)), -240);
        if (! $trip['trail']) {
            $trip['trail'] = [$point];
        }

        // Heuristik pemeriksaan diri, bukan detektor tabrakan. Harus dua bacaan GPS cepat dan dua lambat.
        $sampleDelta = ($sample['captured_at'] ?? 0) - ($trip['sample'] ?? 0);
        $quality = $sampleDelta >= 800 && $sampleDelta <= 6000 && $accurate && $sample['accuracy'] <= 20 && isset($sample['speed'],$sample['captured_at']) && $gap <= 6 && $gap >= 1
          && $sample['captured_at'] > ($trip['sample'] ?? 0) && abs($time * 1000 - $sample['captured_at']) <= 5000;
        $prompt = false;
        if ($quality && $speed >= 35) {
            $trip['fast']++;
            $trip['fast_at'] = $time;
            $trip['fast_fix'] = $sample['captured_at'];
            $trip['slow'] = 0;
        } elseif ($quality && $speed <= 3 && $trip['fast'] >= 2 && $time - ($trip['fast_at'] ?? 0) <= 9 && $sample['captured_at'] - ($trip['fast_fix'] ?? 0) <= 9000) {
            $trip['slow'] = ($trip['slow'] ?? 0) + 1;
            if ($trip['slow'] >= 2) {
                $prompt = true;
                $trip['fast'] = 0;
            }
        } else {
            $trip['fast'] = 0;
        }
        $trip['sample'] = $sample['captured_at'] ?? 0;
        $trip['speed'] = $accurate ? $speed : null;
        $trip['last'] = $time;
        $trip['reliable'] = $accurate;
        if ($share->notify_stop && ! $trip['alerted'] && $trip['distance'] >= 1000 && $trip['stationary'] && $time - $trip['stationary'] >= 180) {
            foreach ($this->people->resolve($user->id, ['circles' => $circles, 'friends' => $friends]) as $peer) {
                $this->inbox->send($peer, 'journey', 'Jeda perjalanan', $user->name.' terpantau diam selama 3 menit setelah menempuh sekitar '.round($trip['distance'] / 1000, 1).' km.', url: '/map?person='.$user->id);
            }
            $trip['alerted'] = true;
        }
        if ($accurate) {
            $this->boundaries($user, $point, $sample['accuracy'], $share->live_token);
        }

        return [$trip, $prompt];
    }

    private function boundaries(User $user, array $point, float $accuracy, string $token): void
    {
        $places = DB::table('places')->where('user_id', $user->id)->whereNotNull('alerts')->lockForUpdate()->get();
        foreach ($places as $place) {
            $settings = json_decode($place->alerts, true);
            $distance = $this->meters($point, [$place->longitude, $place->latitude]);
            $state = json_decode($place->boundary ?? 'null', true);
            $now = $point[2];
            if (! $state || $state['token'] !== $token || $now - $state['time'] > 35) {
                $state = ['token' => $token, 'inside' => null];
            }
            $state['time'] = $now;
            $radius = $settings['radius'];
            $inside = $distance + $accuracy < $radius ? true : ($distance - $accuracy > $radius ? false : null);
            $update = [];
            if ($inside === null || $inside === $state['inside']) {
                unset($state['candidate']);
            } elseif (($state['candidate'] ?? null) !== $inside) {
                $state['candidate'] = $inside;
                $state['since'] = $now;
            } elseif ($now - $state['since'] >= 12) {
                if ($inside) {
                    $update['last_visit'] = now();
                }
                if ($state['inside'] !== null) {
                    foreach ($this->people->resolve($user->id, $settings) as $peer) {
                        $this->inbox->send($peer, 'journey', $inside ? 'Tiba di area' : 'Keluar area', $user->name.($inside ? ' tiba di ' : ' keluar dari ').$place->name.'.', url: '/map?person='.$user->id);
                    }
                }
                $state['inside'] = $inside;
                unset($state['candidate']);
            }
            DB::table('places')->where('id', $place->id)->update([...$update, 'boundary' => json_encode($state)]);
        }
    }
}
