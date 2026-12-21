<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__ . '/../routes/web.php',
            __DIR__ . '/../routes/admin.php',
        ],
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\EnsureActiveCustomerSession::class]);
        $middleware->alias([
            'auth.custom' => \App\Http\Middleware\RedirectIfNotAuthenticated::class,
            'check.auth.admin' => \App\Http\Middleware\RedirectIfAuthenticatedAdmin::class,
            'check.permission' => \App\Http\Middleware\CheckPermisson::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function ($response, $exception, $request) {
            if ($response->getStatusCode() === 419 && $request->routeIs('admin.login.post') && !$request->expectsJson()) {
                return redirect()->route('admin.login')
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Phiên đăng nhập đã hết hạn. Vui lòng nhập lại mật khẩu và thử lại.']);
            }

            if ($response->getStatusCode() === 419 && $request->routeIs('post.login') && !$request->expectsJson()) {
                return redirect()->route('login')
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Phiên đăng nhập đã hết hạn. Vui lòng nhập lại mật khẩu và thử lại.']);
            }

            return $response;
        });
    })->create();
