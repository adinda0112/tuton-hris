<x-guest-layout>
    <h1 class="text-xl font-semibold text-slate-900">Ganti sandi sementara</h1>
    <p class="mt-2 text-sm text-slate-600">Buat sandi baru untuk melanjutkan ke TUTON HRIS.</p>
    <div class="mt-5">@include('profile.partials.update-password-form', ['requiredChange' => true])</div>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button class="text-sm underline">Keluar</button>
    </form>
</x-guest-layout>
