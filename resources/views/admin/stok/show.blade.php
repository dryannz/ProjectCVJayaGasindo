@extends('layouts.admin')

@section('title', 'Kartu Stok '.$product->nama_barang)

@section('content')
    <div class="space-y-6">
        <a href="{{ route('admin.stok.index') }}" class="inline-flex min-h-11 items-center rounded-lg text-sm font-bold text-[#0b1f3a] underline decoration-red-500 decoration-2 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke daftar stok</a>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="card-title">
            <p class="text-sm font-bold text-slate-600">Kartu stok</p>
            <h1 id="card-title" class="mt-1 text-2xl font-black leading-tight text-[#0b1f3a] sm:text-3xl">{{ $product->nama_barang }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $product->idbarangjasa }} · {{ $product->unit }}@if ($product->kategori) · {{ $product->kategori->nama }}@endif @unless ($product->is_active) · Nonaktif @endunless</p>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="mb-1 text-sm font-semibold text-slate-600">Stok sekarang</p>
                    @include('admin.stok._jumlah', ['product' => $product, 'threshold' => $threshold])
                </div>
                <div class="flex flex-wrap gap-2">
                    @include('admin.stok._tombol-aksi', ['product' => $product])
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6" aria-labelledby="mutation-title">
            <h2 id="mutation-title" class="text-xl font-black text-[#0b1f3a]">Riwayat mutasi</h2>
            <p class="mt-1 text-sm text-slate-600">Hanya produk ini. Waktu dalam WIB, riwayat tidak dapat diubah.</p>
            @include('admin.stok._riwayat', ['mutations' => $mutations, 'showProduct' => false])
        </section>
    </div>

    @include('admin.stok._dialog', ['restoredProduct' => $restoredProduct])
@endsection
