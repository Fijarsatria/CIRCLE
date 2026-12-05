<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// PIC Azizah (FR12): titik temu privat dan kontrol kepemilikan.
class PlaceController extends Controller
{
    // GET /api/places. Ambil daftar tempat milik akun yang sedang login dari MySQL.
    public function places(Request $request)
    {
        return DB::table('places')->where('user_id', $request->user()->id)->latest('id')->get();
    }

    // POST /api/places. Validasi nama dan koordinat lalu isi user_id dari sesi login.
    public function savePlace(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'note' => 'nullable|string|max:160',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
        $data['note'] ??= '';
        DB::table('places')->insert([...$data, 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'Tempat disimpan untukmu.']);
    }

    // DELETE /api/places/{place}. Hapus hanya bila ID tempat dan ID pemilik cocok.
    public function deletePlace(Request $request, int $place)
    {
        abort_unless(DB::table('places')->where(['id' => $place, 'user_id' => $request->user()->id])->delete(), 404);

        return response()->json(['message' => 'Tempat dihapus.']);
    }
}
