<?php

namespace App\Http\Controllers;

use App\Services\Discovery;
use App\Services\Venues;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC integrasi Fijar: menyiapkan data awal lalu memilih halaman Blade.
// Aksi simpan, kirim, dan hapus ditangani controller fitur pada rute /api.
class PageController extends Controller
{
    // GET / atau /discover. Kedua URL memakai tampilan peta yang sama.
    public function discover(Request $request, Visibility $visibility)
    {
        return view('pages.map', [
            ...$this->layoutData('discover', $request),
            'moments' => $visibility->recentMoments($request->user(), $request->integer('moment')),
        ]);
    }

    // GET /map. Blade menerima momen yang boleh dilihat; posisi live diminta terpisah.
    public function map(Request $request, Visibility $visibility)
    {
        // Tautan Tempat tersimpan membawa ID. Ambil koordinat hanya jika tempat ini milik akun.
        $savedPlace = null;
        if ($request->has('place')) {
            $savedPlace = DB::table('places')
                ->where('user_id', $request->user()->id)
                ->where('id', $request->integer('place'))
                ->first(['name', 'note', 'latitude', 'longitude']);
            abort_unless($savedPlace, 404);
        }

        // Key moments menjadi $moments di map.blade.php. Blade memasukkannya sebagai JSON.
        return view('pages.map', [
            ...$this->layoutData('map', $request),
            'moments' => $visibility->recentMoments($request->user(), $request->integer('moment')),
            'savedPlace' => $savedPlace,
        ]);
    }

    public function search(Request $request, Discovery $discovery)
    {
        $term = mb_substr(trim((string) $request->string('q')), 0, 100);
        $results = $discovery->search($request->user(), $term);

        if ($request->boolean('fragment')) {
            return view('partials.search-results', $results);
        }

        return view('pages.search', [
            ...$this->layoutData('search', $request),
            ...$results,
            'term' => $term,
        ]);
    }

    // GET /moments. Feed dan pin momen di peta memakai aturan audiens yang sama.
    public function moments(Request $request, Visibility $visibility, Discovery $discovery)
    {
        $viewer = $request->user();
        $feed = $request->query('feed');
        $feed = $viewer ? (in_array($feed, ['public', 'friends', 'circle', 'self', 'following', 'saved'], true) ? $feed : 'all') : 'public';

        $author = null;
        if ($request->has('author')) {
            $author = $discovery->people($viewer)->where('id', $request->integer('author'))->first(['id', 'name']);
            abort_unless($author, 404);
        }

        return view('pages.moments', [
            'author' => $author,
            ...$this->layoutData('moments', $request),
            'feed' => $feed,
            'moments' => $visibility->recentMoments($viewer, $request->integer('moment'), $feed, $author?->id),
            'focusMoment' => $request->integer('moment'),
        ]);
    }

    // GET /circles. circles.ts meminta fragment=1 setelah perubahan keanggotaan.
    public function circles(Request $request)
    {
        // Navigasi awal meminta seluruh halaman. Setelah aksi undangan atau keluar,
        // circles.ts cukup mengganti daftar kartu dan pilihan Circle dari partial ini.
        $view = $request->boolean('fragment') ? 'partials.circle-list' : 'pages.circles';

        return view($view, $this->layoutData('circles', $request));
    }

    // GET /chat. Ambil daftar teman untuk Blade; ChatController menangani isi pesannya.
    public function chat(Request $request)
    {
        $viewerId = $request->user()->id;
        $peers = DB::table('friendships')->where('state', 'accepted')
            ->where(fn ($pair) => $pair->where('sender_id', $viewerId)->orWhere('receiver_id', $viewerId))
            ->selectRaw('case when sender_id=? then receiver_id else sender_id end as peer', [$viewerId]);
        $latest = DB::table('messages')->where(fn ($pair) => $pair->where('sender_id', $viewerId)->orWhere('receiver_id', $viewerId))
            ->selectRaw('case when sender_id=? then receiver_id else sender_id end as peer, max(id) as last_id', [$viewerId])->groupBy('peer');
        $friends = DB::table('users as u')->where('u.status', 'active')->whereIn('u.id', $peers)
            ->whereNotIn('u.id', DB::table('blocks')->where('user_id', $viewerId)->select('blocked_id'))
            ->whereNotIn('u.id', DB::table('blocks')->where('blocked_id', $viewerId)->select('user_id'))
            ->leftJoinSub($latest, 'recent', 'recent.peer', '=', 'u.id')->leftJoin('messages as last_msg', 'last_msg.id', '=', 'recent.last_id')
            ->orderByDesc('recent.last_id')->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.avatar_path', 'last_msg.body as preview', 'last_msg.sender_id']);
        $unread = DB::table('user_notifications')->where(['user_id' => $viewerId, 'type' => 'chat'])->whereNull('read_at')
            ->groupBy('url')->selectRaw('url,count(*) as total')->pluck('total', 'url');

        return view('pages.chat', [...$this->layoutData('chat', $request), 'friends' => $friends, 'unread' => $unread]);
    }

