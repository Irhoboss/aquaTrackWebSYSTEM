<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
// Simpleng guard para sa routes na limitado sa mga tinukoy na role.
class RequireRole { public function handle(Request $request, Closure $next, ...$roles){abort_unless($request->user() && in_array($request->user()->role,$roles,true),403);return $next($request);} }
