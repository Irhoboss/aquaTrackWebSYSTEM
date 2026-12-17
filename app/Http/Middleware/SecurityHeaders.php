<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Naglalagay ng browser security headers at content policy sa bawat response.
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && config('app.force_https') && !$request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        $nonce = base64_encode(random_bytes(16));
        // Gamit ng views ang nonce na ito para payagan lang ng policy sa ibaba ang tamang inline scripts.
        $request->attributes->set('csp_nonce', $nonce);
        $response = $next($request);
        // Customer support chat lang ang puwedeng buksan sa loob ng iframe ng app.
        $isSupportChatWidget = $request->routeIs('support-chat.index')
            && $request->boolean('widget')
            && $request->user()?->role === 'customer';
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', $isSupportChatWidget ? 'SAMEORIGIN' : 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            // Bootstrap CSS at JS source maps ay hinihingi mula sa CDN gamit ang connect-src.
            "default-src 'self'; img-src 'self' data: blob:; script-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net data:; connect-src 'self' https://cdn.jsdelivr.net; worker-src 'self' blob:; form-action 'self' https://accounts.google.com; base-uri 'self'; frame-ancestors ".($isSupportChatWidget ? "'self'" : "'none'")."; object-src 'none'"
        );

        if (! $request->is('api/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
