<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// PIC Fijar (FR07). Pusatkan aturan akses agar peta, feed, dan URL foto memberi keputusan yang sama.
class Visibility
{
    // Cek apakah salah satu akun pernah memblokir akun lain pada tabel blocks.
    public function blocked(int $user, int $other): bool
    {
        // Kolom user_id adalah pihak yang memblokir. Periksa kedua kemungkinan arah.
        return DB::table('blocks')
            ->where(['user_id' => $user, 'blocked_id' => $other])
            ->orWhere(fn ($pair) => $pair->where(['user_id' => $other, 'blocked_id' => $user]))
            ->exists();
    }

    // Subquery ini dipakai juga saat penerima dipilih dalam jumlah banyak.
    // Satu filter untuk kedua arah pertemanan mencegah perbedaan akses antara chat dan peta.
    public function activeFriendIds(int $viewer): Builder
    {
        $peers = DB::table('friendships')->where('state', 'accepted')
            ->where(fn ($pair) => $pair->where('sender_id', $viewer)->orWhere('receiver_id', $viewer))
            ->selectRaw('case when sender_id = ? then receiver_id else sender_id end', [$viewer]);

        return $this->availableUsers($viewer)->whereIn('id', $peers)->select('id');
    }

    public function availableUsers(int $viewer): Builder
    {
        return DB::table('users')->where('status', 'active')->where('id', '!=', $viewer)
            ->whereNotIn('id', DB::table('blocks')->where('user_id', $viewer)->select('blocked_id'))
            ->whereNotIn('id', DB::table('blocks')->where('blocked_id', $viewer)->select('user_id'));
    }

    public function friends(int $user, int $other): bool
    {
        return $this->activeFriendIds($user)->where('id', $other)->exists();
    }

    // Cek anggota accepted melalui pasangan ID pengguna dan ID circle.
    public function member(int $user, int $circle): bool
    {
        // Satu akun dapat menjadi anggota beberapa Circle. Selalu cocokkan ID pengguna dan ID Circle.
        return DB::table('circle_members')->where(['user_id' => $user, 'circle_id' => $circle, 'state' => 'accepted'])->exists();
    }

    // Akhiri request dengan 403 jika fitur memerlukan keanggotaan yang belum dimiliki.
    public function requireMember(int $user, int $circle): void
    {
        abort_unless($this->member($user, $circle), 403, 'Kamu belum menjadi anggota circle ini.');
    }

    public function sharedCircles(int $viewer): Builder
    {
        return DB::table('circle_members as peer')
            ->join('circle_members as reader', 'reader.circle_id', '=', 'peer.circle_id')
            ->join('circles as c', 'c.id', '=', 'peer.circle_id')
            ->where(['reader.user_id' => $viewer, 'reader.state' => 'accepted', 'peer.state' => 'accepted']);
    }

    public function canSeeAvatar(?User $viewer, User $subject): bool
    {
        if ($subject->status !== 'active') {
            return false;
        }
        if (! $viewer) {
            return $subject->visibility === 'public';
        }
        if ($viewer->id === $subject->id) {
            return true;
        }
        if ($this->blocked($viewer->id, $subject->id)) {
            return false;
        }

        return $subject->visibility === 'public' || $this->friends($viewer->id, $subject->id)
            || $this->sharedCircles($viewer->id)->where('peer.user_id', $subject->id)->exists();
    }

    // Susun query audiens. Feed dan rute foto menambahkan filter masing-masing ke query ini.
    public function moments(?User $viewer): Builder
    {
        // Mulai dari momen berstatus published dengan akun penulis yang masih aktif.
        // Kembalikan Query Builder agar rute foto bisa menambah filter ID sebelum database dibaca.
        $moments = DB::table('moments as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.status', 'published')
            ->where('m.created_at', '>', MomentLifetime::cutoff())
            ->where('u.status', 'active');

        if (! $viewer) {
            // Tampilan publik memerlukan audiens publik sekaligus profil penulis yang publik.
            return $moments->where('m.audience', 'public')->where('u.visibility', 'public');
        }

        $id = $viewer->id;
        // whereNotExists() mengeluarkan momen bila query blocks menemukan relasi dua arah.
        // whereColumn() membandingkan kolom pada tabel, misalnya blocked_id dengan ID penulis momen.
        $moments->whereNotExists(function ($blocks) use ($id) {
            $blocks->selectRaw('1')->from('blocks')
                ->where(fn ($pair) => $pair->where('user_id', $id)->whereColumn('blocked_id', 'm.user_id'))
                ->orWhere(fn ($pair) => $pair->where('blocked_id', $id)->whereColumn('user_id', 'm.user_id'));
        });

        // Pemilik dapat membaca momen sendiri, termasuk audiens self. Untuk momen akun lain,
        // syaratnya bergantung pada audiens yang dipilih penulis.
        return $moments->where(function ($visible) use ($id) {
            $visible->where('m.user_id', $id)
                ->orWhere(fn ($public) => $public->where(['m.audience' => 'public', 'u.visibility' => 'public']))
                ->orWhere(function ($friends) use ($id) {
                    // Cek salah satu arah pertemanan dengan penulis. Status pending belum memberi akses.
                    $friends->where('m.audience', 'friends')->whereExists(function ($accepted) use ($id) {
                        $accepted->selectRaw('1')->from('friendships')->where('state', 'accepted')
                            ->where(fn ($pair) => $pair
                                ->where(fn ($sent) => $sent->where('sender_id', $id)->whereColumn('receiver_id', 'm.user_id'))
                                ->orWhere(fn ($received) => $received->where('receiver_id', $id)->whereColumn('sender_id', 'm.user_id')));
                    });
                })
                ->orWhere(function ($circle) use ($id) {
                    // Cari keanggotaan pembaca pada ID Circle yang menempel pada momen ini.
                    $circle->where('m.audience', 'circle')->whereExists(fn ($members) => $members
                        ->selectRaw('1')->from('circle_members')
                        ->whereColumn('circle_id', 'm.circle_id')
                        ->where(['user_id' => $id, 'state' => 'accepted']));
                });
        });
    }

