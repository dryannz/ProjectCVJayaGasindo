@php
    $petugas = $petugas ?? auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Area laporan pimpinan {{ config('perusahaan.nama') }}.">
    <meta name="theme-color" content="#0b1f3a">
    <title>@yield('title', 'Area Pimpinan') | {{ config('perusahaan.nama') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f7f4ec] font-sans text-slate-900 antialiased">
    <a href="#pimpinan-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-yellow-400 focus:px-4 focus:py-3 focus:font-bold focus:text-[#071a31]">Lewati ke konten utama</a>
    <header class="border-b border-white/10 bg-[#0b1f3a] text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-8">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <a href="{{ route('pimpinan.dashboard') }}" class="flex min-h-11 items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-yellow-300">
                    <x-logo class="h-11 w-11 rounded-xl text-lg" width="44" height="44" />
                    <span class="text-xs font-extrabold uppercase leading-5 tracking-[0.13em]">Area<br>Pimpinan</span>
                </a>
                <nav aria-label="Navigasi pimpinan">
                    <a href="{{ route('pimpinan.dashboard') }}" @if (request()->routeIs('pimpinan.dashboard')) aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-xl bg-yellow-400 px-4 text-sm font-bold text-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300">Dashboard</a>
                </nav>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-sm font-bold text-white">{{ $petugas->namapetugas }}</p>
                    <p class="text-xs text-slate-300">{{ $petugas->role }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-lg border border-white/30 px-4 py-2 text-sm font-bold text-white transition hover:border-yellow-300 hover:text-yellow-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300 active:bg-white/10">Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <main id="pimpinan-content" class="mx-auto max-w-7xl px-5 py-8 sm:px-8 lg:py-10">
        @yield('content')
    </main>
    <footer class="border-t border-slate-200 bg-white px-5 py-5 text-center text-sm text-slate-600 sm:px-8">
        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 font-bold text-[#0b1f3a] underline decoration-red-500 decoration-2 underline-offset-4 transition hover:bg-yellow-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke Beranda</a>
    </footer>
    @stack('scripts')
</body>
</html>
