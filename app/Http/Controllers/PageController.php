<?php

namespace App\Http\Controllers;

use App\Services\Discovery;
use App\Services\GroupDirectory;
use App\Services\MomentFeed;
use App\Services\MomentLifetime;
use App\Services\Venues;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC integrasi Fijar: menyiapkan data awal lalu memilih halaman Blade.
// Aksi simpan, kirim, dan hapus ditangani controller fitur pada rute /api.
class PageController extends Controller
{
    public function __construct(
        private GroupDirectory $groups,
        private Visibility $visibility,
        private MomentFeed $momentFeed,
    ) {}

    // GET / atau /discover. Kedua URL memakai tampilan peta yang sama.
    public function discover(Request $request)
    {
        return view('pages.map', [
            ...$this->layoutData('discover', $request),
            'moments' => $this->momentFeed->forMap($request->user(), $request->integer('moment')),
        ]);
    }

    // GET /map. Blade menerima momen yang boleh dilihat; posisi live diminta terpisah.
    public function map(Request $request)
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
            'moments' => $this->momentFeed->forMap($request->user(), $request->integer('moment')),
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
    public function moments(Request $request, Discovery $discovery)
    {
        $viewer = $request->user();
        $feed = $request->query('feed');
        // 'network' dipakai internal oleh peta dan tidak tersedia sebagai tab.
        $tabs = ['public', 'friends', 'circle', 'self', 'following', 'saved'];
        if (! $viewer) {
            $feed = 'public';
        } elseif (! in_array($feed, $tabs, true)) {
            $feed = 'all';
        }

        $author = null;
        if ($request->has('author')) {
            $author = $discovery->people($viewer)->where('id', $request->integer('author'))->first(['id', 'name']);
            abort_unless($author, 404);
        }

        return view('pages.moments', [
            'author' => $author,
            ...$this->layoutData('moments', $request),
            'feed' => $feed,
            'moments' => $this->momentFeed->recent($viewer, $request->integer('moment'), $feed, $author?->id),
            'focusMoment' => $request->integer('moment'),
        ]);
    }

    // GET /circles. circles.ts meminta fragment=1 setelah perubahan keanggotaan.
    public function circles(Request $request)
    {
        // Navigasi awal meminta seluruh halaman. Setelah aksi undangan atau keluar,
        // circles.ts cukup mengganti daftar kartu dan pilihan Circle dari partial ini.
        $view = $request->boolean('fragment') ? 'partials.circle-list' : 'pages.circles';

        $data = $this->layoutData('circles', $request);
        $user = $request->user()->id;
        // Satu kueri untuk semua kartu. Penerima undangan belum boleh melihat anggota.
        $members = DB::table('circle_members as cm')
            ->join('users as u', 'u.id', '=', 'cm.user_id')
            ->whereIn('cm.circle_id', $data['circles']->where('state', 'accepted')->pluck('id'))
            ->where('cm.state', 'accepted')
            ->where(fn ($q) => $q->where('u.id', $user)
                ->orWhereIn('u.id', $this->visibility->availableUsers($user)->select('id')))
            ->orderBy('u.name')
            ->get(['cm.circle_id', 'u.id', 'u.name', 'u.avatar_path'])
            ->groupBy('circle_id');

        return view($view, [...$data, 'membersByCircle' => $members]);
    }

    // GET /chat. Ambil daftar teman untuk Blade; ChatController menangani isi pesannya.
    public function chat(Request $request)
    {
        $viewerId = $request->user()->id;
        $latest = DB::table('messages')->where(fn ($pair) => $pair->where('sender_id', $viewerId)->orWhere('receiver_id', $viewerId))
            ->selectRaw('case when sender_id=? then receiver_id else sender_id end as peer, max(id) as last_id', [$viewerId])->groupBy('peer');
        $friends = DB::table('users as u')->whereIn('u.id', $this->visibility->activeFriendIds($viewerId))
            ->leftJoinSub($latest, 'recent', 'recent.peer', '=', 'u.id')->leftJoin('messages as last_msg', 'last_msg.id', '=', 'recent.last_id')
            ->orderByDesc('recent.last_id')->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.avatar_path', 'last_msg.body as preview', 'last_msg.sender_id']);
        $unread = DB::table('user_notifications')->where(['user_id' => $viewerId, 'type' => 'chat'])->whereNull('read_at')
            ->groupBy('url')->selectRaw('url,count(*) as total')->pluck('total', 'url');

        return view('pages.chat', [...$this->layoutData('chat', $request), 'friends' => $friends, 'unread' => $unread]);
    }

    public function notifications(Request $request)
    {
        return view('pages.notifications', $this->layoutData('notifications', $request));
    }

    public function settings(Request $request)
    {
        return view('pages.settings', $this->layoutData('settings', $request));
    }

    // GET /profile. Blade membaca data akun dari sesi login.
    public function profile(Request $request)
    {
        return view('pages.profile', [
            ...$this->layoutData('profile', $request),
            'history' => app(MomentLifetime::class)->forOwner($request->user()->id),
        ]);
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
        $circles = $viewerId ? $this->groups->circles($viewerId)->get() : collect();

        // Halaman peta dan feed sudah memiliki direktori lengkap. Halaman
        // lain hanya membutuhkan nama serta koordinat untuk form Momen.
        $isMap = in_array($page, ['map', 'discover'], true);
        $needsDirectory = $isMap || $page === 'moments';
        $venues = $needsDirectory ? Venues::directory($viewerId)->get() : collect();
        $tagOptions = $venues;
        if ($viewerId && ! $needsDirectory) {
            $tagOptions = Venues::published()->get(['v.id', 'v.name', 'v.latitude', 'v.longitude']);
        }

        // $trusted berisi teman, sedangkan $contacts berisi anggota Circle
        // yang dapat dilihat. Seseorang bisa masuk dalam kedua daftar.
        $trusted = collect();
        $contacts = collect();
        if ($viewerId) {
            $trusted = DB::table('users')
                ->whereIn('id', $this->visibility->activeFriendIds($viewerId))
                ->orderBy('name')
                ->get(['id', 'name', 'avatar_path']);

            if ($isMap) {
                $contacts = $this->visibility->availableUsers($viewerId)
                    ->whereIn('id', $this->visibility->sharedCircles($viewerId)->select('peer.user_id'))
                    ->orderBy('name')
                    ->get(['id', 'name', 'avatar_path']);
            }
        }

        $communities = collect();
        $needsRooms = $page === 'chat' || ($page === 'circles' && ! $request->boolean('fragment'));
        if ($viewerId && $needsRooms) {
            $communities = $this->groups->communities($viewerId)
                ->when($page === 'chat', fn ($q) => $q->whereNotNull('mine.joined_at'))->get();
        }

        $suggestions = in_array($page, ['friends', 'circles'])
            ? Venues::directory($viewerId)->limit(4)->get()
            : $venues->take(4);

        return compact('suggestions', 'communities', 'page', 'circles', 'venues', 'tagOptions', 'trusted', 'contacts');
    }
}
