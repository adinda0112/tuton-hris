<x-kiosk-layout title="Pasangkan perangkat demonstrasi">
    <form method="POST" action="{{ route('kiosk.authenticate') }}" class="form-panel mx-auto max-w-lg">@csrf
        <p class="text-sm text-slate-600">Gunakan kredensial perangkat yang didaftarkan owner pada database demo. Ini bukan login karyawan.</p>
        <label>Kode perangkat <input name="code" required maxlength="40" autocomplete="off" class="w-full" value="{{ old('code') }}"></label>
        <label>Kredensial perangkat <input name="password" type="password" required maxlength="72" autocomplete="off" class="w-full"></label>
        <button class="btn btn-primary min-h-12">Pasangkan perangkat</button>
        <p class="text-sm text-amber-900">Preview kamera saja. Tidak ada pencatatan absensi operasional.</p>
    </form>
</x-kiosk-layout>