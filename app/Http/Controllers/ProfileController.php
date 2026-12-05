<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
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
}
