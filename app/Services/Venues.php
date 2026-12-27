<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Venues
{
    public const CATEGORIES = ['Kuliner', 'Jajanan', 'Kopi & minuman', 'Wisata', 'Hiburan', 'Seni & budaya', 'Belanja', 'Olahraga', 'Taman', 'Jasa', 'Kerajinan', 'Lainnya'];

    public const RANGE = 150;

    public static function published(): Builder
    {
        return DB::table('venues as v')->where('v.status', 'published')
            ->where(fn ($q) => $q->whereNull('v.owner_id')->orWhereIn('v.owner_id', DB::table('users')->where('status', 'active')->select('id')));
    }

    // Daftar, jumlah bintang, dan foto harus mengikuti filter akun yang sama.
    public static function reviews(?int $viewer): Builder
    {
        return DB::table('venue_ratings as r')->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('u.status', 'active')
            ->when($viewer, fn ($q) => $q
                ->whereNotIn('r.user_id', DB::table('blocks')->where('user_id', $viewer)->select('blocked_id'))
                ->whereNotIn('r.user_id', DB::table('blocks')->where('blocked_id', $viewer)->select('user_id')));
    }

    public static function directory(?int $user): Builder
    {
        $ratings = self::reviews($user)->groupBy('r.venue_id')
            ->selectRaw('r.venue_id, count(*) as votes, round(avg(r.stars),1) as score, max(case when r.user_id = ? then r.stars end) as mine', [$user ?? 0]);

        return self::published()->leftJoinSub($ratings, 'scores', 'scores.venue_id', '=', 'v.id')
            ->select('v.id', 'v.name', 'v.address', 'v.category', 'v.is_business', 'v.latitude', 'v.longitude', 'v.photo_url', 'v.source_url', 'v.credit_url', 'scores.votes', 'scores.score', 'scores.mine')
            ->selectRaw('case when v.owner_id = ? then 1 else 0 end as is_owner', [$user ?? 0])
            ->orderByDesc('scores.score')->orderBy('v.id');
    }

    public static function positionRules(): array
    {
        return [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'required|numeric|between:0,100',
            'located_at' => ['required', 'integer', 'between:'.now()->subMinutes(2)->getTimestampMs().','.now()->addSeconds(15)->getTimestampMs()],
        ];
    }

    // Posisi browser adalah bukti kedekatan terbatas, bukan verifikasi identitas usaha.
    public static function nearby(int $id, float $latitude, float $longitude): object
    {
        $venue = self::published()->where('v.id', $id)->first();
        if (! $venue || GeoDistance::meters([$longitude, $latitude], [$venue->longitude, $venue->latitude]) > self::RANGE) {
            throw ValidationException::withMessages(['venue_id' => 'Pilih tempat dalam radius '.self::RANGE.' m atau gunakan posisi sekarang.']);
        }

        return $venue;
    }
}
