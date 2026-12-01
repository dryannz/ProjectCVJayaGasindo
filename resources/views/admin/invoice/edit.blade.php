@extends('layouts.admin')

@section('title', 'Edit '.$invoice->invno)

@section('content')
    <div class="space-y-7">
        <div>
            <a href="{{ route('admin.invoice.show', $invoice) }}" class="inline-flex min-h-11 items-center font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke invoice</a>
            <h1 class="mt-4 break-all text-3xl font-black text-[#0b1f3a] sm:text-4xl">Edit Invoice</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Perubahan item dan pajak akan menghitung ulang nilai invoice. Nomor dokumen tetap.</p>
        </div>

        @include('admin.invoice._form')
    </div>
@endsection
