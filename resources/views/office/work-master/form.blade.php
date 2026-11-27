<x-office-layout :title="($record->exists ? 'Ubah ' : 'Tambah ').strtolower($label)">
    <p class="page-intro">Kolom bertanda * wajib diisi.</p>
    <form class="form-panel" method="POST" action="{{ $record->exists ? route($prefix.'.update', $record) : route($prefix.'.store') }}">
        @csrf
        @if ($record->exists) @method('PUT') @endif
        <div class="field-grid">
            <x-work-field name="code" label="Kode *" :value="$record->code" required maxlength="24" />
            <x-work-field name="name" label="Nama *" :value="$record->name" required maxlength="120" />
        </div>
        @if ($location)
            <label>Jenis lokasi *<select name="location_type" required>
                @foreach ($types as $value => $type)
                    <option value="{{ $value }}" @selected(old('location_type', $record->location_type) === $value)>{{ $type }}</option>
                @endforeach
            </select></label>
            <label>Alamat <textarea name="address" rows="3" maxlength="1000">{{ old('address', $record->address) }}</textarea></label>
            <div class="field-grid">
                <x-work-field name="latitude" label="Lintang" type="number" step="0.000001" min="-90" max="90" :value="$record->latitude" />
                <x-work-field name="longitude" label="Bujur" type="number" step="0.000001" min="-180" max="180" :value="$record->longitude" />
                <x-work-field name="radius_meters" label="Radius (meter)" type="number" min="1" max="10000" :value="$record->radius_meters" />
            </div>
            <x-work-toggle name="geofence_enabled" label="Simpan konfigurasi validasi lokasi" :value="$record->geofence_enabled" />
            <p class="text-sm text-slate-600">Validasi lokasi akan digunakan saat modul absensi tersedia.</p>
        @else
            <div class="field-grid">
                <x-work-field name="start_time" label="Jam masuk WIB *" type="time" :value="substr($record->start_time ?? '', 0, 5)" required />
                <x-work-field name="end_time" label="Jam pulang WIB *" type="time" :value="substr($record->end_time ?? '', 0, 5)" required />
                <x-work-field name="break_minutes" label="Istirahat (menit) *" type="number" min="0" :value="$record->break_minutes ?? 0" required />
                <x-work-field name="late_tolerance_minutes" label="Toleransi (menit) *" type="number" min="0" :value="$record->late_tolerance_minutes ?? 0" required />
            </div>
            <p class="text-sm text-slate-600">Jam pulang yang lebih awal dari jam masuk berarti shift berakhir pada hari berikutnya.</p>
        @endif
        <x-work-toggle name="is_active" label="Aktif untuk penugasan baru" :value="$record->is_active ?? true" />
        @if ($record->exists)
            <label class="check-row"><input type="checkbox" required> Saya sudah memeriksa perubahan ini.</label>
        @endif
        <div class="flex flex-wrap gap-3"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline" href="{{ route($prefix.'.index') }}">Batal</a></div>
    </form>
</x-office-layout>