    // GET /profile. Blade membaca data akun dari sesi login.
    public function profile(Request $request)
    {
        return view('pages.profile', $this->layoutData('profile', $request));
    }

    // GET /friends. Daftar dan permintaan dimuat oleh friends.ts melalui /api/people.
    public function friends(Request $request)
    {
        return view('pages.friends', $this->layoutData('friends', $request));
    }

    // GET /places. Tempat privat dimuat oleh places.ts melalui /api/places.
    public function places(Request $request)
    {
        return view('pages.places', $this->layoutData('places', $request));
    }

    // $page menentukan menu aktif. $circles mengisi dialog yang dipakai lintas halaman.
    private function layoutData(string $page, Request $request): array
    {
        $viewerId = $request->user()?->id;
        // Ambil status keanggotaan bersama nama Circle. Halaman menampilkan undangan,
        // sedangkan dropdown dialog mengambil bagian yang berstatus accepted.
        $circles = $viewerId
            ? DB::table('circles as c')
                ->join('circle_members as cm', 'cm.circle_id', '=', 'c.id')
                ->where('cm.user_id', $viewerId)
                ->get(['c.*', 'cm.state'])
            : collect();

        $venues = in_array($page, ['discover', 'map', 'moments']) ? Venues::directory($viewerId)->get() : collect();
        $tagOptions = in_array($page, ['discover', 'map', 'moments']) ? $venues
            : ($viewerId ? Venues::published()->get(['v.id', 'v.name', 'v.latitude', 'v.longitude']) : collect());

        $trusted = collect();
        $contacts = collect();
        if ($viewerId) {
            $relations = DB::table('friendships')->where('state', 'accepted')->where(fn ($q) => $q->where('sender_id', $viewerId)->orWhere('receiver_id', $viewerId))
                ->selectRaw('case when sender_id=? then receiver_id else sender_id end as peer', [$viewerId]);
            $available = DB::table('users')->where('status', 'active')->where('id', '!=', $viewerId)
                ->whereNotIn('id', DB::table('blocks')->where('user_id', $viewerId)->select('blocked_id'))
                ->whereNotIn('id', DB::table('blocks')->where('blocked_id', $viewerId)->select('user_id'));
            $trusted = (clone $available)->whereIn('id', $relations)->orderBy('name')->get(['id', 'name', 'avatar_path']);
            if (in_array($page, ['map', 'discover'])) {
                $contacts = $available->whereIn('id', app(Visibility::class)->sharedCircles($viewerId)->select('peer.user_id'))->orderBy('name')->get(['id', 'name', 'avatar_path']);
            }
        } elseif ($page === 'discover') {
            $contacts = DB::table('users')->where(['role' => 'user', 'visibility' => 'public', 'status' => 'active'])->orderBy('name')->limit(14)->get(['id', 'name', 'avatar_path']);
        }
        $suggested = collect();
        if ($viewerId && in_array($page, ['map', 'discover'])) {
            $suggested = app(Discovery::class)->people($request->user())->where('visibility', 'public')->where('id', '!=', $viewerId)
                ->orderBy('name')->limit(12)->get(['id', 'name', 'avatar_path']);
        }

        $communities = $viewerId && in_array($page, ['chat', 'circles']) ? CommunityController::directory($viewerId)->get() : collect();

        return compact('communities', 'page', 'circles', 'venues', 'tagOptions', 'trusted', 'contacts', 'suggested');
    }
}
