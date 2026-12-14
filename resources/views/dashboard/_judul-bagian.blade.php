{{-- Judul bagian dashboard. Butuh: $judul. Opsional: $keterangan (tanggal atau rentang yang berbeda dari filter periode), $id. --}}
@isset($keterangan)
    <p class="mb-1 text-xs font-bold uppercase tracking-[0.1em] text-red-700">{{ $keterangan }}</p>
@endisset
<h2 @isset($id) id="{{ $id }}" @endisset class="text-xl font-black text-[#0b1f3a]">{{ $judul }}</h2>
