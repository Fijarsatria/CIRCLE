<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Satu sumber data untuk permintaan berkala dan aliran SSE di halaman peta. */
class LivePositions
{
    public const FRESHNESS_SECONDS = 60;

    public function __construct(private Visibility $visibility) {}

    public function forViewer(int $id): Collection
    {
        $now = now();
        $memberCircles = DB::table('circle_members')
            ->where(['user_id' => $id, 'state' => 'accepted'])
            ->select('circle_id');

        // Penerima langsung dan pengirim sendiri boleh melihat pin selama tetap berteman.
        // Filter di SQL agar jumlah query tidak bertambah untuk setiap teman.
        $friends = $this->visibility->activeFriendIds($id);
        $personal = DB::table('friend_shares as l')->join('users as u', 'u.id', '=', 'l.user_id')
            ->where(fn ($pair) => $pair
                ->where(fn ($sent) => $sent->where('l.user_id', $id)->whereIn('l.friend_id', $friends))
                ->orWhere(fn ($received) => $received->where('l.friend_id', $id)->whereIn('l.user_id', $friends)))
            ->where('u.status', 'active')->where('l.expires_at', '>', $now)
            ->where('l.observed_at', '>', $now->copy()->subSeconds(self::FRESHNESS_SECONDS))
            ->where('l.accuracy', '<=', 100)->whereNotNull('l.latitude')->whereNotNull('l.longitude')
            ->get(['l.live_token', 'l.trip', 'l.user_id', 'u.name', 'u.avatar_path', 'l.latitude', 'l.longitude', 'l.accuracy', 'l.observed_at', 'l.expires_at'])
            ->unique('user_id')->each(function ($row) {
                $row->circle_name = 'Teman pilihan';
                $row->circle_id = null;
            });

        // Periksa keanggotaan kedua pihak. Blokir tetap berlaku meski keduanya ada di Circle yang sama.
        $circles = DB::table('location_shares as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->join('circles as c', 'c.id', '=', 'l.circle_id')
            ->join('circle_members as cm', fn ($join) => $join
                ->on('cm.circle_id', '=', 'l.circle_id')->on('cm.user_id', '=', 'l.user_id'))
            ->whereIn('l.circle_id', $memberCircles)
            ->where(['cm.state' => 'accepted', 'u.status' => 'active', 'l.state' => 'active'])
            ->where('l.expires_at', '>', $now)
            ->whereNotNull('l.latitude')
            ->where('l.observed_at', '>', $now->copy()->subMinutes(2))
            ->where('l.accuracy', '<=', 100)
            ->whereNotExists(fn ($blocks) => $blocks->selectRaw('1')->from('blocks')
                ->where(fn ($pair) => $pair->where('user_id', $id)->whereColumn('blocked_id', 'l.user_id'))
                ->orWhere(fn ($pair) => $pair->where('blocked_id', $id)->whereColumn('user_id', 'l.user_id')))
            ->orderByDesc('l.observed_at')->orderByDesc('l.id')
            ->get(['l.live_token', 'l.trip', 'l.user_id', 'l.circle_id', 'c.name as circle_name', 'c.accent', 'u.name', 'u.avatar_path', 'l.latitude', 'l.longitude', 'l.accuracy', 'l.observed_at', 'l.expires_at']);

        // Pertahankan setiap badge Circle. Hindari pin tambahan jika teman juga dipilih langsung.
        $groupTokens = $circles->pluck('live_token')->filter()->flip();

        return $circles->concat($personal->reject(fn ($row) => $groupTokens->has($row->live_token)))
            ->sortByDesc('observed_at')->values()
            ->each(function ($position) {
                $trip = json_decode($position->trip ?? 'null', true);
                unset($position->trip, $position->live_token);
                $position->speed = $trip['speed'] ?? null;
                $position->trail = $trip['trail'] ?? [];
                $position->distance = $trip['session_meters'] ?? $trip['distance'] ?? 0;
                // Rata-rata sesi GPS termasuk waktu berhenti.
                $position->duration_seconds = max(0, ($trip['last'] ?? 0) - ($trip['started'] ?? $trip['last'] ?? 0));
                $position->average_speed = $position->duration_seconds > 0
                    ? round(3.6 * $position->distance / $position->duration_seconds, 1)
                    : null;
                $position->stationary = $trip['stationary'] ?? null;
                $position->circle_badge = ! $position->circle_id ? null : CircleBadge::make($position->circle_id, $position->circle_name, $position->accent);
                $position->avatar_url = $position->avatar_path ? '/avatar/'.$position->user_id : null;
                unset($position->accent, $position->avatar_path);
            });
    }
}
