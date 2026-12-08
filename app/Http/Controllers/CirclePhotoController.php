<?php

namespace App\Http\Controllers;

use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CirclePhotoController extends Controller
{
    public function show(Request $request, int $circle, Visibility $visibility)
    {
        abort_unless($visibility->member($request->user()->id, $circle), 404);
        $path = DB::table('circles')->where('id', $circle)->value('photo_path');
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, int $circle)
    {
        $owner = $request->user()->id;
        abort_unless(DB::table('circles')->where(['id' => $circle, 'owner_id' => $owner])->exists(), 403, 'Hanya pemilik yang dapat mengubah foto circle.');
        $request->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:'.config('circle.avatar_limit_kb')]);

        $path = $request->file('photo')->store('circle-photos', 'local');
        abort_unless($path, 503, 'Foto circle belum dapat disimpan. Coba lagi.');
        try {
            $oldPath = $this->replacePhoto($circle, $owner, $path);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json(['message' => 'Foto circle diperbarui.']);
    }

    public function destroy(Request $request, int $circle)
    {
        $oldPath = $this->replacePhoto($circle, $request->user()->id, null);
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json(['message' => 'Foto circle dihapus.']);
    }

    private function replacePhoto(int $circle, int $owner, ?string $path): ?string
    {
        return DB::transaction(function () use ($circle, $owner, $path) {
            $group = DB::table('circles')->where(['id' => $circle, 'owner_id' => $owner]);
            $previous = (clone $group)->lockForUpdate()->first(['photo_path']);
            abort_unless($previous, 403, 'Hanya pemilik yang dapat mengubah foto circle.');

            $group->update(['photo_path' => $path, 'updated_at' => now()]);

            return $previous->photo_path;
        }, 3);
    }
}
