<?php

namespace App\Http\Controllers;

use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SavedMomentController extends Controller
{
    public function store(Request $request, int $moment, Visibility $visibility)
    {
        abort_unless($visibility->moments($request->user())->where('m.id', $moment)->exists(), 404);

        DB::table('saved_moments')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'moment_id' => $moment,
            'created_at' => now(),
        ]);

        return response()->json(['message' => 'Momen ditambahkan ke Tersimpan.']);
    }

    public function destroy(Request $request, int $moment)
    {
        DB::table('saved_moments')->where([
            'user_id' => $request->user()->id,
            'moment_id' => $moment,
        ])->delete();

        return response()->json(['message' => 'Momen dihapus dari Tersimpan.']);
    }
}
