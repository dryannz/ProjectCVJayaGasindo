@extends('layouts.admin')

@section('title', 'Edit Akun')

@section('content')
    <div class="mx-auto max-w-3xl space-y-7">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Pengaturan</p>
            <h1 class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Edit akun {{ $akun->idpetugas }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Untuk mengganti akun uji coba, isi dengan nama, email, telepon, dan password orang yang sebenarnya.</p>
        </div>

        <form method="POST" action="{{ route('admin.petugas.update', $akun) }}" data-submit-once class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @method('PUT')
            @include('admin.petugas._form')
        </form>
    </div>
@endsection
