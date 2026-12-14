{{-- Tabel angka lengkap untuk grafik dashboard. Butuh: $idGrafik, $judulKolom, $baris (label, teks_lengkap). Opsional: $judulLabel (bawaan "Bulan"). --}}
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
