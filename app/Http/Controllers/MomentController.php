<?php

namespace App\Http\Controllers;

use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// PIC Roby (FR08/FR09), Azizah (FR16): unggah, audiens momen, dan laporan pengguna.
class MomentController extends Controller
{
    // Visibility menyamakan pemeriksaan audiens feed, peta, dan foto.
    public function __construct(private Visibility $visibility) {}

    // GET /api/moments. Kembalikan momen terbaru yang dapat dilihat akun atau guest.
    public function feed(Request $request)
    {
        return response()->json($this->visibility->recentMoments($request->user()))
            ->header('Cache-Control', 'private, no-store');
    }

    // GET /media/{moment}. Periksa audiens terlebih dahulu, kemudian kirim foto dari disk yang sesuai.
    public function media(Request $request, int $moment)
    {
        $record = $this->visibility->moments($request->user())->where('m.id', $moment)->first(['m.image_path', 'm.media_type']);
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
            'place_name' => 'nullable|string|max:80',
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
        ], ['circle_id.required' => 'Pilih circle.']);
        if ($data['audience'] === 'circle') {
            $this->visibility->requireMember($request->user()->id, (int) $data['circle_id']);
        }
        if ($data['audience'] === 'public') {
            abort_unless($request->user()->visibility === 'public', 422, 'Profil privat tidak dapat menerbitkan momen publik. Ubah audiens menjadi Teman, Circle, atau Hanya saya.');
        }
        $file = $request->file('media') ?? $request->file('photo');
        $video = in_array($file->getMimeType(), ['video/mp4', 'video/webm', 'application/mp4'], true);
        abort_if(! $video && $file->getSize() > config('circle.photo_limit_kb') * 1024, 422, 'Ukuran foto maksimal 5 MB.');
        $path = $file->store('moments', 'local');
        abort_unless($path, 503, 'Media belum dapat disimpan. Coba lagi.');
        unset($data['photo'], $data['media']);
        try {
            $id = DB::table('moments')->insertGetId([
                ...$data,
                'image_path' => $path,
                'media_type' => $video ? 'video' : 'image',
                'circle_id' => $data['circle_id'] ?? null,
                'user_id' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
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
}
