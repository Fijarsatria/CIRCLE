<?php

// Satu pasangan kunci per instalasi. Kunci server tetap di luar direktori public.
$path = env('CIRCLE_PUSH_FILE', storage_path('app/private/circle-vapid.json'));
$keys = is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];

return [
    'push_file' => $path,
    'push' => [
        'subject' => env('APP_URL'),
        'publicKey' => env('CIRCLE_PUSH_PUBLIC', $keys['publicKey'] ?? null),
        'privateKey' => env('CIRCLE_PUSH_PRIVATE', $keys['privateKey'] ?? null),
    ],
    'live_stream' => env('CIRCLE_LIVE_STREAM', true),
    'ors_key' => env('ORS_API_KEY'),
    'basemap_key' => env('MAPID_BASEMAP_KEY_PERAMBAN'),
    'photo_limit_kb' => 5 * 1024,
    'video_limit_kb' => 30 * 1024,
    'avatar_limit_kb' => 4 * 1024,
];
