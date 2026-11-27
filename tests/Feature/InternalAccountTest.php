<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InternalAccountTest extends TestCase
{
    use RefreshDatabase;

    private const TEMPORARY_PASSWORD = 'Synthetic-Test!2026';

    public function test_owner_manages_office_role_status_and_payroll_with_audit_records(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $office = User::factory()->create(['role' => 'office']);
        $this->actingAs($owner)->get(route('office.accounts.edit', $office))->assertOk();
        $this->put(route('office.accounts.update', $office), $this->accountData($office, [
            'can_access_payroll' => 1,
            'name' => 'Office Sintetis Baru',
        ]))->assertRedirect(route('office.accounts.index'));

        $this->assertTrue($office->fresh()->can_access_payroll);
        $this->put(route('office.accounts.update', $office), $this->accountData($office, [
            'role' => 'owner',
        ]))->assertRedirect(route('office.accounts.index'));

        $this->put(route('office.accounts.update', $office), $this->accountData($office->fresh(), [
            'is_active' => 0,
        ]))->assertRedirect(route('office.accounts.index'));

        $this->get(route('office.accounts.index', ['q' => $office->email, 'role' => 'owner', 'status' => 'inactive']))
            ->assertOk()->assertSee($office->email)->assertDontSee($owner->email);
        $this->assertFalse($office->fresh()->can_access_payroll);

        foreach (['account.details_updated', 'account.payroll_granted', 'account.payroll_revoked', 'account.role_changed', 'account.deactivated'] as $activity) {
            $this->assertDatabaseHas('audit_logs', ['actor_id' => $owner->id, 'target_id' => $office->id, 'activity' => $activity]);
        }

        $this->put(route('office.accounts.update', $office), $this->accountData($office->fresh(), [
            'is_active' => 1,
        ]))->assertRedirect(route('office.accounts.index'));
        $this->assertDatabaseHas('audit_logs', ['target_id' => $office->id, 'activity' => 'account.activated']);
    }

    public function test_office_can_create_linked_employee_but_cannot_escalate_or_manage_privileged_accounts(): void
    {
        $office = User::factory()->create(['role' => 'office']);
        $owner = User::factory()->create(['role' => 'owner']);
        $employee = $this->employee('SYN-001');
        $unlinked = $this->employee('SYN-002');
        $this->actingAs($office)->get(route('office.accounts.create'))->assertOk()->assertSee($employee->employee_number);
        $this->get(route('office.employees.index'))->assertSee('Belum memiliki akun');
        $this->get(route('office.accounts.index'))->assertDontSee($owner->email)->assertDontSee($office->email);
        $this->get(route('office.accounts.edit', $owner))->assertForbidden();
        $this->put(route('office.accounts.update', $office), $this->accountData($office, ['can_access_payroll' => 1]))
            ->assertForbidden();
        $this->put(route('office.accounts.reset', $owner), $this->passwordData())->assertForbidden();

        $candidate = new User(['name' => 'Akun Sintetis', 'email' => 'sintetis@example.test']);
        $data = [...$this->accountData($candidate), ...$this->passwordData(), 'employee_id' => $employee->id];
        $this->from(route('office.accounts.create'))->post(route('office.accounts.store'), [...$data, 'role' => 'owner'])
            ->assertSessionHasErrors('role')->assertSessionMissing('_old_input.password');
        $this->post(route('office.accounts.store'), [...$data, 'can_access_payroll' => 1])
            ->assertSessionHasErrors('can_access_payroll');
        $this->post(route('office.accounts.store'), $data)->assertRedirect(route('office.accounts.index'));

        $account = $employee->account()->firstOrFail();
        $this->assertTrue($account->must_change_password);
        $this->assertTrue(Hash::check(self::TEMPORARY_PASSWORD, $account->password));
        $this->assertNotSame(self::TEMPORARY_PASSWORD, $account->password);
        $this->assertNull($unlinked->account);
        $this->get(route('office.employees.index'))->assertSee('Sudah memiliki akun')->assertSee('Belum memiliki akun');
        $this->post(route('office.accounts.store'), [...$data, 'email' => 'duplikat@example.test'])
            ->assertSessionHasErrors('employee_id');
        $this->post(route('office.accounts.store'), [...$data, 'employee_id' => $unlinked->id])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $office->id, 'target_id' => $account->id, 'activity' => 'account.created']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $office->id, 'target_id' => $account->id, 'activity' => 'account.employee_linked']);
    }

    public function test_database_enforces_only_one_account_per_employee(): void
    {
        $employee = $this->employee('SYN-001');
        User::factory()->create(['employee_id' => $employee->id]);

        $this->expectException(QueryException::class);
        User::factory()->create(['employee_id' => $employee->id]);
    }

    public function test_employee_only_sees_own_official_profile(): void
    {
        $own = $this->employee('SYN-001');
        $other = $this->employee('SYN-002');
        $account = User::factory()->create(['employee_id' => $own->id]);
        $this->actingAs($account)->get(route('employee.dashboard', ['employee_id' => $other->id]))
            ->assertOk()->assertSee($own->employee_number)->assertDontSee($other->employee_number)
            ->assertSee(route('employee.work-requests.index'))->assertDontSee('Penggajian');
        $this->get(route('profile.edit', ['employee_id' => $other->id]))
            ->assertOk()->assertSee($own->employee_number)->assertDontSee($other->employee_number);
        $this->get(route('office.accounts.index'))->assertForbidden();
        $this->get(route('office.employees.edit', $other))->assertForbidden();
        $this->patch(route('profile.update'), [
            'name' => 'Nama akun baru', 'email' => $account->email,
            'employee_id' => $other->id, 'role' => 'owner', 'can_access_payroll' => true, 'is_active' => false,
        ])->assertRedirect(route('profile.edit'));
        $this->assertDatabaseHas('users', [
            'id' => $account->id, 'role' => 'employee', 'employee_id' => $own->id, 'can_access_payroll' => false, 'is_active' => true,
        ]);
        $this->assertSame($own->name, $own->fresh()->name);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $account->id, 'target_id' => $account->id, 'activity' => 'account.details_updated',
        ]);
    }

    public function test_account_and_employee_deactivation_reject_login_and_revoke_existing_sessions(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $employee = $this->employee('SYN-001');
        $account = User::factory()->create(['employee_id' => $employee->id]);

        $this->actingAs($owner)->put(route('office.accounts.update', $account), $this->accountData($account, ['is_active' => 0]))
            ->assertRedirect(route('office.accounts.index'));
        $this->actingAs($account->fresh())->get(route('employee.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login'), ['email' => $account->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($owner)->put(route('office.accounts.update', $account), $this->accountData($account, ['is_active' => 1]))
            ->assertRedirect(route('office.accounts.index'));
        $this->actingAs($account->fresh())->withSession(['account_version' => 0])
            ->get(route('employee.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $activeVersion = $account->fresh()->session_version;
        $this->actingAs($owner)->withSession(['account_version' => 0])->put(route('office.employees.update', $employee), [
            'name' => $employee->name, 'employee_number' => $employee->employee_number,
            'position_id' => $employee->position_id, 'is_active' => 0,
        ])->assertRedirect(route('office.employees.index'));
        $this->actingAs($account->fresh())->withSession(['account_version' => $activeVersion])
            ->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $account->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue($account->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['target_type' => 'employee', 'target_id' => $employee->id, 'activity' => 'employee.deactivated']);
    }

    public function test_reset_revokes_sessions_and_requires_a_different_password_before_access(): void
    {
        $office = User::factory()->create(['role' => 'office']);
        $employee = $this->employee('SYN-001');
        $account = User::factory()->create(['employee_id' => $employee->id]);
        $this->actingAs($office)->from(route('office.accounts.edit', $account))
            ->put(route('office.accounts.reset', $account), [...$this->passwordData(), 'confirm_reset' => 1])
            ->assertRedirect(route('office.accounts.edit', $account));

        $this->actingAs($account->fresh())->withSession(['account_version' => 0])
            ->get(route('employee.dashboard'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $account->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $account->email, 'password' => self::TEMPORARY_PASSWORD])
            ->assertRedirect(route('password.required'));
        Auth::forgetGuards();

        $this->get(route('password.required'))->assertOk()->assertSee('Ganti sandi sementara');
        $this->get(route('employee.dashboard'))->assertRedirect(route('password.required'));
        $this->patch(route('profile.update'))->assertRedirect(route('password.required'));
        $this->from(route('password.required'))->put(route('password.update'), [
            'current_password' => self::TEMPORARY_PASSWORD, ...$this->passwordData(),
        ])->assertSessionHasErrorsIn('updatePassword', 'password');
        $this->put(route('password.update'), [
            'current_password' => self::TEMPORARY_PASSWORD,
            'password' => 'Synthetic-New!2026', 'password_confirmation' => 'Synthetic-New!2026',
        ])->assertRedirect(route('dashboard'));
        Auth::forgetGuards();

        $this->get(route('employee.dashboard'))->assertOk();
        $this->assertFalse($account->fresh()->must_change_password);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $office->id, 'target_id' => $account->id, 'activity' => 'account.password_reset']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $account->id, 'target_id' => $account->id, 'activity' => 'account.password_changed']);
        $this->assertStringNotContainsString(self::TEMPORARY_PASSWORD, AuditLog::all()->toJson());
    }

    public function test_last_active_owner_cannot_be_deactivated_or_demoted(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        User::factory()->create(['role' => 'owner', 'is_active' => false]);
        $this->actingAs($owner)->from(route('office.accounts.edit', $owner));
        $this->put(route('office.accounts.update', $owner), $this->accountData($owner, ['is_active' => 0]))
            ->assertSessionHasErrors('is_active');
        $this->put(route('office.accounts.update', $owner), $this->accountData($owner, ['role' => 'office']))
            ->assertSessionHasErrors('is_active');
        $this->assertTrue($owner->fresh()->is_active);
        $this->assertSame('owner', $owner->fresh()->role);
    }

    private function employee(string $number): Employee
    {
        $department = Department::firstOrCreate(['name' => 'Bagian sintetis']);
        $position = Position::firstOrCreate(['name' => 'Jabatan sintetis'], ['department_id' => $department->id]);

        return Employee::create(['name' => 'Karyawan '.$number, 'employee_number' => $number, 'position_id' => $position->id]);
    }

    private function accountData(User $account, array $overrides = []): array
    {
        return array_replace([
            'name' => $account->name,
            'email' => $account->email,
            'role' => $account->role ?? 'employee',
            'employee_id' => $account->employee_id,
            'is_active' => 1,
            'confirm_change' => 1,
        ], $overrides);
    }

    private function passwordData(): array
    {
        return ['password' => self::TEMPORARY_PASSWORD, 'password_confirmation' => self::TEMPORARY_PASSWORD];
    }
}
