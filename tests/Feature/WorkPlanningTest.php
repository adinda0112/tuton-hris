<?php

namespace Tests\Feature;

use App\Models\AttendanceSetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkPlanningTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_can_manage_locations_and_overnight_shifts_with_validation_and_audit(): void
    {
        $office = User::factory()->create(['role' => 'office']);
        $this->actingAs($office)->get(route('office.locations.create'))->assertOk();
        $location = ['code' => 'SITE-TEST', 'name' => 'Lokasi Sintetis', 'location_type' => 'office', 'geofence_enabled' => 0, 'is_active' => 1];
        $this->post(route('office.locations.store'), [...$location, 'geofence_enabled' => 1])
            ->assertSessionHasErrors(['latitude', 'longitude', 'radius_meters']);
        $this->post(route('office.locations.store'), $location)->assertRedirect(route('office.locations.index'));
        $record = WorkLocation::firstOrFail();
        $this->get(route('office.locations.edit', $record))->assertOk();
        $this->put(route('office.locations.update', $record), [...$location, 'is_active' => 0])->assertRedirect(route('office.locations.index'));
        $this->get(route('office.locations.index', ['status' => 'inactive', 'q' => 'SITE']))->assertOk()->assertSee('Lokasi Sintetis');
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $office->id, 'target_type' => 'work_location', 'target_id' => $record->id, 'activity' => 'configuration.updated']);

        $shift = ['code' => 'NIGHT', 'name' => 'Malam Sintetis', 'start_time' => '22:00', 'end_time' => '06:00', 'break_minutes' => 30, 'late_tolerance_minutes' => 10, 'is_active' => 1];
        $this->get(route('office.shifts.create'))->assertOk();
        $this->post(route('office.shifts.store'), [...$shift, 'end_time' => '22:00'])->assertSessionHasErrors('end_time');
        $this->post(route('office.shifts.store'), [...$shift, 'break_minutes' => 500])->assertSessionHasErrors('break_minutes');
        $this->post(route('office.shifts.store'), [...$shift, 'late_tolerance_minutes' => 451])->assertSessionHasErrors('late_tolerance_minutes');
        $this->post(route('office.shifts.store'), $shift)->assertRedirect(route('office.shifts.index'));
        $night = WorkShift::where('code', 'NIGHT')->firstOrFail();
        $this->assertTrue($night->is_overnight);
        $this->get(route('office.shifts.edit', $night))->assertOk();
        $this->put(route('office.shifts.update', $night), [...$shift, 'is_active' => 0])->assertRedirect(route('office.shifts.index'));
        $this->get(route('office.shifts.index', ['status' => 'inactive']))->assertOk()->assertSee('Malam Sintetis');
    }

    public function test_individual_mass_assignment_overlap_and_revisions_preserve_history(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $employee = $this->employee('SYN-001');
        $second = $this->employee('SYN-002');
        $this->employee('SYN-003')->update(['is_active' => false]);
        $location = $this->location();
        $night = WorkShift::create(['code' => 'NIGHT', 'name' => 'Malam', 'start_time' => '22:00:00', 'end_time' => '09:00:00', 'break_minutes' => 60, 'late_tolerance_minutes' => 15, 'is_overnight' => true]);
        $data = ['scope' => 'employee', 'employee_id' => $employee->id, 'day_type' => 'work', 'from' => '2026-11-25', 'until' => '2026-11-25', 'work_shift_id' => $night->id, 'work_location_id' => $location->id];

        $this->actingAs($owner)->get(route('office.schedules.create'))->assertOk();
        $this->post(route('office.schedules.store'), $data)->assertRedirect();
        $this->assertDatabaseHas('work_schedules', ['employee_id' => $employee->id, 'starts_at' => '2026-11-25 22:00:00', 'ends_at' => '2026-11-26 09:00:00']);
        $this->post(route('office.schedules.store'), $data)->assertSessionHasErrors('from');
        $this->post(route('office.schedules.store'), [...$data, 'scope' => 'department', 'department_id' => $employee->position->department_id,
            'from' => '2026-11-26', 'until' => '2026-11-26', 'work_shift_id' => null])->assertSessionHasErrors('from');
        $this->assertDatabaseCount('work_schedules', 1);

        $night->update(['name' => 'Nama baru']);
        $this->get(route('office.schedules.index', ['month' => '2026-11', 'department_id' => $employee->position->department_id]))
            ->assertOk()->assertSee('Malam')->assertDontSee('Nama baru');
        $this->post(route('office.schedules.store'), [...$data, 'replace' => 1, 'day_type' => 'off', 'work_location_id' => null])
            ->assertRedirect();
        $revision = WorkSchedule::firstOrFail()->revisions()->firstOrFail();
        $this->assertSame('2026-11-26 09:00:00', $revision->previous_assignment['ends_at']);
        $this->assertFalse(WorkSchedule::firstOrFail()->is_working);

        $this->post(route('office.schedules.store'), [...$data, 'scope' => 'position', 'position_id' => $second->position_id,
            'from' => '2026-11-28', 'until' => '2026-11-29', 'day_type' => 'default', 'work_shift_id' => null])->assertRedirect();
        $this->assertDatabaseCount('work_schedules', 5);
        $this->assertDatabaseHas('work_schedules', ['employee_id' => $second->id, 'work_date' => '2026-11-29', 'is_working' => false]);
        $this->assertDatabaseHas('audit_logs', ['target_type' => 'work_schedule', 'activity' => 'schedule.batch_assigned']);
    }

    public function test_rejects_inactive_resources_and_employee_sees_only_personal_wib_schedule(): void
    {
        $office = User::factory()->create(['role' => 'office']);
        $employee = $this->employee('SYN-001');
        $second = $this->employee('SYN-002');
        $location = $this->location();
        $data = ['scope' => 'employee', 'employee_id' => $employee->id, 'day_type' => 'work', 'from' => '2026-11-26', 'until' => '2026-11-26', 'work_location_id' => $location->id];

        $this->actingAs($office);
        $location->update(['is_active' => false]);
        $this->post(route('office.schedules.store'), $data)->assertSessionHasErrors('work_location_id');
        $location->update(['is_active' => true]);
        $shift = WorkShift::firstOrFail();
        $shift->update(['is_active' => false]);
        $this->post(route('office.schedules.store'), $data)->assertSessionHasErrors('work_location_id');
        $shift->update(['is_active' => true]);
        $employee->update(['is_active' => false]);
        $this->post(route('office.schedules.store'), $data)->assertSessionHasErrors('scope');
        $employee->update(['is_active' => true]);

        $this->post(route('office.schedules.store'), [...$data, 'notes' => 'Catatan sendiri'])->assertRedirect();
        $this->post(route('office.schedules.store'), [...$data, 'employee_id' => $second->id, 'notes' => 'Catatan pribadi lain'])->assertRedirect();
        $account = User::factory()->create(['employee_id' => $employee->id]);
        $this->travelTo(Carbon::parse('2026-11-25 17:30:00', 'UTC'));
        $this->actingAs($account)->get(route('employee.dashboard'))->assertOk()->assertSee('00.30 WIB')->assertSee('Lokasi Sintetis');
        $this->get(route('employee.schedule', ['employee_id' => $second->id]))->assertOk()->assertSee('Catatan sendiri')->assertDontSee('Catatan pribadi lain');
        $this->get(route('office.schedules.index'))->assertForbidden();
        $this->post(route('office.schedules.store'), $data)->assertForbidden();
        $this->get(route('office.settings.edit'))->assertForbidden();
    }

    public function test_company_settings_and_audit_belong_to_owner_and_default_shift_stays_active(): void
    {
        $office = User::factory()->create(['role' => 'office']);
        $owner = User::factory()->create(['role' => 'owner']);
        $shift = WorkShift::firstOrFail();
        $data = ['company_name' => 'Perusahaan Sintetis', 'application_name' => 'HRIS Uji', 'working_days' => [1, 5],
            'default_shift_id' => $shift->id, 'attendance_methods' => ['mobile'], 'location_validation' => 1];

        $this->actingAs($office)->get(route('office.settings.edit'))->assertForbidden();
        $this->put(route('office.settings.update'), $data)->assertForbidden();
        $this->get(route('office.audit.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('office.settings.edit'))->assertOk();
        $this->put(route('office.settings.update'), $data)->assertRedirect();
        $this->assertSame([1, 5], AttendanceSetting::findOrFail(1)->working_days);
        $this->get(route('office.dashboard'))->assertOk()->assertSee('Perusahaan Sintetis');
        $this->get(route('office.audit.index'))->assertOk()->assertSee('settings.updated');
        $this->put(route('office.shifts.update', $shift), ['code' => 'REG', 'name' => 'Reguler',
            'start_time' => '08:00', 'end_time' => '17:00', 'break_minutes' => 60, 'late_tolerance_minutes' => 15, 'is_active' => 0])
            ->assertSessionHasErrors('is_active');
    }

    private function employee(string $number): Employee
    {
        $department = Department::firstOrCreate(['name' => 'Bagian Sintetis']);
        $position = Position::firstOrCreate(['name' => 'Jabatan Sintetis'], ['department_id' => $department->id]);

        return Employee::create(['employee_number' => $number, 'name' => 'Karyawan '.$number, 'position_id' => $position->id]);
    }

    private function location(): WorkLocation
    {
        return WorkLocation::create(['code' => 'SITE', 'name' => 'Lokasi Sintetis', 'location_type' => 'office']);
    }
}
