<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_routes_and_payroll_require_the_expected_permissions(): void
    {
        $routes = ['dashboard', 'departments.index', 'positions.index', 'employees.index'];
        $this->get(route('office.dashboard'))->assertRedirect(route('login'));
        $employee = User::factory()->create();
        $this->actingAs($employee);

        foreach ($routes as $route) {
            $this->get(route('office.'.$route))->assertForbidden();
        }

        $this->post(route('office.employees.store'))->assertForbidden();

        foreach (['office', 'owner'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);

            foreach ($routes as $route) {
                $this->get(route('office.'.$route))->assertOk();
            }

            $this->get(route('office.payroll'))->assertForbidden();
            $user->forceFill(['can_access_payroll' => true])->save();
            $this->get(route('office.payroll'))->assertStatus($role === 'office' ? 200 : 403);
        }
    }

    public function test_office_can_manage_master_data_and_keep_existing_inactive_relationships(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'office']));
        $this->seed(OrganizationSeeder::class);
        $this->seed(OrganizationSeeder::class);
        $this->assertDatabaseCount('departments', 6);
        $this->assertDatabaseCount('positions', 10);

        $this->get(route('office.departments.create'))->assertOk();
        $this->post(route('office.departments.store'), ['name' => 'Operasional Uji', 'is_active' => 1])
            ->assertRedirect(route('office.departments.index'));
        $department = Department::where('name', 'Operasional Uji')->firstOrFail();

        $positionData = ['name' => 'Jabatan Uji', 'department_id' => $department->id, 'is_active' => 1];
        $this->post(route('office.positions.store'), $positionData)->assertRedirect(route('office.positions.index'));
        $position = Position::where('name', 'Jabatan Uji')->firstOrFail();
        $this->get(route('office.positions.edit', $position))->assertOk();
        $this->put(route('office.positions.update', $position), [...$positionData, 'name' => 'Jabatan Baru'])
            ->assertRedirect(route('office.positions.index'));

        $data = ['name' => 'Karyawan Sintetis', 'employee_number' => 'UJI-001', 'position_id' => $position->id, 'hired_on' => '2026-11-01', 'is_active' => 1];
        $this->get(route('office.employees.create'))->assertOk();
        $this->post(route('office.employees.store'), $data)->assertRedirect(route('office.employees.index'));
        $employee = Employee::firstOrFail();
        $this->get(route('office.employees.index', ['q' => 'UJI-001']))->assertSee('Karyawan Sintetis')->assertSee('Jabatan Baru');
        $this->post(route('office.employees.store'), $data)->assertSessionHasErrors('employee_number');

        $this->put(route('office.departments.update', $department), ['name' => 'Operasional Uji', 'is_active' => 0])
            ->assertRedirect(route('office.departments.index'));
        $this->post(route('office.employees.store'), [...$data, 'employee_number' => 'UJI-002'])
            ->assertSessionHasErrors('position_id');
        $this->get(route('office.employees.edit', $employee))->assertSee('Nonaktif');
        $this->put(route('office.employees.update', $employee), [...$data, 'is_active' => 0])
            ->assertRedirect(route('office.employees.index'));
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'is_active' => false]);
        $this->get(route('office.employees.edit', 999999))->assertNotFound();
    }
}
