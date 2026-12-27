<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CircleBadge;
use App\Services\Inbox;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// PIC Fijar (FR04). routes/web.php menghubungkan tombol dan form Circle ke method di sini.
// Tabel circles menyimpan grup. circle_members menyimpan hubungan akun dengan grup beserta statusnya.
class CircleController extends Controller
{
    // Laravel menyediakan Visibility untuk pemeriksaan akses anggota.
    public function __construct(private Visibility $visibility) {}

    // POST /api/circles. Simpan circle baru dan catat pembuat sebagai anggota accepted.
    public function createCircle(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'description' => 'nullable|string|max:160',
            'accent' => ['nullable', Rule::in(array_keys(CircleBadge::COLORS))],
        ]);
        // Deskripsi boleh kosong. ID pemilik selalu diambil dari akun yang login di Laravel.
        $data['description'] ??= '';
        $ownerId = $request->user()->id;

        // Transaksi memastikan kedua baris tersimpan bersama. insertGetId() mengembalikan ID
        // grup baru yang dipakai sebagai circle_id pada keanggotaan pertama.
        DB::transaction(function () use ($data, $ownerId) {
            $circleId = DB::table('circles')->insertGetId([
                ...$data,
                'owner_id' => $ownerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            // Pemilik langsung berstatus accepted, sehingga bisa membuka daftar dan mengundang.
            DB::table('circle_members')->insert([
                'circle_id' => $circleId,
                'user_id' => $ownerId,
                'state' => 'accepted',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Circle dibuat. Lokasi tetap nonaktif.']);
    }

    public function updateBadge(Request $request, int $circle)
    {
        $group = DB::table('circles')->where(['id' => $circle, 'owner_id' => $request->user()->id]);
        abort_unless($group->exists(), 403, 'Hanya pemilik yang dapat mengubah penanda circle.');
        $data = $request->validate(['accent' => ['nullable', Rule::in(array_keys(CircleBadge::COLORS))]]);
        $group->update(['accent' => $data['accent'] ?? null, 'updated_at' => now()]);

        return response()->json(['message' => 'Penanda circle diperbarui.']);
    }

    // GET /api/circles/{circle}. Hanya anggota accepted boleh membaca daftar anggota aktif.
    public function members(Request $request, int $circle)
    {
        $this->visibility->requireMember($request->user()->id, $circle);

        // Gabungkan status keanggotaan dengan nama dari tabel users. Dialog menerima
        // ID, nama, dan status anggota dengan akun aktif, termasuk undangan yang masih menunggu.
        return DB::table('circle_members as cm')
            ->join('users as u', 'u.id', '=', 'cm.user_id')
            ->where('cm.circle_id', $circle)
            ->whereIn('cm.state', ['accepted', 'invited'])
            ->where(fn ($q) => $q->where('u.id', $request->user()->id)
                ->orWhereIn('u.id', $this->visibility->availableUsers($request->user()->id)->select('id')))
            ->orderBy('cm.state')->orderBy('u.name')
            ->get(['u.id', 'u.name', 'cm.state']);
    }

    // POST /api/circles/{circle}/invite. Pemilik memilih akun lewat email. Status awal invited.
    public function invite(Request $request, int $circle, Inbox $inbox)
    {
        // Parameter $circle berasal dari URL. Cocokkan dengan owner_id dari sesi sebelum mencari email.
        abort_unless(DB::table('circles')->where(['id' => $circle, 'owner_id' => $request->user()->id])->exists(), 403);
        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);
        $invitee = User::where('email', $data['email'])->firstOrFail();
        // Periksa kondisi akun dan blokir dua arah. Keanggotaan yang sudah diterima tetap dipertahankan.
        abort_if($invitee->id === $request->user()->id || $invitee->status !== 'active' || $this->visibility->blocked($invitee->id, $request->user()->id), 422, 'Pengguna tidak dapat diundang.');
        DB::transaction(function () use ($circle, $invitee, $request, $inbox) {
            // Kunci pasangan akun dalam urutan yang sama seperti proses blokir.
            $owner = $request->user()->id;
            $accounts = User::whereKey([$owner, $invitee->id])->orderBy('id')->lockForUpdate()->get();
            abort_unless($accounts->find($invitee->id)?->status === 'active' && ! $this->visibility->blocked($owner, $invitee->id), 422, 'Pengguna tidak dapat diundang.');
            $group = DB::table('circles')->where(['id' => $circle, 'owner_id' => $owner])->lockForUpdate()->first();
            abort_unless($group, 404);
            $this->ensureSpace($circle);
            $key = ['circle_id' => $circle, 'user_id' => $invitee->id];
            $member = DB::table('circle_members')->where($key)->lockForUpdate()->first();
            abort_if($member?->state === 'accepted', 422, 'Pengguna sudah bergabung.');
            abort_if($member?->state === 'invited', 422, 'Undangan sebelumnya masih menunggu jawaban.');
            DB::table('circle_members')->updateOrInsert($key, ['state' => 'invited', 'created_at' => now(), 'updated_at' => now()]);
            $inbox->send($invitee->id, 'circle', 'Undangan Circle', $request->user()->name." mengundangmu ke {$group->name}.", url: $inbox->invitationUrl($circle));
        }, 3);

        return response()->json(['message' => 'Undangan terkirim.']);
    }

    // POST /api/circles/{circle}/respond. Undangan menjadi accepted atau declined berdasarkan pilihan penerima.
    public function respond(Request $request, int $circle, Inbox $inbox)
    {
        $data = $request->validate([
            'accept' => 'required|boolean',
        ]);
        $user = $request->user()->id;
        DB::transaction(function () use ($circle, $user, $data, $inbox) {
            // Baca ulang undangan di dalam transaksi. Hanya satu permintaan bisa mengambil kursi terakhir.
            $group = DB::table('circles')->where('id', $circle)->lockForUpdate()->first();
            abort_unless($group, 404);
            $invitation = DB::table('circle_members')->where(['circle_id' => $circle, 'user_id' => $user, 'state' => 'invited']);
            abort_unless((clone $invitation)->lockForUpdate()->first(), 404);
            if ($data['accept']) {
                abort_unless($this->visibility->availableUsers($user)->where('id', $group->owner_id)->exists(), 404);
                $this->ensureSpace($circle);
            }
            $invitation->update(['state' => $data['accept'] ? 'accepted' : 'declined', 'updated_at' => now()]);
            $inbox->resolveInvitation($user, $circle);
        }, 3);

        return response()->json(['message' => $data['accept'] ? 'Kamu bergabung. Berbagi lokasi tetap nonaktif.' : 'Undangan ditolak.']);
    }

    private function ensureSpace(int $circle): void
    {
        abort_if(DB::table('circle_members')->where(['circle_id' => $circle, 'state' => 'accepted'])->count() >= 10, 422, 'Circle sudah berisi 10 orang. Gunakan komunitas untuk grup yang lebih besar.');
    }

    // POST /api/circles/{circle}/leave. Akhiri keanggotaan dan cabut lokasi pada circle itu.
    public function leave(Request $request, int $circle)
    {
        $this->visibility->requireMember($request->user()->id, $circle);
        // Pemilik tercatat sebagai owner_id. Pengalihan pemilik diperlukan sebelum pemilik bisa keluar.
        abort_if(DB::table('circles')->where(['id' => $circle, 'owner_id' => $request->user()->id])->exists(), 422, 'Pemilik belum dapat keluar. Pengalihan pemilik dikerjakan pada tahap lanjutan.');
        // Cabut keanggotaan dan hapus posisi pada Circle ini dalam transaksi yang sama.
        // Filter kedua ID menjaga data berbagi ke Circle lain selama pengguna masih menjadi anggotanya.
        DB::transaction(function () use ($request, $circle) {
            DB::table('circle_members')->where(['circle_id' => $circle, 'user_id' => $request->user()->id])->update(['state' => 'left', 'updated_at' => now()]);
            DB::table('location_shares')->where(['circle_id' => $circle, 'user_id' => $request->user()->id])->delete();
        });

        return response()->json(['message' => 'Keluar dari circle. Akses dan berbagi lokasi dihentikan.']);
    }
}
