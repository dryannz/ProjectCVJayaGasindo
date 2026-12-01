@extends('layouts.admin')

@section('title', 'Buat Invoice')

@section('content')
    <div class="space-y-7">
        <div>
            <a href="{{ route('admin.po.show', $po) }}" class="inline-flex min-h-11 items-center font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke detail PO</a>
            <h1 class="mt-4 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Buat Invoice</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Pilih item yang sudah dikirim atau diselesaikan untuk membuat tagihan dari PO {{ $po->pono }}.</p>
        </div>

        @include('admin.invoice._form', ['invoice' => null])
    </div>
@endsection
