<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowController extends Controller
{
    public function store(Request $request, User $user, Visibility $visibility)
    {
        $viewer = $request->user()->id;
        abort_if($viewer === $user->id, 404, 'Akun publik tidak tersedia.');

        DB::transaction(function () use ($viewer, $user, $visibility) {
            // Gunakan urutan kunci yang sama dengan perubahan blokir.
            $target = User::whereKey([$viewer, $user->id])->orderBy('id')->lockForUpdate()->get()->find($user->id);
            abort_unless($target?->status === 'active' && $target->visibility === 'public'
                && ! $visibility->blocked($viewer, $user->id), 404, 'Akun publik tidak tersedia.');

            DB::table('follows')->insertOrIgnore(['follower_id' => $viewer, 'followed_id' => $user->id]);
        }, 3);

        return response()->json(['following' => true, 'message' => 'Kamu mengikuti '.$user->name.'.']);
    }

    public function destroy(Request $request, User $user)
    {
        DB::table('follows')->where(['follower_id' => $request->user()->id, 'followed_id' => $user->id])->delete();

        return response()->json(['following' => false, 'message' => 'Kamu berhenti mengikuti '.$user->name.'.']);
    }
}
