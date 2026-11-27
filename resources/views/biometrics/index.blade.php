<x-office-layout title="Registrasi biometrik">
    @if(app(\App\Services\AttendanceDemo::class)->enabled())
        <a class="btn btn-outline mb-4" href="{{ route('office.vision-fixture') }}">Uji model dengan fixture sintetis</a>
    @endif
    <p class="page-intro">Kelola kesiapan registrasi. Pengumpulan wajah, aktivasi, dan verifikasi belum tersedia. Permohonan tidak mengambil data biometrik.</p>
    <form class="toolbar" method="GET"><label>Cari nama atau ID <x-text-input name="q" type="search" :value="request('q')" /></label><button class="btn btn-primary">Cari</button><a class="btn btn-outline" href="{{ route('office.biometrics.index') }}">Reset</a>
    @if(app()->environment('local', 'testing'))<a class="btn btn-outline" href="{{ route('camera.index') }}">Uji kamera lokal</a>@endif</form>
    <div class="space-y-3">
    @foreach($employees as $employee)
        @php($enrollment = $enrollments->get($employee->id))
        <article class="panel flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 break-words"><h2 class="font-semibold">{{ $employee->name }}</h2><p class="text-sm text-slate-600">{{ $employee->employee_number }} · {{ $employee->is_active ? 'Karyawan aktif' : 'Karyawan nonaktif' }}</p><p class="text-sm text-slate-600">{{ $employee->position?->department?->name }} · {{ $employee->position?->name }}</p>
                <p class="mt-2 font-medium">{{ ['pending' => 'Menunggu registrasi', 'active' => 'Aktif', 'revoked' => 'Dicabut'][$enrollment?->status] ?? 'Belum terdaftar' }}</p>
                <p class="mt-1 text-xs text-slate-600">Model: {{ $enrollment?->model_version ?? 'Belum dipilih' }} · Registrasi: {{ $enrollment?->enrolled_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum dilakukan' }}</p>
                <p class="text-xs text-slate-600">Perubahan: {{ $enrollment?->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—' }} WIB · Petugas ID: {{ $enrollment?->operator_id ?? '—' }}</p>
            </div>
            @if(($employee->is_active && (!$enrollment || $enrollment->status === 'revoked')) || ($enrollment && $enrollment->status !== 'revoked'))
            <form method="POST" action="{{ route('office.biometrics.update', $employee) }}" class="space-y-3">
                @csrf @method('PUT')
                <input type="hidden" name="action" value="{{ $enrollment && $enrollment->status !== 'revoked' ? 'revoke' : 'request' }}">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirmed" value="1" required> Saya mengonfirmasi perubahan status</label>
                <button class="btn btn-outline">{{ $enrollment && $enrollment->status !== 'revoked' ? 'Cabut enrollment' : 'Ajukan registrasi' }}</button>
            </form>
            @endif
        </article>
    @endforeach
    </div>
    <p class="result-count">{{ $employees->total() }} karyawan</p>{{ $employees->links('office.pagination') }}
</x-office-layout>