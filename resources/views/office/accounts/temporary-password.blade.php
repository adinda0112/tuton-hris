<div>
    <x-input-label :for="$prefix.'_password'" value="Sandi sementara" />
    <p class="mt-1 text-sm text-slate-600">Gunakan minimal 16 karakter dengan huruf besar, huruf kecil, angka, dan simbol. Sampaikan sandi sementara kepada pemilik akun melalui saluran pribadi yang aman.</p>
    <x-text-input :id="$prefix.'_password'" name="password" type="password" autocomplete="new-password" minlength="16" maxlength="72" class="mt-1 w-full" required />
    <x-input-error :messages="$passwordErrors->get('password')" class="mt-1" />
</div>
<div>
    <x-input-label :for="$prefix.'_confirmation'" value="Ulangi sandi sementara" />
    <x-text-input :id="$prefix.'_confirmation'" name="password_confirmation" type="password" autocomplete="new-password" minlength="16" maxlength="72" class="mt-1 w-full" required />
</div>
