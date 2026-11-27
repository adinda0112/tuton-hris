@props(['schedule'])
@if ($schedule->is_working)
    <p class="font-semibold text-slate-900">{{ $schedule->shift_snapshot['name'] }}</p>
    <p class="text-sm text-slate-600">{{ substr($schedule->starts_at, 11, 5) }}–{{ substr($schedule->ends_at, 11, 5) }} WIB{{ substr($schedule->ends_at, 0, 10) !== $schedule->work_date ? ' (+1 hari)' : '' }}</p>
    <p class="text-sm text-slate-600">{{ $schedule->location_name }}</p>
@else
    <x-status-badge :active="false" no="Hari libur" />
@endif
