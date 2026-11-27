<x-office-layout :title="$preset ? 'Ganti jadwal' : 'Tugaskan jadwal'">
    <p class="page-intro">Tentukan penugasan individu atau kelompok, maksimal 31 hari per penyimpanan.</p>
    <form method="POST" action="{{ route('office.schedules.store') }}" class="form-panel" x-data="{ scope: @js(old('scope', 'employee')), day: @js(old('day_type', $preset ? ($preset->is_working ? 'work' : 'off') : 'default')) }">
        @csrf
        <label>Cakupan *<select name="scope" x-model="scope">
            <option value="employee">Individu</option><option value="department">Massal berdasarkan bagian</option><option value="position">Massal berdasarkan jabatan</option>
        </select></label>
        @foreach (['employee' => ['Karyawan', $employees], 'department' => ['Bagian', $departments], 'position' => ['Jabatan', $positions]] as $key => [$label, $options])
            <label x-show="scope === '{{ $key }}'">{{ $label }} *<select name="{{ $key }}_id" :disabled="scope !== '{{ $key }}'" :required="scope === '{{ $key }}'">
                <option value="">Pilih {{ strtolower($label) }}</option>
                @foreach ($options as $option)<option value="{{ $option->id }}" @selected(old($key.'_id', $key === 'employee' ? $preset?->employee_id : null) == $option->id)>{{ $option->name }}{{ $key === 'employee' ? ' · '.$option->employee_number : '' }}</option>@endforeach
            </select></label>
        @endforeach
        <div class="field-grid">
            <x-work-field name="from" label="Tanggal mulai *" type="date" :value="$preset?->work_date ?? $today" required />
            <x-work-field name="until" label="Tanggal akhir *" type="date" :value="$preset?->work_date ?? $today" required />
        </div>
        <label>Jenis hari *<select name="day_type" x-model="day">
            <option value="default">Ikuti hari kerja default perusahaan</option><option value="work">Hari kerja untuk semua tanggal</option><option value="off">Hari libur untuk semua tanggal</option>
        </select></label>
        <div class="field-grid" x-show="day !== 'off'">
            <label>Shift <select name="work_shift_id" :disabled="day === 'off'">
                <option value="">Default · {{ $settings->defaultShift->name }}</option>
                @foreach ($shifts as $shift)<option value="{{ $shift->id }}" @selected(old('work_shift_id', $preset?->work_shift_id) == $shift->id)>{{ $shift->name }}</option>@endforeach
            </select></label>
            <label>Lokasi *<select name="work_location_id" :disabled="day === 'off'" :required="day !== 'off'">
                <option value="">Pilih lokasi aktif</option>
                @foreach ($locations as $location)<option value="{{ $location->id }}" @selected(old('work_location_id', $preset?->work_location_id) == $location->id)>{{ $location->name }}</option>@endforeach
            </select></label>
        </div>
        @if ($locations->isEmpty())<p class="text-sm text-slate-600" x-show="day !== 'off'">Tambahkan <a class="action-link" href="{{ route('office.locations.create') }}">lokasi aktif</a> untuk hari kerja.</p>@endif
        <label>Catatan <textarea name="notes" rows="3" maxlength="500">{{ old('notes', $preset?->notes) }}</textarea></label>
        <label class="check-row"><input type="checkbox" name="replace" value="1" @checked(old('replace', $preset !== null))> Ganti jadwal yang sudah ada pada periode ini. Riwayat tetap tersimpan.</label>
        <div class="flex gap-3"><button class="btn btn-primary">Simpan penugasan</button><a class="btn btn-outline" href="{{ route('office.schedules.index') }}">Batal</a></div>
    </form>
</x-office-layout>
