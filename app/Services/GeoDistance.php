<?php

namespace App\Services;

final class GeoDistance
{
    /** Rumus Haversine. Urutan titik mengikuti MapLibre [bujur, lintang, waktu opsional]. */
    public static function meters(array $from, array $to): float
    {
        [$lngA,$latA] = $from;
        [$lngB,$latB] = $to;
        $latDelta = deg2rad($latB - $latA);
        $lngDelta = deg2rad($lngB - $lngA);
        $h = sin($latDelta / 2) ** 2 + cos(deg2rad($latA)) * cos(deg2rad($latB)) * sin($lngDelta / 2) ** 2;

        return 2 * 6_371_000 * asin(sqrt(min(1, $h)));
    }
}
