<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
    // Alias active dari bootstrap/app.php menghentikan akses akun yang dibatasi dan menerima guest.
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->user() && $request->user()->status !== 'active', 403, 'Akun sedang dibatasi.');

        $response = $next($request);
        // Halaman akun tidak boleh disimpan sebagai respons publik setelah logout.
        if ($request->user()) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        return $response;
    }
}
