<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC Roby (FR10). Melayani permintaan dari resources/ts/features/chat.ts.
class ChatController extends Controller
{
    // Laravel menyediakan Visibility untuk mengecek pertemanan dan pemblokiran.
    public function __construct(private Visibility $visibility) {}

    // GET /api/messages/{user}. $user adalah ID lawan bicara dari URL.
    public function messages(Request $request, int $user)
    {
        // ID pembaca berasal dari sesi. Server mengecek hak akses pada setiap permintaan.
        $viewerId = $request->user()->id;
        $this->requireConversation($viewerId, $user);

        // Satu percakapan memuat pesan yang dikirim dan diterima oleh pasangan ini.
        $messages = DB::table('messages')
            ->where(['sender_id' => $viewerId, 'receiver_id' => $user])
            ->orWhere(fn ($reply) => $reply->where(['sender_id' => $user, 'receiver_id' => $viewerId]))
            ->latest('id')
            ->limit(50)
            ->get();

        // Dari 50 pesan terbaru, tampilkan pesan yang lebih lama di atas panel chat.
        return response()->json($messages->reverse()->values())
            ->header('Cache-Control', 'private, no-store');
    }

    // POST /api/messages/{user}. Simpan pesan baru untuk lawan bicara yang aktif.
    public function sendMessage(Request $request, int $user)
    {
        $senderId = $request->user()->id;
        $this->requireConversation($senderId, $user);

        // Form chat.blade.php mengirim field body. Server memeriksa panjangnya.
        $data = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        // Hubungkan pesan dengan pengirim dari sesi dan penerima dari rute.
        DB::table('messages')->insert([
            'body' => $data['body'],
            'sender_id' => $senderId,
            'receiver_id' => $user,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // chat.ts mengambil percakapan lagi setelah penyimpanan berhasil.
        return response()->json(['message' => 'Pesan terkirim.']);
    }

    private function requireConversation(int $viewer, int $peer): void
    {
        abort_unless($this->visibility->friends($viewer, $peer)
            && User::where(['id' => $peer, 'status' => 'active'])->exists(),
            403, 'Percakapan ini sudah tidak tersedia.');
    }
}
