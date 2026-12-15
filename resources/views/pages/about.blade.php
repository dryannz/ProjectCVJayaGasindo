@extends('layouts.layout', ['title' => 'Tentang Kami', 'description' => 'Kenali ' . config('perusahaan.nama') . ', general supplier dan mitra instalasi gas industri yang mengutamakan kualitas dan keselamatan.'])

@section('content')
    <section class="bg-[#0b1f3a] py-16 text-white">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <p class="text-sm font-bold uppercase tracking-widest text-yellow-300">Tentang {{ config('perusahaan.nama') }}</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-black sm:text-5xl">Mitra gas industri yang tumbuh bersama kebutuhan Anda</h1>
            <p class="mt-6 max-w-2xl text-lg leading-8 text-slate-300">Kami hadir sebagai general supplier dan partner instalasi gas industri/media dengan layanan yang mengutamakan kualitas, keselamatan, dan kecepatan.</p>
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-10 px-5 py-16 lg:grid-cols-2 lg:px-8">
        <div>
            <h2 class="text-3xl font-black text-[#0b1f3a]">Komitmen kami</h2>
            <p class="mt-5 leading-8 text-slate-600">Memberikan solusi yang praktis dan dapat diandalkan untuk mendukung kelancaran operasional pelanggan, mulai dari penyediaan gas hingga pekerjaan instalasi dan reparasi.</p>
        </div>
        <div class="rounded-2xl border-l-4 border-red-600 bg-white p-8 shadow-sm">
            <h2 class="text-xl font-bold text-[#0b1f3a]">Mengapa memilih kami?</h2>
            <ul class="mt-5 space-y-4 text-slate-600">
                <li>✓ Responsif terhadap kebutuhan pelanggan</li>
                <li>✓ Mengutamakan keselamatan kerja</li>
                <li>✓ Solusi terintegrasi untuk gas industri</li>
            </ul>
        </div>
    </section>
@endsection
