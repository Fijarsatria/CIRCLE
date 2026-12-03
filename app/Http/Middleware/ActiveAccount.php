<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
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
