<?php

namespace App\Http\Controllers;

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

    // GET /moments. Feed dan pin momen di peta memakai aturan audiens yang sama.
    public function moments(Request $request, Visibility $visibility)
    {
        $viewer = $request->user();
        $feed = $request->query('feed');
        $feed = $viewer ? (in_array($feed, ['public', 'following'], true) ? $feed : 'all') : 'public';

        return view('pages.moments', [
            ...$this->layoutData('moments', $request),
            'feed' => $feed,
            'moments' => $visibility->recentMoments($viewer, $request->integer('moment'), $feed),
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
    public function chat(Request $request, Visibility $visibility)
    {
        $viewerId = $request->user()->id;
        $friends = DB::table('users')
            ->where('status', 'active')
            ->where('id', '!=', $viewerId)
            ->get(['id', 'name', 'bio', 'avatar_path'])
            ->filter(fn ($friend) => $visibility->friends($viewerId, $friend->id));

        return view('pages.chat', [...$this->layoutData('chat', $request), 'friends' => $friends]);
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

        return ['page' => $page, 'circles' => $circles];
    }
}
