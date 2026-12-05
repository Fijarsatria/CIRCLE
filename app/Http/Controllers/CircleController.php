<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC Fijar (FR04): circle, undangan, dan perubahan keanggotaan.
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
        ]);
        $data['description'] ??= '';
        $ownerId = $request->user()->id;

        // Circle dan keanggotaan pemilik harus berhasil disimpan bersama.
        DB::transaction(function () use ($data, $ownerId) {
            $circleId = DB::table('circles')->insertGetId([
                ...$data,
                'owner_id' => $ownerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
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

    // GET /api/circles/{circle}. Hanya anggota accepted boleh membaca daftar anggota aktif.
    public function members(Request $request, int $circle)
    {
        $this->visibility->requireMember($request->user()->id, $circle);

        return DB::table('circle_members as cm')
            ->join('users as u', 'u.id', '=', 'cm.user_id')
            ->where('cm.circle_id', $circle)
            ->where('u.status', 'active')
            ->get(['u.id', 'u.name', 'cm.state']);
    }

    // POST /api/circles/{circle}/invite. Pemilik memilih akun lewat email. Status awal invited.
    public function invite(Request $request, int $circle)
    {
        abort_unless(DB::table('circles')->where(['id' => $circle, 'owner_id' => $request->user()->id])->exists(), 403);
        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);
        $invitee = User::where('email', $data['email'])->firstOrFail();
        abort_if($invitee->id === $request->user()->id || $invitee->status !== 'active' || $this->visibility->blocked($invitee->id, $request->user()->id), 422, 'Pengguna tidak dapat diundang.');
        abort_if(DB::table('circle_members')->where(['circle_id' => $circle, 'user_id' => $invitee->id, 'state' => 'accepted'])->exists(), 422, 'Pengguna sudah bergabung.');
        DB::table('circle_members')->updateOrInsert(['circle_id' => $circle, 'user_id' => $invitee->id], ['state' => 'invited', 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'Undangan terkirim.']);
    }

    // POST /api/circles/{circle}/respond. Undangan menjadi accepted atau declined berdasarkan pilihan penerima.
    public function respond(Request $request, int $circle)
    {
        $data = $request->validate([
            'accept' => 'required|boolean',
        ]);
        // Hanya penerima undangan yang masih berstatus invited yang bisa merespons.
        $updated = DB::table('circle_members')
            ->where(['circle_id' => $circle, 'user_id' => $request->user()->id, 'state' => 'invited'])
            ->update(['state' => $data['accept'] ? 'accepted' : 'declined', 'updated_at' => now()]);
        abort_unless($updated, 404);

        return response()->json(['message' => $data['accept'] ? 'Kamu bergabung. Berbagi lokasi tetap nonaktif.' : 'Undangan ditolak.']);
    }

    // POST /api/circles/{circle}/leave. Akhiri keanggotaan dan cabut lokasi pada circle itu.
    public function leave(Request $request, int $circle)
    {
        $this->visibility->requireMember($request->user()->id, $circle);
        abort_if(DB::table('circles')->where(['id' => $circle, 'owner_id' => $request->user()->id])->exists(), 422, 'Pemilik belum dapat keluar. Pengalihan pemilik dikerjakan pada tahap lanjutan.');
        DB::transaction(function () use ($request, $circle) {
            DB::table('circle_members')->where(['circle_id' => $circle, 'user_id' => $request->user()->id])->update(['state' => 'left', 'updated_at' => now()]);
            DB::table('location_shares')->where(['circle_id' => $circle, 'user_id' => $request->user()->id])->delete();
        });

        return response()->json(['message' => 'Keluar dari circle. Akses dan berbagi lokasi dihentikan.']);
    }
}
