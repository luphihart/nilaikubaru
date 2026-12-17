<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSnbpAktif;
use App\Http\Middleware\EnsureUserActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureRole::class,
            'user.active' => EnsureUserActive::class,
            'password.changed' => EnsurePasswordChanged::class,
            'snbp.aktif' => EnsureSnbpAktif::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException|HttpException $e, Request $request) {
            $status = $e instanceof TokenMismatchException ? 419 : $e->getStatusCode();
            if ($status !== 419 || $request->expectsJson()) {
                return null;
            }

            if ($request->routeIs('logout') || $request->is('logout')) {
                return redirect()->route('login')
                    ->with('info', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
            }

            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation', 'password_lama']))
                ->with('error', 'Sesi halaman telah kedaluwarsa. Silakan coba lagi.');
        });
    })->create();
