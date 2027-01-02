<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ChatReceipts;
use App\Services\Inbox;
use App\Services\Visibility;
use App\Services\WithdrawMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
        $messages = $this->thread($viewerId, $user)->latest('id')
            ->limit(50)
            ->get();

        // Dari 50 pesan terbaru, tampilkan pesan yang lebih lama di atas panel chat.
        $messages = $messages->reverse()->values();
        $ids = $messages->pluck('moment_id')->filter();
        $visible = $ids->isEmpty() ? collect() : $this->visibility->moments($request->user())->whereIn('m.id', $ids)->pluck('m.id')->flip();
        $quotes = $messages->pluck('reply_to')->filter();
        $parents = $quotes->isEmpty() ? collect() : $this->thread($viewerId, $user)->whereIn('id', $quotes)->pluck('body', 'id');
        foreach ($messages as $message) {
            $message->image = $message->photo_path ? '/api/messages/'.$user.'/photo/'.$message->id : null;
            $mine = (int) $message->sender_id === $viewerId;
            $message->receipt = $mine && ! $message->withdrawn_at ? match (true) {
                $message->read_at !== null => 'read',
                $message->delivered_at !== null => 'delivered',
                default => 'sent',
            } : null;
            $message->unread = ! $message->withdrawn_at && ! $mine && $message->read_at === null;
            unset($message->notification_id, $message->photo_path, $message->delivered_at, $message->read_at);
            $message->moment_available = $visible->has($message->moment_id);
            $message->quote = $parents->has($message->reply_to) ? mb_substr($parents->get($message->reply_to), 0, 120) : null;
        }
        $result = $includeNoticeIds
            ? ['messages' => $messages, 'unread_notification_ids' => $unreadNoticeIds]
            : $messages;

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function acknowledge(Request $request, ChatReceipts $receipts)
    {
        $data = $request->validate([
            'ids' => 'required|array|list|min:1|max:50',
            'ids.*' => 'required|integer|min:1|distinct',
            'state' => 'required|in:delivered,read',
        ]);
        $receipts->acknowledge($request->user()->id, $data['ids'], $data['state'] === 'read');

        return response()->json(['message' => 'Status pesan diperbarui.']);
    }

    // POST /api/messages/{user}. Simpan pesan baru untuk lawan bicara yang aktif.
    public function sendMessage(Request $request, int $user)
    {
        $senderId = $request->user()->id;
        $senderName = $request->user()->name;
        $this->requireConversation($senderId, $user);

        // Form chat.blade.php mengirim field body. Server memeriksa panjangnya.
        $data = $request->validate([
            'body' => 'nullable|required_without:photo|string|max:2000',
            'photo' => 'sometimes|file|mimes:jpg,jpeg,png,webp|max:5120',
            'moment_id' => 'nullable|integer|prohibits:reply_to',
            'reply_to' => 'nullable|integer',
        ]);
        if (isset($data['reply_to'])) {
            abort_unless($this->thread($senderId, $user)->where('id', $data['reply_to'])->whereNull('withdrawn_at')->exists(), 422, 'Pesan asal tidak tersedia.');
        }
        if (isset($data['moment_id'])) {
            abort_unless($this->visibility->moments($request->user())->where(['m.user_id' => $user, 'm.id' => $data['moment_id']])->exists(),
                422, 'Momen tidak tersedia lagi. Batalkan balasan untuk mengirim sebagai pesan biasa.');
        }

        // Hubungkan pesan dengan pengirim dari sesi dan penerima dari rute.
        $data['body'] ??= '📷 Foto';
        if (isset($data['photo'])) {
            $data['photo_path'] = $data['photo']->store('chat', 'local');
            abort_unless($data['photo_path'], 503);
            unset($data['photo']);
        }
        try {
            DB::transaction(function () use ($data, $senderId, $senderName, $user) {
                $notice = $this->inbox->send($user, 'chat', 'Pesan dari '.$senderName, 'Mengirim pesan baru kepadamu.', url: $this->conversationUrl($senderId));
                DB::table('messages')->insert([
                    'notification_id' => $notice,
                    ...$data,
                    'sender_id' => $senderId,
                    'receiver_id' => $user,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

        } catch (\Throwable $error) {
            if (isset($data['photo_path'])) {
                Storage::disk('local')->delete($data['photo_path']);
            }
            throw $error;
        }

        // chat.ts mengambil percakapan lagi setelah penyimpanan berhasil.
        return response()->json(['message' => 'Pesan terkirim.']);
    }

    public function withdraw(Request $request, int $user, int $message, WithdrawMessage $withdraw)
    {
        $sender = $request->user()->id;
        $this->requireConversation($sender, $user);

        return $withdraw->handle($sender, $message, ['receiver_id' => $user]);
    }

    public function photo(Request $request, int $user, int $message)
    {
        $viewer = $request->user()->id;
        $this->requireConversation($viewer, $user);
        $path = $this->thread($viewer, $user)->where('id', $message)->value('photo_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function thread(int $a, int $b)
    {
        return DB::table('messages')->where(fn ($q) => $q->where(['sender_id' => $a, 'receiver_id' => $b])
            ->orWhere(fn ($reply) => $reply->where(['sender_id' => $b, 'receiver_id' => $a])));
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
