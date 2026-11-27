<x-office-layout title="Jadwal karyawan">
    <p class="page-intro">Tinjau penugasan shift, lokasi, dan hari libur dalam WIB.</p>
    <form method="GET" class="toolbar">
        <label>Bulan <input type="month" name="month" value="{{ $month->format('Y-m') }}"></label>
        <label>Bagian <select name="department_id"><option value="">Semua bagian</option>
            @foreach ($departments as $department)<option value="{{ $department->id }}" @selected(($filters['department_id'] ?? null) == $department->id)>{{ $department->name }}</option>@endforeach
        </select></label>
        <label>Karyawan <select name="employee_id"><option value="">Semua karyawan</option>
            @foreach ($employees as $employee)<option value="{{ $employee->id }}" @selected(($filters['employee_id'] ?? null) == $employee->id)>{{ $employee->name }}</option>@endforeach
        </select></label>
        <label>Nama atau ID <x-text-input type="search" name="q" :value="$filters['q'] ?? ''" /></label>
        <button class="btn btn-outline">Terapkan</button>
        <a href="{{ route('office.schedules.create') }}" class="btn btn-primary sm:ml-auto">Tugaskan jadwal</a>
    </form>
    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Navigasi bulan">
        <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['month' => $month->subMonth()->format('Y-m'), 'page' => null]) }}">Bulan sebelumnya</a>
        <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['month' => now('Asia/Jakarta')->format('Y-m'), 'page' => null]) }}">Hari Ini</a>
        <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['month' => $month->addMonth()->format('Y-m'), 'page' => null]) }}">Bulan berikutnya</a>
    </nav>
    <details class="panel mb-5 hidden md:block" open>
        <summary class="cursor-pointer font-semibold">Kalender · {{ $month->locale('id')->isoFormat('MMMM YYYY') }}</summary>
        <div class="mt-4 grid grid-cols-7 gap-1 text-sm">
            @foreach (\App\Models\AttendanceSetting::DAYS as $day)<div class="px-2 py-1 font-medium text-slate-600">{{ $day }}</div>@endforeach
            @for ($blank = 1; $blank < $month->dayOfWeekIso; $blank++)<div aria-hidden="true"></div>@endfor
            @for ($day = 1; $day <= $month->daysInMonth; $day++)
                @php($summary = $days->get($month->day($day)->toDateString()))
                <div class="min-h-16 rounded-md border border-slate-200 px-2 py-1"><p class="font-semibold">{{ $day }} @if($month->day($day)->isSameDay(now('Asia/Jakarta')))<span class="status-badge status-active">Hari ini</span>@endif</p>
                    @if ($summary)<p class="text-blue-800">{{ $summary->working }} kerja</p><p class="text-slate-600">{{ $summary->total - $summary->working }} libur</p>@endif
                </div>
            @endfor
        </div>
        <p class="mt-3 text-xs text-slate-600">Biru menunjukkan penugasan kerja. Abu-abu menunjukkan hari libur.</p>
    </details>
    <h2 class="mb-3 font-semibold">Agenda penugasan</h2>
    <div class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
        @forelse ($records as $record)
            <article class="grid gap-2 p-4 sm:grid-cols-[7rem_minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-start">
                <time datetime="{{ $record->work_date }}" class="font-semibold">{{ \Carbon\CarbonImmutable::parse($record->work_date)->locale('id')->isoFormat('D MMM YYYY') }}</time>
                <div class="min-w-0 break-words"><p class="font-medium">{{ $record->employee->name }}</p><p class="text-sm text-slate-600">{{ $record->employee->employee_number }}</p></div>
                <div class="min-w-0 break-words"><x-schedule-details :schedule="$record" />
                    @if ($record->notes)<p class="mt-1 text-sm">{{ $record->notes }}</p>@endif
                </div>
                @if ($record->employee->is_active)<a href="{{ route('office.schedules.create', ['schedule' => $record->id]) }}" class="action-link">Ganti jadwal</a>@endif
            </article>
        @empty <p class="empty-state">Belum ada penugasan untuk periode dan filter ini.</p> @endforelse
    </div>
    <p class="result-count">{{ $records->total() }} penugasan</p>
    {{ $records->links('office.pagination') }}
</x-office-layout>
