{{--
    Tabel stok per hari ini. Butuh: $stok (ringkasan, daftar), $tautanUbah (bool, tautan ke ubah produk).
--}}
<dl class="mt-5 grid grid-cols-3 gap-3">
    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
        <dt class="text-xs font-semibold text-slate-500">Produk fisik aktif</dt>
        <dd class="mt-1 text-2xl font-black tabular-nums text-[#0b1f3a]">{{ number_format($stok['ringkasan']['total_fisik_aktif'], 0, ',', '.') }}</dd>
    </div>
    <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-3">
        <dt class="text-xs font-semibold text-yellow-900">Menipis (1–{{ $stok['ringkasan']['batas_menipis'] }})</dt>
        <dd class="mt-1 text-2xl font-black tabular-nums text-[#0b1f3a]">{{ number_format($stok['ringkasan']['menipis'], 0, ',', '.') }}</dd>
    </div>
    <div class="rounded-xl border border-red-200 bg-red-50 p-3">
        <dt class="text-xs font-semibold text-red-800">Habis</dt>
        <dd class="mt-1 text-2xl font-black tabular-nums text-[#0b1f3a]">{{ number_format($stok['ringkasan']['habis'], 0, ',', '.') }}</dd>
    </div>
</dl>

@if ($stok['daftar']->isEmpty())
    <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm font-semibold text-slate-500">Belum ada data. Tidak ada produk fisik aktif yang stoknya menipis atau habis.</p>
@else
    <div class="mt-4 overflow-x-auto">
        <table class="w-full min-w-[30rem] text-left text-sm">
            <caption class="sr-only">Produk fisik aktif dengan stok terendah, maksimal {{ $stok['daftar']->count() }} baris</caption>
            <thead class="text-xs uppercase tracking-[0.1em] text-slate-500">
                <tr>
                    <th scope="col" class="py-2 pr-4">Produk</th>
                    <th scope="col" class="py-2 pr-4">Kategori</th>
                    <th scope="col" class="py-2 pr-4 text-right">Stok</th>
                    <th scope="col" class="py-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($stok['daftar'] as $produk)
                    <tr>
                        <th scope="row" class="py-3 pr-4 font-semibold text-slate-800">
                            @if ($tautanUbah)
                                <a href="{{ route('admin.produk.edit', $produk['idbarangjasa']) }}" class="inline-flex min-h-11 items-center rounded font-bold text-[#0b1f3a] underline decoration-red-300 decoration-2 underline-offset-4 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">{{ $produk['nama_barang'] }}</a>
                            @else
                                {{ $produk['nama_barang'] }}
                            @endif
                            <span class="block text-xs font-normal text-slate-500">{{ $produk['idbarangjasa'] }}</span>
                        </th>
                        <td class="py-3 pr-4 text-slate-600">{{ $produk['kategori'] ?? 'Tanpa kategori' }}</td>
                        <td class="py-3 pr-4 text-right font-bold tabular-nums text-[#0b1f3a]">{{ number_format($produk['stok'], 0, ',', '.') }} {{ $produk['unit'] }}</td>
                        <td class="py-3">
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-bold',
                                'bg-red-100 text-red-800' => $produk['status'] === 'Habis',
                                'bg-yellow-100 text-yellow-900' => $produk['status'] !== 'Habis',
                            ])>{{ $produk['status'] }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
