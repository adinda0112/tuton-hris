<x-office-layout title="Pengaturan perusahaan">
    <p class="page-intro">Nilai ini dipakai sebagai default pada penugasan baru.</p>
    <form class="form-panel" action="{{ route('office.settings.update') }}" method="POST">
        @csrf @method('PUT')
        <h2 class="font-semibold">Identitas dan waktu</h2>
        <div class="field-grid">
            <x-work-field name="company_name" label="Nama perusahaan *" :value="$settings->company_name" required maxlength="120" />
            <x-work-field name="application_name" label="Nama aplikasi *" :value="$settings->application_name" required maxlength="120" />
        </div>
        <p class="text-sm"><strong>Zona jadwal</strong> {{ $settings->timezone }} (WIB)</p>
        <fieldset><legend>Hari kerja default *</legend><div class="flex flex-wrap gap-x-4 gap-y-2">
            @foreach ($days as $value => $label)
                <label class="check-row"><input type="checkbox" name="working_days[]" value="{{ $value }}" @checked(in_array($value, (array) old('working_days', $settings->working_days)))> {{ $label }}</label>
            @endforeach
        </div></fieldset>
        <label>Shift default *<select name="default_shift_id" required>
            @foreach ($shifts as $shift)<option value="{{ $shift->id }}" @selected(old('default_shift_id', $settings->default_shift_id) == $shift->id)>{{ $shift->name }}</option>@endforeach
        </select></label>
        <p class="text-sm text-slate-600">Toleransi default diambil dari shift terpilih. Shift default saat ini memiliki toleransi {{ $settings->defaultShift->late_tolerance_minutes }} menit.</p>
        <fieldset><legend>Rencana metode absensi *</legend>
            @foreach (['mobile' => 'HP karyawan', 'kiosk' => 'Tablet kantor'] as $value => $label)
                <label class="check-row"><input type="checkbox" name="attendance_methods[]" value="{{ $value }}" @checked(in_array($value, (array) old('attendance_methods', $settings->attendance_methods)))> {{ $label }}</label>
            @endforeach
        </fieldset>
        <x-work-toggle name="location_validation" label="Rencanakan validasi lokasi" :value="$settings->location_validation" />
        <p class="text-sm text-slate-600">Metode absensi dan validasi lokasi belum diterapkan.</p>
        <button class="btn btn-primary">Simpan pengaturan</button>
    </form>
</x-office-layout>
