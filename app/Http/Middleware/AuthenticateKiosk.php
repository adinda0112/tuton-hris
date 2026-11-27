<?php
namespace App\Http\Middleware;
use App\Models\KioskDevice;
use Closure;
use Illuminate\Http\Request;
class AuthenticateKiosk {
    public function handle(Request $request,Closure $next) {
        $device=KioskDevice::with('location')->find($request->session()->get('kiosk.id'));
        if(!$device || !$device->is_active || !$device->credential_hash || !$device->location?->is_active
            || $device->credential_version!==$request->session()->get('kiosk.version')
            || $request->session()->get('kiosk.expires',0)<=now()->timestamp) {
            $request->session()->forget('kiosk');
            if($request->expectsJson()) return response()->json(['message'=>'Akses perangkat berakhir.'],401);
            return redirect()->route('kiosk.pair');
        }
        $request->attributes->set('kioskDevice',$device);
        return $next($request);
    }
}
