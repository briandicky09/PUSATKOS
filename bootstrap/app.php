<?php

use App\Http\Middleware\EnsureMemberPrefix;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Pengecualian CSRF untuk webhook payment gateway eksternal
        $middleware->validateCsrfTokens(except: [
            'webhook/payment',
        ]);

        // Redirect guest (belum login) ke halaman login
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Redirect user terautentikasi yang mengakses halaman guest (login/register) sesuai role
        $middleware->redirectUsersTo(function () {
            if (Auth::check() && Auth::user()->role === 'owner') {
                return route('owner.dashboard');
            }

            return route('member.home');
        });

        // Pastikan pengguna dengan peran member selalu menggunakan prefix /member
        $middleware->web(append: [
            EnsureMemberPrefix::class,
        ]);

        // Alias middleware untuk role authorization
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'member.prefix' => EnsureMemberPrefix::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
