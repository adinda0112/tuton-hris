<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class WebSecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('X-Frame-Options','DENY');
        $response->headers->set('Referrer-Policy','same-origin');
        if (!$response->headers->has('Permissions-Policy')) $response->headers->set('Permissions-Policy','camera=(self), microphone=()');
        $response->headers->set('Cache-Control','private, no-store');
        $response->headers->set('Content-Security-Policy',"frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'");
        return $response;
    }
}