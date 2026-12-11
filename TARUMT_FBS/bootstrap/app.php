<?php

/** Author: TAR UMT FBS team (M1-M4) */

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use App\Http\Middleware\RequireAdminPasswordChange;
use App\Http\Middleware\RequireModuleKey;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '127.0.0.1,::1'), headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->trustHosts();
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin*') ? route('admin-login') : route('login'));
        $middleware->validateCsrfTokens(except: ['api/refunds']);
        $middleware->alias(['module.key' => RequireModuleKey::class]);
        $middleware->web(append: [AuthenticateSession::class, RequireAdminPasswordChange::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
