<?php

use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\AdminOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias ini dipakai pada grup rute di routes/web.php.
        $middleware->alias(['active' => ActiveAccount::class, 'admin' => AdminOnly::class]);
        $middleware->redirectGuestsTo('/login');
    })->withExceptions(function (Exceptions $exceptions): void {})->create();
