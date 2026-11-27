<?php
namespace App\Http\Controllers;
use App\Models\{AuditLog,KioskDevice,User,WorkLocation};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\Rule;
class KioskDeviceController extends Controller {
    public function index(Request $request) {
        $filters=$request->validate(['q'=>['nullable','string','max:100']]);
        $devices=KioskDevice::with('location')->when($filters['q']??null,fn($q,$v)=>$q->where(fn($q)=>$q->where('name','like',"%{$v}%")->orWhere('code','like',"%{$v}%")))->orderBy('name')->paginate(15)->withQueryString();
        $locations=WorkLocation::where('is_active',true)->orderBy('name')->get();
        return response()->view('kiosk.devices',compact('devices','locations'))->header('Cache-Control','private, no-store');
    }
    public function store(Request $request) {
        $data=$request->validate(['name'=>['required','string','max:100'],'code'=>['required','regex:/^[A-Z0-9-]{3,40}$/D',Rule::unique('kiosk_devices','code')],'work_location_id'=>['required','integer',Rule::exists('work_locations','id')->where('is_active',true)],'password'=>['required','string','min:32','max:72','regex:/^[\x21-\x7E]{32,72}$/D'],'confirmed'=>['accepted']]);
        DB::transaction(function() use($request,$data) {
            $actor=$this->actor($request);
            $location=WorkLocation::whereKey($data['work_location_id'])->lockForUpdate()->firstOrFail();
            abort_unless($location->is_active,422);
            $device=KioskDevice::create(['name'=>$data['name'],'code'=>$data['code'],'work_location_id'=>$location->id,'credential_hash'=>Hash::make($data['password']),'registered_by'=>$actor->id]);
            AuditLog::record($actor,'kiosk.registered',$device);
        });
        return back()->with('status','Perangkat terdaftar. Demo memerlukan database sintetis terisolasi.');
    }
    public function update(Request $request,KioskDevice $device) {
        $data=$request->validate(['action'=>['required',Rule::in(['revoke','rotate'])],'password'=>['required_if:action,rotate','nullable','string','min:32','max:72','regex:/^[\x21-\x7E]{32,72}$/D'],'confirmed'=>['accepted']]);
        DB::transaction(function() use($request,$device,$data) {
            $actor=$this->actor($request);
            $device=KioskDevice::whereKey($device->id)->lockForUpdate()->firstOrFail();
            if($data['action']==='rotate') abort_unless($device->location?->is_active,422);
            $device->update(['is_active'=>$data['action']==='rotate','credential_hash'=>$data['action']==='rotate'?Hash::make($data['password']):null,'credential_version'=>$device->credential_version+1,'revoked_at'=>$data['action']==='revoke'?now():null]);
            AuditLog::record($actor,'kiosk.'.$data['action'],$device);
        });
        return back()->with('status','Akses perangkat diperbarui. Semua sesi perangkat lama tidak berlaku.');
    }
    private function actor(Request $request): User {
        $actor=User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless($actor->role==='owner' && $actor->canSignIn() && !$actor->must_change_password && $actor->session_version===$request->user()->session_version,403);
        return $actor;
    }
}
