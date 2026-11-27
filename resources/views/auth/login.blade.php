<x-guest-layout>
    <h1 class="page-title">Masuk ke akun Anda</h1>
    <p class="page-intro">Gunakan akun kerja untuk mengakses sistem internal perusahaan.</p>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ visible: false, busy: false }" @submit="busy = true" @pageshow.window="busy = false">
        @csrf
        <div>
            <x-input-label for="email" value="Email akun" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="password" value="Sandi" />
            <div class="relative mt-1">
                <input id="password" name="password" type="password" :type="visible ? 'text' : 'password'" class="w-full !pr-12" autocomplete="current-password" required>
                <button type="button" class="btn btn-ghost absolute inset-y-0 right-0 px-2 text-slate-600" :aria-pressed="visible" aria-controls="password" @click="visible = !visible" :aria-label="visible ? 'Sembunyikan sandi' : 'Tampilkan sandi'" aria-label="Tampilkan sandi">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/><path x-show="visible" d="m4 4 16 16"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="check-row"><input type="checkbox" name="remember"> Ingat saya</label>
            @if (\App\Http\Middleware\EnsurePasswordRecoveryIsAvailable::enabled())
                <a class="action-link" href="{{ route('password.request') }}">Lupa sandi?</a>
            @endif
        </div>
        <button class="btn btn-primary w-full" :disabled="busy" x-text="busy ? 'Sedang masuk…' : 'Masuk'">Masuk</button>
    </form>
    <p class="mt-5 border-t border-slate-200 pt-4 text-sm text-slate-600">Kendala akun? Hubungi admin office.</p>
</x-guest-layout>
