@extends('layouts.admin')

@section('title', 'Galeri Proyek')

@section('content')
    <div class="space-y-7">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Katalog</p>
                <h1 class="mt-2 text-3xl font-black text-[#0b1f3a] sm:text-4xl">Galeri Proyek</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Foto pekerjaan yang tampil di halaman Galeri. Angka urutan yang lebih kecil tampil lebih dulu, lalu tanggal terbaru.</p>
            </div>
            <a href="{{ route('admin.galeri.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 active:bg-red-800">Tambah foto</a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <ul class="divide-y divide-slate-100">
                @forelse ($galeris as $galeri)
                    <li class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                        <img src="{{ $galeri->urlFoto() }}" alt="Foto {{ $galeri->judul }}" class="aspect-[4/3] w-full shrink-0 rounded-lg bg-slate-100 object-cover ring-1 ring-slate-200 sm:w-32">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="min-w-0 break-words font-bold text-[#0b1f3a]">{{ $galeri->judul }}</h2>
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $galeri->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $galeri->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </div>
                            <p class="mt-1 text-xs font-semibold text-slate-500">{{ $galeri->tanggal->locale('id')->translatedFormat('j M Y') }} · Urutan {{ $galeri->urutan }}</p>
                            @if ($galeri->keterangan)
                                <p class="mt-2 line-clamp-2 break-words text-sm leading-6 text-slate-600">{{ $galeri->keterangan }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2 sm:justify-end">
                            <a href="{{ route('admin.galeri.edit', $galeri) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 text-sm font-bold text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] active:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('admin.galeri.status', $galeri) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-yellow-300 px-3 text-sm font-bold text-[#0b1f3a] hover:bg-yellow-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] active:bg-yellow-100">{{ $galeri->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.galeri.destroy', $galeri) }}" onsubmit="return confirm('Hapus foto galeri ini? Berkas fotonya ikut terhapus dan tidak bisa dikembalikan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-red-200 px-3 text-sm font-bold text-red-700 hover:border-red-500 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 active:bg-red-100">Hapus</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-14 text-center text-sm text-slate-500">Belum ada foto galeri. Tambahkan foto proyek pertama.</li>
                @endforelse
            </ul>
            @if ($galeris->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $galeris->links() }}</div>
            @endif
        </div>
    </div>
@endsection
