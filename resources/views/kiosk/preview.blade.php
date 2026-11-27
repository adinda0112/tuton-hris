<x-kiosk-layout title="Kiosk demonstrasi">
<div x-data="kioskDemo(@js($serverTime))" @input="touch()" @click="touch()">
<section class="panel mb-4 flex flex-wrap justify-between gap-3"><div><h2 class="font-semibold">{{ $device->name }}</h2><p class="text-slate-600">{{ $device->location->name }}</p></div>
<div><p x-text="date"></p><p class="text-3xl font-bold tabular-nums" x-text="clock"></p><p role="status" x-text="connection" class="text-sm"></p></div></section>
<div class="grid gap-5 lg:grid-cols-2"><section class="panel space-y-4">
<p class="font-medium text-amber-900">Uji model dan pencatatan SIMULASI merupakan dua aksi terpisah.</p>
<label class="block">ID demonstrasi <input x-model="employeeId" class="mt-2 min-h-12 w-full" maxlength="30" autocomplete="off" placeholder="DEMO-001" aria-describedby="demo-id-help"></label>
<p id="demo-id-help" class="text-sm text-slate-600">Masukkan ID sintetis saja. ID dikirim hanya saat mencatat SIMULASI.</p>
<div class="grid grid-cols-2 gap-3"><button class="btn min-h-12" :class="action==='check_in'?'btn-primary':'btn-outline'" :aria-pressed="action==='check_in'" @click="action='check_in'">Absen masuk</button><button class="btn min-h-12" :class="action==='check_out'?'btn-primary':'btn-outline'" :aria-pressed="action==='check_out'" @click="action='check_out'">Absen pulang</button></div>
<p role="status" class="rounded-lg bg-slate-50 p-4">Verifikasi identitas dan PAD belum tersedia. Tidak ada hasil cocok/tidak cocok pada demo ini.</p>
<details><summary class="cursor-pointer text-sm">Uji teknis (opsional)</summary><form method="POST" action="{{ route('kiosk.fixture.run') }}" >@csrf
    <input type="hidden" name="action" :value="action">
    <button class="btn btn-outline min-h-12" :disabled="!action">Uji model dengan fixture sintetis</button>
</form></details>
<form method="POST" action="{{ route('kiosk.attendance.demo') }}" @submit="if (!beginSubmit()) $event.preventDefault()">@csrf
    <input type="hidden" name="action" :value="action">
    <input type="hidden" name="employee_number" :value="employeeId.trim()">
    <button class="btn btn-primary min-h-12" :disabled="!ready || submitting || !action || !employeeId.trim()" x-text="submitting ? 'Menyimpan…' : (ready ? 'Catat absensi SIMULASI' : 'Menunggu koneksi…')">Menunggu koneksi…</button>
</form>
<div class="flex flex-wrap gap-3"><button class="btn btn-outline min-h-12" @click="reset()">Batal / mulai ulang</button><form method="POST" action="{{ route('kiosk.disconnect') }}" @submit="if (!window.confirm('Putuskan tablet dari sesi ini?')) $event.preventDefault()">@csrf<button class="btn btn-outline min-h-12">Putuskan perangkat</button></form></div>
<p class="text-sm text-slate-600">State dibersihkan setelah 60 detik tanpa aktivitas atau saat tab ditinggalkan. Untuk koreksi kehadiran, hubungi office.</p>
</section><x-camera-preview :health-url="route('kiosk.health')" /></div></div>
</x-kiosk-layout>
