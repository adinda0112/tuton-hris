<?php
namespace Tests\Feature;
use App\Models\{KioskDevice,User,WorkLocation};
use App\Services\AttendanceDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth,Hash};
use Tests\TestCase;
class KioskFoundationTest extends TestCase {
    use RefreshDatabase;
    private const SECRET='Synthetic-Kiosk-Only-32-Characters!2026';
    private function location() { return WorkLocation::create(['name'=>'Synthetic Warehouse','code'=>'SYN-WH','location_type'=>'warehouse','is_active'=>true]); }
    private function device() {
        $actor=User::factory()->create(['role'=>'owner']);
        return KioskDevice::create(['name'=>'Synthetic Tablet','code'=>'SYN-TAB','work_location_id'=>$this->location()->id,'registered_by'=>$actor->id,'credential_hash'=>Hash::make(self::SECRET)]);
    }
    private function demo(): void {
        // Isolate environment guard from transport/auth behavior; production guard has a separate real test.
        $this->instance(AttendanceDemo::class,new class extends AttendanceDemo { public function enabled(): bool { return true; } });
    }
    public function test_only_owner_can_register_and_secrets_are_hashed_and_hidden(): void {
        $location=$this->location();
        $data=['name'=>'Test Tablet','code'=>'TEST-TAB','work_location_id'=>$location->id,'password'=>self::SECRET,'confirmed'=>1];
        foreach(['office','employee'] as $role) {
            $this->actingAs(User::factory()->create(['role'=>$role]))->get('/office/kiosks')->assertForbidden();
            $this->post('/office/kiosks',$data)->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role'=>'owner']))->post('/office/kiosks',$data)->assertSessionHasNoErrors();
        $device=KioskDevice::firstOrFail();
        $this->assertTrue(Hash::check(self::SECRET,$device->credential_hash));
        $this->assertArrayNotHasKey('credential_hash',$device->toArray());
        $this->get('/office/kiosks')->assertOk()->assertDontSee(self::SECRET)->assertDontSee($device->credential_hash);
        $this->post('/office/kiosks',$data)->assertSessionHasErrors('code');
        $this->assertNull(session()->getOldInput('password'));
        $this->assertDatabaseHas('audit_logs',['activity'=>'kiosk.registered']);
    }
    public function test_device_session_has_no_user_privileges_and_reset_requires_authentication(): void {
        $device=$this->device(); $this->demo();
        $this->get('/kiosk')->assertRedirect('/kiosk/pair');
        $this->post('/kiosk/pair',['code'=>$device->code,'password'=>self::SECRET])->assertRedirect('/kiosk');
        $this->assertGuest();
        $this->get('/kiosk')->assertOk()->assertSee('SIMULASI')->assertSee('Catat absensi');
        $this->getJson('/kiosk/health')->assertOk()->assertJsonStructure(['server_time']);
        $this->assertNotNull($device->fresh()->last_seen_at);
        foreach(['/office/dashboard','/office/payroll','/office/accounts','/office/employees','/office/biometrics','/office/settings','/office/kiosks'] as $path) $this->get($path)->assertRedirect('/login');
        $this->post('/kiosk/attendance',['verified'=>true])->assertNotFound();
        $this->assertDatabaseCount('attendances',0);
        $this->post('/kiosk/disconnect')->assertRedirect('/kiosk/pair');
        $this->get('/kiosk')->assertRedirect('/kiosk/pair');
    }
    public function test_revocation_rotation_and_location_inactivation_reject_old_sessions(): void {
        $device=$this->device(); $this->demo();
        $this->post('/kiosk/pair',['code'=>$device->code,'password'=>self::SECRET])->assertRedirect('/kiosk');
        $session=session('kiosk');
        $owner=User::findOrFail($device->registered_by);
        $this->actingAs($owner)->put("/office/kiosks/{$device->id}",['action'=>'revoke','confirmed'=>1])->assertSessionHasNoErrors();
        $this->assertNull($device->fresh()->credential_hash);
        Auth::forgetGuards();
        $this->withSession(['kiosk'=>$session])->getJson('/kiosk/health')->assertUnauthorized();
        $this->post('/kiosk/pair',['code'=>$device->code,'password'=>self::SECRET])->assertSessionHasErrors('code');
        $this->actingAs($owner)->put("/office/kiosks/{$device->id}",['action'=>'rotate','confirmed'=>1,'password'=>self::SECRET.'NEW'])->assertSessionHasNoErrors();
        Auth::forgetGuards();
        $this->withSession(['kiosk'=>$session])->getJson('/kiosk/health')->assertUnauthorized();
        $this->post('/kiosk/pair',['code'=>$device->code,'password'=>self::SECRET.'NEW'])->assertRedirect('/kiosk');
        $device->location->update(['is_active'=>false]);
        $this->getJson('/kiosk/health')->assertUnauthorized();
        $this->assertDatabaseHas('audit_logs',['activity'=>'kiosk.revoke']);
        $this->assertDatabaseHas('audit_logs',['activity'=>'kiosk.rotate']);
    }
    public function test_demo_is_not_available_on_main_database_or_production(): void {
        $this->get('/kiosk/pair')->assertNotFound();
        config(['attendance.demo'=>true,'database.connections.sqlite.database'=>'/tmp/tuton-attendance-demo.sqlite']);
        $this->app->instance('env','production');
        $this->get('/kiosk/pair')->assertNotFound();
    }
    public function test_pairing_rejects_plain_http_lan_and_employee_session(): void {
        $this->demo();
        $this->get('http://tuton-hris.test/kiosk/pair')->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'employee']))->get('/kiosk/pair')->assertForbidden();
    }
}
