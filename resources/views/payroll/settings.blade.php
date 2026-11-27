<x-office-layout title="Komponen dan konfigurasi gaji">
<a class="btn btn-outline mb-4" href="{{ route('office.payroll') }}">Kembali ke penggajian</a>
<p class="mb-4 text-sm">Komponen baru nonaktif sampai dipilih aktif. Komponen yang pernah dipakai hanya dapat diaktifkan atau dinonaktifkan.</p>
@foreach($components->concat([(object)['id'=>null,'code'=>'','name'=>'','category'=>'earning','method'=>'fixed','active'=>false]]) as $item)
<form class="form-panel flex flex-wrap gap-3 mb-3" method="POST" action="{{ route('office.payroll.component',$item->id?[$item->id]:[]) }}">@csrf
<label>Kode <input name="code" value="{{ $item->code }}" maxlength="24" required></label>
<label>Nama <input name="name" value="{{ $item->name }}" maxlength="100" required></label>
<label>Kategori <select name="category"><option value="earning" @selected($item->category==='earning')>Pendapatan</option><option value="deduction" @selected($item->category==='deduction')>Potongan</option></select></label>
<label>Metode <select name="method"><option value="fixed" @selected($item->method==='fixed')>Tetap</option><option value="manual" @selected($item->method==='manual')>Manual</option></select></label>
<label><input type="checkbox" name="active" value="1" @checked($item->active)> Aktif</label>
<button class="btn btn-primary">{{ $item->id?'Simpan':'Tambah komponen' }}</button></form>
@endforeach
<form class="form-panel flex flex-wrap gap-3 mb-4" method="POST" action="{{ route('office.payroll.rate') }}">@csrf
<h2 class="w-full font-semibold">Tambahkan konfigurasi bertanggal</h2>
<label>Karyawan <select name="employee_id">@foreach($employees->where('is_active',true) as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label>
<label>Komponen <select name="salary_component_id" required>@foreach($components->where('active',true)->where('method','fixed') as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
<label>Berlaku mulai <input type="date" name="effective" required></label>
<label>Nominal IDR <input type="number" min="0" max="100000000000" name="amount" required></label>
<label>Alasan <input name="reason" required maxlength="250"></label>
<button class="btn btn-primary">Simpan konfigurasi</button></form>
<section class="panel"><h2 class="font-semibold">Riwayat konfigurasi</h2>
@forelse($rates as $rate)<p class="border-b py-3 break-words">{{ $rate->employee }} · {{ $rate->component }} · {{ $rate->effective }} · Rp {{ number_format($rate->amount,0,',','.') }} · {{ $rate->reason }}</p>
@empty<p>Belum ada konfigurasi.</p>@endforelse
{{ $rates->links() }}</section>
</x-office-layout>