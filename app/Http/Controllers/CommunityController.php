<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommunityController extends Controller
{
    public static function directory(int $user)
    {
        return DB::table('communities as c')
            ->select('c.*')
            ->selectSub(DB::table('community_members')->selectRaw('count(*)')->whereColumn('community_id', 'c.id'), 'members')
            ->leftJoin('community_members as mine', fn ($q) => $q->on('mine.community_id', '=', 'c.id')->where('mine.user_id', $user))
            ->addSelect('mine.joined_at')->orderByDesc('mine.joined_at')->orderBy('c.name');
    }

    public function create(Request $request)
    {
        $details = $request->validate(['name' => 'required|string|max:60|unique:communities,name', 'description' => 'required|string|max:240']);
        $user = $request->user()->id;
        $id = DB::transaction(function () use ($user, $details) {
            $id = DB::table('communities')->insertGetId([...$details, 'owner_id' => $user, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('community_members')->insert(['community_id' => $id, 'user_id' => $user, 'joined_at' => now()]);

            return $id;
        });

        return response()->json(['message' => 'Komunitas dibuat.', 'id' => $id]);
    }

    public function membership(Request $request, int $community)
    {
        $user = $request->user()->id;
        $joining = $request->isMethod('post');
        DB::transaction(function () use ($user, $joining, $community) {
            $group = DB::table('communities')->where('id', $community)->lockForUpdate()->first();
            abort_unless($group, 404);
            $pair = ['community_id' => $community, 'user_id' => $user];
            if ($joining) {
                DB::table('community_members')->insertOrIgnore([...$pair, 'joined_at' => now()]);
            } else {
                abort_if($group->owner_id === $user, 422, 'Pemilik harus tetap menjadi anggota.');
                DB::table('community_members')->where($pair)->delete();
            }
        });

        return response()->json(['message' => $joining ? 'Berhasil bergabung.' : 'Kamu keluar dari komunitas.']);
    }
}
