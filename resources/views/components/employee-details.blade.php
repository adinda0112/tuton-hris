@props(['employee'])
<dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
    @foreach ([
        'ID karyawan' => $employee->employee_number,
        'Jabatan' => $employee->position->name,
        'Bagian' => $employee->position->department->name,
        'Status karyawan' => $employee->is_active ? 'Aktif' : 'Nonaktif',
    ] as $label => $value)
        <div><dt class="text-slate-600">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
    @endforeach
</dl>
