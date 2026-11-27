<x-dynamic-component :component="$user->role === 'employee' ? 'employee-layout' : 'office-layout'" title="Profil">
    <div class="max-w-2xl space-y-5">
        @if ($user->role === 'employee')
            <section class="panel">
                <h2 class="font-semibold">Data resmi perusahaan</h2>
                <p class="mt-1 text-sm text-slate-600">Hubungi office untuk mengubah data ini.</p>
                @if ($user->employee)
                    <p class="mt-3 text-sm font-medium">{{ $user->employee->name }}</p>
                    <x-employee-details :employee="$user->employee" />
                @else
                    <p class="mt-3 text-sm text-slate-600">Akun belum dikaitkan dengan data karyawan.</p>
                @endif
            </section>
        @endif
        <section class="panel">
            @include('profile.partials.update-profile-information-form')
        </section>
        <section class="panel">
            @include('profile.partials.update-password-form')
        </section>
    </div>
</x-dynamic-component>
