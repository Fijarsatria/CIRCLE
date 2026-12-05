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
        $record = $this->visibility->moments($request->user())->where('m.id', $moment)->first(['m.image_path']);
        abort_unless($record, 404);
        $disk = str_starts_with($record->image_path, 'demo/')
            ? Storage::build(['driver' => 'local', 'root' => public_path('media')])
            : Storage::disk('local');
        abort_unless($disk->exists($record->image_path), 404);

        return $disk->response($record->image_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // POST /api/moments. Validasi foto, teks, audiens, dan pasangan koordinat sebelum menyimpan.
    public function postMoment(Request $request)
    {
        $data = $request->validate([
            'caption' => 'required|string|max:500',
            'photo' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
            'audience' => ['required', Rule::in(['public', 'friends', 'circle', 'self'])],
            'circle_id' => 'nullable|integer|exists:circles,id',
            'place_name' => 'nullable|string|max:80',
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
        ]);
        if ($data['audience'] === 'circle') {
            abort_unless(! empty($data['circle_id']), 422, 'Pilih circle.');
            $this->visibility->requireMember($request->user()->id, (int) $data['circle_id']);
        }
        if ($data['audience'] === 'public') {
            abort_unless($request->user()->visibility === 'public', 422, 'Profil privat tidak dapat menerbitkan momen publik. Ubah audiens menjadi Teman, Circle, atau Hanya saya.');
        }
        // Foto disimpan di disk privat. Rute media() memeriksa audiens sebelum mengirim file.
        $path = $request->file('photo')->store('moments', 'local');
        unset($data['photo']);
        try {
            DB::table('moments')->insert([
                ...$data,
                'image_path' => $path,
                'circle_id' => $data['audience'] === 'circle' ? $data['circle_id'] : null,
                'user_id' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['message' => 'Momen berhasil dibagikan.']);
    }

    // DELETE /api/moments/{moment}. Pemilik momen dapat menyembunyikannya dari feed.
    public function deleteMoment(Request $request, int $moment)
    {
        $record = DB::table('moments')->where(['id' => $moment, 'user_id' => $request->user()->id])->first();
        abort_unless($record, 404);
        DB::table('moments')->where('id', $moment)->update(['status' => 'deleted', 'updated_at' => now()]);

        return response()->json(['message' => 'Momen dihapus dari tampilan.']);
    }

    // POST /api/reports. Buat laporan hanya untuk momen yang dapat dilihat pelapor.
    public function report(Request $request)
    {
        $data = $request->validate([
            'moment_id' => 'required|integer',
            'reason' => 'required|string|min:5|max:200',
        ]);
        abort_unless($this->visibility->moments($request->user())->where('m.id', $data['moment_id'])->exists(), 404);
        DB::table('reports')->insert([...$data, 'reporter_id' => $request->user()->id, 'state' => 'open', 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'Laporan diterima. Admin hanya meninjau konten yang dilaporkan.']);
    }
}
