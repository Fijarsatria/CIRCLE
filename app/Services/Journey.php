<?php

namespace App\Services;

use App\Models\User;

class Journey
{
    public const MAX_GAP_SECONDS = 35;

    private const MAX_ACCURACY_METERS = 40;

    private const STOP_AFTER_METERS = 1000;

    private const STOP_SECONDS = 180;

    private const TRAIL_SECONDS = 1800;

    private const MAX_TRAIL_POINTS = 240;

    private const SLOW_KMH = 3;

    private const FAST_KMH = 35;

    public function __construct(
        private Recipients $people,
        private Inbox $inbox,
        private AreaMonitor $areas,
    ) {}

    /**
     * Jejak dibatasi per sesi. Setiap titik berisi [bujur, lintang, detik server].
     * Kecepatan GPS masuk dalam m/s dan disimpan dalam km/jam.
     *
     * @return array{0: array, 1: bool} Perjalanan terbaru dan penanda untuk menanyakan kondisi pengirim.
     */
    public function record(User $user, object $share, array $sample, array $circles, array $friends = []): array
    {
        $time = now()->timestamp;
        $point = [(float) $sample['longitude'], (float) $sample['latitude'], $time];
        $trip = json_decode($share->trip ?? 'null', true);
        $speed = isset($sample['speed']) ? round($sample['speed'] * 3.6, 1) : null;
        $accurate = $sample['accuracy'] <= self::MAX_ACCURACY_METERS;
        $gap = $time - ($trip['last'] ?? 0);

        // Putuskan segmen ketika sinyal terputus atau akurasi buruk.
        // Jeda penerimaan GPS tidak boleh menambah durasi diam.
        if (! $trip || $gap > self::MAX_GAP_SECONDS || ! $accurate || ! $trip['reliable']) {
            $trip = $this->newSegment($point);
        }
        $trip['started'] ??= $trip['trail'][0][2];
        $previous = end($trip['trail']);
        $distance = GeoDistance::meters($previous, $point);
        $elapsedSeconds = max(1, $time - $previous[2]);
        // Abaikan pergeseran kecil akibat galat GPS. Lompatan di atas
        // 75 m/s memulai segmen baru tanpa menambahkan jarak semu.
        $moved = $distance >= max(12, $sample['accuracy'] * 1.2);
        if ($moved && $distance / $elapsedSeconds > 75) {
            $trip = $this->newSegment($point);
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
            $speed ??= round($distance / $elapsedSeconds * 3.6, 1);
        } elseif ($accurate && ($speed === null || $speed <= self::SLOW_KMH)) {
            $trip['stationary'] ??= $time;
            if ($time - $trip['stationary'] >= 30) {
                $speed ??= 0;
            }
        } else {
            $trip['stationary'] = null;
        }

        // Jejak untuk peta dibatasi usia dan jumlah titik. Total jarak tetap
        // dihitung dari seluruh segmen, termasuk titik yang sudah dipangkas.
        $recent = array_filter($trip['trail'], fn ($p) => $time - $p[2] <= self::TRAIL_SECONDS);
        $trip['trail'] = array_slice(array_values($recent), -self::MAX_TRAIL_POINTS) ?: [$point];

        // Periksa perlambatan sebelum menimpa waktu sampel sebelumnya.
        [$trip, $prompt] = $this->checkDeceleration($trip, $sample, $speed, $accurate, $time, $gap);
        $trip['started'] ??= $time;
        $trip['sample'] = $sample['captured_at'] ?? 0;
        $trip['speed'] = $accurate ? $speed : null;
        $trip['last'] = $time;
        $trip['reliable'] = $accurate;

        if ($share->notify_stop && $this->shouldNotifyStop($trip, $time)) {
            $targets = ['circles' => $circles, 'friends' => $friends];
            $kilometers = round($trip['distance'] / 1000, 1);
            foreach ($this->people->resolve($user->id, $targets) as $peer) {
                $this->inbox->send(
                    $peer,
                    'journey',
                    'Jeda perjalanan',
                    $user->name.' terpantau diam selama 3 menit setelah menempuh sekitar '.$kilometers.' km.',
                    url: '/map?person='.$user->id,
                );
            }
            $trip['alerted'] = true;
        }

        $this->areas->observe($user, $point, $accurate ? $sample['accuracy'] : null, $share->live_token);

        return [$trip, $prompt];
    }

    private function newSegment(array $point): array
    {
        return [
            'trail' => [$point],
            'distance' => 0,
            'stationary' => null,
            'alerted' => false,
            'fast' => 0,
        ];
    }

    /**
     * Dua sampel cepat diikuti dua sampel lambat dapat memunculkan pertanyaan
     * di perangkat pengirim. Tahap ini tidak mengirim SOS kepada penerima.
     *
     * @return array{0: array, 1: bool}
     */
    private function checkDeceleration(
        array $trip,
        array $sample,
        ?float $speed,
        bool $accurate,
        int $time,
        int $gap,
    ): array {
        // Cek dua jam yang berbeda. Selang GPS memakai milidetik perangkat,
        // sedangkan selang penerimaan server memakai detik. Keduanya harus
        // wajar agar kiriman yang tertunda tidak dianggap pengereman.
        $sampleDeltaMs = ($sample['captured_at'] ?? 0) - ($trip['sample'] ?? 0);
        $reliable = $accurate
            && $sample['accuracy'] <= 20
            && isset($sample['speed'], $sample['captured_at'])
            && $sampleDeltaMs >= 800 && $sampleDeltaMs <= 6000
            && $gap >= 1 && $gap <= 6
            && abs($time * 1000 - $sample['captured_at']) <= 5000;

        $prompt = false;
        if ($reliable && $speed >= self::FAST_KMH) {
            $trip['fast']++;
            $trip['fast_at'] = $time;
            $trip['fast_fix'] = $sample['captured_at'];
            $trip['slow'] = 0;
        } elseif ($reliable && $speed <= self::SLOW_KMH
            && $trip['fast'] >= 2
            && $time - ($trip['fast_at'] ?? 0) <= 9
            && $sample['captured_at'] - ($trip['fast_fix'] ?? 0) <= 9000
        ) {
            $trip['slow'] = ($trip['slow'] ?? 0) + 1;
            if ($trip['slow'] >= 2) {
                $prompt = true;
                $trip['fast'] = 0;
            }
        } else {
            $trip['fast'] = 0;
        }

        return [$trip, $prompt];
    }

    // Satu notifikasi per jeda. Saat bergerak lagi, jarak dihitung dari awal.
    private function shouldNotifyStop(array $trip, int $time): bool
    {
        return ! $trip['alerted']
            && $trip['distance'] >= self::STOP_AFTER_METERS
            && $trip['stationary']
            && $time - $trip['stationary'] >= self::STOP_SECONDS;
    }
}
