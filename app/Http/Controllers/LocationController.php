<?php

namespace App\Http\Controllers;

use App\Services\Journey;
use App\Services\LivePositions;
use App\Services\LocationSharing;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// PIC Fijar (FR06/FR07): persetujuan, pembaruan posisi, dan akses anggota.
class LocationController extends Controller
{
    public function __construct(
        private Visibility $visibility,
        private LivePositions $positions,
        private LocationSharing $sharing,
        private Journey $journey,
    ) {}

    // POST /api/location/start. Cek circle yang dipilih, lalu buat sesi berbagi untuk akun dari sesi login.
    public function startShare(Request $request)
    {
        // location.ts mengirim mode live. Parameter minutes dipakai oleh alur berbagi berbatas durasi.
        $data = $request->validate([
            'circle_id' => 'required_without_all:circle_ids,friend_ids|prohibits:circle_ids|integer|exists:circles,id',
            'circle_ids' => 'sometimes|array|list|min:1|max:30',
            'circle_ids.*' => 'integer|distinct|exists:circles,id',
            'friend_ids' => 'sometimes|array|list|min:1|max:50',
            'friend_ids.*' => 'integer|distinct|exists:users,id',
            'notify_stop' => 'sometimes|boolean',
            'mode' => ['sometimes', 'prohibits:minutes', Rule::in(['live'])],
            'minutes' => ['required_without:mode', Rule::in([15, 60, 480])],
        ]);
        $token = $this->sharing->start($request->user()->id, $data);

        return response()->json(['message' => 'Sesi berbagi aktif. Menunggu lokasi perangkat.', 'live_token' => $token]);
    }

    // POST /api/location/update. Validasi koordinat dan simpan posisi hanya ke sesi berbagi yang sah.
    public function updateLocation(Request $request)
    {
        // Koordinat dan akurasi berasal dari API geolocation browser. Akurasi dinyatakan dalam meter.
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'required|numeric|min:0|max:100000',
            'speed' => 'nullable|numeric|between:0,90',
            'captured_at' => ['sometimes', 'integer', 'between:'.now()->subSeconds(25)->getTimestampMs().','.now()->addSeconds(6)->getTimestampMs()],
            'live_token' => 'sometimes|uuid',
        ]);
        // Hitung ulang keanggotaan setiap kali posisi dikirim. Query lokasi dibatasi pada
        // akun yang login, sesi aktif, dan Circle yang masih menerima akun tersebut.
        $memberCircles = DB::table('circle_members')
            ->where(['user_id' => $request->user()->id, 'state' => 'accepted'])
            ->select('circle_id');
        $share = DB::table('location_shares')
            ->where(['user_id' => $request->user()->id, 'state' => 'active'])
            ->whereIn('circle_id', $memberCircles);
        // observed_at memakai waktu penerimaan server. Kolom ini dipakai saat memeriksa umur posisi.
        $now = now();
        $position = [
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy' => (int) round($data['accuracy']),
            'observed_at' => $now,
            'updated_at' => $now,
        ];

        if (isset($data['live_token'])) {
            // Token harus cocok dengan sesi yang aktif. Setiap kiriman live memperbarui batas
            // kesegaran, sehingga tab yang kembali aktif dapat melanjutkan selama sesinya masih sah.
            $share->where('live_token', $data['live_token']);
            $position['expires_at'] = $now->copy()->addSeconds(LivePositions::FRESHNESS_SECONDS);
        } else {
            // Sesi berbatas durasi hanya menerima kiriman sebelum waktu akhirnya.
            $share->whereNull('live_token')->where('expires_at', '>', $now);
        }

        return DB::transaction(function () use ($share, $data, $position, $request) {
            $sender = $request->user()->id;
            DB::table('users')->where('id', $sender)->lockForUpdate()->first();
            $direct = DB::table('friend_shares')->where('user_id', $sender)->where('live_token', $data['live_token'] ?? null);
            $receivers = (clone $direct)->whereIn('friend_id', $this->visibility->activeFriendIds($sender))
                ->lockForUpdate()->get();
            $direct->whereIn('friend_id', $receivers->pluck('friend_id'));
            $rows = (clone $share)->lockForUpdate()->get();
            $first = $rows->first() ?? $receivers->first();
            abort_if(! $first, 409, 'Tidak ada sesi berbagi aktif.');
            $prompt = false;
            if (isset($data['live_token'])) {
                $previous = json_decode($first->trip ?? 'null', true);
                if (isset($data['captured_at']) && $data['captured_at'] <= ($previous['sample'] ?? 0)) {
                    return response()->json(['message' => 'Sampel lama diabaikan.', 'check_in' => false]);
                }
                [$trip, $prompt] = $this->journey->record($request->user(), $first, $data, $rows->pluck('circle_id')->all(), $receivers->pluck('friend_id')->all());
                $position['trip'] = json_encode($trip);
            }
            if ($receivers->isNotEmpty()) {
                $direct->update($position);
            }
            $share->update($position);

            return response()->json(['message' => 'Lokasi diperbarui.', 'check_in' => $prompt]);
        }, 3);
    }

    // POST /api/location/stop. Cabut sesi dan kosongkan koordinat agar anggota berhenti melihat pin.
    public function stopShare(Request $request)
    {
        $data = $request->validate(['live_token' => 'sometimes|uuid']);
        $this->sharing->stop($request->user()->id, $data['live_token'] ?? null);

        return response()->json(['message' => 'Berbagi lokasi dihentikan.']);
    }

    // GET /api/locations. Kirim posisi yang masih segar kepada pengirim dan penerima yang berhak.
    public function locations(Request $request)
    {
        return response()->json($this->positions->forViewer($request->user()->id))
            ->header('Cache-Control', 'private, no-store');
    }

    public function stream(Request $request)
    {
        // Jika worker terbatas, klien memperbarui posisi setiap tiga detik tanpa menahan koneksi.
        if (! config('circle.live_stream') || PHP_SAPI === 'cli-server' || config('session.driver') !== 'database') {
            return response()->noContent();
        }

        $id = $request->user()->id;
        $sessionId = $request->session()->getId();
        ini_set('zlib.output_compression', '0');

        return response()->stream(function () use ($id, $sessionId) {
            while (ob_get_level() > 0 && @ob_end_flush()) {
                // Teruskan setiap event tanpa menunggu buffer PHP terisi.
            }

            $previous = null;
            $sessions = DB::connection(config('session.connection'))->table(config('session.table'));
            // Putuskan berkala agar koneksi diperbarui lewat middleware dan tidak menahan worker tanpa batas.
            $deadline = microtime(true) + 16;
            for ($tick = 0; ! connection_aborted() && microtime(true) < $deadline; $tick++) {
                $authorized = (clone $sessions)->where(['id' => $sessionId, 'user_id' => $id])
                    ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
                    ->exists() && DB::table('users')->where(['id' => $id, 'status' => 'active'])->exists();

                if (! $authorized) {
                    echo "event: revoked\ndata: {}\n\n";
                    flush();

                    return;
                }

                $snapshot = $this->positions->forViewer($id)->toJson(JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
                if ($snapshot !== $previous) {
                    echo "data: {$snapshot}\n\n";
                    $previous = $snapshot;
                    flush();
                } elseif ($tick % 4 === 0) {
                    echo "event: heartbeat\ndata: {}\n\n";
                    flush();
                }
                usleep(1_000_000);
            }
        }, headers: ['Content-Type' => 'text/event-stream', 'Cache-Control' => 'private, no-store, no-transform', 'X-Accel-Buffering' => 'no']);
    }
}
