<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Inbox;
use App\Services\Visibility;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC Abdul (FR03): pencarian, permintaan pertemanan, dan blokir.
class FriendController extends Controller
{
    // Pemeriksaan blokir menggunakan aturan dua arah dari Visibility.
    public function __construct(private Visibility $visibility, private Inbox $inbox) {}

    // GET /api/people. Kembalikan hasil pencarian akun dan permintaan masuk untuk friends.ts.
    public function people(Request $request)
    {
        $id = $request->user()->id;
        $data = $request->validate(['q' => 'sometimes|nullable|string|max:100']);
        $search = trim($data['q'] ?? '');
        $users = User::where(['status' => 'active', 'role' => 'user'])
            ->where('id', '!=', $id)
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->whereNotExists(fn ($blocks) => $blocks->selectRaw('1')->from('blocks')
                ->where(function ($pair) use ($id) {
                    $pair->where(fn ($outgoing) => $outgoing->where('user_id', $id)->whereColumn('blocked_id', 'users.id'))
                        ->orWhere(fn ($incoming) => $incoming->where('blocked_id', $id)->whereColumn('user_id', 'users.id'));
                }))
            ->orderBy('name')->orderBy('id')->limit(30)->get(['id', 'name', 'bio', 'visibility', 'avatar_path']);
        $ids = $users->pluck('id');
        $relations = DB::table('friendships')->whereIn('state', ['pending', 'accepted'])
            ->where(fn ($pair) => $pair->where(fn ($outgoing) => $outgoing->where('sender_id', $id)->whereIn('receiver_id', $ids))
                ->orWhere(fn ($incoming) => $incoming->where('receiver_id', $id)->whereIn('sender_id', $ids)))
            ->get(['sender_id', 'receiver_id', 'state'])
            ->groupBy(fn ($row) => (int) $row->sender_id === $id ? $row->receiver_id : $row->sender_id);
        $requests = DB::table('friendships as f')->join('users as u', 'u.id', '=', 'f.sender_id')
            ->where(['f.receiver_id' => $id, 'f.state' => 'pending', 'u.status' => 'active'])
            ->get(['f.id', 'u.id as user_id', 'u.name'])
            ->filter(fn ($person) => ! $this->visibility->blocked($id, $person->user_id))->values();
        $blocked = DB::table('blocks as b')->join('users as u', 'u.id', '=', 'b.blocked_id')
            ->where('b.user_id', $id)->orderByDesc('b.id')->get(['u.id', 'u.name', 'b.reason']);

        $people = $users->map(function (User $person) use ($id, $relations) {
            $pair = $relations->get($person->id, collect());
            $status = match (true) {
                $pair->contains('state', 'accepted') => 'friends',
                $pair->contains('receiver_id', $id) => 'incoming',
                $pair->isNotEmpty() => 'outgoing',
                default => 'none',
            };

            return [
                'id' => $person->id,
                'name' => $person->name,
                'bio' => $person->bio,
                'relationship' => $status,
                'avatar_url' => $person->avatar_path && ($status === 'friends' || $person->visibility === 'public')
                    ? '/avatar/'.$person->id : null,
            ];
        });

        return ['users' => $people, 'requests' => $requests, 'blocked' => $blocked];
    }

    // POST /api/friends. Periksa pasangan yang sama di dua arah sebelum menyimpan status pending.
    public function friendRequest(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);
        $id = $request->user()->id;
        $other = (int) $data['user_id'];
        abort_if($id === $other, 422);
        DB::transaction(function () use ($id, $other, $request) {
            $target = User::whereKey([$id, $other])->orderBy('id')->lockForUpdate()->get()->find($other);
            abort_unless($target && $target->status === 'active' && $target->role === 'user' && ! $this->visibility->blocked($id, $other), 422, 'Pengguna ini belum dapat ditambahkan.');
            abort_if($this->friendshipPair($id, $other)->whereIn('state', ['pending', 'accepted'])->exists(), 422, 'Permintaan sudah ada atau kalian sudah berteman.');
            $pair = ['sender_id' => $id, 'receiver_id' => $other];
            $createdAt = now();
            DB::table('friendships')->updateOrInsert($pair, ['state' => 'pending', 'created_at' => $createdAt, 'updated_at' => $createdAt]);
            $friendship = DB::table('friendships')->where($pair)->value('id');
            $this->inbox->send($other, 'friend', 'Permintaan pertemanan', $request->user()->name.' ingin berteman denganmu.', url: $this->inbox->friendRequestUrl($friendship));
        }, 3);

