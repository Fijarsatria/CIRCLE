<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOnly
{
    // Alias admin dari bootstrap/app.php memeriksa role sebelum route menuju AdminController.
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Halaman ini hanya untuk admin.');

        return $next($request);
    }
}
