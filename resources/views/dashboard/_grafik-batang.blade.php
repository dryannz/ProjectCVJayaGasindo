{{--
    Grafik batang satu seri (HTML/CSS, tanpa pustaka).
    Butuh: $idGrafik, $judulKolom, $baris (list berisi label, nilai, teks, teks_lengkap).
    Opsional: $judulLabel (judul kolom pertama tabel, bawaan "Bulan"), keterangan per baris (teks kecil di bawah label),
    $lebarKolom (lebar minimum per batang dalam rem; grafik bisa digeser mendatar di layar sempit).
    Setiap batang memuat teks yang dibaca pembaca layar; tabel di bawahnya berisi angka lengkap.
--}}
@php
    $nilaiTertinggi = max([1, ...array_map(fn (array $item): int => $item['nilai'], $baris)]);
    $semuaNol = collect($baris)->every(fn (array $item): bool => $item['nilai'] === 0);
@endphp

@if ($semuaNol)
    <p class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm font-semibold text-slate-500">Belum ada data.</p>
@else
    {{-- relative: teks sr-only di batang ikut terpotong di area geser, tidak melebarkan halaman. --}}
    <div class="relative overflow-x-auto">
        <div @isset($lebarKolom) style="min-width: {{ count($baris) * $lebarKolom }}rem" @endisset>
            <ol class="mt-5 grid h-56 items-end gap-2 border-b-2 border-slate-300 sm:gap-4" style="grid-template-columns: repeat({{ count($baris) }}, minmax(0, 1fr))">
                @foreach ($baris as $item)
                    {{-- Batang tertinggi 85% agar label angka di atasnya tetap muat. --}}
                    @php($tinggi = $item['nilai'] <= 0 ? 0 : max(2, intdiv($item['nilai'] * 85, $nilaiTertinggi)))
                    <li class="group flex h-full flex-col items-center justify-end" title="{{ $item['label'] }}: {{ $item['teks_lengkap'] }}">
                        <span class="sr-only">{{ $item['label'] }}: {{ $item['teks_lengkap'] }}</span>
                        <span class="mb-1 text-center text-xs font-bold leading-4 text-[#0b1f3a]" aria-hidden="true">{{ $item['teks'] }}</span>
                        <span class="w-full max-w-12 rounded-t bg-[#0b1f3a] transition group-hover:bg-red-700" style="height: {{ $tinggi }}%" aria-hidden="true"></span>
                    </li>
                @endforeach
            </ol>
            <div class="mt-2 grid gap-2 sm:gap-4" style="grid-template-columns: repeat({{ count($baris) }}, minmax(0, 1fr))" aria-hidden="true">
                @foreach ($baris as $item)
                    <span class="min-w-0 text-center text-xs font-semibold break-words text-slate-600">
                        {{ $item['label'] }}
                        @isset($item['keterangan'])
                            <span class="mt-0.5 block font-normal text-slate-500">{{ $item['keterangan'] }}</span>
                        @endisset
                    </span>
                @endforeach
            </div>
        </div>
    </div>
@endif

@if ($baris !== [])
<details class="mt-4 rounded-xl border border-slate-200 bg-slate-50">
    <summary id="{{ $idGrafik }}-tabel-judul" class="flex min-h-11 cursor-pointer items-center rounded-xl px-4 text-sm font-bold text-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Lihat sebagai tabel</summary>
    <div class="overflow-x-auto px-4 pb-4">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase tracking-[0.1em] text-slate-500">
                <tr>
                    <th scope="col" class="py-2 pr-4">{{ $judulLabel ?? 'Bulan' }}</th>
                    <th scope="col" class="py-2 text-right">{{ $judulKolom }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($baris as $item)
                    <tr>
                        <th scope="row" class="py-2 pr-4 font-semibold text-slate-700">{{ $item['label'] }}</th>
                        <td class="py-2 text-right font-bold tabular-nums text-[#0b1f3a]">{{ $item['teks_lengkap'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>
@endif
