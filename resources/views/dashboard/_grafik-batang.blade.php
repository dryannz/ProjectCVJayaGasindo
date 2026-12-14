{{--
    Grafik batang tegak satu seri (HTML/CSS, tanpa pustaka).
    Butuh: $idGrafik, $judulKolom, $baris (list berisi label, nilai, teks, teks_lengkap).
    Opsional: $judulLabel (judul kolom pertama tabel, bawaan "Bulan").
    Setiap batang memuat teks yang dibaca pembaca layar; tabel di bawahnya berisi angka lengkap.
--}}
@php
    $nilaiTertinggi = max([1, ...array_map(fn (array $item): int => $item['nilai'], $baris)]);
    $semuaNol = collect($baris)->every(fn (array $item): bool => $item['nilai'] === 0);
@endphp

@if ($semuaNol)
    <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-center text-sm font-semibold text-slate-500">Belum ada data.</p>
@else
    <div class="relative">
        <ol class="mt-4 grid h-40 items-end gap-2 border-b-2 border-slate-300 sm:gap-4" style="grid-template-columns: repeat({{ count($baris) }}, minmax(0, 1fr))">
            @foreach ($baris as $item)
                {{-- Tinggi batang dihitung dari sisa ruang di bawah label (maksimal dua baris), supaya proporsinya tidak terpotong. --}}
                @php($tinggi = $item['nilai'] <= 0 ? 0 : max(2, intdiv($item['nilai'] * 100, $nilaiTertinggi)))
                <li class="group flex h-full flex-col items-center justify-end" title="{{ $item['label'] }}: {{ $item['teks_lengkap'] }}">
                    <span class="sr-only">{{ $item['label'] }}: {{ $item['teks_lengkap'] }}</span>
                    {{-- Spasi terakhir dibuat tak terputus: di kolom sempit "Rp" turun sendiri, angka dan satuannya tetap satu baris. --}}
                    <span class="mb-1 text-center text-xs font-bold leading-4 text-[#0b1f3a]" aria-hidden="true">{{ preg_replace('/ (?=\S+$)/', "\u{00A0}", $item['teks']) }}</span>
                    <span class="w-full max-w-12 rounded-t bg-[#0b1f3a] transition group-hover:bg-red-700" style="height: calc((100% - 2.25rem) * {{ $tinggi }} / 100)" aria-hidden="true"></span>
                </li>
            @endforeach
        </ol>
        <div class="mt-2 grid gap-2 sm:gap-4" style="grid-template-columns: repeat({{ count($baris) }}, minmax(0, 1fr))" aria-hidden="true">
            @foreach ($baris as $item)
                <span class="min-w-0 text-center text-xs font-semibold break-words text-slate-600">{{ $item['label'] }}</span>
            @endforeach
        </div>
    </div>
@endif

@include('dashboard._grafik-tabel')
