<?php

namespace App\Http\Controllers;

use App\Services\CircleBadge;
use App\Services\Journey;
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
            'circle_id' => 'required_without_all:circle_ids,friend_ids|integer|exists:circles,id',
            'circle_ids' => 'sometimes|array|min:1|max:30',
            'circle_ids.*' => 'integer|distinct|exists:circles,id',
            'friend_ids' => 'sometimes|array|min:1|max:50',
            'friend_ids.*' => 'integer|distinct|exists:users,id',
            'notify_stop' => 'sometimes|boolean',
            'mode' => ['sometimes', Rule::in(['live'])],
            'minutes' => ['required_without:mode', Rule::in([15, 60, 480])],
        ]);
        $user = $request->user()->id;
        $ids = $data['circle_ids'] ?? (isset($data['circle_id']) ? [$data['circle_id']] : []);
        $friends = $data['friend_ids'] ?? [];
        abort_if($friends && ($data['mode'] ?? null) !== 'live', 422, 'Pilih mode live untuk berbagi ke teman.');
        foreach ($ids as $id) {
            $this->visibility->requireMember($user, (int) $id);
        }
        // Token UUID menghubungkan pembaruan berikutnya dengan sesi live yang baru dibuat.
        $token = ($data['mode'] ?? null) === 'live' ? (string) Str::uuid() : null;
        DB::transaction(function () use ($ids, $user, $token, $data, $friends) {
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            foreach ($friends as $friend) {
                abort_unless($user != (int) $friend && $this->visibility->friends($user, (int) $friend)
                    && DB::table('users')->where(['id' => $friend, 'status' => 'active'])->exists(), 403, 'Teman tidak tersedia.');
            }
            if ((isset($data['circle_ids']) || $friends) && $token) {
                DB::table('friend_shares')->where('user_id', $user)->delete();
                foreach ($friends as $friend) {
                    DB::table('friend_shares')->insert(['user_id' => $user, 'friend_id' => $friend, 'live_token' => $token,
                        'notify_stop' => $data['notify_stop'] ?? false, 'expires_at' => now()->addSeconds(self::LIVE_FRESHNESS_SECONDS), 'created_at' => now(), 'updated_at' => now()]);
                }
                DB::table('location_shares')->where('user_id', $user)->whereNotNull('live_token')->whereNotIn('circle_id', $ids)->delete();
            }
            DB::table('location_shares')->upsert(
                array_map(fn ($id) => [
                    'user_id' => $user,
                    'circle_id' => $id, 'trip' => null, 'notify_stop' => $data['notify_stop'] ?? false,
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
                ], $ids),
                ['user_id', 'circle_id'],
                ['trip', 'notify_stop', 'state', 'live_token', 'latitude', 'longitude', 'accuracy', 'observed_at', 'expires_at', 'updated_at'],
            );

        });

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
            $position['expires_at'] = $now->copy()->addSeconds(self::LIVE_FRESHNESS_SECONDS);
        } else {
            // Sesi berbatas durasi hanya menerima kiriman sebelum waktu akhirnya.
            $share->whereNull('live_token')->where('expires_at', '>', $now);
        }

        return DB::transaction(function () use ($share, $data, $position, $request) {
            $sender = $request->user()->id;
            DB::table('users')->where('id', $sender)->lockForUpdate()->first();
            $direct = DB::table('friend_shares')->where('user_id', $sender)->where('live_token', $data['live_token'] ?? null);
            $receivers = (clone $direct)->lockForUpdate()->get()->filter(fn ($row) => $this->visibility->friends($sender, $row->friend_id));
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
                [$trip,$prompt] = app(Journey::class)->record($request->user(), $first, $data, $rows->pluck('circle_id')->all(), $receivers->pluck('friend_id')->all());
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
        $query = DB::table('location_shares')->where('user_id', $request->user()->id);
        // Jika token diberikan, jeda hanya sesi yang cocok. Tanpa token, jeda semua sesi akun ini.
        if (isset($data['live_token'])) {
            $query->where('live_token', $data['live_token']);
        }
        DB::table('friend_shares')->where('user_id', $request->user()->id)
            ->when(isset($data['live_token']), fn ($q) => $q->where('live_token', $data['live_token']))->delete();
        $query->update(['trip' => null, 'state' => 'paused', 'live_token' => null, 'latitude' => null, 'longitude' => null, 'accuracy' => null, 'observed_at' => null, 'updated_at' => now()]);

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
        $personal = DB::table('friend_shares as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->where(fn ($q) => $q->where('l.friend_id', $id)->orWhere('l.user_id', $id))
            ->where('u.status', 'active')->where('l.expires_at', '>', $now)
            ->where('l.observed_at', '>', $now->copy()->subSeconds(self::LIVE_FRESHNESS_SECONDS))
            ->where('l.accuracy', '<=', 100)->whereNotNull('l.latitude')
            ->get(['l.trip', 'l.user_id', 'l.friend_id', 'u.name', 'u.avatar_path', 'l.latitude', 'l.longitude', 'l.accuracy', 'l.observed_at', 'l.expires_at'])
            ->filter(fn ($row) => $this->visibility->friends($row->user_id, $row->friend_id))->unique('user_id')
            ->each(function ($row) {
                unset($row->friend_id);
                $row->circle_name = 'Teman pilihan';
                $row->circle_id = null;
            });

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
            ->get(['l.trip', 'l.user_id', 'l.circle_id', 'c.name as circle_name', 'c.accent', 'u.name', 'u.avatar_path', 'l.latitude', 'l.longitude', 'l.accuracy', 'l.observed_at', 'l.expires_at'])
            ->concat($personal)->values()
            ->each(function ($position) {
                $trip = json_decode($position->trip ?? 'null', true);
                unset($position->trip);
                $position->speed = $trip['speed'] ?? null;
                $position->trail = $trip['trail'] ?? [];
                $position->distance = $trip['distance'] ?? 0;
                $position->stationary = $trip['stationary'] ?? null;
                $position->circle_badge = ! $position->circle_id ? null : CircleBadge::make($position->circle_id, $position->circle_name, $position->accent);
                $position->avatar_url = $position->avatar_path ? '/avatar/'.$position->user_id : null;
                unset($position->accent, $position->avatar_path);
            });
    }
}
