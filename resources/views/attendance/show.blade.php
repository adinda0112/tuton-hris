<x-dynamic-component :component="$office ? 'office-layout' : 'employee-layout'" title="Detail kehadiran">
    @php($record = $schedule->attendance)
    <a class="action-link mb-4 inline-block" href="{{ route($prefix.'.index', ['from' => $schedule->work_date, 'until' => $schedule->work_date]) }}">Kembali ke daftar</a>
    <div class="panel max-w-3xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h2 class="text-xl font-bold">{{ $schedule->employee->name }}</h2><p class="text-sm text-slate-600">{{ $schedule->employee->employee_number }} · {{ $schedule->work_date }} WIB</p></div>
            <div><x-attendance-result :schedule="$schedule" /></div>
        </div>
        <div class="mt-4 grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-3">
            <div><p class="mb-1 text-sm font-medium">Penugasan</p><x-schedule-details :schedule="$schedule" /></div>
            @foreach (['check_in' => 'Masuk', 'check_out' => 'Pulang'] as $key => $label)
                <div><p class="mb-1 text-sm font-medium">{{ $label }}</p><x-attendance-time :value="$record?->{$key.'_at'}" />
                    <p class="text-sm text-slate-600">{{ ['manual_correction' => 'Koreksi manual', 'mobile' => 'HP karyawan', 'demo' => 'SIMULASI'][$record?->{$key.'_source'} ?? ''] ?? '' }}</p>
                </div>
            @endforeach
        </div>
    </div>
    <section class="mt-5 max-w-3xl space-y-3">
        <h2 class="font-bold">Koreksi kehadiran</h2>
        @forelse ($schedule->corrections->sortByDesc('id') as $correction)
            <article class="panel space-y-2 text-sm">
                <div class="flex flex-wrap justify-between gap-2"><p class="font-semibold">{{ ['check_in' => 'Jam masuk', 'check_out' => 'Jam pulang', 'both' => 'Jam masuk dan pulang'][$correction->correction_type] }}</p>
                    <span @class(['status-badge', 'status-active' => $correction->status === 'approved', 'status-warning' => $correction->status === 'pending', 'bg-red-50 text-red-800' => $correction->status === 'rejected'])>{{ ['approved' => 'Disetujui', 'pending' => 'Menunggu persetujuan', 'rejected' => 'Ditolak'][$correction->status] }}</span></div>
                <p class="break-words">{{ $correction->reason }}</p>
                @if($correction->status === 'pending')<p class="rounded-md bg-slate-50 p-3">Catatan saat ini: masuk <x-attendance-time :value="$record?->check_in_at" /> · pulang <x-attendance-time :value="$record?->check_out_at" /> WIB</p>@endif
                <p>Usulan masuk <x-attendance-time :value="$correction->requested_check_in_at" /> · Usulan pulang <x-attendance-time :value="$correction->requested_check_out_at" /> WIB</p>
                <p class="text-slate-600">Pengaju {{ $correction->requester->name }}</p>
                @if ($correction->reviewed_at)
                    <p class="text-slate-600">Ditinjau {{ $correction->reviewer->name }} · <x-attendance-time :value="$correction->reviewed_at" /> WIB</p>
                    <p class="break-words">{{ $correction->review_notes }}</p>
                @elseif ($office && auth()->user()->can('review-attendance') && auth()->id() !== $correction->requested_by)
                    <form class="space-y-2 border-t border-slate-200 pt-3" method="POST" action="{{ route('office.attendance.review', [$schedule, $correction]) }}">
                        @csrf
                        <label class="block">Keputusan <select name="decision" required><option value="">Pilih keputusan</option><option value="approved">Setujui</option><option value="rejected">Tolak</option></select></label>
                        <label class="block">Catatan peninjauan <textarea name="review_notes" class="block w-full" required maxlength="500" rows="2"></textarea></label>
                        <label class="check-row"><input type="checkbox" required> Saya sudah memeriksa usulan dan keputusan ini.</label>
                        <button class="btn btn-primary">Simpan keputusan</button>
                    </form>
                @endif
            </article>
        @empty <p class="text-sm text-slate-600">Belum ada permohonan koreksi untuk tanggal ini.</p> @endforelse
        @if ($canRequest)
            <form class="form-panel" method="POST" action="{{ route($prefix.'.correction', $schedule) }}" x-data="{ type: @js(old('correction_type', 'both')) }">
                @csrf
                <h3 class="font-semibold">Ajukan koreksi</h3>
                <label>Jenis koreksi <select name="correction_type" x-model="type" required><option value="both">Jam masuk dan pulang</option><option value="check_in">Jam masuk</option><option value="check_out">Jam pulang</option></select></label>
                <div class="field-grid">
                    <div x-show="type !== 'check_out'"><label for="requested_check_in_at">Jam masuk (WIB)</label><input id="requested_check_in_at" name="requested_check_in_at" type="datetime-local" :disabled="type === 'check_out'" :required="type !== 'check_out'" value="{{ old('requested_check_in_at') }}"></div>
                    <div x-show="type !== 'check_in'"><label for="requested_check_out_at">Jam pulang (WIB)</label><input id="requested_check_out_at" name="requested_check_out_at" type="datetime-local" :disabled="type === 'check_in'" :required="type !== 'check_in'" value="{{ old('requested_check_out_at') }}"></div>
                </div>
                <label>Alasan <textarea name="reason" required maxlength="500" rows="3">{{ old('reason') }}</textarea></label>
                <button class="btn btn-primary">Ajukan koreksi</button>
            </form>
        @endif
    </section>
    @if ($office && $record)
        <section class="panel mt-5 max-w-3xl"><h2 class="mb-3 font-semibold">Jejak pencatatan</h2>
            <ul class="space-y-3">
                @foreach ($record->events->sortByDesc('id') as $event)
                    <li class="text-sm">
                        <strong>{{ ['check_in' => 'Jam masuk dicatat', 'check_out' => 'Jam pulang dicatat', 'correction_approved' => 'Koreksi diterapkan', 'demo_seeded' => 'Data SIMULASI'][$event->event_type] ?? $event->event_type }}</strong> · <x-attendance-time :value="$event->event_at" /> WIB
                        @if ($event->changes)
                            <div class="text-slate-600">Masuk <x-attendance-time :value="$event->changes['before']['check_in_at'] ?? null" /> → <x-attendance-time :value="$event->changes['after']['check_in_at'] ?? null" /></div>
                            <div class="text-slate-600">Pulang <x-attendance-time :value="$event->changes['before']['check_out_at'] ?? null" /> → <x-attendance-time :value="$event->changes['after']['check_out_at'] ?? null" /></div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-dynamic-component>
