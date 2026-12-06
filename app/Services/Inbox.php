<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Inbox
{
    public function send(int $userId, string $type, string $title, string $message, ?string $reason = null, ?string $url = null): void
    {
        DB::table('user_notifications')->insert([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reason' => $reason,
            'url' => $url,
            'created_at' => now(),
        ]);
    }
}
