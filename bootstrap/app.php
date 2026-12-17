<?php

use App\Http\Middleware\CaptureReferral;
use App\Support\CloudflareProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The site sits behind Cloudflare. Trust only Cloudflare's edge ranges so request()->ip()
        // is the visitor, not a shared edge address, and per-IP rate limits stop colliding.
        $middleware->trustProxies(
            at: CloudflareProxies::RANGES,
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->web(append: [CaptureReferral::class]);
        $middleware->validateCsrfTokens(except: [
            'newsletter/unsubscribe/*',
            'webhooks/whatsapp',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if ($request->routeIs('agents.verify')) {
                return redirect()->route('agents.login')->withErrors([
                    'verification' => 'This verification link has expired or is no longer valid. Sign in and tap "Resend verification" to get a new link.',
                ]);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
