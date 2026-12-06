<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// PIC Abdul (FR02): ubah profil milik pengguna yang sedang login.
class ProfileController extends Controller
{
    // PATCH /api/profile. Validasi field profil lalu simpan ke akun yang sedang login.
    public function profile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'bio' => 'nullable|string|max:160',
            'visibility' => ['required', Rule::in(['public', 'private'])],
        ]);
        $data['bio'] ??= '';
        $request->user()->update($data);

        return response()->json(['message' => 'Profil diperbarui.']);
    }

    public function avatar(Request $request, User $user, Visibility $visibility)
    {
        abort_unless($user->avatar_path && $visibility->canSeeAvatar($request->user(), $user), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate(['avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:'.config('circle.avatar_limit_kb')]);
        $path = $request->file('avatar')->store('avatars', 'local');
        abort_unless($path, 503, 'Foto profil belum dapat disimpan. Coba lagi.');
        try {
            $oldPath = $this->replaceAvatar($request->user()->id, $path);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json(['message' => 'Foto profil diperbarui.']);
    }

    public function deleteAvatar(Request $request)
    {
        $oldPath = $this->replaceAvatar($request->user()->id, null);
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json(['message' => 'Foto profil dihapus.']);
    }

    private function replaceAvatar(int $userId, ?string $path): ?string
    {
        return DB::transaction(function () use ($userId, $path) {
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $previous = $user->avatar_path;
            $user->forceFill(['avatar_path' => $path])->save();

            return $previous;
        }, 3);

    }
}
