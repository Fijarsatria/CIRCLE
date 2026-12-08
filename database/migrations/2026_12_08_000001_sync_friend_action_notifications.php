<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('user_notifications')->where('type', 'block')->whereNull('read_at')
            ->update(['read_at' => DB::raw('created_at')]);

        DB::table('user_notifications')->where(['type' => 'friend', 'url' => '/friends#friend-requests'])
            ->whereNull('read_at')
            ->chunkById(200, function ($notices): void {
                foreach ($notices as $notice) {
                    $this->syncRequest($notice);
                }
            });
    }

    private function syncRequest(object $notice): void
    {
        $relationships = DB::table('friendships')->where('receiver_id', $notice->user_id);
        $sameTime = Carbon::parse($notice->created_at)->subSeconds(2);
        $candidates = (clone $relationships)->join('users', 'users.id', '=', 'friendships.sender_id')
            ->whereBetween('friendships.created_at', [$sameTime, $notice->created_at])
            ->get(['friendships.id', 'friendships.state', 'friendships.updated_at', 'users.name'])
            ->filter(fn ($row) => $row->name.' ingin berteman denganmu.' === $notice->message);

        $notification = DB::table('user_notifications')->where('id', $notice->id)->whereNull('read_at');
        if ($candidates->count() === 1) {
            $request = $candidates->first();
            $notification->update([
                'url' => '/friends?request='.$request->id.'#friend-requests',
                'read_at' => $request->state === 'pending' ? null : ($request->updated_at ?? $notice->created_at),
            ]);
        } elseif (! (clone $relationships)->where('state', 'pending')->exists()) {
            $notification->update(['read_at' => $notice->created_at]);
        }
    }

    public function down(): void
    {
        // Status dibaca yang sudah tersimpan tetap dipertahankan.
    }
};
