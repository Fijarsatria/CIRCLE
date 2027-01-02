<?php

namespace App\Http\Controllers;

use App\Services\Visibility;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RoomController extends Controller
{
    public function __construct(private Visibility $visibility) {}

    // routes/web.php membatasi awalan ke c (Circle) atau g (komunitas).
    // ID yang sama bisa ada di dua tabel, jadi gunakan nama kolom beserta ID.
    private function room(int $viewer, string $room): array
    {
        $id = (int) substr($room, 1);
        if ($room[0] === 'c') {
            $this->visibility->requireMember($viewer, $id);

            return ['circle_id' => $id];
        }
        $key = ['community_id' => $id];
        abort_unless(DB::table('community_members')->where($key)->where('user_id', $viewer)->exists(), 403);

        return $key;
    }

    // Pesan, kutipan, dan unduhan foto harus mematuhi blokir dua arah.
    private function visible(int $viewer, array $room): Builder
    {
        return DB::table('room_messages as m')->where($room)
            ->join('users as u', 'u.id', '=', 'm.sender_id')->where('u.status', 'active')
            ->whereNotIn('sender_id', DB::table('blocks')->where('user_id', $viewer)->select('blocked_id'))
            ->whereNotIn('sender_id', DB::table('blocks')->where('blocked_id', $viewer)->select('user_id'));
    }

    public function read(Request $request, string $room)
    {
        $user = $request->user()->id;
        $thread = $this->visible($user, $this->room($user, $room));
        // Ambil 75 pesan terbaru, lalu urutkan dari lama ke baru di layar.
        // Salin query agar kutipan yang lebih lama tetap bisa ditemukan.
        $messages = (clone $thread)
            ->latest('m.id')
            ->limit(75)
            ->get(['m.*', 'u.name as sender_name'])
            ->reverse()
            ->values();
        $quotes = $thread
            ->whereIn('m.id', $messages->pluck('reply_to')->filter())
            ->pluck('m.body', 'm.id');
        foreach ($messages as $row) {
            $row->image = $row->photo_path ? "/api/rooms/$room/photo/$row->id" : null;
            $row->quote = $quotes->has($row->reply_to) ? mb_substr($quotes[$row->reply_to], 0, 120) : null;
            unset($row->photo_path);
        }

        return response()->json(['messages' => $messages, 'unread_notification_ids' => []])->header('Cache-Control', 'private, no-store');
    }

    public function send(Request $request, string $room)
    {
        $user = $request->user()->id;
        $key = $this->room($user, $room);
        $data = $request->validate([
            'body' => 'nullable|required_without:photo|string|max:2000',
            'reply_to' => 'nullable|integer',
            'photo' => 'sometimes|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        if (isset($data['reply_to'])) {
            abort_unless($this->visible($user, $key)->where('m.id', $data['reply_to'])->exists(), 422, 'Balasan tidak tersedia di ruang ini.');
        }
        $photo = $request->file('photo')?->store('rooms', 'local');
        abort_if($photo === false, 503);
        try {
            DB::table('room_messages')->insert([
                ...$key,
                'sender_id' => $user,
                'body' => $data['body'] ?? 'Foto',
                'reply_to' => $data['reply_to'] ?? null,
                'photo_path' => $photo,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            if ($photo) {
                Storage::disk('local')->delete($photo);
            }
            throw $e;
        }

        return response()->json(['message' => 'Pesan terkirim.']);
    }

    public function photo(Request $request, string $room, int $message)
    {
        $user = $request->user()->id;
        // Tautan foto bisa masih tersimpan setelah anggota keluar dari ruang.
        // Periksa ulang izin saat file diminta, meski pesan pernah terbaca.
        $path = $this->visible($user, $this->room($user, $room))
            ->where('m.id', $message)
            ->value('m.photo_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
