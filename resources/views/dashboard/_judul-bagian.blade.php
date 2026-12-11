{{-- Judul bagian dashboard. Butuh: $keterangan (periode atau tanggal yang dipakai), $judul. Opsional: $id. --}}
<p class="text-xs font-bold uppercase tracking-[0.1em] text-red-700">{{ $keterangan }}</p>
<h2 @isset($id) id="{{ $id }}" @endisset class="mt-1 text-xl font-black text-[#0b1f3a]">{{ $judul }}</h2>
