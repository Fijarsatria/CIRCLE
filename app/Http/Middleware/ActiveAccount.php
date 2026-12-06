<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
    // Alias active dari bootstrap/app.php menghentikan akses akun yang dibatasi dan menerima guest.
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->status !== 'active') {
            return $request->expectsJson()
                ? response()->json(['message' => 'Buka Status akun untuk membaca keputusan admin.', 'code' => 'account_restricted'], 403)->header('Cache-Control', 'private, no-store')
                : redirect('/account-status');
        }

        $response = $next($request);
        // Halaman akun tidak boleh disimpan sebagai respons publik setelah logout.
        if ($request->user() && ! $response->headers->hasCacheControlDirective('no-store')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        return $response;
    }
}
