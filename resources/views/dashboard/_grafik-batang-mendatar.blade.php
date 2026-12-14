{{--
    Grafik batang mendatar satu seri (HTML/CSS, tanpa pustaka). Tingginya mengikuti jumlah baris.
    Butuh: $idGrafik, $judulKolom, $baris (list berisi label, nilai, teks, teks_lengkap, keterangan).
    Opsional: $judulLabel (judul kolom pertama tabel).
    Setiap batang memuat teks yang dibaca pembaca layar; tabel di bawahnya berisi angka lengkap.
--}}
@php
    $nilaiTertinggi = max([1, ...array_map(fn (array $item): int => $item['nilai'], $baris)]);
    $semuaNol = collect($baris)->every(fn (array $item): bool => $item['nilai'] === 0);
@endphp

@if ($semuaNol)
    <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-center text-sm font-semibold text-slate-500">Belum ada data.</p>
@else
    <ol class="mt-4 space-y-3">
        @foreach ($baris as $item)
            @php($lebar = $item['nilai'] <= 0 ? 0 : max(2, intdiv($item['nilai'] * 100, $nilaiTertinggi)))
            <li class="group relative grid grid-cols-[minmax(0,7rem)_minmax(0,1fr)] items-center gap-3 sm:grid-cols-[12rem_minmax(0,1fr)]" title="{{ $item['label'] }}: {{ $item['teks_lengkap'] }}">
                <span class="sr-only">{{ $item['label'] }}: {{ $item['teks_lengkap'] }}</span>
                <span class="min-w-0 text-xs font-semibold leading-4 break-words text-slate-700" aria-hidden="true">
                    {{ $item['label'] }}
                    <span class="block font-normal text-slate-500">{{ $item['keterangan'] }}</span>
                </span>
                <span class="flex min-w-0 items-center gap-2" aria-hidden="true">
                    <span class="h-4 min-w-0 flex-1 border-l-2 border-slate-300">
                        <span class="block h-full rounded-r bg-[#0b1f3a] transition group-hover:bg-red-700 motion-reduce:transition-none" style="width: {{ $lebar }}%"></span>
                    </span>
                    <span class="w-[5.5rem] shrink-0 whitespace-nowrap text-right text-xs font-bold tabular-nums text-[#0b1f3a]">{{ $item['teks'] }}</span>
                </span>
            </li>
        @endforeach
    </ol>
@endif

@include('dashboard._grafik-tabel')
