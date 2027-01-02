<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class WithdrawMessage
{
    // Controller memeriksa keanggotaan. Kunci percakapan selalu berasal dari rute.
    public function handle(int $sender, int $id, array $conversation): JsonResponse
    {
        $direct = isset($conversation['receiver_id']);
        $table = $direct ? 'messages' : 'room_messages';
        DB::transaction(function () use ($sender, $id, $table, $direct, $conversation) {
            $query = DB::table($table)->where($conversation)->where(['id' => $id, 'sender_id' => $sender]);
            $message = (clone $query)->lockForUpdate()->first();
            abort_unless($message, 404, 'Pesan tidak tersedia.');
            if ($message->withdrawn_at) {
                return;
            }

            // Pertahankan ID agar balasan lama tetap terhubung tanpa menampilkan isi semula.
            $changes = [
                'body' => 'Pesan ditarik',
                'photo_path' => null,
                'reply_to' => null,
                'withdrawn_at' => now(),
                'updated_at' => now(),
            ];
            if ($direct) {
                $changes['moment_id'] = null;
                $changes['notification_id'] = null;
                if ($message->notification_id) {
                    DB::table('user_notifications')->where([
                        'id' => $message->notification_id,
                        'user_id' => $message->receiver_id,
                        'type' => 'chat',
                    ])->delete();
                }
            }
            $query->update($changes);
            if ($message->photo_path) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($message->photo_path));
            }
        }, 3);

        return response()->json(['message' => 'Pesan ditarik untuk semua orang.']);
    }
}
