@extends('layouts.admin')

@section('title', 'Buat Quotation')

@section('content')
    <div class="max-w-5xl space-y-7">
        <div>
            <a href="{{ $lead !== null ? route('admin.leads.show', $lead) : route('admin.quotation.index') }}" class="inline-flex min-h-10 items-center rounded-lg text-sm font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali</a>
            <p class="mt-7 text-sm font-bold uppercase tracking-[0.15em] text-red-700">Penjualan</p>
            <h1 class="mt-2 text-3xl font-black text-[#0b1f3a]">Buat quotation</h1>
            @if ($lead !== null)
                <p class="mt-2 text-sm text-slate-600">Dari lead <strong>{{ $lead->nama }}</strong>@if($lead->perusahaan !== null && $lead->perusahaan !== ''), {{ $lead->perusahaan }}@endif.</p>
            @endif
        </div>

        @if ($lead !== null && $lead->catatanIsianKhusus() !== null)
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="isian-title">
                <h2 id="isian-title" class="text-lg font-black text-[#0b1f3a]">Isian khusus dari pemohon</h2>
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($lead->items as $item)
                        @if ($item->satuan_qty || $item->isianKhusus() !== [] || $item->foto_tangki)
                            <li class="py-3 text-sm">
                                <p class="font-bold text-[#0b1f3a]">{{ $item->nama_barang }} <span class="font-normal text-slate-500">({{ number_format($item->qty) }} {{ $item->satuan_qty ?: ($item->unit && $item->unit !== '-' ? $item->unit : '') }})</span></p>
                                @include('admin.leads._isian-item', ['item' => $item, 'lead' => $lead])
                            </li>
                        @endif
                    @endforeach
                </ul>
            </section>
        @endif

        @include('admin.quotation._form', ['quotation' => null])
    </div>
@endsection
