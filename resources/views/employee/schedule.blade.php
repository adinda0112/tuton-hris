<x-employee-layout title="Jadwal kerja">
    <p class="page-intro">Riwayat dan penugasan kerja Anda dalam WIB.</p>
    <div class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
        @forelse ($records as $record)
            <article class="p-4">
                <p class="mb-2 font-semibold">{{ \Carbon\CarbonImmutable::parse($record->work_date)->locale('id')->isoFormat('dddd, D MMM YYYY') }}</p>
                <x-schedule-details :schedule="$record" />
                @if ($record->notes)<p class="mt-2 text-sm">{{ $record->notes }}</p>@endif
            </article>
        @empty
            <div class="empty-state"><x-hr-icon name="calendar" class="mx-auto mb-3 text-blue-700"/>
                <p class="font-semibold">Belum ada jadwal yang ditugaskan untuk Anda.</p>
                <p class="mt-1">Jadwal, shift, dan lokasi muncul setelah office menyimpan penugasan.</p>
                <a class="action-link mt-3 inline-flex" href="{{ route('employee.dashboard') }}">Kembali ke beranda</a>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $records->links('office.pagination') }}</div>
</x-employee-layout>
