<x-office-layout title="Rincian payroll">
<a class="btn btn-outline mb-4" href="{{ route('office.payroll.period',$period->id) }}">Kembali ke periode</a>
<section class="panel space-y-3">
<h2 class="font-semibold">{{ $snapshot['employee']??'Belum dihitung' }} · {{ $snapshot['number']??'—' }}</h2>
<p>{{ $period->name }} · {{ $period->status }} @if($period->simulation) · SIMULASI @endif</p>
<p>{{ $snapshot['department']??'—' }} · {{ $snapshot['position']??'—' }}</p>
@foreach($snapshot['warnings']??[] as $warning)<p class="rounded bg-amber-50 p-2">{{ $warning }}</p>@endforeach
@foreach($snapshot['lines']??[] as $line)
<div class="flex flex-wrap justify-between gap-2 border-b py-2"><span>{{ $line['name'] }} · {{ isset($line['effective'])?'Tetap':'Manual' }} @if(isset($line['reason'])) · {{ $line['reason'] }} @endif</span><span>{{ $line['category']==='deduction'?'−':'' }}Rp {{ number_format($line['amount'],0,',','.') }}</span></div>
@endforeach
<p>Bruto Rp {{ number_format($row->gross,0,',','.') }} · Potongan Rp {{ number_format($row->deductions,0,',','.') }}</p>
<p class="text-xl font-bold">Bersih Rp {{ number_format($row->net,0,',','.') }}</p>
@if($period->finalized_at)<p>Difinalisasi {{ \Carbon\CarbonImmutable::parse($period->finalized_at,'UTC')->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMMM YYYY, HH.mm') }} WIB · Peninjau #{{ $period->reviewed_by }}</p>@endif
</section>
@if(isset($snapshot['attendance']))<section class="panel mt-4"><h2 class="font-semibold">Ringkasan kehadiran</h2>
@foreach(['working_days'=>'Hari kerja','present'=>'Hadir','absent'=>'Tidak hadir','permission'=>'Izin','sick'=>'Sakit','leave'=>'Cuti','late_minutes'=>'Menit terlambat','approved_overtime_minutes'=>'Menit lembur disetujui','approved_corrections'=>'Koreksi disetujui'] as $key=>$label)
<p>{{ $label }} · {{ $snapshot['attendance'][$key] }}</p>@endforeach
<p class="mt-2 text-sm">@if(!($snapshot['attendance']['working_days'] ?? 0)) Tidak ada jadwal kerja pada snapshot periode ini. @endif Kehadiran dan lembur belum dikonversi otomatis menjadi nominal.</p></section>@endif
@if($row->snapshot && in_array($period->status,['calculated','review','final','paid']))
<form class="my-4" method="POST" action="{{ route('office.payroll.export',[$period->id,'pdf',$row->id]) }}">@csrf<button class="btn btn-outline">Unduh slip PDF</button></form>
@endif
@if(in_array($period->status,['draft','calculated','review']))
<form class="form-panel flex flex-wrap gap-3 mt-4" method="POST" action="{{ route('office.payroll.adjust',$period->id) }}">@csrf
<input type="hidden" name="entry_id" value="{{ $row->id }}">
<h2 class="w-full font-semibold">Penyesuaian manual</h2>
<label>Komponen <select name="component_id" required>@foreach($components as $component)<option value="{{ $component->id }}">{{ $component->name }}</option>@endforeach</select></label>
<label>Nominal IDR <input name="amount" type="number" min="0" max="100000000000" required></label>
<label>Alasan <input name="reason" maxlength="250" required></label>
<button class="btn btn-primary">Simpan penyesuaian</button></form>
@endif
</x-office-layout>