@extends('layouts.admin')

@section('title', 'Tambah Akun')

@section('content')
    <div class="mx-auto max-w-3xl space-y-7">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Pengaturan</p>
            <h1 class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Tambah akun petugas</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Sampaikan email dan password awal ini langsung kepada orangnya, lalu minta ia menggantinya di Profil Saya.</p>
        </div>

        <form method="POST" action="{{ route('admin.petugas.store') }}" data-submit-once class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @include('admin.petugas._form')
        </form>
    </div>
@endsection
