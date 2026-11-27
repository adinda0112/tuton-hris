@unless ($requiredChange ?? false)
    <h2 class="font-semibold">Ubah sandi</h2>
@endunless
<form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-4">
    @csrf
    @method('PUT')
    @foreach (['current_password' => ($requiredChange ?? false) ? 'Sandi sementara' : 'Sandi saat ini', 'password' => 'Sandi baru', 'password_confirmation' => 'Ulangi sandi baru'] as $field => $label)
        <div>
            <x-input-label :for="$field" :value="$label" />
            <x-text-input :id="$field" :name="$field" type="password" :autocomplete="$field === 'current_password' ? 'current-password' : 'new-password'" class="mt-1 w-full" required />
            <x-input-error :messages="$errors->updatePassword->get($field)" class="mt-1" />
        </div>
    @endforeach
    <x-primary-button>Simpan sandi</x-primary-button>
    @if (session('status') === 'password-updated') <p role="status" class="text-sm text-emerald-800">Sandi berhasil diubah.</p> @endif
</form>
