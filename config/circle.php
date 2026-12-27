<?php

return [
    'live_stream' => env('CIRCLE_LIVE_STREAM', true),
    'ors_key' => env('ORS_API_KEY'),
    'basemap_key' => env('MAPID_BASEMAP_KEY_PERAMBAN'),
    'photo_limit_kb' => 5 * 1024,
    'video_limit_kb' => 30 * 1024,
    'avatar_limit_kb' => 4 * 1024,
];
