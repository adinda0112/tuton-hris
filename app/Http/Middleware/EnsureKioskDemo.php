<?php
namespace App\Http\Middleware;
use App\Services\AttendanceDemo;
use Closure;
use Illuminate\Http\Request;
class EnsureKioskDemo {
    public function handle(Request $request,Closure $next) {
        abort_unless(app(AttendanceDemo::class)->enabled(),404);
        abort_if($request->user(),403,'Keluar dari akun pribadi sebelum memasangkan perangkat.');
        abort_unless($request->isSecure() || (in_array($request->getHost(),['localhost','127.0.0.1','::1'],true) && in_array($request->ip(),['127.0.0.1','::1'],true)),403,'Gunakan HTTPS terpercaya.');
        $response=$next($request);
        $response->headers->set('Cache-Control','private, no-store');
        $response->headers->set('Permissions-Policy','camera=(self), microphone=()');
        $response->headers->set('X-Frame-Options','DENY');
        return $response;
    }
}
