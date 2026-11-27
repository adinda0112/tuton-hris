<x-office-layout title="Perangkat tablet kiosk">
<p class="page-intro">Owner mengelola identitas perangkat. Pendaftaran tidak mengaktifkan absensi. Kredensial dipakai hanya untuk demo terisolasi.</p>
<form method="GET" class="toolbar"><label>Cari nama atau kode <x-text-input name="q" :value="request('q')"/></label><button class="btn btn-outline">Cari</button></form>
<div class="space-y-3">@forelse($devices as $device)
<article class="panel"><div class="flex flex-wrap justify-between gap-3"><div class="min-w-0 break-words"><h2 class="font-semibold">{{ $device->name }}</h2><p>{{ $device->code }} · {{ $device->location->name }}</p></div><x-status-badge :active="$device->is_active"/></div>
<p class="mt-2 text-sm text-slate-600">Terdaftar {{ $device->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · Aktivitas terakhir {{ $device->last_seen_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum ada' }}</p>
<form method="POST" action="{{ route('office.kiosks.update',$device) }}" class="mt-4 flex flex-wrap items-end gap-3">@csrf @method('PUT')
<label>Tindakan <select name="action"><option value="revoke">Nonaktifkan / cabut akses</option><option value="rotate">Aktifkan dengan kredensial baru</option></select></label>
<label>Kredensial baru (untuk aktivasi)<input type="password" name="password" minlength="32" maxlength="72" autocomplete="new-password"></label>
<label class="text-sm"><input type="checkbox" name="confirmed" value="1" required> Konfirmasi perubahan</label><button class="btn btn-outline">Simpan</button></form></article>
@empty <p class="panel">Belum ada perangkat terdaftar.</p>@endforelse</div>
<div class="my-4">{{ $devices->links('office.pagination') }}</div>
<form class="form-panel" method="POST" action="{{ route('office.kiosks.store') }}">@csrf<h2 class="font-semibold">Daftarkan perangkat</h2>
<div class="field-grid"><label>Nama perangkat <input name="name" required maxlength="100" value="{{ old('name') }}"></label><label>Kode unik <input name="code" required pattern="[A-Z0-9-]{3,40}" maxlength="40" placeholder="TABLET-GUDANG-01" value="{{ old('code') }}"></label>
<label>Lokasi <select name="work_location_id" required>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></label>
<label>Kredensial acak 32–72 karakter <input name="password" type="password" required minlength="32" maxlength="72" autocomplete="new-password"></label></div>
<p class="text-sm text-slate-600">Buat kredensial unik melalui password manager dan simpan di tempat aman. Aplikasi menyimpan hash saja. Jangan memakai sandi akun pribadi.</p>
<label class="text-sm"><input type="checkbox" name="confirmed" value="1" required> Saya mengonfirmasi pendaftaran perangkat</label><button class="btn btn-primary">Daftarkan</button></form>
</x-office-layout>