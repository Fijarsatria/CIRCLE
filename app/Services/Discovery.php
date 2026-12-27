<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Discovery
{
    public function __construct(private Visibility $visibility) {}

    // Hasil pencarian orang mengikuti akses profil, sedangkan lokasi hanya
    // berasal dari momen yang dapat dibaca atau tempat milik pembaca.
    public function people(?User $viewer): Builder
    {
        $users = DB::table('users')->where(['status' => 'active', 'role' => 'user']);
        if (! $viewer) {
            return $users->where('visibility', 'public');
        }

        $id = $viewer->id;

        return $users->whereNotIn('id', DB::table('blocks')->where('user_id', $id)->select('blocked_id'))
            ->whereNotIn('id', DB::table('blocks')->where('blocked_id', $id)->select('user_id'))
            ->where(fn ($allowed) => $allowed->where('visibility', 'public')->orWhere('id', $id)
                ->orWhereIn('id', $this->visibility->sharedCircles($id)->select('peer.user_id'))
                ->orWhereIn('id', DB::table('friendships')->where(['state' => 'accepted', 'receiver_id' => $id])->select('sender_id'))
                ->orWhereIn('id', DB::table('friendships')->where(['state' => 'accepted', 'sender_id' => $id])->select('receiver_id')));
    }

    public function search(?User $viewer, string $term): array
    {
        $pattern = '%'.$term.'%';
        $visible = $this->visibility->moments($viewer);
        $people = $this->people($viewer)->where('name', 'like', $pattern)
            ->orderBy('name')->limit(12)->get(['id', 'name', 'avatar_path']);
        $moments = (clone $visible)->where(fn ($match) => $match
            ->where('m.caption', 'like', $pattern)->orWhere('u.name', 'like', $pattern)
            ->orWhere('m.place_name', 'like', $pattern))
            ->orderByDesc('m.id')->limit(18)
            ->get(['m.id', 'm.caption', 'm.place_name', 'm.media_type', 'm.image_path', 'm.created_at', 'u.name'])
            ->each(function ($moment) {
                $moment->expires_at = Carbon::parse($moment->created_at)->addHour()->getTimestampMs();
                $moment->media_url = MomentMedia::url($moment);
                unset($moment->image_path);
            });
        $pins = $visible->whereNotNull('m.latitude')->whereNotNull('m.longitude')
            ->where('m.place_name', 'like', $pattern)->where('m.place_name', '!=', '')
            ->groupBy('m.place_name')->orderByDesc('id')->limit(12)
            ->get(['m.place_name as name', DB::raw('max(m.id) as id'), DB::raw('max(m.created_at) as created_at')])
            ->each(function ($pin) {
                $pin->expires_at = Carbon::parse($pin->created_at)->addHour()->getTimestampMs();
            });
        $places = $viewer ? DB::table('places')->where('user_id', $viewer->id)
            ->where('name', 'like', $pattern)->latest('id')->limit(12)->get(['name', 'id']) : collect();

        $venues = Venues::directory($viewer?->id)->where(fn ($q) => $q->where('v.name', 'like', $pattern)
            ->orWhere('v.category', 'like', $pattern)->orWhere('v.address', 'like', $pattern))->limit(18)->get();

        return compact('venues', 'people', 'moments', 'pins', 'places');
    }
}
