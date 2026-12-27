<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Daftar yang dipakai halaman Circle, pilihan penerima, dan daftar ruang chat. */
class GroupDirectory
{
    public function __construct(private Visibility $visibility) {}

    public function circles(int $user): Builder
    {
        // Status left dan declined tetap disimpan untuk riwayat, tanpa muncul sebagai undangan.
        // Anggota lama tetap punya akses grup walau memblokir salah satu anggota.
        return DB::table('circles as c')
            ->join('circle_members as cm', 'cm.circle_id', '=', 'c.id')
            ->where('cm.user_id', $user)
            ->where(fn ($states) => $states->where('cm.state', 'accepted')
                ->orWhere(fn ($pending) => $pending->where('cm.state', 'invited')
                    ->whereIn('c.owner_id', $this->visibility->availableUsers($user)->select('id'))))
            ->select(['c.*', 'cm.state'])->orderByDesc('cm.state')->orderBy('c.name');
    }

    public function communities(int $user): Builder
    {
        // LEFT JOIN mempertahankan komunitas yang belum diikuti untuk halaman penemuan.
        return DB::table('communities as c')
            ->select('c.*')
            ->selectSub(DB::table('community_members as members')
                ->join('users as u', 'u.id', '=', 'members.user_id')
                ->where('u.status', 'active')->whereColumn('members.community_id', 'c.id')->selectRaw('count(*)'), 'members')
            ->leftJoin('community_members as mine', fn ($q) => $q->on('mine.community_id', '=', 'c.id')->where('mine.user_id', $user))
            ->addSelect('mine.joined_at')->orderByDesc('mine.joined_at')->orderBy('c.name');
    }
}
