<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Inbox;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC Roby (FR10). Melayani permintaan dari resources/ts/features/chat.ts.
class ChatController extends Controller
{
    // Laravel menyediakan Visibility untuk mengecek pertemanan dan pemblokiran.
    public function __construct(private Visibility $visibility, private Inbox $inbox) {}

    // GET /api/messages/{user}. $user adalah ID lawan bicara dari URL.
    public function messages(Request $request, int $user)
    {
        // ID pembaca berasal dari sesi. Server mengecek hak akses pada setiap permintaan.
        $viewerId = $request->user()->id;
        $this->requireConversation($viewerId, $user);

        $includeNoticeIds = $request->boolean('with_notification_ids');
        // Ambil ID sebelum pesan supaya pesan yang datang belakangan tetap belum dibaca.
        $unreadNoticeIds = $includeNoticeIds
            ? DB::table('user_notifications')->where([
                'user_id' => $viewerId,
                'type' => 'chat',
                'url' => $this->conversationUrl($user),
            ])->whereNull('read_at')->orderByDesc('id')->limit(100)->pluck('id')
            : null;

        // Satu percakapan memuat pesan yang dikirim dan diterima oleh pasangan ini.
        $messages = DB::table('messages')
            ->where(['sender_id' => $viewerId, 'receiver_id' => $user])
            ->orWhere(fn ($reply) => $reply->where(['sender_id' => $user, 'receiver_id' => $viewerId]))
            ->latest('id')
            ->limit(50)
            ->get();

        // Dari 50 pesan terbaru, tampilkan pesan yang lebih lama di atas panel chat.
        $messages = $messages->reverse()->values();
        $result = $includeNoticeIds
            ? ['messages' => $messages, 'unread_notification_ids' => $unreadNoticeIds]
            : $messages;

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    // POST /api/messages/{user}. Simpan pesan baru untuk lawan bicara yang aktif.
    public function sendMessage(Request $request, int $user)
    {
        $senderId = $request->user()->id;
        $senderName = $request->user()->name;
        $this->requireConversation($senderId, $user);

        // Form chat.blade.php mengirim field body. Server memeriksa panjangnya.
        $data = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        // Hubungkan pesan dengan pengirim dari sesi dan penerima dari rute.
        DB::transaction(function () use ($data, $senderId, $senderName, $user) {
            DB::table('messages')->insert([
                'body' => $data['body'],
                'sender_id' => $senderId,
                'receiver_id' => $user,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->inbox->send($user, 'chat', 'Pesan dari '.$senderName, 'Mengirim pesan baru kepadamu.', url: $this->conversationUrl($senderId));
        });

        // chat.ts mengambil percakapan lagi setelah penyimpanan berhasil.
        return response()->json(['message' => 'Pesan terkirim.']);
    }

    private function conversationUrl(int $peer): string
    {
        return '/chat?with='.$peer;
    }

    private function requireConversation(int $viewer, int $peer): void
    {
        abort_unless($this->visibility->friends($viewer, $peer)
            && User::where(['id' => $peer, 'status' => 'active'])->exists(),
            403, 'Percakapan ini sudah tidak tersedia.');
    }
}
