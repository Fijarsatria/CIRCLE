<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC Abdul (FR03): pencarian, permintaan pertemanan, dan blokir.
class FriendController extends Controller
{
    // Pemeriksaan blokir menggunakan aturan dua arah dari Visibility.
    public function __construct(private Visibility $visibility) {}

    // GET /api/people. Kembalikan hasil pencarian akun dan permintaan masuk untuk friends.ts.
    public function people(Request $request)
    {
        $id = $request->user()->id;
        $search = trim((string) $request->query('q', ''));
        $users = User::where(['status' => 'active', 'role' => 'user'])
            ->where('id', '!=', $id)
            ->when($search, fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->limit(30)->get(['id', 'name', 'bio'])
            ->filter(fn ($person) => ! $this->visibility->blocked($id, $person->id))->values();
        $requests = DB::table('friendships as f')->join('users as u', 'u.id', '=', 'f.sender_id')->where(['f.receiver_id' => $id, 'f.state' => 'pending'])->get(['f.id', 'u.name']);

        return ['users' => $users, 'requests' => $requests];
    }

    // POST /api/friends. Periksa pasangan yang sama di dua arah sebelum menyimpan status pending.
    public function friendRequest(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);
        $id = $request->user()->id;
        $other = (int) $data['user_id'];
        abort_if($id === $other || $this->visibility->blocked($id, $other), 422);
        $existing = DB::table('friendships')->whereIn('state', ['pending', 'accepted'])
            ->where(fn ($pair) => $pair
                ->where(['sender_id' => $id, 'receiver_id' => $other])
                ->orWhere(fn ($reverse) => $reverse->where(['sender_id' => $other, 'receiver_id' => $id])))
            ->exists();
        abort_if($existing, 422, 'Permintaan sudah ada atau kalian sudah berteman.');
        DB::table('friendships')->updateOrInsert(['sender_id' => $id, 'receiver_id' => $other], ['state' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'Permintaan pertemanan terkirim.']);
    }

    // POST /api/friends/{friendship}/respond. Hanya penerima permintaan pending yang dapat memutuskan.
    public function friendRespond(Request $request, int $friendship)
    {
        $data = $request->validate([
            'accept' => 'required|boolean',
        ]);
        $updated = DB::table('friendships')
            ->where(['id' => $friendship, 'receiver_id' => $request->user()->id, 'state' => 'pending'])
            ->update(['state' => $data['accept'] ? 'accepted' : 'declined', 'updated_at' => now()]);
        abort_unless($updated, 404);

        return response()->json(['message' => 'Permintaan diperbarui.']);
    }

    // POST /api/block/{user}. Simpan siapa yang memblokir dan akun yang diblokir.
    public function block(Request $request, int $user)
    {
        abort_if($user === $request->user()->id, 422);
        abort_unless(User::whereKey($user)->exists(), 404);
        DB::table('blocks')->updateOrInsert(['user_id' => $request->user()->id, 'blocked_id' => $user], []);

        return response()->json(['message' => 'Pengguna diblokir. Akses momen, chat, dan lokasi dibatasi dua arah.']);
    }
}
