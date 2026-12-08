<?php

use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\AdminOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias ini dipakai pada grup rute di routes/web.php.
        $middleware->alias(['active' => ActiveAccount::class, 'admin' => AdminOnly::class]);
        $middleware->redirectGuestsTo('/login');
    })->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($exception->getStatusCode() !== 419 || ! $request->isMethod('POST')
                || ! $request->is('login', 'register') || $request->expectsJson()) {
                return null;
            }

            $old = [];
            foreach (['email' => 255, 'name' => 60] as $field => $limit) {
                $value = $request->input($field);
                if (is_string($value)) {
                    $old[$field] = mb_substr($value, 0, $limit);
                }
            }

            return redirect('/'.$request->path())
                ->withInput($old)
                ->withErrors(['session' => 'Sesi formulir sudah berakhir. Masukkan kembali kata sandi untuk melanjutkan.']);
        });
    })->create();
