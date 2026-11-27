<h2 class="font-semibold">Informasi akun pribadi</h2>
<p class="mt-1 text-sm text-slate-600">Nama akun dan email dapat Anda ubah sendiri.</p>
<form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
    @csrf
    @method('PATCH')
    <div>
        <x-input-label for="name" value="Nama akun" />
        <x-text-input id="name" name="name" type="text" autocomplete="name" :value="old('name', $user->name)" class="mt-1 w-full" required />
        <x-input-error :messages="$errors->get('name')" class="mt-1" />
    </div>
    <div>
        <x-input-label for="email" value="Email akun" />
        <x-text-input id="email" name="email" type="email" autocomplete="email" :value="old('email', $user->email)" class="mt-1 w-full" required />
        <x-input-error :messages="$errors->get('email')" class="mt-1" />
    </div>
    <x-primary-button>Simpan profil</x-primary-button>
    @if (session('status') === 'profile-updated') <p role="status" class="text-sm text-emerald-800">Profil berhasil disimpan.</p> @endif
</form>
