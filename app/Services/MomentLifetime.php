<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MomentLifetime
{
    public const HOURS = 24;

    public static function cutoff(): Carbon
    {
        return now()->subHours(self::HOURS);
    }

    public static function expiresAt(string $created): int
    {
        return Carbon::parse($created)->addHours(self::HOURS)->getTimestampMs();
    }

    public function forOwner(int $user)
    {
        // Gunakan proyeksi yang sama sebelum dan sesudah pembersihan terjadwal.
        $past = DB::table('moment_history')->where('user_id', $user)
            ->select(['moment_id as id', 'media_type', 'audience', 'created_at'])->selectRaw("'expired' as status");

        return DB::table('moments')->where('user_id', $user)->whereIn('status', ['published', 'expired'])
            ->select(['id', 'media_type', 'audience', 'created_at', 'status'])
            ->unionAll($past)->orderByDesc('created_at')->limit(30)->get()
            ->each(function ($row) {
                $row->active = $row->status === 'published' && Carbon::parse($row->created_at)->gt(self::cutoff());
            });
    }

    public function prune(): void
    {
        // Akses sudah ditutup oleh Visibility tepat pada batas waktu. Tugas ini menghapus berkas
        // dan baris terkait. Jangan hapus aset contoh bersama atau lampiran fitur lain.
        DB::table('moments')->where('status', '!=', 'expired')->where('created_at', '<=', self::cutoff())->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $file = $row->image_path;
                if (preg_match('~^moments/[a-zA-Z0-9_.-]+$~D', $file)
                    && ! DB::table('moments')->where('image_path', $file)->where('id', '!=', $row->id)->exists()
                    && ! Storage::disk('local')->delete($file)) {
                    continue;
                }
                DB::transaction(function () use ($row) {
                    $item = DB::table('moments')->where('id', $row->id)->lockForUpdate()->first();
                    if (! $item) {
                        return;
                    }
                    if ($item->status === 'published') {
                        DB::table('moment_history')->insertOrIgnore([
                            'moment_id' => $item->id, 'user_id' => $item->user_id,
                            'media_type' => $item->media_type, 'audience' => $item->audience,
                            'created_at' => $item->created_at,
                        ]);
                    }
                    DB::table('moments')->where('id', $item->id)->delete();
                });
            }
        });
    }
}
