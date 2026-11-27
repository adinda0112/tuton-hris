<x-office-layout title="Periode penggajian">
<a class="btn btn-outline mb-4" href="{{ route('office.payroll') }}">Kembali ke penggajian</a>
<section class="panel mb-4"><h2 class="font-semibold text-lg break-words">{{ $period->name }}</h2>
<p>{{ $period->starts_on }} – {{ $period->ends_on }} · {{ $period->status }} @if($period->simulation) · SIMULASI @endif</p>
<div class="grid gap-3 sm:grid-cols-3 mt-3">
@foreach(['gross'=>'Bruto','deductions'=>'Potongan','net'=>'Bersih'] as $key=>$label)<div><p>{{ $label }}</p><p class="font-bold tabular-nums">Rp {{ number_format($totals->{$key}??0,0,',','.') }}</p></div>@endforeach
</div><p class="mt-2">{{ $totals->count }} karyawan</p>
@if($period->paid_at)<p>Pembayaran dicatat · {{ $period->payment_reference }}</p>@endif
</section>
@php($actions = match($period->status){'draft'=>['calculate'=>'Hitung','cancel'=>'Batalkan'],'calculated'=>['calculate'=>'Hitung ulang','review'=>'Masuk review','cancel'=>'Batalkan'],'review'=>array_filter(['calculate'=>'Hitung ulang','finalize'=>$period->simulation?'Finalisasi':null,'cancel'=>'Batalkan']),'final'=>$period->simulation?['pay'=>'Catat pembayaran simulasi']:[],default=>[]})
@if($actions)
<form method="POST" action="{{ route('office.payroll.change',$period->id) }}" class="form-panel flex flex-wrap items-end gap-3 mb-4">@csrf
<label>Tindakan <select name="action">@foreach($actions as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
@if($period->status==='final')<label>Referensi <input name="reference" maxlength="120" required></label>@endif
<label><input type="checkbox" name="confirmed" value="1" required> Konfirmasi tindakan</label>
<button class="btn btn-primary">Simpan</button></form>
@endif
@if(in_array($period->status,['calculated','review','final','paid']))
<div class="flex flex-wrap gap-2 mb-4">@foreach(['csv'=>'CSV','pdf'=>'PDF'] as $key=>$label)
<form method="POST" action="{{ route('office.payroll.export',[$period->id,$key]) }}">@csrf<button class="btn btn-outline">Unduh rekap {{ $label }}</button></form>
@endforeach</div>@endif
<div class="space-y-2">@foreach($entries as $row)
@php($snap = json_decode($row->snapshot??'{}',true))
<a href="{{ route('office.payroll.entry',[$period->id,$row->id]) }}" class="panel flex flex-wrap justify-between gap-2">
<span class="break-words">{{ $snap['employee'] ?? $row->name }} @if(!empty($snap['warnings'])) · Perlu pemeriksaan @endif</span><strong>Rp {{ number_format($row->net,0,',','.') }}</strong></a>
@endforeach{{ $entries->links() }}</div>
</x-office-layout>