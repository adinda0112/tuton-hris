<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    private const ROLES = ['owner' => 'Owner', 'office' => 'Office', 'employee' => 'Karyawan'];

    public function index(Request $request)
    {
        $roles = $this->roles($request->user());
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(array_keys($roles))],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $search = $filters['q'] ?? '';
        $role = $filters['role'] ?? '';
        $status = $filters['status'] ?? '';

        $accounts = User::query()->with('employee')->whereIn('role', array_keys($roles))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('employee', fn (Builder $employee) => $employee->where('employee_number', 'like', "%{$search}%"))))
            ->when($role !== '', fn (Builder $query) => $query->where('role', $role))
            ->when($status !== '', fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('office.accounts.index', compact('accounts', 'roles', 'search', 'role', 'status'));
    }

    public function create(Request $request)
    {
        return $this->form($request->user(), new User);
    }

    public function edit(Request $request, User $account)
    {
        return $this->form($request->user(), $account);
    }

    public function store(Request $request)
    {
        return $this->save($request, new User);
    }

    public function update(Request $request, User $account)
    {
        return $this->save($request, $account);
    }

    public function reset(Request $request, User $account)
    {
        $this->authorizeAccount($request->user(), $account);
        $data = $request->validateWithBag('resetPassword', [
            'password' => $this->temporaryPasswordRules(),
            'confirm_reset' => ['accepted'],
        ], $this->accountMessages());

        DB::transaction(function () use ($request, $account, $data) {
            $actor = User::lockForUpdate()->findOrFail($request->user()->id);
            $target = User::lockForUpdate()->findOrFail($account->id);
            $this->authorizeAccount($actor, $target);
            $target->password = $data['password'];
            $target->must_change_password = true;
            $target->revokeSessions();
            $target->save();
            PasswordBroker::deleteToken($target);
            AuditLog::record($actor, 'account.password_reset', $target);
        }, 3);

        if ($account->is($request->user())) {
            return redirect()->route('login');
        }

        return back()->with('status', 'Sandi sementara disimpan. Sesi akun sebelumnya telah dicabut.');
    }

    private function form(User $actor, User $account)
    {
        $this->authorizeAccount($actor, $account);
        $roles = $this->roles($actor);
        $employees = Employee::query()
            ->where(fn (Builder $query) => $query->where('is_active', true)->whereDoesntHave('account'))
            ->orWhere('id', $account->employee_id)
            ->orderBy('name')->get(['id', 'name', 'employee_number', 'is_active']);

        return view('office.accounts.form', compact('account', 'roles', 'employees'));
    }

    private function save(Request $request, User $account)
    {
        $this->authorizeAccount($request->user(), $account);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users')->ignore($account)],
            'role' => ['required', Rule::in(array_keys($this->roles($request->user())))],
            'is_active' => ['required', 'boolean'],
            'employee_id' => ['nullable', 'required_if:role,employee', 'prohibited_unless:role,employee', 'integer', Rule::exists('employees', 'id'), Rule::unique('users')->ignore($account)],
            'can_access_payroll' => [$request->user()->role === 'owner' ? 'nullable' : 'prohibited', 'boolean'],
            'confirm_change' => ['accepted'],
            ...($account->exists ? [] : ['password' => $this->temporaryPasswordRules()]),
        ], $this->accountMessages(), [
            'name' => 'nama akun',
            'email' => 'email akun',
            'role' => 'role',
            'employee_id' => 'karyawan terkait',
            'is_active' => 'status akun',
        ]);

        DB::transaction(function () use ($request, $account, $data) {
            // Serializes owner changes, including concurrent attempts to disable different owners.
            $owners = User::where('role', 'owner')->orderBy('id')->lockForUpdate()->get();
            $actor = User::lockForUpdate()->findOrFail($request->user()->id);
            $target = $account->exists ? User::lockForUpdate()->findOrFail($account->id) : new User;
            $this->authorizeAccount($actor, $target);
            abort_unless(array_key_exists($data['role'], $this->roles($actor)), 403);

            $isActive = (bool) $data['is_active'];
            if ($target->role === 'owner' && $target->is_active && ($data['role'] !== 'owner' || ! $isActive)
                && $owners->where('is_active', true)->count() <= 1) {
                throw ValidationException::withMessages(['is_active' => 'Sistem harus memiliki minimal satu owner aktif.']);
            }

            $employeeId = $data['employee_id'] ?? null;
            if ($employeeId !== null) {
                $employee = Employee::lockForUpdate()->findOrFail($employeeId);
                if ((! $employee->is_active && $target->employee_id !== $employee->id)
                    || User::where('employee_id', $employee->id)->where('id', '!=', $target->id ?? 0)->exists()) {
                    throw ValidationException::withMessages(['employee_id' => 'Karyawan nonaktif atau sudah memiliki akun.']);
                }
            }

            $creating = ! $target->exists;
            $target->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'is_active' => $isActive,
                'employee_id' => $employeeId,
                'can_access_payroll' => $actor->role === 'owner' && $data['role'] === 'office'
                    && (bool) ($data['can_access_payroll'] ?? false),
            ]);

            if ($creating) {
                $target->password = $data['password'];
                $target->must_change_password = true;
            } else {
                if ($target->isDirty('email')) {
                    PasswordBroker::deleteToken(new User(['email' => $target->getOriginal('email')]));
                    $target->email_verified_at = null;
                }

                if ($target->isDirty(['email', 'role', 'is_active', 'employee_id', 'can_access_payroll'])) {
                    $target->revokeSessions();
                }
            }

            $target->save();

            if ($creating) {
                AuditLog::record($actor, 'account.created', $target);
            } elseif ($target->wasChanged(['name', 'email'])) {
                AuditLog::record($actor, 'account.details_updated', $target);
            }

            $activities = [
                'role' => 'account.role_changed',
                'can_access_payroll' => $target->can_access_payroll ? 'account.payroll_granted' : 'account.payroll_revoked',
                'employee_id' => $target->employee_id ? 'account.employee_linked' : 'account.employee_unlinked',
                'is_active' => $target->is_active ? 'account.activated' : 'account.deactivated',
            ];

            foreach ($activities as $field => $activity) {
                if ((! $creating && $target->wasChanged($field)) || ($creating && in_array($field, ['employee_id', 'can_access_payroll'], true) && $target->{$field})) {
                    AuditLog::record($actor, $activity, $target);
                }
            }
        }, 3);

        return redirect()->route('office.accounts.index')->with('status', 'Akun berhasil disimpan.');
    }

    private function authorizeAccount(User $actor, User $target): void
    {
        abort_unless($actor->canSignIn() && ! $actor->must_change_password
            && ($actor->role === 'owner' || ($actor->role === 'office' && (! $target->exists || $target->role === 'employee'))), 403);
    }

    private function roles(User $actor): array
    {
        return $actor->role === 'owner' ? self::ROLES : ['employee' => self::ROLES['employee']];
    }

    private function accountMessages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'email' => 'Masukkan alamat email yang valid.',
            'lowercase' => 'Gunakan huruf kecil pada email akun.',
            'max' => ':Attribute maksimal :max karakter.',
            'unique' => ':Attribute sudah digunakan.',
            'in' => 'Role yang dipilih tidak tersedia untuk Anda.',
            'boolean' => 'Pilih status yang valid.',
            'prohibited' => 'Anda tidak diizinkan mengirim nilai ini.',
            'required_if' => 'Pilih data karyawan yang akan dikaitkan.',
            'exists' => 'Data karyawan yang dipilih tidak ditemukan.',
            'integer' => 'Pilih data karyawan yang valid.',
            'employee_id.prohibited_unless' => 'Data karyawan hanya dapat dikaitkan ke akun employee.',
            'accepted' => 'Centang konfirmasi untuk melanjutkan.',
            'password.required' => 'Sandi sementara wajib diisi.',
            'password.string' => 'Sandi sementara harus berupa teks.',
            'password.regex' => 'Gunakan sandi tanpa karakter null dan dengan panjang maksimal 72 byte.',
            'password.confirmed' => 'Ulangan sandi sementara tidak cocok.',
            'password.min' => 'Sandi sementara minimal 16 karakter.',
            'password.mixed' => 'Sandi sementara harus memuat huruf besar dan kecil.',
            'password.numbers' => 'Sandi sementara harus memuat angka.',
            'password.symbols' => 'Sandi sementara harus memuat simbol.',
        ];
    }

    private function temporaryPasswordRules(): array
    {
        return [
            'bail', 'required', 'string', 'regex:/\A[^\x00]{1,72}\z/s', 'confirmed',
            Password::min(16)->mixedCase()->numbers()->symbols(),
        ];
    }
}
