@php($brand = app(\App\Services\CompanyBrand::class)->current())
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brand['name'] }} | {{ $brand['company'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="min-h-dvh lg:grid lg:grid-cols-[minmax(20rem,2fr)_minmax(32rem,3fr)]">
        <aside class="auth-brand-panel bg-slate-900 px-5 py-5 text-white sm:px-8 lg:flex lg:flex-col lg:p-12">
            <a class="brand w-fit" href="{{ route('login') }}"><x-wordmark :name="$brand['name']" :company="$brand['company']" /></a>
            <div class="hidden max-w-lg lg:my-auto lg:block">
                <div class="mb-4 text-xs font-semibold uppercase tracking-widest text-blue-300">Operasional & SDM</div>
                <p class="text-4xl font-bold leading-tight tracking-tight">Sistem internal {{ $brand['company'] }}</p>
                <p class="mt-4 max-w-sm text-base leading-7 text-slate-300">Kelola data karyawan, jadwal kerja, dan akses perusahaan dari satu tempat.</p>
                <div class="mt-8 rounded-lg border border-slate-700 bg-slate-800/60 p-4"><x-dispatch-illustration /></div>
            </div>
        </aside>
        <main class="mx-auto flex w-full max-w-lg flex-col justify-center px-5 py-8 sm:px-8 lg:py-12">
            <div class="auth-form">{{ $slot }}</div>
        </main>
    </div>
</body>
</html>
