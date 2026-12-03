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

        if (in_array($view, ['map', 'moments'], true)) {
            $data['moments'] = $visibility->recentMoments($user);
        }

        if (in_array($view, ['map', 'chat'], true)) {
            $data['friends'] = $user
                ? DB::table('users')->where('status', 'active')->where('id', '!=', $user->id)
                    ->get(['id', 'name', 'bio'])
                    ->filter(fn ($friend) => $visibility->friends($user->id, $friend->id))
                : collect();
        }

        if ($view === 'map') {
            $data['active'] = $user && DB::table('location_shares')
                ->where('user_id', $user->id)
                ->where('state', 'active')
                ->where('expires_at', '>', now())
                ->exists();
        }

        return view('pages.'.$view, $data);
    }
}
