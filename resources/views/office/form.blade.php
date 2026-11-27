@php
    $prefix = 'office.'.$section;
    $title = ($record->exists ? 'Ubah ' : 'Tambah ').strtolower($label);
    $parentField = ['positions' => 'department_id', 'employees' => 'position_id'][$section] ?? null;
    $parentLabel = $section === 'positions' ? 'Bagian' : 'Jabatan';
@endphp
<x-office-layout :title="$title">
    <p class="page-intro">Isi identitas dan status sesuai data resmi perusahaan.</p>
    <form method="POST" action="{{ $record->exists ? route($prefix.'.update', $record) : route($prefix.'.store') }}" class="form-panel">
        @csrf
        @if ($record->exists) @method('PUT') @endif
        @if ($section === 'employees')
            <div>
                <x-input-label for="employee_number" value="ID karyawan" />
                <x-text-input class="mt-1 w-full" id="employee_number" name="employee_number" maxlength="40" :value="old('employee_number', $record->employee_number)" required />
                <x-input-error class="mt-1" :messages="$errors->get('employee_number')" />
            </div>
        @endif
        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input class="mt-1 w-full" id="name" name="name" :maxlength="$section === 'employees' ? 150 : 100" :value="old('name', $record->name)" required />
            <x-input-error class="mt-1" :messages="$errors->get('name')" />
        </div>
        @if ($parentField)
            <div>
                <x-input-label :for="$parentField" :value="$parentLabel" />
                <select class="mt-1 w-full rounded-md border-slate-300" id="{{ $parentField }}" name="{{ $parentField }}" required>
                    <option value="">Pilih {{ strtolower($parentLabel) }}</option>
                    @foreach ($options as $option)
                        <option value="{{ $option->id }}" @selected(old($parentField, $record->{$parentField}) == $option->id)>
                            {{ $option->name }}@if($section === 'employees') ({{ $option->department->name }})@endif
                            @if (!$option->is_active || ($section === 'employees' && !$option->department->is_active)) · Nonaktif @endif
                        </option>
                    @endforeach
                </select>
                @if ($options->isEmpty())
                    <p class="mt-2 text-sm text-slate-600">Tambahkan atau aktifkan {{ strtolower($parentLabel) }} melalui menu {{ $parentLabel }}.</p>
                @endif
                <x-input-error class="mt-1" :messages="$errors->get($parentField)" />
            </div>
        @endif
        @if ($section === 'employees')
            <div>
                <x-input-label for="hired_on" value="Tanggal masuk kerja (opsional)" />
                <x-text-input class="mt-1 w-full" type="date" id="hired_on" name="hired_on" :value="old('hired_on', $record->hired_on?->format('Y-m-d'))" />
                <x-input-error class="mt-1" :messages="$errors->get('hired_on')" />
            </div>
        @endif
        <div>
            <x-input-label for="is_active" value="Status" />
            <select class="mt-1 w-full rounded-md border-slate-300" id="is_active" name="is_active" required>
                <option value="1" @selected((bool) old('is_active', $record->is_active ?? true))>Aktif</option>
                <option value="0" @selected(!(bool) old('is_active', $record->is_active ?? true))>Nonaktif</option>
            </select>
            <x-input-error class="mt-1" :messages="$errors->get('is_active')" />
        </div>
        <div class="flex items-center gap-4">
            <button class="btn btn-primary">Simpan</button>
            <a class="text-sm underline" href="{{ route($prefix.'.index') }}">Batal</a>
        </div>
    </form>
</x-office-layout>
