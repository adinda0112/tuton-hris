<x-dynamic-component :component="$office ? 'office-layout' : 'employee-layout'" :title="$office ? 'Monitoring absensi' : 'Riwayat kehadiran'">
    <p class="page-intro">{{ $office ? 'Pantau kehadiran dari jadwal kerja dan buka detail untuk mengelola koreksi.' : 'Lihat catatan kehadiran dan permohonan koreksi Anda.' }} Semua waktu ditampilkan dalam WIB.</p>
    <dl class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (['present' => 'Hadir', 'late' => 'Terlambat', 'waiting' => 'Belum absen', 'absent' => 'Tidak hadir', 'permission' => 'Izin', 'sick' => 'Sakit', 'leave' => 'Cuti'] as $key => $label)
            <div class="panel"><dt class="text-sm text-slate-600">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold tabular-nums">{{ $summary[$key] }}</dd></div>
        @endforeach
    </dl>
    <p class="mb-3 text-sm text-slate-600">Terlambat termasuk dalam jumlah hadir, bukan kategori tambahan.</p>
    <form method="GET" class="panel toolbar" action="{{ route($prefix.'.index') }}">
        <label>Mulai <input type="date" name="from" value="{{ $from }}"></label>
        <label>Sampai <input type="date" name="until" value="{{ $until }}"></label>
        <label>Status <select name="status"><option value="">Semua status</option>
            @foreach (\App\Services\AttendanceOverview::LABELS as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach
        </select></label>
        @if ($office)
            <label>Nama atau ID <x-text-input type="search" name="q" :value="$filters['q'] ?? ''" /></label>
            <details class="w-full"><summary class="cursor-pointer font-medium">Filter lanjutan</summary><div class="toolbar mt-3">
            @foreach (['department_id' => 'Bagian', 'position_id' => 'Jabatan', 'employee_id' => 'Karyawan', 'work_shift_id' => 'Shift', 'work_location_id' => 'Lokasi'] as $key => $label)
                <label>{{ $label }} <select name="{{ $key }}"><option value="">Semua</option>
                    @foreach ($options[$key] as $id => $name)<option value="{{ $id }}" @selected(($filters[$key] ?? null) == $id)>{{ $name }}</option>@endforeach
                </select></label>
            @endforeach
            </div></details>
        @endif
        <button class="btn btn-primary">Terapkan</button><a class="btn btn-outline" href="{{ route($prefix.'.index') }}">Reset filter</a>
    </form>
    <div class="mb-2 hidden grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_auto] gap-3 px-4 text-sm font-semibold text-slate-600 sm:grid" aria-hidden="true"><span>Tanggal / identitas</span><span>Jadwal</span><span>Kehadiran aktual</span><span>Aksi</span></div>
    <div class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
        @forelse ($records as $schedule)
            @php($record = $schedule->attendance)
            <article class="grid gap-3 p-4 sm:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
                <div class="min-w-0 break-words">
                    <time class="text-sm text-slate-600" datetime="{{ $schedule->work_date }}">{{ \Carbon\CarbonImmutable::parse($schedule->work_date)->locale('id')->isoFormat('D MMM YYYY') }}</time>
                    @if ($office)<p class="font-semibold">{{ $schedule->employee->name }}</p><p class="text-sm text-slate-600">{{ $schedule->employee->employee_number }} · {{ $schedule->employee->position->department->name }}</p>@endif
                </div>
                <div><x-schedule-details :schedule="$schedule" /></div>
                <div><x-attendance-result :schedule="$schedule" />
                    <p class="mt-1 text-sm text-slate-600">Masuk <x-attendance-time :value="$record?->check_in_at" short /> · Pulang <x-attendance-time :value="$record?->check_out_at" short /></p>
                    @if ($schedule->corrections_count)<span class="text-xs text-slate-600">{{ $schedule->corrections_count }} koreksi</span>@endif
                </div>
                <a class="btn btn-outline self-start" href="{{ route($prefix.'.show', $schedule) }}">Detail</a>
            </article>
        @empty
            <div class="empty-state"><x-hr-icon name="calendar" class="mx-auto mb-3 text-blue-700"/><p class="font-semibold">Belum ada jadwal pada periode ini</p><p class="mt-1">Ubah periode atau filter untuk menemukan data lain.</p></div>
        @endforelse
    </div>
    <p class="result-count">{{ $records->total() }} hasil</p>
    {{ $records->links('office.pagination') }}
</x-dynamic-component>
