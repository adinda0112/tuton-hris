<x-office-layout title="Dashboard office">
    <section class="operations-header mt-4">
        <div class="min-w-0">
            <p class="text-sm font-medium text-blue-800">{{ $now->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
            <h2 class="mt-1 break-words text-xl font-bold">{{ match (true) { $now->hour < 11 => 'Selamat pagi', $now->hour < 15 => 'Selamat siang', $now->hour < 18 => 'Selamat sore', default => 'Selamat malam' } }}, {{ auth()->user()->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">Ringkasan operasional dan kehadiran hari ini.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('office.attendance.index') }}"><x-hr-icon name="clock"/> Monitoring absensi</a>
    </section>
    <div class="mb-5 flex flex-wrap gap-2" aria-label="Aksi cepat">
        <a class="btn btn-outline" href="{{ route('office.employees.create') }}"><x-hr-icon name="plus" /> Tambah karyawan</a>
        <a class="btn btn-outline" href="{{ route('office.accounts.index') }}">Kelola akun</a>
        <a class="btn btn-outline" href="{{ route('office.schedules.index') }}">Atur jadwal</a>
    </div>
    <section class="panel mb-4">
        <a class="action-link" href="{{ route('office.work-requests.index') }}">Izin, cuti dan lembur</a>
        <p class="mt-2 text-sm">Hari ini · Izin {{ $attendanceSummary['permission'] ?? 0 }} · Sakit {{ $attendanceSummary['sick'] ?? 0 }} · Cuti {{ $attendanceSummary['leave'] ?? 0 }}</p>
        <p class="text-sm">Menunggu tinjauan {{ \App\Models\WorkRequest::where('status','pending')->count() }}</p>
    </section>
    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-5">
        @foreach ([
            'Total karyawan' => [$employeeCount, 'users'],
            'Karyawan aktif' => [$activeEmployeeCount, 'account'],
            'Terjadwal kerja' => [$todayScheduleCount, 'calendar'],
            'Hadir' => [$attendanceSummary['present'], 'shield'],
            'Belum absen' => [$attendanceSummary['waiting'], 'clock'],
        ] as $label => [$count, $icon])
            <div @class(['panel', 'border-t-4 border-t-blue-600' => $label === 'Terjadwal kerja', 'border-t-4 border-t-emerald-600' => $label === 'Hadir', 'border-t-4 border-t-amber-500' => $label === 'Belum absen'])><dt class="flex items-center gap-2 text-sm text-slate-600"><x-hr-icon :name="$icon" class="hidden text-blue-700 sm:block"/>{{ $label }}</dt>
                <dd class="mt-2 text-3xl font-bold tabular-nums">{{ number_format($count, 0, ',', '.') }}</dd></div>
        @endforeach
    </dl>
    <div class="mt-5 grid gap-4 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
        <section class="panel">
            <h2 class="mb-4 font-semibold">Distribusi per bagian</h2>
            @if ($employeeCount)
                <ul class="space-y-3">
                @foreach ($distribution as $department)
                    <li><div class="mb-1 flex justify-between gap-3 text-sm"><span class="break-words">{{ $department->name }}</span><strong>{{ $department->employee_count }}</strong></div>
                        <div class="h-2 rounded-full bg-slate-100" aria-hidden="true"><div class="h-2 rounded-full bg-blue-600" style="width: {{ 100 * $department->employee_count / $employeeCount }}%"></div></div>
                    </li>
                @endforeach
                </ul>
            @else <p class="empty-state">Distribusi akan terisi setelah karyawan ditambahkan.</p> @endif
        </section>
        <section class="panel">
            <div class="mb-2 flex flex-wrap justify-between gap-2"><h2 class="font-semibold">Karyawan terbaru</h2><a class="action-link" href="{{ route('office.employees.index') }}">Lihat semua</a></div>
            <ul class="divide-y divide-slate-100">
                @forelse ($latestEmployees as $employee)
                    <li class="flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0 break-words"><p class="font-medium">{{ $employee->name }}</p><p class="text-sm text-slate-600">{{ $employee->position->department->name }} · {{ $employee->position->name }}</p></div>
                        <x-status-badge :active="$employee->is_active" />
                    </li>
                @empty <li class="empty-state">Belum ada karyawan yang terdaftar.</li> @endforelse
            </ul>
        </section>
    </div>
    <section class="panel mt-4">
        <div class="mb-3 flex flex-wrap justify-between gap-2"><h2 class="font-semibold">Perencanaan kerja hari ini</h2><a class="action-link" href="{{ route('office.schedules.index') }}">Buka jadwal</a></div>
        <dl class="grid grid-cols-3 gap-2 text-sm">
            @foreach (['Terlambat' => $attendanceSummary['late'], 'Tidak hadir' => $attendanceSummary['absent'], 'Dijadwalkan libur' => $todayOffCount] as $label => $count)
                <div><dt class="text-slate-600">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $count }}</dd></div>
            @endforeach
        </dl>
        <p class="mt-4 border-t border-slate-200 pt-3 text-sm text-slate-600">Terlambat termasuk dalam jumlah hadir. Belum absen berarti jadwal sudah dimulai dan belum berakhir. Tidak hadir ditampilkan setelah shift berakhir.</p>
    </section>
    <section class="panel mt-4">
        <h2 class="font-semibold">Aktivitas kehadiran terbaru</h2>
        <ul class="divide-y divide-slate-100">
            @forelse ($latestAttendance as $event)
                <li class="flex flex-wrap justify-between gap-2 py-3 text-sm">
                    <a class="action-link" href="{{ route('office.attendance.show', $event->attendance->work_schedule_id) }}">{{ $event->attendance->employee->name }}</a>
                    <span>{{ ['check_in' => 'Absen masuk', 'check_out' => 'Absen pulang', 'correction_approved' => 'Koreksi diterapkan', 'demo_seeded' => 'SIMULASI'][$event->event_type] ?? $event->event_type }} · <x-attendance-time :value="$event->event_at" /> WIB</span>
                </li>
            @empty <li class="empty-state">Belum ada aktivitas kehadiran yang tercatat.</li> @endforelse
        </ul>
    </section>
</x-office-layout>
