@php
    $petugas = $petugas ?? auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Area laporan pimpinan {{ config('perusahaan.nama') }}.">
    <meta name="theme-color" content="#0b1f3a">
    <title>@yield('title', 'Area Pimpinan') | {{ config('perusahaan.nama') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f7f4ec] font-sans text-slate-900 antialiased">
    <a href="#pimpinan-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-yellow-400 focus:px-4 focus:py-3 focus:font-bold focus:text-[#071a31]">Lewati ke konten utama</a>
    <x-header-area area="Pimpinan" menu="Dashboard" :beranda="route('pimpinan.dashboard')" :aktif="request()->routeIs('pimpinan.dashboard')" />
    <main id="pimpinan-content" class="mx-auto max-w-7xl px-5 py-8 sm:px-8 lg:py-10">
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><p class="font-bold">Periksa kembali data yang dikirim.</p><ul class="mt-2 list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
    <footer class="border-t border-slate-200 bg-white px-5 py-5 text-center text-sm text-slate-600 sm:px-8">
        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 font-bold text-[#0b1f3a] underline decoration-red-500 decoration-2 underline-offset-4 transition hover:bg-yellow-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke Beranda</a>
    </footer>
    @stack('scripts')
</body>
</html>
