@extends('layouts.admin')

@section('title', 'Stok dan Mutasi')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-black leading-tight text-[#0b1f3a]">Stok dan mutasi</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Stok barang fisik. Menipis: sisa 1 sampai batas minimum tiap produk (bawaan {{ $threshold }}). Habis: sisa 0.</p>
            </div>
            <a href="{{ route('admin.produk.index', ['tipe' => 'fisik']) }}" class="inline-flex min-h-11 w-fit items-center rounded-lg border border-[#0b1f3a] bg-white px-4 text-sm font-bold text-[#0b1f3a] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kelola produk fisik</a>
        </div>

        <section id="daftar" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6" aria-labelledby="stock-list-title">
            <h2 id="stock-list-title" class="text-xl font-black text-[#0b1f3a]">Stok sekarang</h2>

            <div class="mt-4 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <nav class="flex flex-wrap gap-2" aria-label="Filter stok">
                    @foreach (['semua' => 'Semua', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $name => $label)
                        <a href="{{ route('admin.stok.index', array_filter(['stok' => $name === 'semua' ? null : $name, 'q' => $search])) }}#daftar" @if ($filter === $name) aria-current="page" @endif @class([
                            'inline-flex min-h-11 items-center gap-2 rounded-lg border px-4 text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]',
                            'border-[#0b1f3a] bg-[#0b1f3a] text-white' => $filter === $name,
                            'border-slate-300 bg-white text-[#0b1f3a] hover:bg-slate-50' => $filter !== $name,
                        ])>{{ $label }} <span class="tabular-nums">{{ number_format($counts[$name], 0, ',', '.') }}</span></a>
                    @endforeach
                </nav>

                <form method="GET" action="{{ route('admin.stok.index') }}#daftar" class="flex flex-wrap items-center gap-2">
                    @if ($filter !== 'semua')
                        <input type="hidden" name="stok" value="{{ $filter }}">
                    @endif
                    <label for="stock-search" class="text-sm font-bold text-[#0b1f3a]">Cari produk</label>
                    <input id="stock-search" type="search" name="q" value="{{ $search }}" placeholder="Kode atau nama" class="min-h-11 min-w-0 flex-1 rounded-lg border border-slate-500 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-4 focus:ring-yellow-300">
                    <button type="submit" class="min-h-11 rounded-lg bg-[#0b1f3a] px-4 text-sm font-bold text-white hover:bg-[#15345d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Cari</button>
                </form>
            </div>

            @if ($products->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center">
                    <p class="font-bold text-[#0b1f3a]">
                        @if ($products->total() > 0)
                            Tidak ada produk di halaman ini.
                        @elseif ($search !== '')
                            Tidak ada produk yang cocok dengan "{{ $search }}".
                        @elseif ($filter === 'menipis')
                            Tidak ada produk yang stoknya menipis.
                        @elseif ($filter === 'habis')
                            Tidak ada produk yang stoknya habis.
                        @else
                            Belum ada produk fisik.
                        @endif
                    </p>
                    @if ($products->total() > 0)
                        <a href="{{ $products->url(1) }}" class="mt-2 inline-flex min-h-11 items-center rounded-lg font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Ke halaman pertama</a>
                    @elseif ($search !== '' || $filter !== 'semua')
                        <a href="{{ route('admin.stok.index') }}" class="mt-2 inline-flex min-h-11 items-center rounded-lg font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Tampilkan semua stok</a>
                    @else
                        <a href="{{ route('admin.produk.create') }}" class="mt-2 inline-flex min-h-11 items-center rounded-lg font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Tambah produk</a>
                    @endif
                </div>
            @else
                <ul class="mt-4 divide-y divide-slate-100 border-t border-slate-200">
                    @foreach ($products as $product)
                        <li class="grid gap-3 py-4 md:grid-cols-[minmax(0,1fr)_9rem_auto] md:items-center">
                            <div class="min-w-0">
                                <p class="font-bold text-[#0b1f3a]">{{ $product->nama_barang }}</p>
                                <p class="mt-1 text-xs text-slate-600">{{ $product->idbarangjasa }} · {{ $product->unit }}@unless ($product->is_active) · Nonaktif @endunless</p>
                            </div>
                            @include('admin.stok._jumlah', ['product' => $product])
                            <div class="flex flex-wrap items-center gap-2">
                                @include('admin.stok._tombol-aksi', ['product' => $product])
                                <a href="{{ route('admin.stok.show', $product) }}" class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kartu stok<span class="sr-only"> {{ $product->nama_barang }}</span></a>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $products->links() }}</div>
            @endif
        </section>

        <section id="riwayat" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6" aria-labelledby="mutation-title">
            <h2 id="mutation-title" class="text-xl font-black text-[#0b1f3a]">Riwayat mutasi</h2>
            <p class="mt-1 text-sm text-slate-600">Semua produk. Waktu dalam WIB, riwayat tidak dapat diubah.</p>
            @include('admin.stok._riwayat', ['mutations' => $mutations, 'showProduct' => true])
        </section>
    </div>

    @include('admin.stok._dialog', ['restoredProduct' => $restoredProduct])
@endsection
