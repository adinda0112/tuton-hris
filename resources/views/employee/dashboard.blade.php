<x-employee-layout title="Beranda">
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <section id="absensi" class="attendance-hero" x-data="{ label: @js($time), start: Date.parse(@js($clockStart)), anchor: performance.now() }" x-init="setInterval(() => label = new Intl.DateTimeFormat('id-ID',{ timeZone: 'Asia/Jakarta', hour:'2-digit', minute:'2-digit' }).format(new Date(start + performance.now() - anchor)), 1000)">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><p class="text-sm font-medium text-blue-100">{{ $date }}</p><p class="mt-2 text-4xl font-bold tabular-nums" x-text="label + ' WIB'">{{ $time }} WIB</p></div>
                <x-hr-icon name="clock" class="h-7 w-7 text-blue-200" />
            </div>
            <div class="mt-5 rounded-lg bg-white p-4 text-slate-900">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold">Kehadiran hari ini</h2>
                    @if ($schedule)<div class="flex flex-wrap gap-1"><x-attendance-result :schedule="$schedule" /></div>@endif
                </div>
                @if ($schedule)
                    <x-schedule-details :schedule="$schedule" />
                    <dl class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200 pt-3 text-sm">
                        <div><dt class="text-slate-600">Masuk aktual</dt><dd class="font-bold"><x-attendance-time :value="$schedule->attendance?->check_in_at" short /></dd></div>
                        <div><dt class="text-slate-600">Pulang aktual</dt><dd class="font-bold"><x-attendance-time :value="$schedule->attendance?->check_out_at" short /></dd></div>
                    </dl>
                @else <p class="text-sm text-slate-600">Belum ada jadwal yang ditugaskan untuk hari ini.</p> @endif
                @php($enrollmentStatus = $employee ? \App\Models\BiometricEnrollment::where('employee_id', $employee->id)->value('status') : null)
                <p class="mt-3 text-sm">Registrasi: {{ ['pending' => 'Menunggu registrasi', 'active' => 'Aktif', 'revoked' => 'Dicabut'][$enrollmentStatus] ?? 'Belum terdaftar' }}. Kamera belum dimulai.</p>
                <div class="mt-3 rounded-lg bg-slate-50 p-3 text-sm" x-data="{ secure: window.isSecureContext, supported: !!navigator.mediaDevices?.getUserMedia }">
                    <p x-text="!secure ? 'Perangkat: buka HTTPS terpercaya untuk akses kamera.' : (!supported ? 'Perangkat: API kamera tidak tersedia pada browser ini.' : 'Perangkat: API kamera tersedia; izin dan kamera fisik belum diuji.')"></p>
                    <p class="mt-2">Jika izin kamera ditolak, tinjau izin situs pada browser. Jika kamera tidak tersedia, hubungi office untuk prosedur koreksi.</p>
                    @if(!$enrollmentStatus || $enrollmentStatus === 'revoked')<p class="mt-2">Wajah belum terdaftar aktif. Hubungi office; pengumpulan biometrik saat ini belum dibuka.</p>@endif
                    <a class="action-link mt-2 inline-flex" href="{{ route('employee.attendance.index') }}">Buka riwayat dan ajukan koreksi</a>
                </div>
                <button class="btn btn-secondary mt-3 w-full" disabled>Scan wajah — belum tersedia</button>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button class="btn btn-secondary !cursor-default" disabled>Absen masuk</button>
                    <button class="btn btn-secondary !cursor-default" disabled>Absen pulang</button>
                </div>
                <p class="mt-2 text-sm text-slate-600">Absensi mandiri belum aktif. Gunakan riwayat kehadiran untuk mengajukan koreksi.</p>
            </div>
            <div class="mt-4"><x-camera-preview :health-url="route('employee.camera.health')" /></div>
        </section>
        <div class="space-y-4">
            <section class="panel">
                <div class="flex items-center gap-3">
                    <span class="avatar">{{ mb_strtoupper(mb_substr($employee?->name ?? auth()->user()->name, 0, 1)) }}</span>
                    <h2 class="min-w-0 break-words text-lg font-bold">Halo, {{ $employee?->name ?? auth()->user()->name }}</h2>
                </div>
                @if ($employee)<x-employee-details :employee="$employee" />
                @else <p class="mt-2 text-sm text-slate-600">Akun Anda belum dikaitkan dengan data karyawan. Hubungi office.</p> @endif
            </section>
            <section class="panel space-y-3">
                <h2 class="font-semibold">Informasi kerja</h2>
                <a class="btn btn-outline w-full justify-start" href="{{ route('employee.schedule') }}"><x-hr-icon name="calendar"/> Jadwal kerja</a>
                <a class="btn btn-outline w-full justify-start" href="{{ route('employee.attendance.index') }}"><x-hr-icon name="clock"/> Riwayat kehadiran</a>
                <a class="btn btn-outline w-full justify-start" href="{{ route('employee.work-requests.index') }}">Izin & cuti</a>
<a class="btn btn-outline w-full justify-start" href="{{ route('employee.work-requests.index',['category'=>'overtime']) }}">Lembur</a>
            </section>
        </div>
    </div>
</x-employee-layout>
