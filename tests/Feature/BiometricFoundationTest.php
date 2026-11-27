<?php
namespace Tests\Feature;
use App\Models\{BiometricEnrollment, BiometricTemplate, Department, Employee, Position, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class BiometricFoundationTest extends TestCase
{
    use RefreshDatabase;
    private function actor(string $role = 'owner'): User { return User::factory()->create(['role' => $role]); }
    private function employee(): Employee {
        $department = Department::create(['name' => 'Synthetic', 'is_active' => true]);
        $position = Position::create(['name' => 'Synthetic', 'department_id' => $department->id, 'is_active' => true]);
        return Employee::create(['name' => 'Synthetic Person', 'employee_number' => 'SYN-01', 'position_id' => $position->id, 'is_active' => true]);
    }
    public function test_camera_is_authorized_local_only_and_does_not_offer_capture(): void {
        $this->get('/local/camera')->assertRedirect('/login');
        $this->actingAs($this->actor('employee'))->get('/local/camera')->assertForbidden();
        $this->actingAs($this->actor('office'))->get('/local/camera')->assertOk()
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=()')->assertSee('Tidak ada gambar')->assertDontSee('<canvas', false);
        $this->get('/local/camera/health')->assertNoContent();
        $this->app->instance('env', 'production');
        $this->get('/local/camera')->assertNotFound();
        $this->get('/local/camera/health')->assertNotFound();
    }
    public function test_employee_cannot_manage_enrollment_and_office_cannot_activate_it(): void {
        $employee = $this->employee();
        $this->actingAs($this->actor('employee'))->get('/office/biometrics')->assertForbidden();
        $this->put("/office/biometrics/{$employee->id}", ['action' => 'request', 'confirmed' => 1])->assertForbidden();
        $this->actingAs($this->actor('office'))->get('/office/biometrics')->assertOk();
        $this->put("/office/biometrics/{$employee->id}", ['action' => 'request', 'confirmed' => 1, 'status' => 'active', 'payload' => 'synthetic'])->assertSessionHasErrors(['status', 'payload']);
        $this->assertNull(session()->getOldInput('payload'));
        $this->assertDatabaseCount('biometric_enrollments', 0);
    }
    public function test_request_revoke_and_reregistration_are_audited_and_inactive_is_rejected(): void {
        $employee = $this->employee();
        $this->actingAs($this->actor('office'));
        $url = "/office/biometrics/{$employee->id}";
        $this->put($url, ['action' => 'request', 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('biometric_enrollments', ['employee_id' => $employee->id, 'status' => 'pending', 'model_version' => null]);
        $this->put($url, ['action' => 'request', 'confirmed' => 1])->assertSessionHasErrors('action');
        $this->put($url, ['action' => 'revoke', 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('biometric_enrollments', ['employee_id' => $employee->id, 'status' => 'revoked']);
        $this->put($url, ['action' => 'request', 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->put($url, ['action' => 'revoke', 'confirmed' => 1])->assertSessionHasNoErrors();
        $employee->update(['is_active' => false]);
        $this->put($url, ['action' => 'request', 'confirmed' => 1])->assertSessionHasErrors('action');
        $this->assertDatabaseCount('audit_logs', 4);
    }
    public function test_sensitive_payload_is_encrypted_hidden_and_not_publicly_downloadable(): void {
        $employee = $this->employee();
        $actor = $this->actor();
        $enrollment = BiometricEnrollment::create(['employee_id' => $employee->id, 'operator_id' => $actor->id]);
        $template = BiometricTemplate::create(['enrollment_id' => $enrollment->id, 'payload' => 'synthetic-non-face-fixture', 'key_version' => 'test', 'expires_at' => now()->addHour()]);
        $this->assertNotSame('synthetic-non-face-fixture', DB::table('biometric_templates')->value('payload'));
        $this->assertSame('synthetic-non-face-fixture', $template->fresh()->payload);
        $this->assertArrayNotHasKey('payload', $template->toArray());
        $this->actingAs($actor)->get('/office/biometrics')->assertDontSee('synthetic-non-face-fixture');
        $this->get('/storage/biometric_templates/1')->assertForbidden();
        $this->get('/office/biometrics/1/template')->assertNotFound();
    }
    public function test_frontend_results_and_replayed_transactions_have_no_punch_endpoint(): void {
        $this->actingAs($this->actor('employee'));
        foreach (['fake', 'expired', 'already-consumed'] as $id) {
            $this->post('/employee/attendance/verify', ['transaction' => $id, 'verified' => true])->assertNotFound();
            $this->post('/employee/attendance/check-in', ['transaction' => $id])->assertNotFound();
        }
        $this->assertDatabaseCount('attendances', 0);
    }
}
