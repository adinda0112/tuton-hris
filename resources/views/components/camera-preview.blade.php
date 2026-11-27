@props(['healthUrl' => '/local/camera/health'])
<section class="panel mx-auto max-w-xl" x-data="cameraPreview(@js($healthUrl))">
    <h2 class="text-lg font-semibold">Uji kamera perangkat</h2>
    <p class="mt-2 text-sm text-slate-600">Mulai hanya jika Anda ingin melihat preview lokal. Tidak ada gambar yang direkam, disimpan, atau dikirim. Deteksi wajah dan pencahayaan belum tersedia.</p>
    <div class="relative mt-5 aspect-[3/4] overflow-hidden rounded-xl bg-slate-900 sm:aspect-video">
        <video x-ref="preview" autoplay muted playsinline class="h-full w-full object-cover" aria-label="Preview kamera"></video>
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-1/4 inset-y-[15%] rounded-[50%] border-2 border-white/60"></div>
    </div>
    <p class="my-4 text-sm font-medium" role="status" aria-live="polite" x-text="status"></p>
    <div class="flex flex-wrap gap-3">
        <button type="button" class="btn btn-primary min-h-12" @click="start()" :disabled="busy || active">Mulai / coba lagi</button>
        <button type="button" class="btn btn-outline min-h-12" @click="stop()">Batal / hentikan</button>
    </div>
    <p class="mt-4 text-sm text-amber-800">Preview bukan bukti identitas. Absensi mandiri tetap terkunci; gunakan prosedur koreksi yang sah.</p>
</section>