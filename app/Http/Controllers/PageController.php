<?php

namespace App\Http\Controllers;

use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    public function __invoke(Request $request, Visibility $visibility)
    {
        $page = $request->path() === '/' ? 'discover' : $request->path();
        $view = $page === 'discover' ? 'map' : $page;
        $user = $request->user();

        // Dialog buat momen memerlukan daftar circle di setiap halaman pengguna.
        $circles = $user
            ? DB::table('circles as c')
                ->join('circle_members as cm', 'cm.circle_id', '=', 'c.id')
                ->where('cm.user_id', $user->id)
                ->get(['c.*', 'cm.state'])
            : collect();

        $data = compact('page', 'circles');

        // PIC Fijar (FR04): kirim potongan Blade untuk pembaruan daftar tanpa reload.
        if ($view === 'circles' && $request->boolean('fragment')) {
            return view('partials.circle-list', $data);
        }

        if (in_array($view, ['map', 'moments'], true)) {
            $data['moments'] = $visibility->recentMoments($user);
        }

        if ($view === 'chat') {
            $data['friends'] = $user
                ? DB::table('users')->where('status', 'active')->where('id', '!=', $user->id)
                    ->get(['id', 'name', 'bio'])
                    ->filter(fn ($friend) => $visibility->friends($user->id, $friend->id))
                : collect();
        }

        return view('pages.'.$view, $data);
    }
}
