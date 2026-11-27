<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $guard = Auth::guard('web');
        if ($guard->viaRemember() && ! $request->session()->has('account_version')) {
            $request->session()->put('account_version', $user->session_version);
        }

        if (! $user->canSignIn() || $request->session()->get('account_version', 0) !== $user->session_version) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Sesi telah berakhir. Silakan masuk kembali.']);
        }

        if ($user->must_change_password && ! $request->routeIs('password.required', 'password.update', 'logout')) {
            return redirect()->route('password.required');
        }

        return $next($request);
    }
}
