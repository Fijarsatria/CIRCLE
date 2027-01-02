<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan data yang sama untuk halaman Momen, API dan pin peta.
 * Visibility menentukan izin baca sebelum filter, paginasi, atau label diterapkan.
 */
final class MomentFeed
{
    private const LIMIT = 30;

    public function __construct(private Visibility $visibility) {}

    /**
     * Dua daftar punya kuota sendiri agar unggahan publik tidak menenggelamkan
     * orang terdekat. Urutan setelah digabung juga menentukan prioritas ikon.
     */
    public function forMap(?User $viewer, ?int $focus): Collection
    {
        $pins = $this->recent($viewer, $focus);
        if (! $viewer) {
            return $pins;
        }

        return $this->recent($viewer, feed: 'network')
            ->concat($pins)
            ->unique('id')
            ->values();
    }

    public function recent(
        ?User $viewer,
        ?int $focus = null,
        ?string $feed = null,
        ?int $author = null,
    ): Collection {
        $query = $this->visibility->moments($viewer);
        $following = $viewer && $feed
            ? DB::table('follows')->where('follower_id', $viewer->id)
            : null;

        $this->filter($query, $viewer, $feed, $author, $following);
        $this->selectCardFields($query, $viewer);
        $rows = $this->loadPage($query, $focus);

        return $this->decorate($rows, $viewer, $following);
    }

    /** Filter tab hanya mempersempit hasil yang sudah lolos izin baca. */
    private function filter(
        Builder $query,
        ?User $viewer,
        ?string $feed,
        ?int $author,
        ?Builder $following,
    ): void {
        if ($author) {
            $query->where('m.user_id', $author);
        }
        // Bookmark menyimpan referensi saja. Hak baca tetap diperiksa saat dibuka.
        if ($viewer) {
            $query->leftJoin('saved_moments as sm', fn ($join) => $join
                ->on('sm.moment_id', '=', 'm.id')->where('sm.user_id', $viewer->id));
            if ($feed === 'saved') {
                $query->whereNotNull('sm.moment_id')->orderByDesc('sm.created_at');
            }
        }

        if ($feed === 'network' && $viewer) {
            $query->where(fn ($q) => $q->where('m.user_id', $viewer->id)
                ->orWhereIn('m.user_id', $this->visibility->activeFriendIds($viewer->id))
                ->orWhereIn('m.user_id', $this->visibility->sharedCircles($viewer->id)->select('peer.user_id')));
        } elseif ($feed === 'public') {
            $query->where(['m.audience' => 'public', 'u.visibility' => 'public']);
        } elseif (in_array($feed, ['friends', 'circle', 'self'], true)) {
            $query->where('m.audience', $feed);
        } elseif ($feed === 'following' && $following) {
            $query->whereIn('m.user_id', (clone $following)->select('followed_id'));
        }
    }

    // Label usaha berlaku hanya bila penulis mengelola tempat yang ditandai.
    private function selectCardFields(Builder $query, ?User $viewer): void
    {
        $query->leftJoin('venues as tagged', fn ($join) => $join->on('tagged.id', '=', 'm.venue_id')
            ->on('tagged.owner_id', '=', 'm.user_id')->where('tagged.status', 'published')->where('tagged.is_business', true));
        $query->select([
            'm.id', 'm.user_id', 'm.circle_id', 'm.caption', 'm.audience', 'm.image_path', 'm.media_type',
            'm.venue_id', 'm.place_name', 'm.latitude', 'm.longitude', 'm.created_at', 'u.name', 'u.visibility as author_visibility',
        ])->selectRaw('case when u.avatar_path is null then 0 else 1 end as has_avatar');
        $query->selectRaw('case when tagged.id is null then 0 else 1 end as business_post');
        $query->selectRaw($viewer ? 'case when sm.moment_id is null then 0 else 1 end as is_saved' : '0 as is_saved');
    }

    private function loadPage(Builder $query, ?int $focus): Collection
    {
        // ID sebagai pengurut kedua menjaga urutan stabil ketika dua Momen dibuat pada detik yang sama.
        $rows = (clone $query)
            ->orderByDesc('m.created_at')
            ->orderByDesc('m.id')
            ->limit(self::LIMIT)
            ->get();

        // Tautan langsung bisa menunjuk Momen di luar 30 teratas. Gunakan
        // query yang sama supaya tautan tidak melewati filter atau izin.
        if ($focus && ! $rows->contains('id', $focus)) {
            $focused = $query->where('m.id', $focus)->first();
            if ($focused) {
                $rows->prepend($focused);
            }
        }

        return $rows;
    }

    /** Ambil relasi sekaligus per halaman agar tidak ada query per kartu. */
    private function decorate(Collection $rows, ?User $viewer, ?Builder $following): Collection
    {
        if ($rows->isEmpty()) {
            return $rows;
        }

        $authors = $rows->pluck('user_id')->unique();
        $badges = $viewer
            ? $this->visibility->sharedCircles($viewer->id)->whereIn('peer.user_id', $authors)
                ->orderBy('c.id')->get(['peer.user_id', 'c.id', 'c.name', 'c.accent'])->groupBy('user_id')
            : collect();

        $followed = $following
            ? $following->whereIn('followed_id', $authors)->pluck('followed_id')->flip()
            : collect();

        $friends = $viewer
            ? DB::table('friendships')->where('state', 'accepted')
                ->where(fn ($q) => $q->where('sender_id', $viewer->id)->orWhere('receiver_id', $viewer->id))
                ->get(['sender_id', 'receiver_id'])
                ->map(fn ($f) => $f->sender_id === $viewer->id ? $f->receiver_id : $f->sender_id)
                ->flip()
            : collect();

        return $rows->each(function ($moment) use ($badges, $followed, $friends, $viewer) {
            // Label “Anda” menunjukkan pemilik. Audiens tetap diperlukan untuk filter dan privasi.
            $moment->is_mine = $viewer && (int) $moment->user_id === $viewer->id;
            $moment->posted_at = Carbon::parse($moment->created_at)->getTimestampMs();
            $moment->expires_at = MomentLifetime::expiresAt($moment->created_at);
            $moment->is_friend = $friends->has($moment->user_id);
            [$moment->audience_label, $moment->audience_icon] = match ($moment->audience) {
                'friends' => ['Teman', 'users-round'],
                'circle' => ['Circle', 'orbit'],
                'self' => ['Hanya saya', 'lock-keyhole'],
                default => ['Publik', 'globe'],
            };
            $moment->media_url = MomentMedia::url($moment);
            // Klien menerima URL media, tanpa jalur berkas privat di server.
            unset($moment->image_path);
            $moment->is_following = $followed->has($moment->user_id);
            $groups = $badges->get($moment->user_id);
            $group = $moment->circle_id ? $groups?->firstWhere('id', $moment->circle_id)
                : ($viewer?->id !== $moment->user_id ? $groups?->first() : null);
            $moment->circle_badge = $group ? CircleBadge::make($group->id, $group->name, $group->accent) : null;
            $moment->is_public = $moment->audience === 'public' && $moment->author_visibility === 'public';
            unset($moment->author_visibility);
        });
    }
}
