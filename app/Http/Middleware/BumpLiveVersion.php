<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class BumpLiveVersion
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && ! $request->is('api/v1/heartbeat')
            && $response->getStatusCode() >= 200
            && $response->getStatusCode() < 400) {
            try {
                $cache = Cache::store();
                $cache->add('aquatrack:global-live-version', 0, now()->addYears(10));
                $cache->increment('aquatrack:global-live-version');
            } catch (Throwable) {
                // A cache outage should never break a successful operation.
            }
        }

        return $response;
    }
}
