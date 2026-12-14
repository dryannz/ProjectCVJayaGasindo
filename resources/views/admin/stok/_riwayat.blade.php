@php($link = 'inline-flex min-h-11 items-center rounded-lg font-bold text-red-700 underline decoration-red-300 decoration-2 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]')
@if ($mutations->isEmpty())
    <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center">
        <p class="font-bold text-[#0b1f3a]">Belum ada mutasi stok.</p>
        <p class="mt-2 text-sm leading-6 text-slate-600">Stok masuk, koreksi, dan Surat Jalan akan tercatat di sini.</p>
    </div>
@else
    <div class="mt-4 overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-[0.1em] text-slate-600">
                <tr>
                    <th class="px-3 py-3 font-bold">Waktu</th>
                    @if ($showProduct)
                        <th class="px-3 py-3 font-bold">Produk</th>
                    @endif
                    <th class="px-3 py-3 font-bold">Jenis</th>
                    <th class="px-3 py-3 text-right font-bold">Qty</th>
                    <th class="px-3 py-3 text-right font-bold">Sebelum</th>
                    <th class="px-3 py-3 text-right font-bold">Sesudah</th>
                    <th class="px-3 py-3 font-bold">Referensi</th>
                    <th class="px-3 py-3 font-bold">Petugas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($mutations as $mutation)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $mutation->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        @if ($showProduct)
                            <td class="px-3 py-3">
                                <p class="font-bold text-[#0b1f3a]">{{ $mutation->barangJasa?->nama_barang ?? $mutation->idbarangjasa }}</p>
                                <p class="text-xs text-slate-600">{{ $mutation->idbarangjasa }}</p>
                            </td>
                        @endif
                        <td class="px-3 py-3">
                            <span @class([
                                'inline-flex rounded-full px-3 py-1 text-xs font-bold',
                                'bg-red-100 text-red-800' => $mutation->jenis === 'keluar',
                                'bg-emerald-100 text-emerald-800' => $mutation->jenis === 'masuk',
                                'bg-yellow-100 text-yellow-900' => $mutation->jenis === 'koreksi',
                            ])>{{ ucfirst($mutation->jenis) }}</span>
                        </td>
                        <td class="px-3 py-3 text-right font-bold tabular-nums">{{ number_format($mutation->qty, 0, ',', '.') }}</td>
                        <td class="px-3 py-3 text-right tabular-nums text-slate-600">{{ number_format($mutation->stok_sebelum, 0, ',', '.') }}</td>
                        <td class="px-3 py-3 text-right font-bold tabular-nums text-[#0b1f3a]">{{ number_format($mutation->stok_sesudah, 0, ',', '.') }}</td>
                        <td class="px-3 py-3">
                            @if ($mutation->referensi_tipe === 'po' && $mutation->po)
                                <a href="{{ route('admin.po.show', $mutation->po) }}" class="{{ $link }}">{{ $mutation->referensi_id }}</a>
                            @elseif ($mutation->referensi_tipe === 'sj' && $mutation->suratJalan)
                                <a href="{{ route('admin.surat-jalan.show', $mutation->suratJalan) }}" class="{{ $link }}">{{ $mutation->referensi_id }}</a>
                            @elseif ($mutation->referensi_tipe === 'sj' && $mutation->referensi_id)
                                <span class="text-slate-700">{{ $mutation->referensi_id }}</span>
                            @else
                                <span class="text-slate-700">{{ $mutation->referensi_tipe ? ucfirst($mutation->referensi_tipe) : 'Manual' }}</span>
                            @endif
                            <p class="mt-1 max-w-xs text-xs text-slate-600">{{ $mutation->keterangan }}</p>
                        </td>
                        <td class="px-3 py-3 text-slate-700">{{ $mutation->petugas?->namapetugas ?? 'Tidak diketahui' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $mutations->links() }}</div>
@endif
