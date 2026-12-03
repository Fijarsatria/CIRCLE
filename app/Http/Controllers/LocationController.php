<?php

namespace App\Http\Controllers;

use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Sesi berbagi lokasi perangkat dan daftar posisi yang boleh dibaca.
class LocationController extends Controller
{
    public function __construct(private Visibility $visibility) {}

    public function startShare(Request $request)
    {
        $data = $request->validate([
            'circle_id' => 'required|integer|exists:circles,id',
            'minutes' => ['required', Rule::in([15, 60, 480])],
        ]);
        $this->visibility->requireMember($request->user()->id, (int) $data['circle_id']);
        DB::table('location_shares')->updateOrInsert(
            ['user_id' => $request->user()->id, 'circle_id' => $data['circle_id']],
            [
                'state' => 'active',
                'latitude' => null,
                'longitude' => null,
                'accuracy' => null,
                'observed_at' => null,
                'expires_at' => now()->addMinutes((int) $data['minutes']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        return response()->json(['message' => 'Sesi berbagi aktif. Menunggu lokasi perangkat.']);
    }

    public function updateLocation(Request $request)
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'required|numeric|min:0|max:100000',
        ]);
        // Cap waktu server mencegah klien membuat koordinat lama terlihat selalu baru.
        $memberCircles = DB::table('circle_members')
            ->where(['user_id' => $request->user()->id, 'state' => 'accepted'])
            ->select('circle_id');
        $updated = DB::table('location_shares')
            ->where(['user_id' => $request->user()->id, 'state' => 'active'])
            ->whereIn('circle_id', $memberCircles)
            ->where('expires_at', '>', now())
            ->update([
                ...$data,
                'accuracy' => (int) round($data['accuracy']),
                'observed_at' => now(),
                'updated_at' => now(),
            ]);
        abort_unless($updated, 409, 'Tidak ada sesi berbagi aktif.');

        return response()->json(['message' => 'Lokasi diperbarui.']);
    }

    public function stopShare(Request $request)
    {
        DB::table('location_shares')->where('user_id', $request->user()->id)->update(['state' => 'paused', 'latitude' => null, 'longitude' => null, 'observed_at' => null, 'updated_at' => now()]);

        return response()->json(['message' => 'Berbagi lokasi dijeda.']);
    }

    public function locations(Request $request)
    {
        $id = $request->user()->id;
        $memberCircles = DB::table('circle_members')
            ->where(['user_id' => $id, 'state' => 'accepted'])
            ->select('circle_id');

        // Pembaca dan pengirim harus anggota. Hanya posisi baru dan akurat yang ditampilkan.
        $rows = DB::table('location_shares as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->join('circle_members as cm', fn ($join) => $join
                ->on('cm.circle_id', '=', 'l.circle_id')->on('cm.user_id', '=', 'l.user_id'))
            ->whereIn('l.circle_id', $memberCircles)
            ->where(['cm.state' => 'accepted', 'u.status' => 'active', 'l.state' => 'active'])
            ->where('l.expires_at', '>', now())
            ->whereNotNull('l.latitude')
            ->where('l.observed_at', '>', now()->subMinutes(2))
            ->where('l.accuracy', '<=', 100)
            ->get(['l.user_id', 'l.circle_id', 'u.name', 'l.latitude', 'l.longitude', 'l.accuracy', 'l.observed_at', 'l.expires_at'])
            ->filter(fn ($position) => ! $this->visibility->blocked($id, $position->user_id))
            ->values();

        return response()->json($rows)->header('Cache-Control', 'private, no-store');
    }
}
