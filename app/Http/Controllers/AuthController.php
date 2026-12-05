<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// PIC Abdul (FR01): registrasi, autentikasi sesi, dan logout.
class AuthController extends Controller
{
    // GET /login atau /register. Parameter register di Blade memilih form yang ditampilkan.
    public function form(Request $request)
    {
        return view('auth', ['register' => $request->is('register')]);
    }

    // POST /login. Cek kredensial akun aktif, buat ulang ID sesi, lalu arahkan ke halaman tujuan.
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt([...$data, 'status' => 'active'])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai, atau akun sedang dibatasi.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->role === 'admin' ? '/admin' : '/map');
    }

    // POST /register. Validasi email unik dan konfirmasi kata sandi. Model User melakukan hashing.
    public function register(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:60', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:8|confirmed']);
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/map')->with('notice', 'Akun siap. Lokasimu belum dibagikan.');
    }

    // POST /logout. Jeda lokasi, akhiri sesi, lalu kembali ke peta publik.
    public function logout(Request $request)
    {
        // Cabut juga izin di server, sehingga koordinat lama tidak tetap terlihat penerima.
        DB::table('location_shares')->where('user_id', $request->user()->id)->update(['state' => 'paused', 'latitude' => null, 'longitude' => null, 'observed_at' => null]);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
