@extends('layouts.layout', ['title' => 'Galeri', 'description' => 'Galeri aktivitas ' . config('perusahaan.nama') . ': instalasi jalur pipa gas, persiapan tabung industri, dan reparasi tangki.'])
@section('content')
<section class="bg-[#0b1f3a] px-5 py-16 text-white lg:px-8"><div class="mx-auto max-w-7xl"><p class="text-sm font-bold uppercase tracking-widest text-yellow-300">Dokumentasi pekerjaan</p><h1 class="mt-3 text-4xl font-black sm:text-5xl">Galeri Aktivitas Kami</h1></div></section>
<section class="mx-auto max-w-7xl px-5 py-16 lg:px-8">
    @if ($galeris->isEmpty())
        <p class="text-slate-600">Dokumentasi proyek segera ditambahkan.</p>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($galeris as $galeri)
                <div class="group overflow-hidden rounded-2xl bg-[#0b1f3a] shadow-sm">
                    <div class="overflow-hidden">
                        <img src="{{ $galeri->urlFoto() }}" alt="{{ $galeri->judul }}" loading="lazy" class="aspect-[4/3] w-full object-cover transition group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100">
                    </div>
                    <div class="p-5">
                        <h2 class="break-words font-bold text-white">{{ $galeri->judul }}</h2>
                        <p class="mt-1 text-xs font-semibold text-yellow-300"><time datetime="{{ $galeri->tanggal->toDateString() }}">{{ $galeri->tanggal->locale('id')->translatedFormat('j F Y') }}</time></p>
                        @if ($galeri->keterangan)
                            <p class="mt-2 break-words text-sm leading-6 text-slate-300">{{ $galeri->keterangan }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
