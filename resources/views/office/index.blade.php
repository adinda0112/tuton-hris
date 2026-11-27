<x-office-layout :title="$label">
    @php($prefix = 'office.'.$section)
    <p class="page-intro">{{ ['employees' => 'Kelola identitas, penempatan, dan status akun karyawan.', 'departments' => 'Kelola bagian dalam struktur perusahaan.', 'positions' => 'Kelola jabatan dan bagian yang menaunginya.'][$section] }}</p>
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route($prefix.'.index') }}" class="toolbar !mb-0">
            <div>
                <label class="block text-sm font-medium" for="q">Cari {{ strtolower($label) }}</label>
                <input class="mt-1 rounded-md border-slate-300" type="search" name="q" id="q" maxlength="150" value="{{ $search }}">
            </div>
            <label>Status <select name="status"><option value="">Semua</option><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option></select></label>
            @if ($section === 'employees')
                @foreach (['department' => ['Bagian', $department, $departments], 'position' => ['Jabatan', $position, $positions]] as $key => [$filterLabel, $selected, $values])
                    <label>{{ $filterLabel }} <select name="{{ $key }}"><option value="">Semua</option>
                        @foreach ($values as $id => $name)<option value="{{ $id }}" @selected($id === $selected)>{{ $name }}</option>@endforeach
                    </select></label>
                @endforeach
            @endif
            <button class="btn btn-outline">Terapkan</button>
            @if ($search !== '' || $status !== '' || $department || $position)
                <a href="{{ route($prefix.'.index') }}" class="px-2 py-2 text-sm underline">Hapus pencarian</a>
            @endif
        </form>
        <a href="{{ route($prefix.'.create') }}" class="btn btn-primary">Tambah {{ strtolower($label) }}</a>
    </div>
    <div class="table-surface">
        <table class="w-full whitespace-nowrap text-left text-sm">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3">{{ $section === 'employees' ? 'Karyawan' : 'Nama' }}</th>
                    @if ($section === 'employees') <th scope="col" class="px-4 py-3">Jabatan</th> @endif
                    @if ($section !== 'departments') <th scope="col" class="px-4 py-3">Bagian</th> @endif
                    <th scope="col" class="px-4 py-3">Status</th>
                    @if ($section === 'employees') <th scope="col" class="px-4 py-3">Akun login</th> @endif
                    <th scope="col" class="px-4 py-3">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($records as $record)
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            @if ($section === 'employees')
                                <div class="flex items-center gap-3"><span class="avatar">{{ mb_strtoupper(mb_substr($record->name, 0, 1)) }}</span>
                                    <div><p>{{ $record->name }}</p><p class="text-xs font-normal text-slate-600">{{ $record->employee_number }}</p></div>
                                </div>
                            @else {{ $record->name }} @endif
                        </td>
                        @if ($section === 'employees')
                            <td class="px-4 py-3">{{ $record->position->name }}</td>
                            <td class="px-4 py-3">{{ $record->position->department->name }}</td>
                        @elseif ($section === 'positions')
                            <td class="px-4 py-3">{{ $record->department->name }}</td>
                        @endif
                        <td class="px-4 py-3">
                            <span @class(['rounded-full px-2 py-1 text-xs font-medium', 'bg-emerald-50 text-emerald-900' => $record->is_active, 'bg-slate-100 text-slate-700' => !$record->is_active])>
                                {{ $record->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        @if ($section === 'employees')
                            <td class="px-4 py-3">{{ $record->account_exists ? 'Sudah memiliki akun' : 'Belum memiliki akun' }}</td>
                        @endif
                        <td class="px-4 py-3"><a href="{{ route($prefix.'.edit', $record) }}" aria-label="Ubah {{ $record->name }}" class="font-medium text-blue-800 hover:underline">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ ['departments' => 3, 'positions' => 4, 'employees' => 6][$section] }}" class="empty-state">Belum ada data yang cocok. Ubah pencarian atau filter untuk melihat hasil lain.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="result-count">{{ $records->total() }} hasil</p>
    @if ($records->hasPages())
        <div class="mt-4">
            {{ $records->links('office.pagination') }}
        </div>
    @endif
</x-office-layout>
