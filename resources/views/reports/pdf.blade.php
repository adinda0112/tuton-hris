<!doctype html><meta charset="utf-8"><style>body{font:10pt DejaVu Sans,sans-serif}table{width:100%;border-collapse:collapse}thead{display:table-header-group}td,th{border-bottom:1px solid #ddd;padding:6px;text-align:left}tr{page-break-inside:avoid}</style>
<h1>CV TUTON · Laporan kehadiran</h1>
@if($simulation)<h2>SIMULASI</h2>@endif
<p>{{ $from }} – {{ $until }} WIB. Terbit {{ $issued }}.</p>
<p>@foreach($data as $key=>$value) @if(in_array($key,['department','employee','position','location','shift'])) {{ $key }} #{{ $value }} · @endif @endforeach</p>
<p>@foreach($summary as $key=>$count) {{ $labels[$key] }} {{ $count }} · @endforeach</p>
<table><thead><tr><th>Tanggal</th><th>ID</th><th>Karyawan</th><th>Status</th><th>Terlambat (menit)</th><th>Koreksi</th></tr></thead><tbody>
@foreach($rows as $row)<tr><td>{{ $row->work_date }}</td><td>{{ $row->employee->employee_number }}</td><td>{{ $row->employee->name }}</td><td>{{ \App\Services\AttendanceOverview::label($row) }}</td><td>{{ $row->attendance?->late_minutes??0 }}</td><td>{{ $row->corrections_count }}</td></tr>@endforeach
</tbody></table>