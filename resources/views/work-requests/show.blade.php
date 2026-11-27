<x-dynamic-component :component="$office ? 'office-layout' : 'employee-layout'" :title="$record->type->name">
@php($prefix = ($office?'office':'employee').'.work-requests.')
@php($labels = ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak','cancelled'=>'Dibatalkan'])
<a class="btn btn-outline mb-4" href="{{ route($prefix.'index') }}">Kembali</a>
<section class="panel space-y-3">
<h2 class="font-semibold">{{ $record->employee->name }} · {{ $labels[$record->status] }}</h2>
<p>{{ $record->from }} – {{ $record->until }} · {{ $record->days }} hari kerja</p>
<p>Diajukan oleh {{ $record->requester->name }} pada {{ $record->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.</p>
<p class="break-words">{{ $record->reason }}</p>
@if($record->minutes)<p>Diajukan {{ $record->minutes }} menit · Disetujui {{ $record->approved_minutes ?? '—' }} menit</p>@endif
@if($record->attachment)<a class="action-link" href="{{ route($prefix.'attachment',$record) }}">Unduh lampiran privat</a>@endif
<ul class="space-y-1">@foreach($record->schedules as $shift)<li>{{ $shift->work_date }} · {{ $shift->starts_at }} – {{ $shift->ends_at }} WIB @if($record->category !== 'overtime' && $shift->attendance) · Ada absensi aktual @endif</li>@endforeach</ul>
</section>
@if(($review && in_array($record->status,['pending','approved'])) || ($record->requested_by===auth()->id() && $record->status==='pending'))
<form method="POST" action="{{ route($prefix.'decide',$record) }}" class="form-panel space-y-3 mt-4">
@csrf
<label>Keputusan <select name="decision">
@if($review && $record->status==='pending')<option value="approved">Setujui</option><option value="rejected">Tolak</option>@endif
@if($record->status==='approved' || $record->requested_by===auth()->id())<option value="cancelled">Batalkan</option>@endif
</select></label>
@if($record->category==='overtime' && $review && $record->status==='pending')<label>Menit disetujui <input type="number" name="minutes" min="1" max="{{ $record->minutes }}"></label>@endif
<label class="block">Catatan <textarea name="notes" maxlength="500" class="w-full" required></textarea></label>
<button class="btn btn-primary">Simpan keputusan</button>
</form>
@endif
<section class="panel mt-4"><h2 class="font-semibold">Riwayat keputusan</h2>
@forelse($timeline as $entry)<p class="mt-2 break-words">{{ $entry->name }} · {{ \Carbon\CarbonImmutable::parse($entry->created_at,'UTC')->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $labels[$entry->previous] }} → {{ $labels[$entry->status] }} · {{ $entry->notes }}</p>@empty<p>Belum ada keputusan.</p>@endforelse
</section>
</x-dynamic-component>