        return response()->json(['message' => 'Permintaan pertemanan terkirim.']);
    }

    // POST /api/friends/{friendship}/respond. Hanya penerima permintaan pending yang dapat memutuskan.
    public function friendRespond(Request $request, int $friendship)
    {
        $data = $request->validate([
            'accept' => 'required|boolean',
        ]);
        DB::transaction(function () use ($request, $friendship, $data) {
            $query = DB::table('friendships')->where(['id' => $friendship, 'receiver_id' => $request->user()->id, 'state' => 'pending']);
            $invite = (clone $query)->lockForUpdate()->first();
            abort_unless($invite && ! $this->visibility->blocked($invite->receiver_id, $invite->sender_id), 404, 'Permintaan sudah tidak tersedia.');
            $query->update(['state' => $data['accept'] ? 'accepted' : 'declined', 'updated_at' => now()]);
            $this->inbox->markFriendRequestRead($invite->receiver_id, $invite->id);

            if ($data['accept']) {
                $this->inbox->send($invite->sender_id, 'friend', 'Permintaan diterima', $request->user()->name.' menerima permintaan pertemananmu.', url: '/chat');
            }
        }, 3);

        return response()->json(['message' => 'Permintaan diperbarui.']);
    }

    // POST /api/block/{user}. Simpan siapa yang memblokir dan akun yang diblokir.
    public function block(Request $request, int $user)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:200']);
        $id = $request->user()->id;
        abort_if($user === $id, 422);
        DB::transaction(function () use ($id, $user, $data) {
            $target = User::whereKey([$id, $user])->orderBy('id')->lockForUpdate()->get()->find($user);
            abort_unless($target, 404);
            $key = ['user_id' => $id, 'blocked_id' => $user];
            if (DB::table('blocks')->where($key)->exists()) {
                return;
            }

            DB::table('blocks')->insert([...$key, 'reason' => $data['reason'] ?? null]);
            DB::table('friend_shares')->where(['user_id' => $id, 'friend_id' => $user])
                ->orWhere(fn ($q) => $q->where(['user_id' => $user, 'friend_id' => $id]))->delete();
            // Membuka blokir nanti tidak boleh menghidupkan undangan lama atau badge chat yang tak bisa dibuka.
            foreach ([[$id, $user], [$user, $id]] as [$owner,$peer]) {
                $pending = DB::table('circle_members')->where(['user_id' => $peer, 'state' => 'invited'])
                    ->whereIn('circle_id', DB::table('circles')->where('owner_id', $owner)->select('id'));
                $circles = (clone $pending)->lockForUpdate()->pluck('circle_id');
                $pending->update(['state' => 'declined', 'updated_at' => now()]);
                foreach ($circles as $circle) {
                    $this->inbox->resolveInvitation($peer, $circle);
                }
                DB::table('user_notifications')->where(['user_id' => $owner, 'type' => 'chat', 'url' => '/chat?with='.$peer])
                    ->whereNull('read_at')->update(['read_at' => now()]);
            }
            $relationships = $this->friendshipPair($id, $user)->whereIn('state', ['pending', 'accepted']);
            $pendingRequests = (clone $relationships)->where('state', 'pending')->lockForUpdate()->get(['id', 'receiver_id']);
            $relationships->update(['state' => 'declined', 'updated_at' => now()]);
            foreach ($pendingRequests as $pendingRequest) {
                $this->inbox->markFriendRequestRead($pendingRequest->receiver_id, $pendingRequest->id);
            }
            DB::table('follows')->where(['follower_id' => $id, 'followed_id' => $user])
                ->orWhere(fn ($reverse) => $reverse->where(['follower_id' => $user, 'followed_id' => $id]))->delete();
            $this->inbox->send($id, 'block', 'Pengguna diblokir', "Interaksi dengan {$target->name} dibatasi dua arah.", $data['reason'] ?? null, '/friends#blocked-people', read: true);
        }, 3);

        return response()->json(['message' => 'Pengguna diblokir. Akses momen, chat, dan lokasi dibatasi dua arah.']);
    }

    public function unblock(Request $request, int $user)
    {
        DB::transaction(function () use ($request, $user) {
            $target = User::whereKey($user)->first(['name']);
            $removed = DB::table('blocks')->where(['user_id' => $request->user()->id, 'blocked_id' => $user])->delete();
            if ($removed && $target) {
                $this->inbox->send($request->user()->id, 'block', 'Blokir dibuka', "Blokir yang kamu pasang untuk {$target->name} telah dibuka.", url: '/friends', read: true);
            }
        }, 3);

        return response()->json(['message' => 'Blokir dibuka. Untuk chat lagi, kirim permintaan pertemanan baru.']);
    }

    private function friendshipPair(int $user, int $other): Builder
    {
        return DB::table('friendships')->where(fn ($pair) => $pair
            ->where(['sender_id' => $user, 'receiver_id' => $other])
            ->orWhere(fn ($reverse) => $reverse->where(['sender_id' => $other, 'receiver_id' => $user])));
    }
}
