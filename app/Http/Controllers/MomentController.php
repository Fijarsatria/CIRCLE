<?php

namespace App\Http\Controllers;

use App\Services\MomentFeed;
use App\Services\MomentTag;
use App\Services\Venues;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// PIC Roby (FR08/FR09), Azizah (FR16): unggah, audiens momen, dan laporan pengguna.
class MomentController extends Controller
{
    // Visibility menyamakan pemeriksaan audiens feed, peta, dan foto.
    public function __construct(
        private Visibility $visibility,
        private MomentFeed $momentFeed,
    ) {}

    // GET /api/moments. Kembalikan momen terbaru yang dapat dilihat akun atau guest.
    public function feed(Request $request)
    {
        return response()->json($this->momentFeed->recent($request->user()))
            ->header('Cache-Control', 'private, no-store');
    }

    // GET /media/{moment}. Periksa audiens terlebih dahulu, kemudian kirim foto atau video dari disk yang sesuai.
    public function media(Request $request, int $moment)
    {
        $record = $this->visibility->moments($request->user())
            ->where('m.id', $moment)
            ->first(['m.image_path', 'm.media_type']);
        abort_unless($record, 404);
        $disk = str_starts_with($record->image_path, 'demo/')
            ? Storage::build(['driver' => 'local', 'root' => public_path('media')])
            : Storage::disk('local');
        abort_unless($disk->exists($record->image_path), 404);

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($record->media_type === 'video') {
            // BinaryFileResponse mengirim byte range untuk seek dan pemutaran video.
            return response()->file($disk->path($record->image_path), $headers)->setPrivate();
        }

        return $disk->response($record->image_path, headers: $headers);
    }

    // POST /api/moments. Validasi foto, teks, audiens, dan pasangan koordinat sebelum menyimpan.
    public function postMoment(Request $request)
    {
        $data = $request->validate([
            'caption' => 'required|string|max:500',
            'photo' => 'required_without:media|prohibits:media|file|mimes:jpg,jpeg,png,webp|max:'.config('circle.photo_limit_kb'),
            'media' => 'required_without:photo|prohibits:photo|file|mimes:jpg,jpeg,png,webp,mp4,webm|max:'.config('circle.video_limit_kb'),
            'audience' => ['required', Rule::in(['public', 'friends', 'circle', 'self'])],
            'circle_id' => 'exclude_unless:audience,circle|required|integer|exists:circles,id',
            ...Venues::positionRules(),
            'venue_id' => 'nullable|integer|min:1',
            'map_tag' => 'nullable|string|max:4096|prohibits:venue_id',
        ], [
            'accuracy.between' => 'Akurasi lokasi harus 100 m atau lebih baik.',
            'located_at.between' => 'Lokasi sudah kedaluwarsa. Coba kirim lagi.',
            'circle_id.required' => 'Pilih circle.',
        ]);

        if ($data['audience'] === 'circle') {
            $this->visibility->requireMember($request->user()->id, (int) $data['circle_id']);
        }
        if ($data['audience'] === 'public') {
            abort_unless($request->user()->visibility === 'public', 422, 'Profil privat tidak dapat menerbitkan momen publik. Ubah audiens menjadi Teman, Circle, atau Hanya saya.');
        }

        $data = $this->resolveLocation($data, $request->user()->id);

        // Klien lama mengirim photo. Kolom media juga menerima video,
        // jadi foto yang masuk melalui media tetap perlu batas ukuran foto.
        $file = $request->file('media') ?? $request->file('photo');
        $video = in_array($file->getMimeType(), ['video/mp4', 'video/webm', 'application/mp4'], true);
        abort_if(! $video && $file->getSize() > config('circle.photo_limit_kb') * 1024, 422, 'Ukuran foto maksimal 5 MB.');
        $path = $file->store('moments', 'local');
        abort_unless($path, 503, 'Media belum dapat disimpan. Coba lagi.');
        unset($data['photo'], $data['media']);
        try {
            $id = DB::transaction(function () use ($request, $data, $path, $video) {
                // Pengguna sendiri menandai tempat setelah lolos pemeriksaan jarak.
                if (! empty($data['venue_id'])) {
                    DB::table('places')
                        ->where(['user_id' => $request->user()->id, 'venue_id' => $data['venue_id']])
                        ->update(['last_visit' => now()]);
                }

                return DB::table('moments')->insertGetId([
                    ...$data,
                    'image_path' => $path,
                    'media_type' => $video ? 'video' : 'image',
                    'circle_id' => $data['circle_id'] ?? null,
                    'user_id' => $request->user()->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            // Rollback database tidak menghapus berkas yang sudah ditulis.
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['id' => $id, 'message' => 'Momen berhasil dibagikan.']);
    }

    // DELETE /api/moments/{moment}. Pemilik momen dapat menyembunyikannya dari feed.
    public function deleteMoment(Request $request, int $moment)
    {
        $record = DB::table('moments')->where(['id' => $moment, 'user_id' => $request->user()->id])->first();
        abort_unless($record, 404);
        DB::table('moments')->where('id', $moment)->update(['status' => 'deleted', 'updated_at' => now()]);

        return response()->json(['message' => 'Momen dihapus dari tampilan.']);
    }

    // Pilihan tempat dan tag peta berasal dari dua sumber berbeda.
    // Keduanya harus diperiksa terhadap posisi perangkat sebelum disimpan.
    private function resolveLocation(array $data, int $authorId): array
    {
        if (! empty($data['venue_id'])) {
            $place = Venues::nearby($data['venue_id'], $data['latitude'], $data['longitude']);
            $data['place_name'] = $place->name;
            $data['latitude'] = $place->latitude;
            $data['longitude'] = $place->longitude;
        } elseif (! empty($data['map_tag'])) {
            // MomentTag mengikuti urutan koordinat peta, yaitu bujur lalu lintang.
            $tag = MomentTag::resolve($data['map_tag'], $authorId, $data['longitude'], $data['latitude']);
            $data = array_replace($data, $tag);
        } else {
            // Tanpa penanda, batasi presisi koordinat mentah perangkat.
            foreach (['latitude', 'longitude'] as $axis) {
                $data[$axis] = round($data[$axis], 4);
            }
        }

        // Data pembuktian lokasi hanya dipakai selama validasi.
        unset($data['map_tag'], $data['located_at'], $data['accuracy']);

        return $data;
    }
}
