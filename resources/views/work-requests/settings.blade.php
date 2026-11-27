<x-office-layout title="Pengaturan pengajuan kerja">
<a class="btn btn-outline mb-4" href="{{ route('office.work-requests.index') }}">Kembali ke pengajuan</a>
<p class="mb-4">Semua jenis memerlukan tinjauan. Klasifikasi pembayaran menunggu kebijakan perusahaan.</p>
@foreach($types->concat([new \App\Models\WorkRequestType(['active'=>true])]) as $type)
<form class="form-panel flex flex-wrap gap-3 mb-3" method="POST" action="{{ route('office.work-requests.type',$type->exists ? $type->id : []) }}">
@csrf
<label>Kode <input name="code" value="{{ $type->code }}" required maxlength="24"></label>
<label>Nama <input name="name" value="{{ $type->name }}" required maxlength="100"></label>
<label>Kategori <select name="category">@foreach(['permission'=>'Izin','sick'=>'Sakit','leave'=>'Cuti','overtime'=>'Lembur'] as $key=>$label)<option value="{{ $key }}" @selected($type->category===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Ketentuan <input name="terms" value="{{ $type->terms }}" maxlength="1000"></label>
@foreach(['active'=>'Aktif','uses_balance'=>'Gunakan saldo cuti','attachment_required'=>'Wajib lampiran','retroactive'=>'Boleh retroaktif'] as $key=>$label)<label><input type="checkbox" name="{{ $key }}" value="1" @checked($type->{$key})> {{ $label }}</label>@endforeach
<button class="btn btn-primary">{{ $type->exists?'Simpan jenis':'Tambah jenis' }}</button></form>
@endforeach
<form method="POST" action="{{ route('office.work-requests.adjust') }}" class="form-panel flex flex-wrap gap-3 mb-4">@csrf
<h2 class="w-full font-semibold">Penyesuaian saldo</h2>
<label>Karyawan <select name="employee_id">@foreach($employees as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label>
<label>Tahun <input name="year" type="number" value="{{ now('Asia/Jakarta')->year }}" required></label>
<label>Hari (+/−) <input name="days" type="number" required></label>
<label>Alasan <input name="notes" required maxlength="250"></label><button class="btn btn-primary">Sesuaikan</button></form>
<section class="panel mb-4"><h2 class="font-semibold">Ledger saldo</h2>
@foreach($ledger as $item)<p>{{ $item->name }} · {{ $item->year }} · {{ $item->days }} hari ({{ $item->kind }}) · {{ $item->notes }}</p>@endforeach
{{ $ledger->links() }}</section>
<form method="POST" action="{{ route('office.work-requests.reviewer') }}" class="form-panel flex flex-wrap gap-3">@csrf
<h2 class="w-full font-semibold">Izin peninjau office</h2>
<label>Akun <select name="user_id">@foreach($offices as $person)<option value="{{ $person->id }}">{{ $person->name }} · {{ in_array($person->id,$reviewers)?'Peninjau':'Tanpa izin' }}</option>@endforeach</select></label>
<label>Tindakan <select name="enabled"><option value="1">Berikan</option><option value="0">Cabut</option></select></label>
<button class="btn btn-primary">Simpan izin</button></form>
</x-office-layout>