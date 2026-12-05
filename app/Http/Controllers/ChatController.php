<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC Roby (FR10): pertukaran pesan antara pengguna yang berteman.
class ChatController extends Controller
{
    public function __construct(private Visibility $visibility) {}

    public function messages(Request $request, int $user)
    {
        abort_unless($this->visibility->friends($request->user()->id, $user), 403, 'Chat hanya untuk teman yang disetujui.');
        $id = $request->user()->id;

        // Ambil 50 pesan terbaru dari kedua arah dan tampilkan mulai dari yang terlama.
        $messages = DB::table('messages')
            ->where(['sender_id' => $id, 'receiver_id' => $user])
            ->orWhere(fn ($reply) => $reply->where(['sender_id' => $user, 'receiver_id' => $id]))
            ->latest('id')->limit(50)->get()->reverse()->values();

        return response()->json($messages)->header('Cache-Control', 'private, no-store');
    }

    public function sendMessage(Request $request, int $user)
    {
        abort_unless(User::where(['id' => $user, 'status' => 'active'])->exists() && $this->visibility->friends($request->user()->id, $user), 403);
        $data = $request->validate([
            'body' => 'required|string|max:2000',
        ]);
        DB::table('messages')->insert([...$data, 'sender_id' => $request->user()->id, 'receiver_id' => $user, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'Pesan terkirim.']);
    }
}
