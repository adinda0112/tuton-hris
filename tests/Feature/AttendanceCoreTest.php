<?php

namespace Tests\Feature;

use App\Contracts\AttendanceVerification;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use App\Services\AttendanceDemo;
use App\Services\AttendanceService;
use App\Services\ScheduleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AttendanceCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_uses_server_time_tolerance_and_checkout_rules(): void
    {
        [$employee, $account] = $this->fixture();
        $service = $this->verifiedService();

        $this->travelTo(Carbon::parse('2026-11-26 08:15:00', 'Asia/Jakarta'));
        $this->validationFails(fn () => $service->punch($employee, $account, 'check_out', 'mobile'));
        $record = $service->punch($employee, $account, 'check_in', 'mobile');
        $this->assertSame('2026-11-26 01:15:00', $record->check_in_at);
        $this->assertSame(0, $record->late_minutes);
        $this->validationFails(fn () => $service->punch($employee, $account, 'check_in', 'mobile'));

        $this->travelTo(Carbon::parse('2026-11-26 16:40:00', 'Asia/Jakarta'));
        $record = $service->punch($employee, $account, 'check_out', 'mobile');
        $this->assertSame('2026-11-26 09:40:00', $record->check_out_at);
        $this->assertSame(20, $record->early_leave_minutes);
        $this->assertSame(2, $record->events()->count());
        $this->validationFails(fn () => $service->punch($employee, $account, 'check_out', 'mobile'));
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_overnight_keeps_original_work_date_and_schedule_snapshot(): void
    {
        [$employee, $account, , $schedule] = $this->fixture(true);
        $service = $this->verifiedService();
        $this->travelTo(Carbon::parse('2026-11-26 22:16:00', 'Asia/Jakarta'));
        $punch = $service->punch($employee, $account, 'check_in', 'mobile');
        $this->assertSame(16, $punch->late_minutes);
        WorkShift::findOrFail($schedule->work_shift_id)->update(['end_time' => '07:00:00']);

        $this->travelTo(Carbon::parse('2026-11-27 06:00:00', 'Asia/Jakarta'));
        $record = $service->punch($employee, $account, 'check_out', 'mobile');
        $this->assertSame('2026-11-26', $record->work_date);
        $this->assertSame('2026-11-26 23:00:00', $record->scheduled_end_at);
        $this->assertSame(0, $record->early_leave_minutes);
    }

    public function test_disabled_verifier_unlinked_actor_inactive_employee_and_inactive_account_are_denied(): void
    {
        [$employee, $account] = $this->fixture();
        $this->travelTo(Carbon::parse('2026-11-26 09:00:00', 'Asia/Jakarta'));
        $this->forbidden(fn () => app(AttendanceService::class)->punch($employee, $account, 'check_in', 'mobile'));
        $verified = $this->verifiedService();
        $other = User::factory()->create();
        $this->forbidden(fn () => $verified->punch($employee, $other, 'check_in', 'mobile'));

        $employee->update(['is_active' => false]);
        $this->forbidden(fn () => $verified->punch($employee, $account, 'check_in', 'mobile'));
        $employee->update(['is_active' => true]);
        $account->forceFill(['is_active' => false])->save();
        $this->forbidden(fn () => $verified->punch($employee, $account, 'check_in', 'mobile'));
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_unscheduled_or_off_days_do_not_create_records_and_no_http_punch_exists(): void
    {
        [$employee, $account, , $schedule] = $this->fixture();
        $service = $this->verifiedService();
        $this->travelTo(Carbon::parse('2026-11-27 09:00:00', 'Asia/Jakarta'));
        $this->validationFails(fn () => $service->punch($employee, $account, 'check_in', 'mobile'));
        $schedule->update(['is_working' => false]);
        $this->travelTo(Carbon::parse('2026-11-26 09:00:00', 'Asia/Jakarta'));
        $this->validationFails(fn () => $service->punch($employee, $account, 'check_in', 'mobile'));
        $this->actingAs($account)->post('/employee/attendance/punch', [
            'employee_id' => $employee->id, 'timestamp' => '2026-11-26 08:00', 'verification_status' => true,
        ])->assertNotFound();
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_correction_is_scoped_reviewed_elsewhere_once_and_audited(): void
    {
        [$employee, $account, $owner, $schedule] = $this->fixture();
        [, , , $other] = $this->fixture(false, 'OT');
        $office = User::factory()->create(['role' => 'office']);
        $this->travelTo(Carbon::parse('2026-11-26 18:30:00', 'Asia/Jakarta'));

        $data = ['correction_type' => 'both', 'requested_check_in_at' => '2026-11-26T08:23',
            'requested_check_out_at' => '2026-11-26T16:55', 'reason' => 'Perangkat rusak'];
        $this->actingAs($account)->get(route('employee.attendance.index', ['employee_id' => $other->employee_id]))
            ->assertOk()->assertSee('Tidak hadir')->assertDontSee(route('employee.attendance.show', $other));
        $this->get(route('employee.attendance.show', $other))->assertNotFound();
        $this->post(route('employee.attendance.correction', $other), $data)->assertNotFound();
        $this->get(route('employee.attendance.show', $schedule))->assertOk()->assertSee('Ajukan koreksi');
        $this->post(route('employee.attendance.correction', $schedule), [...$data, 'status' => 'approved', 'employee_id' => $other->employee_id])->assertRedirect();
        $correction = AttendanceCorrection::firstOrFail();
        $this->assertSame('pending', $correction->status);
        $this->assertSame($schedule->id, $correction->work_schedule_id);
        $this->post(route('employee.attendance.correction', $schedule), $data)->assertSessionHasErrors('reason');

        $review = route('office.attendance.review', [$schedule, $correction]);
        $decision = ['decision' => 'approved', 'review_notes' => 'Jam diperiksa'];
        $this->actingAs($office)->get(route('office.attendance.index'))->assertOk()->assertSee($employee->name);
        $this->post($review, $decision)->assertForbidden();
        $this->actingAs($owner)->get(route('office.attendance.show', $schedule))->assertOk()->assertSee('Simpan keputusan');
        $this->post($review, $decision)->assertRedirect();
        $this->post($review, $decision)->assertSessionHasErrors('decision');

        $record = Attendance::firstOrFail();
        $this->assertSame(23, $record->late_minutes);
        $this->assertSame(5, $record->early_leave_minutes);
        $this->assertSame('manual_correction', $record->check_in_source);
        $this->assertSame(['check_in_at' => '2026-11-26 01:23:00', 'check_out_at' => '2026-11-26 09:55:00',
            'check_in_source' => 'manual_correction', 'check_out_source' => 'manual_correction'], $record->events()->firstOrFail()->changes['after']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $owner->id, 'activity' => 'attendance.correction_approved']);
        $this->assertDatabaseHas('attendance_corrections', ['requested_by' => $account->id, 'reviewed_by' => $owner->id, 'status' => 'approved']);
    }

    public function test_owner_cannot_review_own_request_and_other_owner_can_reject(): void
    {
        [, , $owner, $schedule] = $this->fixture();
        $reviewer = User::factory()->create(['role' => 'owner']);
        $this->travelTo(Carbon::parse('2026-11-26 18:00:00', 'Asia/Jakarta'));
        $this->actingAs($owner)->post(route('office.attendance.correction', $schedule), [
            'correction_type' => 'check_in', 'requested_check_in_at' => '2026-11-26T08:00', 'reason' => 'Bukti tidak lengkap',
        ])->assertRedirect();
        $url = route('office.attendance.review', [$schedule, AttendanceCorrection::firstOrFail()]);
        $decision = ['decision' => 'rejected', 'review_notes' => 'Periksa bukti'];
        $this->post($url, $decision)->assertForbidden();
        $this->actingAs($reviewer)->post($url, $decision)->assertRedirect();
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseHas('attendance_corrections', ['status' => 'rejected', 'pending_schedule_id' => null]);
    }

    public function test_demo_requires_explicit_isolated_database_and_local_environment(): void
    {
        $mode = app(AttendanceDemo::class);
        $this->assertFalse($mode->enabled());
        $driver = config('database.default');
        config(['attendance.demo' => true, 'database.default' => 'sqlite', 'database.connections.sqlite.database' => 'C:/qa/tuton-attendance-demo.sqlite',
            'database.connections.sqlite.url' => null]);
        $this->assertTrue($mode->enabled());
        $this->app->instance('env', 'production');
        $this->assertFalse($mode->enabled());
        config(['database.default' => $driver]);
    }

    public function test_demo_records_employee_and_kiosk_without_biometric_evidence(): void
    {
        [$employee, $account] = $this->fixture();
        $this->travelTo(Carbon::parse('2026-11-26 09:00:00', 'Asia/Jakarta'));
        $this->actingAs($account)->post('/employee/attendance-demo', ['action'=>'check_in'])->assertNotFound();
        $this->mock(AttendanceDemo::class)->shouldReceive('enabled')->andReturn(true);
        $this->post('/employee/attendance-demo', ['action'=>'check_in', 'employee_number'=>'OTHER'])->assertSessionHasErrors('employee_number');
        $this->post('/employee/attendance-demo', ['action'=>'check_in'])->assertRedirect('/employee/vision-fixture');
        $this->post('/employee/attendance-demo', ['action'=>'check_in'])->assertSessionHasErrors('attendance');
        $this->post('/employee/attendance-demo', ['action'=>'check_out'])->assertRedirect('/employee/vision-fixture');
        $this->assertDatabaseHas('attendances', ['employee_id'=>$employee->id, 'check_in_source'=>'demo', 'check_out_source'=>'demo']);

        [$kioskEmployee, $unused, $owner, $schedule] = $this->fixture(false, 'KIOSK-SYN');
        $unused->update(['employee_id' => null]);
        $device = \App\Models\KioskDevice::create([
            'code'=>'DEMO-TEST', 'name'=>'Tablet Uji', 'work_location_id'=>$schedule->work_location_id,
            'registered_by'=>$owner->id, 'credential_hash'=>'test-hash',
        ])->fresh();
        auth()->guard()->logout();
        $this->withSession(['kiosk'=>['id'=>$device->id, 'version'=>$device->credential_version, 'expires'=>now()->addHour()->timestamp]]);
        $this->post('/kiosk/attendance-demo', ['action'=>'check_in', 'employee_number'=>'UNKNOWN'])->assertSessionHasErrors('attendance');
        $this->post('/kiosk/attendance-demo', ['action'=>'check_in', 'employee_number'=>$kioskEmployee->employee_number])->assertRedirect('/kiosk');
        $this->assertDatabaseHas('attendances', ['employee_id'=>$kioskEmployee->id, 'check_in_source'=>'demo']);
        $device->update(['is_active'=>false]);
        $this->post('/kiosk/attendance-demo', ['action'=>'check_out', 'employee_number'=>$kioskEmployee->employee_number])->assertRedirect('/kiosk/pair');
        $this->assertDatabaseCount('verification_transactions', 0);
    }

    private function fixture(bool $night = false, string $code = 'SYN'): array
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $department = Department::firstOrCreate(['name' => 'Bagian Uji']);
        $position = Position::firstOrCreate(['name' => 'Jabatan Uji'], ['department_id' => $department->id]);
        $employee = Employee::create(['name' => 'Karyawan Uji '.$code, 'employee_number' => $code, 'position_id' => $position->id]);
        $account = User::factory()->create(['employee_id' => $employee->id]);
        $location = WorkLocation::firstOrCreate(['code' => 'LOC'], ['name' => 'Lokasi Uji', 'location_type' => 'office']);
        $shift = $night ? WorkShift::create(['code' => 'NIGHT', 'name' => 'Malam', 'start_time' => '22:00:00', 'end_time' => '06:00:00',
            'break_minutes' => 60, 'late_tolerance_minutes' => 15, 'is_overnight' => true]) : WorkShift::where('code', 'REG')->firstOrFail();
        app(ScheduleAssignment::class)->assign($owner, [
            'scope' => 'employee', 'employee_id' => $employee->id, 'from' => '2026-11-26', 'until' => '2026-11-26',
            'day_type' => 'work', 'work_shift_id' => $shift->id, 'work_location_id' => $location->id,
        ]);

        return [$employee, $account, $owner, WorkSchedule::where('employee_id', $employee->id)->firstOrFail()];
    }

    private function verifiedService(): AttendanceService
    {
        $verifier = $this->mock(AttendanceVerification::class);
        $verifier->shouldReceive('verify')->andReturn('test_fixture');

        return app(AttendanceService::class);
    }

    private function validationFails(callable $action): void
    {
        try {
            $action();
            $this->fail('Permintaan seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attendance', $e->errors());
        }
    }

    private function forbidden(callable $action): void
    {
        try {
            $action();
            $this->fail('Permintaan seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }
}
