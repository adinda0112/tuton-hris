<x-office-layout :title="$account->exists ? 'Ubah akun' : 'Tambah akun'">
    <p class="page-intro">Pilih role, status, dan karyawan terkait untuk akun ini.</p>
    <div class="max-w-2xl space-y-5">
        @if ($errors->has('employee_id') && old('role') !== 'employee')
            <p role="alert" class="text-sm text-red-700">{{ $errors->first('employee_id') }}</p>
        @endif
        <form method="POST" action="{{ $account->exists ? route('office.accounts.update', $account) : route('office.accounts.store') }}"
            x-data="{ role: @js(old('role', $account->role ?? 'employee')) }" class="form-panel">
            @csrf
            @if ($account->exists) @method('PUT') @endif
            @foreach (['name' => ['Nama akun', 'text', 150], 'email' => ['Email akun', 'email', 255]] as $field => [$label, $type, $max])
                <div>
                    <x-input-label :for="$field" :value="$label" />
                    <x-text-input :id="$field" :name="$field" :type="$type" :maxlength="$max" :value="old($field, $account->{$field})" class="mt-1 w-full" required />
                    <x-input-error :messages="$errors->get($field)" class="mt-1" />
                </div>
            @endforeach
            <div>
                <x-input-label for="role" value="Role akun" />
                <select id="role" name="role" x-model="role" class="mt-1 w-full rounded-md border-slate-300" required>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $account->role ?? 'employee') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('role')" class="mt-1" />
            </div>
            <div x-show="role === 'employee'">
                <x-input-label for="employee_id" value="Karyawan terkait" />
                <select id="employee_id" name="employee_id" :disabled="role !== 'employee'" :required="role === 'employee'" class="mt-1 w-full rounded-md border-slate-300">
                    <option value="">Pilih karyawan</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(old('employee_id', $account->employee_id) == $employee->id)>
                            {{ $employee->name }} · {{ $employee->employee_number }}{{ $employee->is_active ? '' : ' · Nonaktif' }}
                        </option>
                    @endforeach
                </select>
                @if ($employees->isEmpty()) <p class="mt-1 text-sm text-slate-600">Tambahkan karyawan aktif tanpa akun melalui menu Karyawan.</p> @endif
                <x-input-error :messages="$errors->get('employee_id')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="is_active" value="Status akun" />
                <select id="is_active" name="is_active" class="mt-1 w-full rounded-md border-slate-300" required>
                    <option value="1" @selected((bool) old('is_active', $account->is_active))>Aktif</option>
                    <option value="0" @selected(!(bool) old('is_active', $account->is_active))>Nonaktif</option>
                </select>
                <x-input-error :messages="$errors->get('is_active')" class="mt-1" />
            </div>
            @can('access-owner')
                <div x-show="role === 'office'">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="can_access_payroll" value="1" :disabled="role !== 'office'" @checked(old('can_access_payroll', $account->can_access_payroll))>
                        <span class="text-sm">Berikan izin akses penggajian</span>
                    </label>
                    <x-input-error :messages="$errors->get('can_access_payroll')" class="mt-1" />
                </div>
            @endcan
            @unless ($account->exists)
                @include('office.accounts.temporary-password', ['prefix' => 'create', 'passwordErrors' => $errors])
            @endunless
            <label class="flex items-start gap-2 text-sm">
                <input class="mt-0.5" type="checkbox" name="confirm_change" value="1" required>
                <span>Saya sudah memeriksa data dan menyetujui penyimpanan akun ini.</span>
            </label>
            <x-input-error :messages="$errors->get('confirm_change')" />
            <div class="flex items-center gap-4">
                <button class="btn btn-primary">Simpan akun</button>
                <a class="text-sm underline" href="{{ route('office.accounts.index') }}">Batal</a>
            </div>
        </form>
        @if ($account->exists)
            <details class="rounded-lg border border-slate-200 bg-white p-5 sm:p-7" @if ($errors->resetPassword->any()) open @endif>
                <summary class="cursor-pointer font-semibold">Reset sandi akun</summary>
                <form method="POST" action="{{ route('office.accounts.reset', $account) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <p class="text-sm text-slate-600">Reset mencabut sesi yang sedang aktif. Pengguna wajib mengganti sandi sementara setelah masuk.</p>
                    @include('office.accounts.temporary-password', ['prefix' => 'reset', 'passwordErrors' => $errors->resetPassword])
                    <label class="flex items-start gap-2 text-sm">
                        <input class="mt-0.5" type="checkbox" name="confirm_reset" value="1" required>
                        <span>Saya menyetujui reset sandi dan pencabutan sesi akun ini.</span>
                    </label>
                    <x-input-error :messages="$errors->resetPassword->get('confirm_reset')" />
                    <button class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium">Reset sandi</button>
                </form>
            </details>
        @endif
    </div>
</x-office-layout>