    // Ambil maksimal 30 momen terbaru untuk feed dan pin momen pada halaman peta.
    // Pisahkan kuota orang dekat agar unggahan publik yang ramai tidak menenggelamkan mereka.
    public function mapMoments(?User $viewer, ?int $focus): Collection
    {
        $pins = $this->recentMoments($viewer, $focus);
        if (! $viewer) {
            return $pins;
        }

        return $this->recentMoments($viewer, null, 'network')
            ->concat($pins)->unique('id')->values();
    }

    public function recentMoments(?User $viewer, ?int $focus = null, ?string $feed = null, ?int $author = null): Collection
    {
        $query = $this->moments($viewer);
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
        $following = $viewer && $feed
            ? DB::table('follows')->where('follower_id', $viewer->id)
            : null;

        if ($feed === 'network' && $viewer) {
            $query->where(fn ($q) => $q->where('m.user_id', $viewer->id)
                ->orWhereIn('m.user_id', $this->activeFriendIds($viewer->id))
                ->orWhereIn('m.user_id', $this->sharedCircles($viewer->id)->select('peer.user_id')));
        } elseif ($feed === 'public') {
            $query->where(['m.audience' => 'public', 'u.visibility' => 'public']);
        } elseif (in_array($feed, ['friends', 'circle', 'self'], true)) {
            $query->where('m.audience', $feed);
        } elseif ($feed === 'following' && $following) {
            $query->whereIn('m.user_id', (clone $following)->select('followed_id'));
        }

        $query->leftJoin('venues as tagged', fn ($join) => $join->on('tagged.id', '=', 'm.venue_id')
            ->on('tagged.owner_id', '=', 'm.user_id')->where('tagged.status', 'published')->where('tagged.is_business', true));
        $query->select([
            'm.id', 'm.user_id', 'm.circle_id', 'm.caption', 'm.audience', 'm.image_path', 'm.media_type',
            'm.venue_id', 'm.place_name', 'm.latitude', 'm.longitude', 'm.created_at', 'u.name', 'u.visibility as author_visibility',
        ])->selectRaw('case when u.avatar_path is null then 0 else 1 end as has_avatar');
        $query->selectRaw('case when tagged.id is null then 0 else 1 end as business_post');
        $query->selectRaw($viewer ? 'case when sm.moment_id is null then 0 else 1 end as is_saved' : '0 as is_saved');
        $rows = (clone $query)->orderByDesc('m.created_at')->orderByDesc('m.id')->limit(30)->get();

        if ($focus && ! $rows->contains('id', $focus)) {
            $focused = $query->where('m.id', $focus)->first();
            if ($focused) {
                $rows->prepend($focused);
            }
        }

        $badges = $viewer && $rows->isNotEmpty()
            ? $this->sharedCircles($viewer->id)->whereIn('peer.user_id', $rows->pluck('user_id')->unique())
                ->orderBy('c.id')->get(['peer.user_id', 'c.id', 'c.name', 'c.accent'])->groupBy('user_id')
            : collect();

        $followed = $following && $rows->isNotEmpty()
            ? $following->whereIn('followed_id', $rows->pluck('user_id')->unique())->pluck('followed_id')->flip()
            : collect();

        $friends = $viewer && $rows->isNotEmpty()
            ? DB::table('friendships')->where('state', 'accepted')
                ->where(fn ($q) => $q->where('sender_id', $viewer->id)->orWhere('receiver_id', $viewer->id))
                ->get(['sender_id', 'receiver_id'])->map(fn ($f) => $f->sender_id === $viewer->id ? $f->receiver_id : $f->sender_id)->flip()
            : collect();

        return $rows->each(function ($moment) use ($badges, $followed, $friends, $viewer) {
            $moment->is_mine = $viewer && (int) $moment->user_id === $viewer->id;
            $moment->posted_at = \Illuminate\Support\Carbon::parse($moment->created_at)->getTimestampMs();
            $moment->expires_at = MomentLifetime::expiresAt($moment->created_at);
            $moment->is_friend = $friends->has($moment->user_id);
            [$moment->audience_label, $moment->audience_icon] = match ($moment->audience) {
                'friends' => ['Teman', 'users-round'], 'circle' => ['Circle', 'orbit'],
                'self' => ['Hanya saya', 'lock-keyhole'], default => ['Publik', 'globe'],
            };
            $moment->media_url = MomentMedia::url($moment);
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
