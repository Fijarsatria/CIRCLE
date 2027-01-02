<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ChatReceipts
{
    public function __construct(private Visibility $visibility) {}

    public function pendingDeliveryIds(int $recipient): Collection
    {
        return $this->inbox($recipient)->whereNull('delivered_at')->orderBy('id')->limit(50)->pluck('id');
    }

    public function acknowledge(int $recipient, array $ids, bool $read): void
    {
        // Hanya penerima yang boleh mengubah centang. Pertemanan dan blokir
        // diperiksa kembali walaupun daftar pesan sudah pernah dimuat.
        $messages = $this->inbox($recipient)->whereIn('id', $ids);
        $now = now();

        DB::transaction(function () use ($messages, $read, $now) {
            (clone $messages)->whereNull('delivered_at')->update(['delivered_at' => $now]);
            if ($read) {
                $messages->whereNull('read_at')->update(['read_at' => $now]);
            }
        }, 3);
    }

    private function inbox(int $recipient): Builder
    {
        return DB::table('messages')->where('receiver_id', $recipient)->whereNull('withdrawn_at')
            ->whereIn('sender_id', $this->visibility->activeFriendIds($recipient));
    }
}
