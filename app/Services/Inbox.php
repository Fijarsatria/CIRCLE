<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Inbox
{
    public function send(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $reason = null,
        ?string $url = null,
        bool $read = false,
    ): int {
        $createdAt = now();
        $id = DB::table('user_notifications')->insertGetId([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reason' => $reason,
            'url' => $url,
            'created_at' => $createdAt,
            'read_at' => $read ? $createdAt : null,
        ]);
        // Kirim hanya setelah transaksi berhasil. Koneksi perangkat tidak menunda balasan HTTP.
        if (! $read && config('circle.push.privateKey')) {
            DB::afterCommit(function () use ($userId, $id, $type) {
                app()->terminating(fn () => app(DevicePush::class)->deliver($userId, $id, $type));
            });
        }

        return $id;
    }

    public function invitationUrl(int $circle): string
    {
        return '/circles#circle-'.$circle;
    }

    public function resolveInvitation(int $user, int $circle): void
    {
        $notices = DB::table('user_notifications')->where(['user_id' => $user, 'type' => 'circle'])->whereNull('read_at');
        (clone $notices)->where('url', $this->invitationUrl($circle))->update(['read_at' => now()]);

        // Notifikasi versi lama tidak memiliki ID Circle. Jangan tutup jika masih ada undangan lain.
        if (! DB::table('circle_members')->where(['user_id' => $user, 'state' => 'invited'])->exists()) {
            $notices->where('url', '/circles')->update(['read_at' => now()]);
        }
    }

    public function friendRequestUrl(int $friendship): string
    {
        return '/friends?request='.$friendship.'#friend-requests';
    }

    public function markFriendRequestRead(int $receiver, int $friendship): void
    {
        $unread = DB::table('user_notifications')
            ->where(['user_id' => $receiver, 'type' => 'friend'])
            ->whereNull('read_at');

        (clone $unread)->where('url', $this->friendRequestUrl($friendship))
            ->update(['read_at' => now()]);

        // Tautan lama tidak memuat ID. Tutup sisanya ketika semua permintaan sudah ditangani.
        if (! DB::table('friendships')->where(['receiver_id' => $receiver, 'state' => 'pending'])->exists()) {
            $unread->where('url', '/friends#friend-requests')->update(['read_at' => now()]);
        }
    }
}
