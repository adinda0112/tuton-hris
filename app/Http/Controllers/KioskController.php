<?php
namespace App\Http\Controllers;
use App\Models\KioskDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\ValidationException;
class KioskController extends Controller {
    public function pair() { return view('kiosk.pair'); }
    public function authenticate(Request $request) {
        $data=$request->validate(['code'=>['required','string','max:40'],'password'=>['required','string','max:72']]);
        $device=DB::transaction(function() use($data) {
            $device=KioskDevice::where('code',$data['code'])->lockForUpdate()->first();
            if(!$device || !$device->is_active || !$device->credential_hash || !$device->location?->is_active || !Hash::check($data['password'],$device->credential_hash)) {
                throw ValidationException::withMessages(['code'=>'Kode atau kredensial perangkat tidak valid.']);
            }
            $device->update(['last_seen_at'=>now()]);
            return $device;
        });
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('kiosk',['id'=>$device->id,'version'=>$device->credential_version,'expires'=>now()->addHours(8)->timestamp]);
        return redirect()->route('kiosk.preview');
    }
    public function preview(Request $request) {
        return view('kiosk.preview',['device'=>$request->attributes->get('kioskDevice'),'serverTime'=>now()->toIso8601String()]);
    }
    public function health(Request $request) {
        $device=$request->attributes->get('kioskDevice');
        KioskDevice::whereKey($device->id)->where('is_active',true)->where('credential_version',$device->credential_version)->update(['last_seen_at'=>now()]);
        return response()->json(['server_time'=>now()->toIso8601String()]);
    }
    public function disconnect(Request $request) {
        $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('kiosk.pair');
    }
}
