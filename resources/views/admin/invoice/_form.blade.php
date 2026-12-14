@php
    $isEdit = $invoice !== null;
    $formAction = $isEdit ? route('admin.invoice.update', $invoice) : route('admin.invoice.store', $po);
    $selectedQuantities = $invoice?->details?->mapWithKeys(fn ($detail) => [$detail->source_type.':'.$detail->source_id => $detail->qty])->all() ?? [];
    $defaultPpn = (float) $invoice?->ppn_persen > 0 ? $invoice->ppn_persen : \App\Support\Pajak::ppnPersen();
    $defaultPph = (float) $invoice?->pph_persen > 0 ? $invoice->pph_persen : \App\Support\Pajak::pphPersen();
    // PPh 23 hanya untuk jasa: otomatis dicentang bila ada item Work Order yang dapat ditagihkan.
    $sudahAdaJasa = $invoice?->details?->contains(fn ($detail) => $detail->source_type === 'work_order') ?? false;
    $defaultKenaPph = $sudahAdaJasa ? $invoice->kena_pph : $availableItems->contains('source_type', 'work_order');
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="invoice-document-title">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">{{ $isEdit ? 'Perbarui invoice' : 'Invoice baru' }}</p>
                <h2 id="invoice-document-title" class="mt-2 text-xl font-black text-[#0b1f3a]">Data dokumen</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Nomor invoice dibuat otomatis saat dokumen berhasil disimpan.</p>
            </div>
            <div class="rounded-xl bg-[#0b1f3a] px-4 py-3 text-white">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-yellow-300">PO sumber</p>
                <p class="mt-1 break-all font-mono text-sm font-bold">{{ $po->pono }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="invoice-date" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Tanggal invoice</label>
                <input id="invoice-date" name="date" type="date" value="{{ old('date', ($invoice?->date ?? \App\Support\WaktuBisnis::hariIni())->format('Y-m-d')) }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300" required>
            </div>
            <div>
                <label for="invoice-rev" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Revisi</label>
                <input id="invoice-rev" name="rev" value="{{ old('rev', $invoice?->rev ?? 'Rev- 00') }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300" required>
            </div>
            <div>
                <label for="invoice-project" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Nama proyek</label>
                <input id="invoice-project" name="project" value="{{ old('project', $invoice?->project ?? $po->project_name) }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
            </div>
            <div>
                <label for="invoice-attn" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Attn</label>
                <input id="invoice-attn" name="attn" value="{{ old('attn', $invoice?->attn ?? $po->customer?->pic) }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
            </div>
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <div>
                <label for="invoice-location" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Lokasi invoice</label>
                <input id="invoice-location" name="location" value="{{ old('location', $invoice?->location ?? $po->project_location) }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
            </div>
            <div>
                <label for="invoice-bast" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Tanggal BAST</label>
                <input id="invoice-bast" name="tgl_bast" type="date" value="{{ old('tgl_bast', $invoice?->tgl_bast?->format('Y-m-d')) }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="invoice-items-title">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Sumber tagihan</p>
                <h2 id="invoice-items-title" class="mt-2 text-xl font-black text-[#0b1f3a]">Item yang ditagihkan</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Masukkan jumlah tagihan. Harga mengikuti snapshot harga pada PO.</p>
            </div>
            <p class="rounded-lg bg-yellow-50 px-3 py-2 text-xs font-bold text-yellow-900">Sisa item akan tetap tersedia untuk invoice berikutnya.</p>
        </div>

        @if ($availableItems->isEmpty())
            <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center">
                <p class="font-bold text-[#0b1f3a]">Belum ada item yang dapat ditagihkan.</p>
                <p class="mt-2 text-sm leading-6 text-slate-600">Gunakan Surat Jalan aktif untuk barang atau selesaikan Work Order untuk jasa.</p>
            </div>
        @else
            <div class="mt-6 grid gap-3">
                @foreach ($availableItems as $index => $item)
                    @php
                        $itemKey = $item['source_type'].':'.$item['source_id'];
                        $selectedQty = old("items.{$index}.qty", $selectedQuantities[$itemKey] ?? 0);
                        $isService = $item['source_type'] === 'work_order';
                    @endphp
                    <div class="grid gap-4 rounded-xl border border-slate-200 p-4 md:grid-cols-[minmax(0,1fr)_9rem] md:items-center">
                        <input type="hidden" name="items[{{ $index }}][source_type]" value="{{ $item['source_type'] }}">
                        <input type="hidden" name="items[{{ $index }}][source_id]" value="{{ $item['source_id'] }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-bold {{ $isService ? 'bg-slate-100 text-slate-700' : 'bg-yellow-100 text-yellow-900' }}">{{ $isService ? 'Work Order' : 'Surat Jalan' }}</span>
                                <span class="break-all font-mono text-xs font-bold text-slate-500">{{ $item['source_number'] }}</span>
                            </div>
                            <p class="mt-2 font-bold text-slate-900">{{ $item['nama_barang'] }}</p>
                            <p class="mt-1 text-xs leading-5 text-slate-500">{{ $item['source_date']?->translatedFormat('d F Y') }} - Harga PO Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }} - Tersedia {{ $item['qty_available'] }} {{ $item['unit'] ?: 'unit' }}</p>
                        </div>
                        <div>
                            <label for="invoice-item-{{ $index }}" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Jumlah tagihan</label>
                            <input id="invoice-item-{{ $index }}" name="items[{{ $index }}][qty]" type="number" min="0" max="{{ $item['qty_available'] }}" value="{{ $selectedQty }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm font-bold outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)]">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-red-700">Aturan pembayaran</p>
            <h2 class="mt-2 text-xl font-black text-[#0b1f3a]">Pajak dan termin</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="invoice-discount" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Diskon (%)</label>
                    <input id="invoice-discount" name="diskon_persen" type="number" min="0" max="100" step="0.01" value="{{ old('diskon_persen', $invoice?->diskon_persen ?? 0) }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                </div>
                <div>
                    <label for="invoice-terms" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Syarat pembayaran</label>
                    <input id="invoice-terms" name="syarat_pembayaran" value="{{ old('syarat_pembayaran', $invoice?->syarat_pembayaran ?? $po->term_of_payment) }}" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                </div>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <label class="flex min-h-11 items-center gap-3 rounded-lg border border-slate-200 px-3 text-sm font-bold text-slate-800">
                    <input type="hidden" name="kena_ppn" value="0">
                    <input type="checkbox" name="kena_ppn" value="1" @checked(old('kena_ppn', $invoice?->kena_ppn ?? true)) class="h-5 w-5 rounded border-slate-300 text-[#0b1f3a] focus:ring-yellow-300">
                    <span>Kenakan PPN</span>
                    <input aria-label="Persentase PPN" name="ppn_persen" type="number" min="0" max="100" step="0.01" value="{{ old('ppn_persen', $defaultPpn) }}" class="ml-auto min-h-10 w-20 rounded-lg border border-slate-300 px-2 text-right text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                    <span class="text-sm text-slate-500">%</span>
                </label>
                <label class="flex min-h-11 items-center gap-3 rounded-lg border border-slate-200 px-3 text-sm font-bold text-slate-800">
                    <input type="hidden" name="kena_pph" value="0">
                    <input type="checkbox" name="kena_pph" value="1" @checked(old('kena_pph', $defaultKenaPph)) class="h-5 w-5 rounded border-slate-300 text-[#0b1f3a] focus:ring-yellow-300">
                    <span>Kenakan PPh 23</span>
                    <input aria-label="Persentase PPh 23" name="pph_persen" type="number" min="0" max="100" step="0.01" value="{{ old('pph_persen', $defaultPph) }}" class="ml-auto min-h-10 w-20 rounded-lg border border-slate-300 px-2 text-right text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">
                    <span class="text-sm text-slate-500">%</span>
                </label>
            </div>
            <p class="mt-2 text-sm leading-6 text-slate-600">PPh 23 hanya dihitung dari item jasa (Work Order). Item barang (Surat Jalan) tidak ikut dipotong.</p>
            <div class="mt-5">
                <label for="invoice-payment-note" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Catatan pembayaran</label>
                <textarea id="invoice-payment-note" name="catatan_pembayaran" rows="4" class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-3 text-sm outline-none focus:border-[#0b1f3a] focus:ring-2 focus:ring-yellow-300">{{ old('catatan_pembayaran', $invoice?->catatan_pembayaran) }}</textarea>
            </div>
        </div>

        <aside class="rounded-2xl bg-[#0b1f3a] p-5 text-white shadow-lg shadow-[#0b1f3a]/15 sm:p-7" aria-label="Petunjuk invoice">
            <p class="text-sm font-bold uppercase tracking-[0.15em] text-yellow-300">Sebelum simpan</p>
            <h2 class="mt-2 text-xl font-black">Periksa tiga hal</h2>
            <ul class="mt-5 space-y-4 text-sm leading-6 text-slate-200">
                <li class="border-l-2 border-yellow-400 pl-3">Jumlah item mengikuti barang yang benar-benar dikirim atau jasa yang selesai.</li>
                <li class="border-l-2 border-yellow-400 pl-3">Harga satuan mengikuti PO, jadi perubahan katalog tidak mengubah invoice ini.</li>
                <li class="border-l-2 border-yellow-400 pl-3">Termin angka seperti "30 hari" akan dipakai untuk menghitung jatuh tempo.</li>
            </ul>
        </aside>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('admin.po.show', $po) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-bold text-[#0b1f3a] hover:border-[#0b1f3a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Kembali ke PO</a>
        <button type="submit" @disabled($availableItems->isEmpty()) class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-600 px-6 text-sm font-black text-white transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:opacity-50">{{ $isEdit ? 'Simpan perubahan invoice' : 'Terbitkan invoice' }}</button>
    </div>
</form>
