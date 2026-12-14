@extends('layouts.admin')

@section('title', 'Tambah Foto Galeri')

@section('content')
    <div class="max-w-3xl space-y-7">
        <div>
            <a href="{{ route('admin.galeri.index') }}" class="inline-flex min-h-11 items-center rounded-lg text-sm font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke galeri</a>
            <p class="mt-7 text-sm font-bold uppercase tracking-[0.15em] text-red-700">Katalog</p>
            <h1 class="mt-2 text-3xl font-black text-[#0b1f3a]">Tambah foto galeri</h1>
        </div>

        @include('admin.galeri._form', ['formAction' => route('admin.galeri.store'), 'formMethod' => 'POST', 'galeri' => null])
    </div>
@endsection
