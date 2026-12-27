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
        return response()->view('auth', ['register' => $request->is('register')])
            ->header('Cache-Control', 'private, no-store');
    }

    // Form yang lama terbuka mengambil token dari sesi browser saat ini sebelum dikirim.
    public function formSession(Request $request)
    {
        return response()->json(['token' => $request->session()->token()])
            ->header('Cache-Control', 'private, no-store');
    }

    // POST /login. Alasan keputusan akun hanya diberikan setelah kredensial benar.
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $request->session()->regenerate();

        if (Auth::user()->status !== 'active') {
            $request->session()->forget('url.intended');

            return redirect('/account-status');
        }

        return redirect()->intended(Auth::user()->role === 'admin' ? '/admin' : '/map');
    }

    public function accountStatus(Request $request)
    {
        $user = $request->user();
        if ($user->status === 'active') {
            return redirect('/map');
        }

        // Audit lama tetap menjelaskan pembatasan yang terjadi sebelum pusat notifikasi tersedia.
        $decision = DB::table('audit_logs')->where(['target_id' => $user->id, 'action' => 'user.'.$user->status])
            ->orderByDesc('id')->first(['reason', 'created_at']);

        return response()->view('account-status', ['user' => $user, 'decision' => $decision])
            ->header('Cache-Control', 'private, no-store');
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
        DB::table('friend_shares')->where('user_id', $request->user()->id)->delete();
        DB::table('location_shares')->where('user_id', $request->user()->id)->update(['state' => 'paused', 'trip' => null, 'live_token' => null, 'latitude' => null, 'longitude' => null, 'accuracy' => null, 'observed_at' => null]);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
