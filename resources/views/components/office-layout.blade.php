@props(['title'])
@php
    $groups = [
        'Ringkasan' => [['office.dashboard', 'Dashboard', 'home']],
        'Organisasi' => [
            ['office.employees.index', 'Data karyawan', 'users'], ['office.departments.index', 'Bagian', 'layers'],
            ['office.positions.index', 'Jabatan', 'case'], ['office.accounts.index', 'Manajemen akun', 'account'],
        ],
        'Kehadiran' => [
            ['office.attendance.index', 'Absensi', 'clock'], ['office.reports', 'Laporan', 'calendar'], ['office.work-requests.index', 'Izin, cuti & lembur', 'calendar'], ['office.biometrics.index', 'Registrasi biometrik', 'shield'],
            ['office.locations.index', 'Lokasi kerja', 'pin'], ['office.shifts.index', 'Shift kerja', 'clock'],
            ['office.schedules.index', 'Jadwal karyawan', 'calendar'],
        ],
        'Sistem' => auth()->user()->can('access-owner') ? [
            ['office.settings.edit', 'Pengaturan', 'settings'], ['office.kiosks.index', 'Perangkat kiosk', 'shield'], ['office.audit.index', 'Audit log', 'shield'],
        ] : [],
    ];
    $brand = app(\App\Services\CompanyBrand::class)->current();
    $user = auth()->user();
    $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | {{ $brand['name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<link rel="manifest" href="/manifest.webmanifest"><meta name="theme-color" content="#0f172a"></head>
<body>
<a href="#page-content" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-3">Lewati ke konten</a>
<div class="office-shell" x-data="{ collapsed: false }" :data-collapsed="collapsed">
    <aside class="desktop-sidebar sidebar" aria-label="Panel office">
        <a class="brand mb-7" href="{{ route('office.dashboard') }}"><x-wordmark :name="$brand['name']" :company="$brand['company']" /></a>
        <x-office-navigation :groups="$groups" />
        @can('access-payroll')
            <section class="mt-5"><p class="nav-group">Keuangan</p><a class="nav-item" href="{{ route('office.payroll') }}" title="Penggajian" @if(request()->routeIs('office.payroll*')) aria-current="page" @endif><x-hr-icon name="case"/><span class="nav-label">Penggajian</span></a></section>
        @endcan
    </aside>
    <div class="min-w-0">
        <header class="topbar">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" class="btn btn-ghost lg:hidden" aria-label="Buka navigasi" @click="$refs.drawer.showModal()"><x-hr-icon name="menu"/></button>
                <button type="button" class="btn btn-ghost hidden lg:inline-flex" aria-label="Ubah ukuran sidebar" :aria-expanded="!collapsed" @click="collapsed = !collapsed"><x-hr-icon name="menu"/></button>
                <nav aria-label="Breadcrumb" class="truncate text-sm text-slate-600">
                    @unless (request()->routeIs('office.dashboard'))<a href="{{ route('office.dashboard') }}" class="hidden sm:inline">Office</a><span class="mx-2 hidden sm:inline" aria-hidden="true">/</span>@endunless
                    <span aria-current="page">{{ $title }}</span>
                </nav>
            </div>
            <details class="account-menu">
                <summary aria-label="Menu akun" class="flex cursor-pointer list-none items-center gap-2">
                    <span class="avatar">{{ $initial }}</span><span class="hidden max-w-40 truncate text-sm font-semibold sm:inline">{{ $user->name }}</span><x-hr-icon name="chevron" class="h-4 w-4"/>
                </summary>
                <div class="account-popover">
                    <p class="break-words px-3 py-2 text-sm font-semibold">{{ $user->name }}<span class="block text-xs font-normal text-slate-600">{{ ucfirst($user->role) }}</span></p>
                    <a href="{{ route('profile.edit') }}">Profil</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf <button>Keluar</button></form>
                </div>
            </details>
        </header>
        <main id="page-content" class="page-content">
<x-pwa-status />
            <h1 class="page-title">{{ $title }}</h1>
            <x-demo-banner />
            <x-page-feedback />
            {{ $slot }}
        </main>
    </div>
    <dialog x-ref="drawer" class="office-drawer" aria-label="Navigasi office" @click.self="$refs.drawer.close()">
        <div class="sidebar min-h-full">
            <div class="mb-6 flex items-center justify-between gap-2">
                <a class="brand" href="{{ route('office.dashboard') }}"><x-wordmark :name="$brand['name']" :company="$brand['company']" /></a>
                <button type="button" class="btn btn-ghost" aria-label="Tutup navigasi" @click="$refs.drawer.close()"><x-hr-icon name="close"/></button>
            </div>
            <x-office-navigation :groups="$groups" />
            @can('access-payroll')<a class="nav-item mt-4" href="{{ route('office.payroll') }}" @if(request()->routeIs('office.payroll*')) aria-current="page" @endif><x-hr-icon name="case"/>Penggajian</a>@endcan
        </div>
    </dialog>
</div>
</body>
</html>
