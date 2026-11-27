@props(['schedule'])
@php($record = $schedule->attendance)
<span class="status-badge @if($record) status-active @endif">{{ \App\Services\AttendanceOverview::label($schedule) }}</span>
@if ($record?->late_minutes)<span class="status-badge status-warning">Terlambat {{ $record->late_minutes }} mnt</span>@endif
@if ($record?->early_leave_minutes)<span class="status-badge status-warning">Pulang awal {{ $record->early_leave_minutes }} mnt</span>@endif
