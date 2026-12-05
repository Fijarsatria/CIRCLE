<?php

namespace App\Http\Controllers;

use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// PIC Fijar (FR06/FR07): persetujuan, pembaruan posisi, dan akses anggota.
class LocationController extends Controller
{
    private const LIVE_FRESHNESS_SECONDS = 60;

    // Gunakan Visibility yang sama dengan fitur circle untuk aturan akses anggota.
    public function __construct(private Visibility $visibility) {}

    // POST /api/location/start. Cek circle yang dipilih, lalu buat sesi berbagi untuk akun dari sesi login.
    public function startShare(Request $request)
    {
        $data = $request->validate([
            'circle_id' => 'required|integer|exists:circles,id',
            'mode' => ['sometimes', Rule::in(['live'])],
            'minutes' => ['required_without:mode', Rule::in([15, 60, 480])],
        ]);
        $user = $request->user()->id;
        $this->visibility->requireMember($user, (int) $data['circle_id']);
        $token = ($data['mode'] ?? null) === 'live' ? (string) Str::uuid() : null;
        DB::table('location_shares')->updateOrInsert(
            ['user_id' => $user, 'circle_id' => $data['circle_id']],
            [
                'state' => 'active',
                'live_token' => $token,
                'latitude' => null,
                'longitude' => null,
                'accuracy' => null,
                'observed_at' => null,
                'expires_at' => $token
                    ? now()->addSeconds(self::LIVE_FRESHNESS_SECONDS)
                    : now()->addMinutes((int) $data['minutes']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        return response()->json(['message' => 'Sesi berbagi aktif. Menunggu lokasi perangkat.', 'live_token' => $token]);
    }

    // POST /api/location/update. Validasi koordinat dan simpan posisi hanya ke sesi berbagi yang sah.
    public function updateLocation(Request $request)
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'required|numeric|min:0|max:100000',
            'live_token' => 'sometimes|uuid',
        ]);
        // Cap waktu server mencegah klien membuat koordinat lama terlihat selalu baru.
        $memberCircles = DB::table('circle_members')
            ->where(['user_id' => $request->user()->id, 'state' => 'accepted'])
            ->select('circle_id');
        $share = DB::table('location_shares')
            ->where(['user_id' => $request->user()->id, 'state' => 'active'])
            ->whereIn('circle_id', $memberCircles);
        $now = now();
        $position = [
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy' => (int) round($data['accuracy']),
            'observed_at' => $now,
            'updated_at' => $now,
        ];

        if (isset($data['live_token'])) {
            // Tidak ada durasi sesi tetap. Posisi tersembunyi jika pembaruan berhenti.
            // Tab yang sama dapat melanjutkan setelah terlihat lagi selama belum dihentikan.
            $share->where('live_token', $data['live_token']);
            $position['expires_at'] = $now->copy()->addSeconds(self::LIVE_FRESHNESS_SECONDS);
        } else {
            $share->whereNull('live_token')->where('expires_at', '>', $now);
        }

        // MySQL melaporkan nol baris bila permintaan berulang menghasilkan nilai yang sama.
        abort_unless($share->update($position) || $share->exists(), 409, 'Tidak ada sesi berbagi aktif.');

        return response()->json(['message' => 'Lokasi diperbarui.']);
    }

    // POST /api/location/stop. Cabut sesi dan kosongkan koordinat agar anggota berhenti melihat pin.
    public function stopShare(Request $request)
    {
        $data = $request->validate(['live_token' => 'sometimes|uuid']);
        $query = DB::table('location_shares')->where('user_id', $request->user()->id);
        if (isset($data['live_token'])) {
            $query->where('live_token', $data['live_token']);
        }
        $query->update(['state' => 'paused', 'live_token' => null, 'latitude' => null, 'longitude' => null, 'observed_at' => null, 'updated_at' => now()]);

        return response()->json(['message' => 'Berbagi lokasi dijeda.']);
    }

    // GET /api/locations. Kirim posisi yang masih segar hanya ke anggota circle yang sudah diterima.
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
