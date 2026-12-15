<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\BumpLiveVersion::class);
        $middleware->redirectUsersTo(fn (Request $request) => match ($request->user()?->role) {
            'customer' => route('store.index'),
            'driver' => route('driver.dashboard'),
            'manager' => route('monitoring.index'),
            'admin', 'owner', 'staff' => route('dashboard'),
            default => route('home'),
        });
        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'device' => \App\Http\Middleware\AuthenticateDevice::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($exception->getStatusCode() === 403) {
                $isBrowserNavigation = in_array($request->method(), ['GET', 'HEAD'], true)
                    && $request->headers->get('Sec-Fetch-Mode') === 'navigate'
                    && $request->headers->get('Sec-Fetch-Dest') === 'document';
                if ($request->expectsJson() || ! $isBrowserNavigation) {
                    return null;
                }

                $user = $request->user();
                if (! $user) {
                    return redirect()->route('login')->with('warning', 'Please sign in to open that page.');
                }

                $safeDestination = match ($user->role) {
                    'customer' => route('store.index'),
                    'driver' => route('driver.dashboard'),
                    'manager' => route('monitoring.index'),
                    'admin', 'owner', 'staff' => route('dashboard'),
                    default => route('home'),
                };

                return redirect($safeDestination)->with('warning', 'That page is not available for your account. You are back in your workspace.');
            }

            if ($exception->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your session expired. Refresh the page and try again.'], 419);
            }

            return redirect()->route('login')->with('warning', 'Your session expired. Sign in again, then retry your action.');
        });
    })->create();
