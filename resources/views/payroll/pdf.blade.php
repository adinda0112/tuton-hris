<!doctype html><html lang="id"><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#0f172a;font-size:11px} h1{font-size:24px} table{border-collapse:collapse;width:100%}th,td{padding:8px;border-bottom:1px solid #ddd} .num{text-align:right}.watermark{color:#92400e;font-weight:bold;font-size:16px}
</style><body>
<strong>CV TUTON · TUTON HRIS</strong>
<h1>{{ $entry?'Slip Gaji':'Rekap Penggajian' }}</h1>
<div class="watermark">{{ $period->simulation?'SIMULASI · ':'' }}{{ in_array($period->status,['final','paid'])?'FINAL':'DRAFT' }}</div>
<p>{{ $period->name }} · {{ $period->starts_on }} – {{ $period->ends_on }}</p>
<p>Referensi PR-{{ $period->id }}{{ $entry?'-'.$entry:'' }} · Terbit {{ now('Asia/Jakarta')->format('d/m/Y') }} WIB</p>
@if($entry)
@php($row=$rows->first())
@php($snap=json_decode($row->snapshot,true))
<p>{{ $snap['employee'] }} · {{ $snap['number'] }} · {{ $snap['department'] }} · {{ $snap['position'] }}</p>
<table><thead><tr><th>Komponen</th><th class="num">Nominal IDR</th></tr></thead><tbody>
@foreach($snap['lines'] as $line)<tr><td>{{ $line['name'] }}</td><td class="num">{{ $line['category']==='deduction'?'-':'' }}{{ number_format($line['amount'],0,',','.') }}</td></tr>@endforeach
</tbody></table>
<p class="num">Bruto Rp {{ number_format($row->gross,0,',','.') }} · Potongan Rp {{ number_format($row->deductions,0,',','.') }}</p>
<h2 class="num">Bersih Rp {{ number_format($row->net,0,',','.') }}</h2>
@else
<table><thead><tr><th>Karyawan</th><th class="num">Bruto IDR</th><th class="num">Potongan IDR</th><th class="num">Bersih IDR</th></tr></thead><tbody>
@foreach($rows as $row) @php($snap=json_decode($row->snapshot,true))
<tr><td>{{ $snap['number'] }} · {{ $snap['employee'] }}</td><td class="num">{{ number_format($row->gross,0,',','.') }}</td><td class="num">{{ number_format($row->deductions,0,',','.') }}</td><td class="num">{{ number_format($row->net,0,',','.') }}</td></tr>@endforeach
</tbody></table>
@endif
</body></html>