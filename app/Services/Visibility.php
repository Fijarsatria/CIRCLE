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

    // Hubungan pertemanan harus accepted dan kedua akun harus bebas dari blokir.
    public function friends(int $user, int $other): bool
    {
        if ($this->blocked($user, $other)) {
            return false;
        }

        // Kurung pada where(fn ...) memastikan status accepted berlaku pada kedua arah undangan.
        return DB::table('friendships')
            ->where('state', 'accepted')
            ->where(fn ($pair) => $pair
                ->where(['sender_id' => $user, 'receiver_id' => $other])
                ->orWhere(fn ($reverse) => $reverse->where(['sender_id' => $other, 'receiver_id' => $user])))
            ->exists();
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

    // Susun query audiens. Feed dan rute foto menambahkan filter masing-masing ke query ini.
    public function moments(?User $viewer): Builder
    {
        // Mulai dari momen berstatus published dengan akun penulis yang masih aktif.
        // Kembalikan Query Builder agar rute foto bisa menambah filter ID sebelum database dibaca.
        $moments = DB::table('moments as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.status', 'published')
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
    public function recentMoments(?User $viewer): Collection
    {
        // Jalankan query setelah batas jumlah, urutan, dan kolom yang dibutuhkan ditentukan.
        return $this->moments($viewer)->orderByDesc('m.created_at')->limit(30)->get([
            'm.id', 'm.user_id', 'm.circle_id', 'm.caption', 'm.audience', 'm.image_path',
            'm.place_name', 'm.latitude', 'm.longitude', 'm.created_at', 'u.name',
        ]);
    }
}
