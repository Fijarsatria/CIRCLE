<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

final class MomentTag
{
    // Simpan nama dan koordinat hasil Photon dalam tiket terautentikasi.
    // Lokasi GPS pengguna hanya diperiksa saat menerbitkan Momen.
    public static function issue(array $hit, int $owner): string
    {
        return Crypt::encryptString(json_encode([
            'user' => $owner,
            'expires' => now()->addHour()->timestamp,
            'name' => mb_substr($hit['name'], 0, 80),
            'point' => $hit['point'],
        ], JSON_THROW_ON_ERROR));
    }

    public static function resolve(string $token, int $owner, float $longitude, float $latitude): array
    {
        try {
            $tag = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            $tag = null;
        }

        if (($tag['user'] ?? null) !== $owner || ($tag['expires'] ?? 0) <= now()->timestamp) {
            throw ValidationException::withMessages(['map_tag' => 'Pilih ulang lokasi dari hasil pencarian.']);
        }
        if (GeoDistance::meters([$longitude, $latitude], $tag['point']) > Venues::RANGE) {
            throw ValidationException::withMessages(['map_tag' => 'Pilih tempat dalam radius '.Venues::RANGE.' m atau gunakan posisi sekarang.']);
        }

        return ['place_name' => $tag['name'], 'longitude' => $tag['point'][0], 'latitude' => $tag['point'][1]];
    }
}
