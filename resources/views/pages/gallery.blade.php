@extends('layouts.layout', ['title' => 'Galeri', 'description' => 'Galeri aktivitas ' . config('perusahaan.nama') . ': instalasi jalur pipa gas, persiapan tabung industri, dan reparasi tangki.'])
@section('content')
<section class="bg-[#0b1f3a] px-5 py-16 text-white lg:px-8"><div class="mx-auto max-w-7xl"><p class="text-sm font-bold uppercase tracking-widest text-yellow-300">Dokumentasi pekerjaan</p><h1 class="mt-3 text-4xl font-black sm:text-5xl">Galeri Aktivitas Kami</h1></div></section>
<section class="mx-auto max-w-7xl px-5 py-16 lg:px-8">
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ([
            'Instalasi jalur pipa gas' => 'Perencanaan dan pemasangan jalur pipa gas dengan memperhatikan keselamatan.',
            'Persiapan tabung industri' => 'Penyiapan tabung untuk kebutuhan gas industri dan media.',
            'Reparasi tangki' => 'Perbaikan tangki, dengan layanan antar dan jemput.',
        ] as $label => $keterangan)
            @php($foto = \App\Support\FotoSitus::cari('galeri/'.\Illuminate\Support\Str::slug($label)))
            <div class="group overflow-hidden rounded-2xl bg-[#0b1f3a] shadow-sm">
                <div class="overflow-hidden">
                    @if ($foto)
                        <img src="{{ $foto['url'] }}" alt="Foto pekerjaan {{ mb_strtolower($label) }}" width="{{ $foto['lebar'] }}" height="{{ $foto['tinggi'] }}" loading="lazy" class="h-56 w-full object-cover transition group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100">
                    @else
                        <div class="flex h-56 items-center justify-center bg-gradient-to-br from-[#0b1f3a] via-slate-700 to-red-700 text-5xl font-black text-yellow-300 transition group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100" aria-hidden="true">MG</div>
                    @endif
                </div>
                <div class="p-5">
                    <h2 class="font-bold text-white">{{ $label }}</h2>
                    <p class="mt-1 text-sm text-slate-300">{{ $keterangan }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection
