<?php

namespace App\Services;

use App\Models\User;

class Journey
{
    public const MAX_GAP_SECONDS = 35;

    private const MAX_ACCURACY_METERS = 40;

    private const STOP_AFTER_METERS = 1000;

    private const STOP_SECONDS = 180;

    public function __construct(private Recipients $people, private Inbox $inbox, private AreaMonitor $areas) {}

    // Jejak dibatasi per sesi. Jeda sinyal tidak dihitung sebagai waktu diam.
    public function record(User $user, object $share, array $sample, array $circles, array $friends = []): array
    {
        $time = now()->timestamp;
        $point = [(float) $sample['longitude'], (float) $sample['latitude'], $time];
        $trip = json_decode($share->trip ?? 'null', true);
        $speed = isset($sample['speed']) ? round($sample['speed'] * 3.6, 1) : null;
        $accurate = $sample['accuracy'] <= self::MAX_ACCURACY_METERS;
        $gap = $time - ($trip['last'] ?? 0);
        if (! $trip || $gap > self::MAX_GAP_SECONDS || ! $accurate || ! $trip['reliable']) {
            $trip = ['trail' => [$point], 'distance' => 0, 'stationary' => null, 'alerted' => false, 'fast' => 0, 'last' => $time];
        }
        $trip['started'] ??= $trip['trail'][0][2];
        $previous = end($trip['trail']);
        $distance = GeoDistance::meters($previous, $point);
        $dt = max(1, $time - $previous[2]);
        $moved = $distance >= max(12, $sample['accuracy'] * 1.2);
        if ($moved && $distance / $dt > 75) {
            $trip = ['trail' => [$point], 'distance' => 0, 'stationary' => null, 'alerted' => false, 'fast' => 0];
            $accurate = false;
        } elseif ($accurate && $moved) {
            // Pengingat jeda boleh direset tanpa menghapus jarak sesi.
            $trip['session_meters'] = ($trip['session_meters'] ?? $trip['distance']) + (int) round($distance);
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
        $trip['started'] ??= $time;
        $trip['sample'] = $sample['captured_at'] ?? 0;
        $trip['speed'] = $accurate ? $speed : null;
        $trip['last'] = $time;
        $trip['reliable'] = $accurate;
        if ($share->notify_stop && ! $trip['alerted'] && $trip['distance'] >= self::STOP_AFTER_METERS && $trip['stationary'] && $time - $trip['stationary'] >= self::STOP_SECONDS) {
            foreach ($this->people->resolve($user->id, ['circles' => $circles, 'friends' => $friends]) as $peer) {
                $this->inbox->send($peer, 'journey', 'Jeda perjalanan', $user->name.' terpantau diam selama 3 menit setelah menempuh sekitar '.round($trip['distance'] / 1000, 1).' km.', url: '/map?person='.$user->id);
            }
            $trip['alerted'] = true;
        }
        $this->areas->observe($user, $point, $accurate ? $sample['accuracy'] : null, $share->live_token);

        return [$trip, $prompt];
    }
}
