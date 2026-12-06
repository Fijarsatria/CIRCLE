<?php

namespace App\Http\Controllers;

use App\Services\CircleBadge;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// PIC Fijar (FR06/FR07): persetujuan, pembaruan posisi, dan akses anggota.
class LocationController extends Controller
{
    // Posisi live dapat ditampilkan selama 60 detik sejak pembaruan terakhir diterima server.
    private const LIVE_FRESHNESS_SECONDS = 60;

    // Gunakan Visibility yang sama dengan fitur circle untuk aturan akses anggota.
    public function __construct(private Visibility $visibility) {}

    // POST /api/location/start. Cek circle yang dipilih, lalu buat sesi berbagi untuk akun dari sesi login.
    public function startShare(Request $request)
    {
        // location.ts mengirim mode live. Parameter minutes dipakai oleh alur berbagi berbatas durasi.
        $data = $request->validate([
            'circle_id' => 'required|integer|exists:circles,id',
            'mode' => ['sometimes', Rule::in(['live'])],
            'minutes' => ['required_without:mode', Rule::in([15, 60, 480])],
        ]);
        $user = $request->user()->id;
        $this->visibility->requireMember($user, (int) $data['circle_id']);
        // Token UUID menghubungkan pembaruan berikutnya dengan sesi live yang baru dibuat.
        $token = ($data['mode'] ?? null) === 'live' ? (string) Str::uuid() : null;
        DB::table('location_shares')->upsert(
            [[
                'user_id' => $user,
                'circle_id' => $data['circle_id'],
                'state' => 'active',
                'live_token' => $token,
                // Hapus koordinat sesi sebelumnya. Pin baru muncul setelah endpoint update menerima posisi.
                'latitude' => null,
                'longitude' => null,
                'accuracy' => null,
                'observed_at' => null,
                'expires_at' => $token
                    ? now()->addSeconds(self::LIVE_FRESHNESS_SECONDS)
                    : now()->addMinutes((int) $data['minutes']),
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['user_id', 'circle_id'],
            ['state', 'live_token', 'latitude', 'longitude', 'accuracy', 'observed_at', 'expires_at', 'updated_at'],
        );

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
            $position['expires_at'] = $now->copy()->addSeconds(self::LIVE_FRESHNESS_SECONDS);
        } else {
            // Sesi berbatas durasi hanya menerima kiriman sebelum waktu akhirnya.
            $share->whereNull('live_token')->where('expires_at', '>', $now);
        }

        // MySQL dapat melaporkan nol baris saat nilainya sama. exists() membedakan kiriman
        // berulang dari permintaan yang memang tidak menemukan sesi aktif.
        abort_unless($share->update($position) || $share->exists(), 409, 'Tidak ada sesi berbagi aktif.');

        return response()->json(['message' => 'Lokasi diperbarui.']);
    }

    // POST /api/location/stop. Cabut sesi dan kosongkan koordinat agar anggota berhenti melihat pin.
    public function stopShare(Request $request)
    {
        $data = $request->validate(['live_token' => 'sometimes|uuid']);
        $query = DB::table('location_shares')->where('user_id', $request->user()->id);
        // Jika token diberikan, jeda hanya sesi yang cocok. Tanpa token, jeda semua sesi akun ini.
        if (isset($data['live_token'])) {
            $query->where('live_token', $data['live_token']);
        }
        $query->update(['state' => 'paused', 'live_token' => null, 'latitude' => null, 'longitude' => null, 'accuracy' => null, 'observed_at' => null, 'updated_at' => now()]);

        return response()->json(['message' => 'Berbagi lokasi dihentikan.']);
    }

    // GET /api/locations. Kirim posisi yang masih segar hanya ke anggota circle yang sudah diterima.
    public function locations(Request $request)
    {
        return response()->json($this->visiblePositions($request->user()->id))
            ->header('Cache-Control', 'private, no-store');
    }

    public function stream(Request $request)
    {
        // Server bawaan PHP menangani satu permintaan sekaligus. Klien memakai snapshot singkat di sana.
        if (PHP_SAPI === 'cli-server' || config('session.driver') !== 'database') {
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

                $snapshot = $this->visiblePositions($id)->toJson(JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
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

    private function visiblePositions(int $id): Collection
    {
        $now = now();
        // Mulai dari Circle milik pembaca. Undangan berstatus invited belum memberi akses.
        $memberCircles = DB::table('circle_members')
            ->where(['user_id' => $id, 'state' => 'accepted'])
            ->select('circle_id');

        // Setelah menemukan Circle bersama, cek juga status akun dan keanggotaan pengirim.
        // Query hanya mengambil posisi aktif, belum kedaluwarsa, punya koordinat, dan akurasi <= 100 m.
        return DB::table('location_shares as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->join('circles as c', 'c.id', '=', 'l.circle_id')
            ->join('circle_members as cm', fn ($join) => $join
                ->on('cm.circle_id', '=', 'l.circle_id')->on('cm.user_id', '=', 'l.user_id'))
            ->whereIn('l.circle_id', $memberCircles)
            ->where(['cm.state' => 'accepted', 'u.status' => 'active', 'l.state' => 'active'])
            ->where('l.expires_at', '>', $now)
            ->whereNotNull('l.latitude')
            ->where('l.observed_at', '>', $now->copy()->subMinutes(2))
            ->where('l.accuracy', '<=', 100)
            ->whereNotExists(fn ($blocks) => $blocks->selectRaw('1')->from('blocks')
                ->where(fn ($pair) => $pair->where('user_id', $id)->whereColumn('blocked_id', 'l.user_id'))
                ->orWhere(fn ($pair) => $pair->where('blocked_id', $id)->whereColumn('user_id', 'l.user_id')))
            ->orderByDesc('l.observed_at')->orderByDesc('l.id')
            ->get(['l.user_id', 'l.circle_id', 'c.name as circle_name', 'c.accent', 'u.name', 'u.avatar_path', 'l.latitude', 'l.longitude', 'l.accuracy', 'l.observed_at', 'l.expires_at'])
            ->each(function ($position) {
                $position->circle_badge = CircleBadge::make($position->circle_id, $position->circle_name, $position->accent);
                $position->avatar_url = $position->avatar_path ? '/avatar/'.$position->user_id : null;
                unset($position->accent, $position->avatar_path);
            });
    }
}
