@php
    $linkBase = 'inline-flex min-h-11 shrink-0 items-center justify-between gap-4 rounded-xl border px-4 text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]';
    $linkActive = 'border-[#0b1f3a] bg-[#0b1f3a] text-white';
    $linkIdle = 'border-slate-200 bg-white text-[#0b1f3a] hover:border-[#0b1f3a]';
@endphp

<aside class="h-fit min-w-0 lg:sticky lg:top-28">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-red-600">Jelajah</p>
            <h2 class="mt-2 text-2xl font-black text-[#0b1f3a]">Kategori</h2>
        </div>
        <span class="text-xs font-bold text-slate-500">{{ $kategoris->count() + ($uncategorizedCount > 0 ? 1 : 0) }} pilihan</span>
    </div>
    <nav class="mt-5 flex gap-2 overflow-x-auto pb-2 lg:grid lg:overflow-visible" aria-label="Kategori katalog">
        <a href="{{ route('katalog.index') }}#daftar" @if ($selectedKategori === '') aria-current="page" @endif class="{{ $linkBase }} {{ $selectedKategori === '' ? $linkActive : $linkIdle }}">
            <span>Semua produk</span>
        </a>
        @foreach ($kategoris as $kategori)
            <a href="{{ route('katalog.kategori', ['kategori' => $kategori->slug]) }}#daftar" @if ($selectedKategori === $kategori->slug) aria-current="page" @endif class="{{ $linkBase }} {{ $selectedKategori === $kategori->slug ? $linkActive : $linkIdle }}">
                <span>{{ $kategori->nama }}</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $kategori->barang_jasa_aktif_count }}</span>
            </a>
        @endforeach
        @if ($uncategorizedCount > 0)
            <a href="{{ route('katalog.index', ['kategori' => 'lainnya']) }}#daftar" @if ($selectedKategori === 'lainnya') aria-current="page" @endif class="{{ $linkBase }} {{ $selectedKategori === 'lainnya' ? $linkActive : $linkIdle }}">
                <span>Lainnya</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $uncategorizedCount }}</span>
            </a>
        @endif
    </nav>
</aside>
