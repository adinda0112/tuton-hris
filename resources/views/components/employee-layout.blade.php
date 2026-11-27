@props(['title'])
@php
    $brand = app(\App\Services\CompanyBrand::class)->current();
    $links = ['employee.dashboard' => ['Beranda', 'home'], 'employee.attendance.index' => ['Riwayat', 'calendar'], 'profile.edit' => ['Profil', 'account']];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ $brand['name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<link rel="manifest" href="/manifest.webmanifest"><meta name="theme-color" content="#0f172a"></head>
<body class="min-h-dvh">
    <header class="bg-slate-900 text-white">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
            <a class="brand" href="{{ route('employee.dashboard') }}"><x-wordmark :name="$brand['name']" :company="$brand['company']" /></a>
            <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-ghost border border-slate-500">Keluar</button></form>
        </div>
    </header>
    <nav aria-label="Navigasi karyawan" class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white px-2 pb-[env(safe-area-inset-bottom)] sm:static sm:pb-0">
        <div class="mx-auto flex max-w-4xl justify-around sm:justify-start sm:gap-3 sm:px-6">
            @foreach ($links as $route => [$label, $icon])
                <a @class(['flex min-h-14 flex-1 flex-col items-center justify-center gap-1 px-2 py-1 text-xs font-semibold sm:flex-none sm:flex-row sm:gap-2 sm:text-sm', 'text-blue-700' => request()->routeIs($route), 'text-slate-600' => !request()->routeIs($route)])
                    @if (request()->routeIs($route)) aria-current="page" @endif href="{{ route($route) }}"><x-hr-icon :name="$icon"/>{{ $label }}</a>
                @if ($route === 'employee.dashboard')
                    <a class="flex min-h-14 flex-1 flex-col items-center justify-center gap-1 px-2 py-1 text-xs font-semibold text-slate-600 sm:flex-none sm:flex-row sm:gap-2 sm:text-sm" href="{{ route('employee.dashboard') }}#absensi"><x-hr-icon name="clock"/>Absensi</a>
                @endif
            @endforeach
        </div>
    </nav>
    <main class="mx-auto max-w-4xl px-4 pb-[calc(5rem+env(safe-area-inset-bottom))] pt-5 sm:px-6 sm:py-8">
<x-pwa-status />
        <h1 class="page-title mb-4">{{ $title }}</h1>
        <x-demo-banner />
        <x-page-feedback />
        {{ $slot }}
    </main>
</body>
</html>
