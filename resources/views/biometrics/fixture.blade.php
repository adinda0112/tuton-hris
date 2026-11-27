<x-dynamic-component :component="$employee ? 'employee-layout' : 'office-layout'" title="Uji model wajah">
    <section class="panel space-y-4">
        <h2 class="font-semibold">SIMULASI · Fixture sintetis dari server</h2>
        <p>Runner {{ $available ? 'terkonfigurasi; model diperiksa saat uji' : 'belum dikonfigurasi' }}. Pengujian tidak menggunakan kamera atau data wajah karyawan.</p>
        <p class="text-sm">Belum ada keputusan identitas atau liveness. Gunakan prosedur koreksi untuk kehadiran.</p>
        <form method="POST" class="space-y-3">@csrf
            <label>Alur simulasi
                <select name="action">
                    @if(!$employee)<option value="enroll">Registrasi</option>@endif
                    <option value="check_in">Masuk</option><option value="check_out">Pulang</option>
                </select>
            </label>
            <button type="submit" class="btn btn-primary">Jalankan fixture</button>
        </form>
        @if($employee)
            <section class="border-t pt-4">
                <h2 class="font-semibold">Catat absensi simulasi</h2>
                <p class="text-sm">Catatan hanya masuk ke database demo. Aksi ini tidak menggunakan hasil model.</p>
                <form method="POST" action="{{ route('employee.attendance.demo') }}" class="mt-3 flex flex-wrap gap-2">
                    @csrf
                    <button class="btn btn-primary min-h-12" name="action" value="check_in">Simulasi masuk</button>
                    <button class="btn btn-outline min-h-12" name="action" value="check_out">Simulasi pulang</button>
                </form>
                <x-camera-preview :health-url="route('employee.vision-fixture')" />
            </section>
            <a class="action-link" href="{{ route('employee.attendance.index') }}">Riwayat dan koreksi</a>
        @else
            <a class="action-link" href="{{ route('office.biometrics.index') }}">Kembali ke registrasi</a>
        @endif
    </section>
</x-dynamic-component>
