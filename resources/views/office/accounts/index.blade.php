<x-office-layout title="Akun pengguna">
    <p class="page-intro">Kelola akun internal, hak akses, dan pengaitan dengan data karyawan.</p>
    <form method="GET" action="{{ route('office.accounts.index') }}" class="toolbar">
        <div>
            <x-input-label for="q" value="Nama, email, atau ID karyawan" />
            <x-text-input type="search" id="q" name="q" maxlength="150" :value="$search" class="mt-1 w-full" />
        </div>
        <div>
            <x-input-label for="role" value="Role" />
            <select id="role" name="role" class="mt-1 rounded-md border-slate-300">
                <option value="">Semua role</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-input-label for="status" value="Status akun" />
            <select id="status" name="status" class="mt-1 rounded-md border-slate-300">
                <option value="">Semua status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <button class="btn btn-outline">Terapkan</button>
        @if ($search !== '' || $role !== '' || $status !== '')
            <a class="px-2 py-2 text-sm underline" href="{{ route('office.accounts.index') }}">Hapus filter</a>
        @endif
        <a class="btn btn-primary sm:ml-auto" href="{{ route('office.accounts.create') }}">Tambah akun</a>
    </form>
    @foreach ($errors->all() as $error)
        <p class="mb-3 text-sm text-red-700">{{ $error }}</p>
    @endforeach
    <div class="table-surface">
        <table class="w-full whitespace-nowrap text-left text-sm">
            <thead class="bg-slate-50 text-slate-700"><tr>
                @foreach (['Akun', 'Role', 'Karyawan', 'Status akun', 'Tindakan'] as $label)
                    <th scope="col" class="px-4 py-3">{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($accounts as $account)
                    <tr>
                        <td class="px-4 py-3"><p class="font-medium">{{ $account->name }}</p><p class="text-slate-600">{{ $account->email }}</p></td>
                        <td class="px-4 py-3">{{ $roles[$account->role] }}</td>
                        <td class="px-4 py-3">{{ $account->employee?->employee_number ?? 'Belum terkait' }}
                            @if ($account->employee && !$account->employee->is_active)<span class="block text-slate-600">Karyawan nonaktif</span>@endif
                        </td>
                        <td class="px-4 py-3"><x-status-badge :active="$account->is_active" />
                            @if ($account->must_change_password)<span class="block text-slate-600">Wajib ganti sandi</span>@endif
                        </td>
                        <td class="px-4 py-3"><a class="font-medium text-blue-800 hover:underline" href="{{ route('office.accounts.edit', $account) }}" aria-label="Ubah {{ $account->name }}">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-8 text-center text-slate-600" colspan="5">Tidak ada akun yang sesuai dengan pencarian atau filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="result-count">{{ $accounts->total() }} hasil</p>
    @if ($accounts->hasPages())
        <div class="mt-4">{{ $accounts->links('office.pagination') }}</div>
    @endif
</x-office-layout>
