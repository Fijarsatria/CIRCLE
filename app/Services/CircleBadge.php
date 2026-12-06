<?php

namespace App\Services;

class CircleBadge
{
    public const COLORS = [
        'violet' => ['Ungu', '#6944ce'],
        'teal' => ['Toska', '#0a786a'],
        'rose' => ['Mawar', '#b12c60'],
        'blue' => ['Biru', '#2363b4'],
        'amber' => ['Jingga', '#9b5215'],
        'sage' => ['Hijau', '#477139'],
        'indigo' => ['Nila', '#51499c'],
        'coral' => ['Koral', '#ab4040'],
    ];

    public static function make(int $id, string $name, ?string $accent): array
    {
        $keys = array_keys(self::COLORS);
        if (! isset(self::COLORS[$accent])) {
            $accent = $keys[($id - 1) % count($keys)];
        }

        $words = preg_split('/\s+/u', trim($name), 2);
        $initials = count($words) === 2
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($name, 0, 2);

        return [
            'id' => $id,
            'name' => $name,
            'initials' => mb_strtoupper($initials),
            'accent' => $accent,
            'color' => self::COLORS[$accent][1],
        ];
    }
}
