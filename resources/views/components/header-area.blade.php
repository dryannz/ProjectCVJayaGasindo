{{-- Header area Pimpinan dan Teknisi: logo, nama area, menu utama, akun, dan tombol keluar. --}}
@props(['area', 'beranda', 'menu', 'aktif' => false])

@php
    $akun = auth()->user();
@endphp

<header class="border-b border-white/10 bg-[#0b1f3a] text-white">
    <div class="mx-auto flex min-h-20 max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3 sm:px-8">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
            <a href="{{ $beranda }}" class="flex min-h-11 items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-yellow-300">
                <x-logo class="h-11 w-11 rounded-xl text-lg" width="44" height="44" />
                <span class="text-xs font-extrabold uppercase leading-5 tracking-[0.13em]">Area<br>{{ $area }}</span>
            </a>
            <nav aria-label="Navigasi {{ strtolower($area) }}">
                <a href="{{ $beranda }}" @if ($aktif) aria-current="page" @endif @class([
                    'inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300',
                    'bg-yellow-400 text-[#0b1f3a]' => $aktif,
                    'text-slate-200 hover:bg-white/10 hover:text-white' => ! $aktif,
                ])>{{ $menu }}</a>
            </nav>
        </div>
        <div class="flex w-full min-w-0 items-center justify-between gap-4 sm:w-auto">
            <a href="{{ route('akun.show') }}" @if (request()->routeIs('akun.*')) aria-current="page" @endif class="min-h-11 min-w-0 rounded-lg border border-white/30 px-4 py-1 transition hover:border-yellow-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300 active:bg-white/10 sm:text-right">
                <span class="sr-only">Profil saya:</span>
                <span class="block truncate text-sm font-bold text-white">{{ $akun->namapetugas }}</span>
                <span class="block text-xs text-slate-300">{{ \App\Models\Petugas::ROLES[$akun->role] ?? $akun->role }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="min-h-11 rounded-lg border border-white/30 px-4 py-2 text-sm font-bold text-white transition hover:border-yellow-300 hover:text-yellow-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300 active:bg-white/10">Keluar</button>
            </form>
        </div>
    </div>
</header>
