<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias(['campus.module' => \App\Http\Middleware\EnsureModuleEnabled::class]);
        $middleware->web(append: [\App\Http\Middleware\RejectSuspendedSession::class]);
        $middleware->append(SecurityHeaders::class);
        $trusted = array_filter(explode(',', (string) env('TRUSTED_PROXIES', '')));
        if ($trusted !== []) {
            $middleware->trustProxies(at: $trusted);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if ($request->routeIs('google.mailbox')) return redirect('/register?error=google_proof');
            if ($request->routeIs('verification.verify') && $request->user() && !$request->expectsJson()) {
                return redirect($request->user()->hasVerifiedEmail() ? '/app' : '/email/verify?expired=1');
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
